<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\ParametreSimple;
use App\Policies\ParametreSimplePolicy;
use App\Services\Settings\AppSettings;
use Axn\AppInformations\AppInformations;
use Axn\Changelog\Changelog;
use Axn\ToolKit\Enums\AppEnv;
use Axn\UsersAccess\Facades\ProfileTabs;
use Axn\UsersAccess\Profile\ProfileTab;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AppSettings::class, fn (): AppSettings => AppSettings::make(
            $this->app->make('path.storage').'/app/app-settings.json'
        ));
    }

    public function boot(): void
    {
        $this->app->make(UrlGenerator::class)->forceHttps();

        $this->bootDatabaseEncryptionKey();

        $this->bootMailAlwaysToAddress();

        $this->bootAuth();

        $this->bootStrictModels();

        $this->registerProfileTabs();

        // Une seule policy pour les quatorze paramètres simples : la Gate la
        // résout pour toute sous-classe de ParametreSimple.
        Gate::policy(ParametreSimple::class, ParametreSimplePolicy::class);
    }

    protected function bootDatabaseEncryptionKey(): void
    {
        $databaseEncryptionKey = $this->app['config']['settings']['database_encryption_key'];

        if ($databaseEncryptionKey === null || $databaseEncryptionKey === '') {
            return;
        }

        $databaseEncryptionKey = base64_decode(Str::after($databaseEncryptionKey, 'base64:'));

        Model::encryptUsing(new Encrypter($databaseEncryptionKey, $this->app['config']['app']['cipher']));
    }

    /**
     * Hors production, un chargement paresseux de relation (N+1) lève une exception.
     *
     * Pas de `Model::shouldBeStrict()` complet : `preventAccessingMissingAttributes`
     * casse les requêtes des packages AXN qui ne sélectionnent pas toutes les colonnes
     * de `users` (admin_theme, gravatar…), et `preventSilentlyDiscardingAttributes`
     * les formulaires qui passent volontairement des champs de saisie non persistés
     * (ex. heures/minutes des contrats de maintenance).
     */
    private function bootStrictModels(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
    }

    private function bootMailAlwaysToAddress(): void
    {
        if (AppEnv::isProd($this->app->environment())) {
            return;
        }

        $mailAlwaysToAddress = $this->app['config']['settings']['mail_always_to_address'];

        if ($mailAlwaysToAddress === null || $mailAlwaysToAddress === '') {
            return;
        }

        Mail::alwaysTo($mailAlwaysToAddress);
    }

    public function bootAuth(): void
    {
        Changelog::authorizePatternReplacementsUsing(fn (): bool => is_super_admin());
        AppInformations::authorizeAdvancedInformationsUsing(fn (): bool => is_super_admin());
    }

    private function registerProfileTabs(): void
    {
        ProfileTabs::register('notifications', new ProfileTab(
            key: 'notifications',
            label: fn (): string => trans('user-notifications::user-notifications.preferences.tab_label'),
            route: 'admin.profile.notifications.edit',
            icon: 'fa-light fa-bell',
            order: 40,
        ));

        ProfileTabs::register('appearance', new ProfileTab(
            key: 'appearance',
            label: fn (): string => trans('appearance.tab_label'),
            route: 'admin.profile.appearance.edit',
            icon: 'fa-light fa-palette',
            order: 50,
        ));
    }
}
