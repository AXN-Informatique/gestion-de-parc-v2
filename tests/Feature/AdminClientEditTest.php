<?php

declare(strict_types=1);

use App\Livewire\AjoutClientModal;
use App\Livewire\AjoutDemandeInterventionModal;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Imprimante;
use App\Models\Poste;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Fiche client (admin) — vue d'ensemble
|--------------------------------------------------------------------------
|
| Sommaire vertical à 7 onglets, panneau central, colonne de contexte et tiroir
| d'édition. Les domaines sont listés par volume décroissant dans leur onglet.
|
*/

it('trie les domaines renseignés du plus au moins fourni', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Poste::factory()->for($client)->create();
    Imprimante::factory()->for($client)->count(3)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSeeInOrder(['fiche-pane-parc', 'Imprimantes', 'Postes']);
});

it('signale les demandes d’intervention sans état comme une alerte', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    // etat_id est laissé à null par la factory : « sans état » par défaut.
    DemandeIntervention::factory()->for($client)->count(3)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('3 sans état')
        ->assertSee('status-dot--warning', false)
        ->assertSee('card-domain__icon--alert', false);
});

it('affiche les chiffres clés réels du client dans la colonne de contexte', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->count(4)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('<div><dt>Demandes</dt><dd>4</dd></div>', false)
        ->assertSee('<div><dt>Sans état</dt><dd>4</dd></div>', false)
        ->assertSee('<div><dt>Contrats en cours</dt><dd>0</dd></div>', false)
        ->assertSee('<dt>Client depuis</dt>', false);
});

it('n’affiche aucun marqueur de démonstration sur la fiche client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Poste::factory()->for($client)->create();
    DemandeIntervention::factory()->for($client)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertDontSee('Démo')
        ->assertDontSee('badge-demo');
});

it('affiche les erreurs de validation sous le champ concerné', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->from(route('admin.clients.edit', $client))
        ->put(route('admin.clients.update', $client), [
            'raison_sociale' => '',
            'identifiant_connexion' => $client->identifiant_connexion,
        ])
        ->assertRedirect(route('admin.clients.edit', $client))
        ->assertSessionHasErrors('raison_sociale');

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('class="form-control is-invalid"', false)
        ->assertSee('invalid-feedback', false);
});

it('conserve le mot de passe actuel quand le champ est laissé vide', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Laisser vide pour conserver le mot de passe actuel.')
        ->assertSee('name="mot_de_passe"', false);
});

it('garde l’accès aux domaines sans donnée, marqués « Aucun »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Poste::factory()->for($client)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Aucun')
        ->assertSee(route('admin.clients.logiciels.list', $client), false)
        ->assertSee(route('admin.clients.sites.list', $client), false);
});

it('regroupe les domaines sous « support & contrats » avant « parc informatique »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Poste::factory()->for($client)->create();
    DemandeIntervention::factory()->for($client)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSeeInOrder(['Support & contrats', 'Demandes d’intervention', 'Parc informatique', 'Postes']);
});

it('propose la création d’une demande d’intervention depuis la fiche client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSeeLivewire(AjoutDemandeInterventionModal::class)
        ->assertSee("\$dispatch('ouvrir-ajout-demande')", false);
});

it('affiche le statut et les coordonnées du client dans la colonne de contexte', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create([
        'raison_sociale' => 'Sarl Dupont Informatique',
        'ville' => 'Tours',
        'telephone' => '0247000000',
    ]);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Client actif')
        ->assertSee('Tours')
        ->assertSee('0247000000')
        ->assertSee('<dt>Client depuis</dt><dd>'.$client->date_creation->format('d/m/Y').'</dd>', false);
});

it('liste les derniers événements du client dans l’historique récent', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Panne imprimante étage 2']);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Historique récent')
        ->assertSee('Panne imprimante étage 2');
});

it('ouvre l’ajout d’un client en modale depuis la liste et la fiche, sans écran dédié', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    foreach ([route('admin.clients.list'), route('admin.clients.edit', $client)] as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSeeLivewire(AjoutClientModal::class)
            ->assertSee("\$dispatch('ouvrir-ajout-client')", false);
    }

    expect(Route::has('admin.clients.create'))->toBeFalse()
        ->and(Route::has('admin.clients.store'))->toBeFalse();
});

it('crée un client depuis la modale, date de création du jour, et ouvre sa fiche', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $composant = Livewire::test(AjoutClientModal::class)
        ->set('champs.raison_sociale', 'Sarl Nouvelle Création')
        ->set('champs.identifiant_connexion', 'nouveau-client')
        ->set('champs.mot_de_passe', 'MotDePasse-Solide-123')
        ->set('champs.code_postal', '41000')
        ->call('enregistrer')
        ->assertHasNoErrors();

    $client = Client::where('raison_sociale', 'Sarl Nouvelle Création')->firstOrFail();

    $composant->assertRedirect(route('admin.clients.edit', $client));

    expect($client->date_creation->toDateString())->toBe(now()->toDateString())
        ->and($client->code_postal)->toBe('41000')
        ->and($client->est_complexe)->toBeFalse()
        ->and($client->identifiant_connexion_administrateur)->toBeNull();
});

