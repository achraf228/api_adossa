# Intégration frontend React ↔ API Laravel

> Ce dossier n'altère **jamais** le projet React. Copiez/adaptez les extraits ci-dessous dans votre frontend.

## 1. Variables et CORS

| Côté | Variable | Valeur locale |
|---|---|---|
| React (`.env`) | `VITE_API_URL` | `http://localhost:8000/api/v1` |
| Laravel (`.env`) | `FRONTEND_URL` | `http://localhost:5173` (CORS et liens des e-mails de réinitialisation / newsletter) |

Laravel autorise aussi `http://localhost:3000` et `http://localhost:5173` pour le développement local. En production, définissez
`FRONTEND_URL` sur l'origine exacte du frontend (par défaut `https://adossagadao.vercel.app`, sans slash final).

## 2. Stratégie d'authentification : jeton Bearer (Sanctum)

`POST /auth/login` renvoie `data.token`. Envoyez-le dans `Authorization: Bearer <jeton>`. Le jeton expire après
`API_TOKEN_TTL_DAYS` jours (7 par défaut) ; `POST /auth/logout` le révoque.

**Où stocker le jeton ?** Le plus simple est `sessionStorage` (ou la mémoire) ; tout stockage lisible par JavaScript est
exposé en cas de faille XSS. Le backend nettoie le HTML des textes saisis, mais pour une sécurité maximale en production,
si React et l'API partagent un domaine parent (`adossa-gadao.tg` / `api.adossa-gadao.tg`), il est préférable de passer au
**mode cookie HttpOnly de Sanctum** (SPA) : définir `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN` et
`CORS_SUPPORTS_CREDENTIALS=true`. Ce basculement est une décision à prendre avec vous ; il n'est pas activé par défaut.

## 3. Client Axios (remplace le `api.js` du frontend)

```js
import axios from 'axios'

export const API_URL = import.meta.env.VITE_API_URL || ''
export const IS_DEMO = !API_URL            // sans URL : mode démonstration du frontend (inchangé)

export const api = axios.create({ baseURL: API_URL, timeout: 20000, headers: { Accept: 'application/json' } })

api.interceptors.request.use((config) => {
  const token = sessionStorage.getItem('adossa_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (res) => res,
  (error) => {
    const { response } = error
    if (!response) return Promise.reject(new Error('Le serveur est injoignable.'))
    const { status, data } = response
    if (status === 401) { sessionStorage.removeItem('adossa_token'); window.dispatchEvent(new Event('adossa:logout')) }
    // 422 : data.errors = { champ: ['message', …] } — à afficher sous chaque champ (react-hook-form : setError)
    const err = new Error(data?.message || 'Une erreur est survenue.')
    err.status = status
    err.errors = data?.errors || null
    err.retryAfter = response.headers?.['retry-after']   // 429
    return Promise.reject(err)
  },
)

export const unwrap = (res) => res.data.data            // enveloppe { success, message, data }
export const unwrapPage = (res) => ({ items: res.data.data, meta: res.data.meta })
```

Gestion centralisée : **401** → déconnexion et redirection `/connexion` ; **403** → message « accès interdit » ;
**422** → erreurs par champ ; **429** → « trop de requêtes, réessayez dans N secondes ».

## 4. Exemples

```js
// Connexion
const { token, user } = unwrap(await api.post('/auth/login', { email, password }))
sessionStorage.setItem('adossa_token', token)

// Édition en cours + programme
const edition = unwrap(await api.get('/editions/current'))          // edition.program = journées (+ events)

// Candidature (fichier) — FormData, pas de JSON
const fd = new FormData()
fd.append('full_name', values.name); fd.append('birth_date', values.birthDate)
fd.append('city', values.city); fd.append('phone', values.phone); fd.append('photo', values.photo)
fd.append('public_display_consent', values.consent ? 1 : 0)
const { tracking_code } = unwrap(await api.post('/candidates', fd))   // à afficher / conserver

// Modifier avec un fichier : POST + _method=PUT (limite PHP pour PUT multipart)
const fd2 = new FormData(); fd2.append('_method', 'PUT'); fd2.append('file', file)
await api.post(`/admin/media/${id}`, fd2)

// Liste paginée
const { items, meta } = unwrapPage(await api.get('/media', { params: { year: 2026, type: 'image', page: 1 } }))
```

