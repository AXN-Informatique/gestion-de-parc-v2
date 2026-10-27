<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Réglages application — onglet « Gestion de parc »
|--------------------------------------------------------------------------
|
| Décision D3 (references/gestion-de-parc/ANALYSE-PARAMETRES.md § 6) : la table
| `parametres` du legacy gestion-de-parc n'est pas reprise. Elle ne contenait
| qu'une ligne (`message_mail_envoi_fiche_intervention`), lue par code et non par
| id (clt_tache_mail.php:184) ; son AUTO_INCREMENT à 2 prouve qu'aucun autre
| paramètre n'a jamais été créé. Le paramètre rejoint le service AppSettings.
|
| Convention bloquante du CLAUDE.md : sauvegarder un onglet ne doit jamais
| effacer les champs des autres onglets.
|
*/

it('refuse l’onglet à un utilisateur sans la permission dédiée', function (): void {
    actingAsUserWith(['access admin', 'manage parameters']);

    $this->get(route('admin.parameters.app-settings.gestion-parc.edit'))->assertForbidden();
});

it('enregistre le message du mail d’envoi de la fiche d’intervention', function (): void {
    actingAsUserWith(['access admin', 'manage parameters', 'manage app-settings gestion-parc']);

    $message = "Bonjour,\nVeuillez trouver ci-joint la fiche d’intervention.";

    $this->get(route('admin.parameters.app-settings.gestion-parc.edit'))->assertSuccessful();

    $this->post(route('admin.parameters.app-settings.gestion-parc.update'), [
        'message_mail_envoi_fiche_intervention' => $message,
    ])->assertRedirect(route('admin.parameters.app-settings.gestion-parc.edit'));

    // Les retours à la ligne du paramètre legacy sont préservés tels quels.
    expect(settings('message_mail_envoi_fiche_intervention'))->toBe($message);
});

it('n’efface pas les autres onglets en enregistrant celui-ci', function (): void {
    actingAsUserWith(['access admin', 'manage parameters', 'manage app-settings gestion-parc']);

    settings()->put(['raison_sociale' => 'AXN Informatique']);

    $this->post(route('admin.parameters.app-settings.gestion-parc.update'), [
        'message_mail_envoi_fiche_intervention' => 'Bonjour',
    ]);

    expect(settings('raison_sociale'))->toBe('AXN Informatique');
});
