<?php

declare(strict_types=1);

use App\Livewire\EnvoiFicheInterventionModal;
use App\Mail\FicheIntervention as FicheInterventionMail;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Envoi de la fiche d'intervention par e-mail — modale Livewire
|--------------------------------------------------------------------------
|
| L'ancien écran dédié (routes `envoi-mail`) est remplacé par une modale
| ouverte depuis la fiche de la demande ou du compte-rendu.
|
*/

beforeEach(function (): void {
    $this->utilisateur = actingAsUserWith(['access admin', 'manage clients']);
    $this->client = Client::factory()->create(['raison_sociale' => 'Client témoin']);
    $this->demande = DemandeIntervention::factory()->for($this->client)->create(['titre' => 'Titre témoin']);
});

it('ouvre la modale depuis la fiche de la demande et du compte-rendu, sans écran dédié', function (): void {
    $intervention = Intervention::factory()->for($this->demande)->create();

    $this->get(route('admin.clients.demandes-interventions.edit', [$this->client, $this->demande]))
        ->assertSuccessful()
        ->assertSeeLivewire(EnvoiFicheInterventionModal::class)
        ->assertSee("\$dispatch('ouvrir-envoi-fiche')", false);

    $this->get(route('admin.clients.demandes-interventions.interventions.edit', [$this->client, $this->demande, $intervention]))
        ->assertSuccessful()
        ->assertSeeLivewire(EnvoiFicheInterventionModal::class);

    expect(Route::has('admin.clients.demandes-interventions.envoi-mail'))->toBeFalse()
        ->and(Route::has('admin.clients.demandes-interventions.interventions.envoi-mail'))->toBeFalse();
});

it('pré-remplit l’objet et propose les utilisateurs actifs du client', function (): void {
    Utilisateur::factory()->for($this->client)->create(['nom' => 'Martin', 'prenom' => 'Léa', 'email' => 'lea.martin@example.com']);

    Livewire::test(EnvoiFicheInterventionModal::class, ['client' => $this->client, 'demande' => $this->demande, 'intervention' => null])
        ->assertSet('objet', 'CLIENT TÉMOIN - Fiche d’intervention n°'.$this->demande->numero_ticket_client.' (Titre témoin)')
        ->assertSee('MARTIN Léa — lea.martin@example.com');
});

it('envoie la fiche avec son PDF et trace l’envoi sur les comptes-rendus', function (): void {
    Mail::fake();
    $intervention = Intervention::factory()->for($this->demande)->create();

    Livewire::test(EnvoiFicheInterventionModal::class, ['client' => $this->client, 'demande' => $this->demande, 'intervention' => null])
        ->set('destinatairesUtilisateurs', ['Léa MARTIN <lea.martin@example.com>'])
        ->set('destinataires', 'paul@example.com; Jean Dupont <jean@example.com>')
        ->call('envoyer')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.clients.demandes-interventions.edit', [$this->client, $this->demande]));

    Mail::assertSent(FicheInterventionMail::class, fn (FicheInterventionMail $mail): bool => $mail->hasTo('lea.martin@example.com')
        && $mail->hasTo('paul@example.com')
        && $mail->hasTo('jean@example.com')
        && $mail->nomPdf === 'fiche-intervention-'.$this->demande->numero_ticket_client.'.pdf'
        && str_starts_with($mail->pdf, '%PDF'));

    expect($intervention->refresh()->date_envoi_mail)->not->toBeNull()
        ->and($intervention->destinataires_mail)->toContain('paul@example.com');
});

it('refuse un envoi sans destinataire ou avec une adresse invalide, modale ouverte', function (): void {
    Mail::fake();

    $composant = Livewire::test(EnvoiFicheInterventionModal::class, ['client' => $this->client, 'demande' => $this->demande, 'intervention' => null]);

    $composant->call('envoyer')->assertHasErrors('destinataires')->assertNoRedirect();

    $composant->set('destinataires', 'pas-une-adresse')
        ->call('envoyer')
        ->assertHasErrors('destinataires')
        ->assertSee('L’adresse e-mail « pas-une-adresse » n’est pas valide.');

    $composant->set('destinataires', 'paul@example.com')->set('objet', '')
        ->call('envoyer')
        ->assertHasErrors('objet');

    Mail::assertNothingSent();
});

it('n’est accessible qu’avec le droit de gérer les clients', function (): void {
    actingAsUserWith(['access admin']);

    Livewire::test(EnvoiFicheInterventionModal::class, ['client' => $this->client, 'demande' => $this->demande, 'intervention' => null])
        ->assertForbidden();
});
