<?php

namespace App\Providers;

use App\Contracts\PublishesTemporaryPasswordResetMessages;
use App\Enums\UserIdentityType;
use App\Events\ActivityOccurred;
use App\Listeners\PersistAuditLog;
use App\Models\FoundationProfile;
use App\Models\InstitutionProfile;
use App\Models\PpdbRegistration;
use App\Models\PpdbRegistrationPayment;
use App\Models\PpdbWebSetting;
use App\Models\User;
use App\Services\RabbitMq\RabbitMqTemporaryPasswordResetPublisher;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            PublishesTemporaryPasswordResetMessages::class,
            RabbitMqTemporaryPasswordResetPublisher::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap(array_merge(
            UserIdentityType::morphMap(),
            [
                'user' => User::class,
                'foundation-profile' => FoundationProfile::class,
                'institution-profile' => InstitutionProfile::class,
                'ppdb-web-setting' => PpdbWebSetting::class,
                'ppdb-registration' => PpdbRegistration::class,
                'ppdb-registration-payment' => PpdbRegistrationPayment::class,
                'role' => Role::class,
                'permission' => Permission::class,
            ],
        ));

        Event::listen(ActivityOccurred::class, PersistAuditLog::class);

        RateLimiter::for('api-login', function (Request $request) {
            $identifier = match (true) {
                filled($request->input('email')) => 'email:'.trim(strtolower((string) $request->input('email'))),
                filled($request->input('card_number')) => 'card:'.trim(strtolower((string) $request->input('card_number'))),
                default => 'anonymous',
            };

            return Limit::perMinutes(15, 5)->by(
                $identifier.'|'.$request->ip()
            );
        });

        RateLimiter::for('api-refresh', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('ppdb-registration', function (Request $request) {
            $routeInstitution = $request->route('institution');
            $institutionCode = is_object($routeInstitution) && method_exists($routeInstitution, 'getRouteKey')
                ? (string) $routeInstitution->getRouteKey()
                : (string) $routeInstitution;
            $key = $institutionCode.'|'.$request->ip();

            return [
                Limit::perMinute(5)->by($key),
                Limit::perHour(20)->by($key),
            ];
        });
    }
}