it('exige le compte administrateur en mode « Administrateur + Utilisateur »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Livewire::test(AjoutClientModal::class)
        ->assertDontSee('Identifiant administrateur')
        ->set('champs.est_complexe', true)
        ->assertSee('Identifiant administrateur')
        ->set('champs.raison_sociale', 'Client complexe')
        ->set('champs.identifiant_connexion', 'client-complexe')
        ->set('champs.mot_de_passe', 'MotDePasse-Solide-123')
        ->call('enregistrer')
        ->assertHasErrors(['identifiant_connexion_administrateur', 'mot_de_passe_administrateur', 'email_administrateur']);

    expect(Client::where('raison_sociale', 'Client complexe')->exists())->toBeFalse();
});

it('refuse un identifiant de connexion déjà pris', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    Client::factory()->create(['identifiant_connexion' => 'deja-pris']);

    Livewire::test(AjoutClientModal::class)
        ->set('champs.raison_sociale', 'Doublon')
        ->set('champs.identifiant_connexion', 'deja-pris')
        ->set('champs.mot_de_passe', 'MotDePasse-Solide-123')
        ->call('enregistrer')
        ->assertHasErrors(['identifiant_connexion'])
        ->assertNoRedirect();
});

it('réserve la modale d’ajout aux gestionnaires de clients', function (): void {
    actingAsUserWith(['access admin']);

    Livewire::test(AjoutClientModal::class)->assertForbidden();
});

it('affiche les 7 onglets du sommaire avec leurs compteurs réels', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Poste::factory()->for($client)->count(2)->create();
    DemandeIntervention::factory()->for($client)->count(2)->create();

    $reponse = $this->get(route('admin.clients.edit', $client))->assertSuccessful();

    foreach (['vue-ensemble', 'support', 'parc', 'historique', 'coordonnees', 'acces-extranet', 'validation'] as $onglet) {
        $reponse->assertSee('id="fiche-tab-'.$onglet.'"', false)
            ->assertSee('id="fiche-pane-'.$onglet.'"', false);
    }

    // Support : demandes seulement (1 domaine renseigné) ; parc : postes seulement (1) ; historique : 2 demandes.
    $reponse->assertSee('aria-label="Support &amp; contrats, 1"', false)
        ->assertSee('aria-label="Parc informatique, 1"', false)
        ->assertSee('aria-label="Historique, 2"', false)
        ->assertSee('fv-count--alert', false);
});

it('poste le formulaire du tiroir vers la mise à jour avec méthode PUT et jeton CSRF', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('id="fiche-edition"', false)
        ->assertSee('action="'.route('admin.clients.update', $client).'"', false)
        ->assertSee('name="_method" value="PUT"', false)
        ->assertSee('name="_token"', false)
        ->assertDontSee('data-fiche-rouvrir="', false);
});

it('inclut le tiroir Livewire des domaines une seule fois', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    expect(substr_count($this->get(route('admin.clients.edit', $client))->getContent(), 'id="client-domain-drawer"'))->toBe(1);
});

it('rouvre le tiroir sur la section en erreur après un échec de validation', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->from(route('admin.clients.edit', $client))
        ->put(route('admin.clients.update', $client), [
            'raison_sociale' => '',
            'identifiant_connexion' => $client->identifiant_connexion,
        ])
        ->assertRedirect(route('admin.clients.edit', $client))
        ->assertSessionHasErrors('raison_sociale');

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('data-fiche-rouvrir="coordonnees"', false)
        ->assertSee('is-invalid', false);
});

it('rouvre le tiroir sur la section accès extranet quand seule celle-ci est en erreur', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->from(route('admin.clients.edit', $client))
        ->put(route('admin.clients.update', $client), [
            'raison_sociale' => $client->raison_sociale,
            'identifiant_connexion' => '',
        ])
        ->assertSessionHasErrors('identifiant_connexion');

    $this->get(route('admin.clients.edit', $client))
        ->assertSee('data-fiche-rouvrir="acces-extranet"', false);
});

it('redirige vers la fiche après une mise à jour valide', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->put(route('admin.clients.update', $client), [
        'raison_sociale' => 'Sarl Renommée',
        'identifiant_connexion' => $client->identifiant_connexion,
    ])->assertRedirect(route('admin.clients.edit', $client));

    expect($client->refresh()->raison_sociale)->toBe('Sarl Renommée');
});

it('n’affiche l’encart du compte administrateur client qu’en mode « Administrateur + Utilisateur »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $baliseEncart = function (Client $client): string {
        $html = $this->get(route('admin.clients.edit', $client))->assertSuccessful()->getContent();
        preg_match('/<div id="compte-administrateur-client"[^>]*>/', (string) $html, $correspondance);

        return $correspondance[0] ?? '';
    };

    expect($baliseEncart(Client::factory()->create()))
        ->toContain('data-visible-si="#est_complexe"')
        ->toContain('class="collapse"');

    expect($baliseEncart(Client::factory()->complexe()->create()))
        ->toContain('data-visible-si="#est_complexe"')
        ->toContain('class="collapse show"');
});