Les champs `*_url` (`file_url`, `photo_url`, `poster_url`…) sont des **endpoints protégés** : pour les afficher dans un
`<img>` ou `<video>` publics, aucun en-tête n'est requis (médias publiés). Pour les fichiers d'administration (brouillons,
photos de candidates), récupérez-les avec Axios (`responseType: 'blob'`) puis `URL.createObjectURL`.

## 5. Correspondance des fonctions du frontend actuel

| Frontend (`src/services`) | Endpoint API | Adaptations de données |
|---|---|---|
| `getArchiveMedia` | `GET /archives` (+ `GET /archives/years` pour les filtres) | `type` : `image`→photo, `video`, `document`→affiche si `category=poster` ; `year` identique |
| `getCommuniques` | `GET /announcements` | `file` ← `download_url` ; `year` ← `edition_year` |
| `getCultureGallery` | `GET /media?category=culture` | — |
| `getCandidates` | `GET /candidates` | `name` ← `full_name`, `photo` ← `photo_url` |
| `getDiscussions` / `postReply` | `GET /discussions`, `GET /discussions/{id}/replies`, `POST /discussions/{id}/replies` | `subject` ← `title`, `replies` : appel séparé |
| `getMemories` / `shareMemory` | `GET /memories`, `POST /memories` (connecté) | `kind` : `quote` si pas de `image_url` |
| `subscribeNewsletter` | `POST /newsletter/subscribe` | lire `confirmation_email_sent` pour le message |
| `submitCandidature` | `POST /candidates` (FormData) | `name`→`full_name`, `birthDate`→`birth_date`, + `public_display_consent` |
| `login` / `register` | `POST /auth/login`, `/auth/register` | stocker `token` |
| `submitContribution` (« Proposer un contenu ») | **sans équivalent dédié** | voir « Points à décider » |
| admin `getStats` | `GET /admin/dashboard` | `pending` ← `stats.pending_candidates`, `unread` ← `stats.unread_messages`… ; `visits.available=false` |
| admin `getEditions`/`saveEdition`/`createEdition` | `GET/PUT/POST /admin/editions` | `startDate`→`start_date`… ; `program[].label` supprimé (position = ordre) ; publier/archiver : `POST …/publish`, `…/archive` |
| admin `getCandidatures` / `setCandidatureStatus` | `GET /admin/candidates`, `POST …/approve`, `POST …/reject` | `validated`→`approved`, `refused`→`rejected`, `name`→`full_name`, `date`→`created_at`, `city` = `city`+`neighborhood` |
| admin `getMessages` / `setMessageRead` / `replyToMessage` | `GET /admin/messages`, `POST …/read`, `POST …/unread`, `POST …/reply` | `from`→`name`, `body`→`message`, `read`→`is_read` |
| admin `getMembers` | `GET /admin/users?role=member` | `joined`←`created_at` |
| admin actualités (`getNews`…) | `GET/POST /admin/cultural-contents` avec `category=actualites`, `…/publish` | `body`→`content` |
| admin textes culturels | `/admin/cultural-contents` (catégories `histoire`, `gadao`, `kosso`, `tenues`) | |
| admin `getMedia`/`addMedia`/`deleteMedia` | `GET/POST/DELETE /admin/media` (FormData) | `type` photo/vidéo/affiche → `file` + `category=poster` |
| admin `getSettings`/`saveSettings` | `GET/PUT /admin/settings` | clés en `snake_case` (`committee_email`, `tem_aliya_kozoh_registrations_open`, …) |

## 6. Points à décider avec le comité / le frontend

1. **« Proposer un contenu »** (page Culture : témoignage/photo/vidéo à proposer au comité) : le cahier des charges du backend
   n'a pas de table dédiée. Options : (a) utiliser `POST /contact` (texte seul) ; (b) étendre `memories` ; (c) ajouter un module
   « propositions de contenu » avec modération. Aucun choix n'a été imposé.
2. **Mode d'authentification** en production (jeton vs cookie) — voir §2.
3. **Actualités** : modélisées comme des contenus culturels de catégorie `actualites`.
