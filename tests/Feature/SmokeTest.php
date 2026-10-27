<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Smoke tests
|--------------------------------------------------------------------------
|
| Vérifie que les points d'entrée publics répondent. Ces tests sont la
| première ligne de défense : ils détectent les vues cassées, les services
| non enregistrés et les erreurs de configuration.
|
*/

it('redirige la racine vers l’administration', function (): void {
    $this->get('/')->assertRedirect(route('admin.dashboard'));
});

it('répond sur le healthcheck', function (): void {
    $this->get('/up')->assertSuccessful();
});

it('retourne une 404 sur une URL inconnue', function (): void {
    $this->get('/une-url-qui-n-existe-pas')->assertNotFound();
});
