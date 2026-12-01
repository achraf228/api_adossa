<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\CulturalContent;
use App\Models\Discussion;
use App\Models\DiscussionReply;
use App\Models\Media;
use App\Models\Memory;
use App\Policies\AnnouncementPolicy;
use App\Policies\CulturalContentPolicy;
use App\Policies\DiscussionPolicy;
use App\Policies\DiscussionReplyPolicy;
use App\Policies\MediaPolicy;
use App\Policies\MemoryPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(CulturalContent::class, CulturalContentPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(Discussion::class, DiscussionPolicy::class);
        Gate::policy(DiscussionReply::class, DiscussionReplyPolicy::class);
        Gate::policy(Memory::class, MemoryPolicy::class);

        // morphMap (et non enforceMorphMap) : Sanctum stocke aussi le type du modèle User dans personal_access_tokens.
        Relation::morphMap(['discussion' => Discussion::class, 'reply' => DiscussionReply::class]);

        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('adossa.frontend_url'), '/')
            .'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        $key = fn (Request $r) => $r->user()?->id ?: $r->ip();

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($key($r)));
        RateLimiter::for('auth-login', fn (Request $r) => Limit::perMinute(5)->by(Str::lower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('auth-register', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('password-reset', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('forms', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('posting', fn (Request $r) => Limit::perMinute(10)->by($key($r)));
    }
}
