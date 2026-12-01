<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'https://adossagadao.vercel.app'),
    'token_ttl_days' => (int) env('API_TOKEN_TTL_DAYS', 7),
    'storage_disk' => env('ADOSSA_STORAGE_DISK', 'local'),
    'mail_enabled' => (bool) env('ADOSSA_MAIL_ENABLED', false),

    'pagination' => ['default' => 15, 'max' => 50],

    /* Types MIME réellement acceptés (détectés sur le contenu) => extension de stockage. Tailles en Ko. */
    'uploads' => [
        'image' => ['mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'max_kb' => 5120],
        'document' => ['mimes' => ['application/pdf' => 'pdf'], 'max_kb' => 10240],
        'video' => ['mimes' => ['video/mp4' => 'mp4', 'video/webm' => 'webm'], 'max_kb' => 102400],
    ],

    /*
     * Registre des paramètres du site : seules ces clés sont modifiables.
     * type : string|text|boolean|date|email|url|integer — public : exposé par GET /settings/public.
     * Aucune valeur officielle n'est inventée : tout est vide tant que le comité ne l'a pas renseigné.
     */
    'settings' => [
        'site_name' => ['type' => 'string', 'public' => true, 'group' => 'site'],
        'site_slogan' => ['type' => 'string', 'public' => true, 'group' => 'site'],
        'site_about' => ['type' => 'text', 'public' => true, 'group' => 'site'],
        'committee_name' => ['type' => 'string', 'public' => true, 'group' => 'committee'],
        'committee_email' => ['type' => 'email', 'public' => true, 'group' => 'committee'],
        'committee_phone' => ['type' => 'string', 'public' => true, 'group' => 'committee'],
        'event_venue' => ['type' => 'string', 'public' => true, 'group' => 'event'],
        'event_address' => ['type' => 'text', 'public' => true, 'group' => 'event'],
        'event_access' => ['type' => 'text', 'public' => true, 'group' => 'event'],
        'event_lodging' => ['type' => 'text', 'public' => true, 'group' => 'event'],
        'social_facebook' => ['type' => 'url', 'public' => true, 'group' => 'social'],
        'social_instagram' => ['type' => 'url', 'public' => true, 'group' => 'social'],
        'social_youtube' => ['type' => 'url', 'public' => true, 'group' => 'social'],
        'social_tiktok' => ['type' => 'url', 'public' => true, 'group' => 'social'],
        'tem_aliya_kozoh_registrations_open' => ['type' => 'boolean', 'public' => true, 'group' => 'tem_aliya_kozoh'],
        'tem_aliya_kozoh_registration_deadline' => ['type' => 'date', 'public' => true, 'group' => 'tem_aliya_kozoh'],
        'tem_aliya_kozoh_show_date' => ['type' => 'date', 'public' => true, 'group' => 'tem_aliya_kozoh'],
        'tem_aliya_kozoh_rules' => ['type' => 'text', 'public' => true, 'group' => 'tem_aliya_kozoh'],
        'newsletter_enabled' => ['type' => 'boolean', 'public' => true, 'group' => 'newsletter'],
        'current_edition_id' => ['type' => 'integer', 'public' => false, 'group' => 'editions'],
    ],
];
