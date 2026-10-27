<?php

declare(strict_types=1);

use App\Services\Settings\AppSettings;

/*
|--------------------------------------------------------------------------
| Réglages de l'application (multi-onglets)
|--------------------------------------------------------------------------
|
| Convention bloquante (CLAUDE.md) : les réglages sont répartis sur plusieurs
| onglets qui partagent le même service. Sauvegarder un onglet ne doit jamais
| effacer les champs des autres onglets — d'où le traitement champ par champ
| dans AppSettings::updateWithRequest() plutôt qu'un input() en masse.
|
*/

beforeEach(function (): void {
    actingAsUserWith([
        'access admin',
        'manage parameters',
        'manage app-settings coordonnees',
        'manage app-settings informations-societe',
        'manage app-settings administration-interface',
    ]);
});

it('enregistre les champs de l’onglet coordonnées', function (): void {
    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'adresse' => '12 rue des Tests',
        'code_postal' => '41000',
        'ville' => 'Blois',
    ])->assertRedirect(route('admin.parameters.app-settings.coordonnees.edit'));

    expect(settings('adresse'))->toBe('12 rue des Tests')
        ->and(settings('code_postal'))->toBe('41000')
        ->and(settings('ville'))->toBe('Blois');
});

it('n’efface pas les champs des autres onglets lors d’une sauvegarde', function (): void {
    $settings = app(AppSettings::class);

    // Un onglet « informations société » déjà renseigné…
    $settings->put([
        'raison_sociale' => 'AXN Informatique',
        'siret' => '12345678901234',
    ]);

    // …ne doit pas être affecté par la sauvegarde de l'onglet « coordonnées ».
    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'adresse' => '12 rue des Tests',
        'ville' => 'Blois',
    ])->assertRedirect();

    expect(settings('raison_sociale'))->toBe('AXN Informatique')
        ->and(settings('siret'))->toBe('12345678901234')
        ->and(settings('adresse'))->toBe('12 rue des Tests');
});

it('formate les numéros de téléphone en national et E164', function (): void {
    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'telephone' => '0254123456',
    ])->assertRedirect();

    expect(settings('telephone'))->toBe('02 54 12 34 56')
        ->and(settings('telephone_E164'))->toBe('+33254123456');
});

it('refuse un numéro de téléphone invalide', function (): void {
    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'telephone' => 'pas-un-numero',
    ])->assertSessionHasErrors('telephone');
});

it('refuse une adresse email invalide', function (): void {
    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'email' => 'pas-un-email',
    ])->assertSessionHasErrors('email');
});

it('exige la longitude quand la latitude est renseignée', function (): void {
    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'latitude' => '47.5861',
    ])->assertSessionHasErrors('longitude');
});

it('oublie un champ vidé plutôt que d’enregistrer une chaîne vide', function (): void {
    $settings = app(AppSettings::class);
    $settings->put(['ville' => 'Blois']);

    $this->post(route('admin.parameters.app-settings.coordonnees.update'), [
        'ville' => '',
    ])->assertRedirect();

    expect(settings('ville'))->toBeNull();
});
