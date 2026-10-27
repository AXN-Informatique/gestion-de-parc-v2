<?php

use App\Http\Middleware\Headers\AddHstsHeader;
use App\Http\Middleware\Headers\AddReferrerPolicyHeader;
use App\Http\Middleware\Headers\AddSecurityHeaders;
use App\Http\Middleware\Headers\RemoveHeaders;
use Axn\Multilingual\Http\Middleware\Localized;
use Axn\UsersAccess\Http\Middleware\CheckUserMustChangePassword;
use Axn\UsersAccess\Http\Middleware\RequiresPendingTwoFactorCode;
use Axn\UsersAccess\Http\Middleware\SuperAdmin;
use Axn\UsersAccess\Http\Middleware\TwoFactorMail;
use Axn\UsersAccess\Http\Middleware\TwoFactorTotp;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders()
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('static')
                ->group(base_path('routes/static.php'));

            Route::middleware('static-auth')
                ->group(base_path('routes/static-auth.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Deux guards, deux destinations : le closure ne reçoit pas le nom du
        // guard en échec, seule la requête est disponible — on distingue donc
        // par préfixe d'URL (espace-client vs reste de l'application).
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('espace-client*')
            ? route('espace-client.login')
            : route('auth.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('espace-client*')
            ? route('espace-client.dashboard')
            : route('home'));

        $middleware->append([
            AddHstsHeader::class,
            AddSecurityHeaders::class,
            RemoveHeaders::class,
        ]);

        $middleware->web([
            AddReferrerPolicyHeader::class,
            AuthenticateSession::class,
        ]);

        $middleware->throttleApi();

        $middleware->group('static', [
            SubstituteBindings::class,
        ]);

        $middleware->group('static-auth', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            'axn-auth',
            SubstituteBindings::class,
        ]);

        // Authentification complète AXN : à utiliser sur toute route authentifiée
        // (jamais « auth » seul). Multi-guard : définir en plus « axn-auth-<guard> ».
        $middleware->group('axn-auth', [
            'auth',
            'two-factor-totp',
            'two-factor-mail',
            'check-user-must-change-password',
        ]);

        // Guard `client` (espace-client) : uniquement `auth:client`, sans 2FA ni
        // changement de mot de passe forcé — App\Models\Client ne porte aucune
        // des colonnes que ces 2 middlewares attendent (secret TOTP, code mail à
        // usage unique, drapeau « doit changer son mot de passe »), et le
        // legacy n'a jamais proposé ces fonctionnalités côté client.
        $middleware->group('axn-auth-client', [
            'auth:client',
        ]);

        $middleware->replace(TrustProxies::class, App\Http\Middleware\TrustProxies::class);

        $middleware->alias([
            'superadmin' => SuperAdmin::class,
            'check-user-must-change-password' => CheckUserMustChangePassword::class,
            'two-factor-mail' => TwoFactorMail::class,
            'two-factor-totp' => TwoFactorTotp::class,
            'requires-pending-two-factor-code' => RequiresPendingTwoFactorCode::class,
            'headers.referrer-policy' => AddReferrerPolicyHeader::class,
            'localized' => Localized::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $request->is('admin', 'admin/*')) {
                return null;
            }

            $view = 'errors.admin.'.$e->getStatusCode();

            if (view()->exists($view)) {
                return response()->view($view, ['exception' => $e], $e->getStatusCode());
            }
        });
    })->create();
