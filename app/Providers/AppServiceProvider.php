<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Document;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use App\Passport\AccessTokenRepository;
use App\Passport\AuthCodeRepository;
use App\Passport\RefreshTokenRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Bridge\AccessTokenRepository as PassportAccessTokenRepository;
use Laravel\Passport\Bridge\AuthCodeRepository as PassportAuthCodeRepository;
use Laravel\Passport\Bridge\RefreshTokenRepository as PassportRefreshTokenRepository;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The one scope a connection has. laravel/mcp gives it to each app that
     * registers.
     */
    public const string CONNECTION_SCOPE = Registrar::OAUTH_SCOPE;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Connections are made only through the consent screen.
        Passport::$deviceCodeGrantEnabled = false;

        $this->app->bind(PassportAuthCodeRepository::class, AuthCodeRepository::class);
        $this->app->bind(PassportAccessTokenRepository::class, AccessTokenRepository::class);
        $this->app->bind(PassportRefreshTokenRepository::class, RefreshTokenRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureDevCommands();
        $this->configureMorphMap();
        $this->configureConnections();
        $this->configureUrls();
    }

    /**
     * Name the models that write, or have a history, so rows do not store
     * class names.
     */
    protected function configureMorphMap(): void
    {
        Relation::morphMap([
            'account' => Account::class,
            'document' => Document::class,
            'epic' => Epic::class,
            'integration' => Integration::class,
            'issue' => Issue::class,
            'project' => Project::class,
            'run' => Run::class,
            'user' => User::class,
        ]);
    }

    /**
     * How an AI connects. An access token lasts an hour and is renewed for as
     * long as the connection is used at least every 30 days.
     */
    protected function configureConnections(): void
    {
        Passport::tokensCan([
            self::CONNECTION_SCOPE => __('Read every project, epic, issue, run and document, and change what its role allows'),
        ]);
        Passport::defaultScopes([self::CONNECTION_SCOPE]);
        Passport::tokensExpireIn(CarbonInterval::hour());
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::authorizationView('livewire.auth.authorize');

        // laravel/mcp's own check of where an app may be sent back to, by
        // origin. EnsureAllowedRedirectUris checks the whole address.
        $origins = array_map(
            fn (mixed $uri): string => is_string($uri) ? parse_url($uri, PHP_URL_SCHEME).'://'.parse_url($uri, PHP_URL_HOST) : '',
            (array) config('projectile.mcp.allowed_redirect_uris'),
        );
        config([
            'mcp.redirect_domains' => [
                ...array_values(array_unique($origins)),
                ...(config('projectile.mcp.allow_local_callback') ? ['http://localhost'] : []),
            ],
            'mcp.custom_schemes' => [],
        ]);

        RateLimiter::for('mcp', function (Request $request): Limit {
            $token = $request->user()?->token();

            return Limit::perMinute(120)->by($token instanceof AccessToken
                ? "token:{$token->oauth_access_token_id}"
                : "ip:{$request->ip()}");
        });
        RateLimiter::for('oauth-register', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
    }

    /**
     * In production every link, and every address an AI is given to connect
     * to, comes from APP_URL and never from the request.
     */
    protected function configureUrls(): void
    {
        if (app()->isProduction()) {
            $url = config()->string('app.url');

            URL::useOrigin($url);
            URL::forceScheme(str_starts_with($url, 'https://') ? 'https' : 'http');
        }
    }

    /**
     * Herd serves the site, so `composer run dev` starts everything but a server.
     */
    protected function configureDevCommands(): void
    {
        DevCommands::except('server');
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
