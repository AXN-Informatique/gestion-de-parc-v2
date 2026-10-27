<?php

declare(strict_types=1);

it('redirige la page d’accueil vers l’administration', function (): void {
    $this->get('/')->assertRedirect(route('admin.dashboard'));
});
