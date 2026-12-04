<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\ContratMaintenance;
use App\Models\DemandeIntervention;
use App\Models\Imprimante;
use App\Models\Intervention;
use App\Models\ObjetCompteRendu;
use App\Models\Poste;
use App\Models\PosteProtocole;
use App\Models\Service;
use App\Models\Site;
use App\Models\Utilisateur;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;
use Illuminate\Support\Str;

/* Demandes d'intervention, comptes-rendus et objets de compte-rendu (Phase 7, legacy clt_tache.php, clt_objets_compte_rendu.php). */

Breadcrumbs::for('admin.clients.demandes-interventions.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Demandes d’intervention', route('admin.clients.demandes-interventions.list', $client));
});

Breadcrumbs::for('admin.clients.demandes-interventions.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.demandes-interventions.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.demandes-interventions.archives', $client));
});

Breadcrumbs::for('admin.clients.toutes-demandes-interventions.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.clients.list');
    $trail->push('Demandes d’intervention', route('admin.clients.toutes-demandes-interventions.list'));
});

Breadcrumbs::for('admin.clients.tous-contrats-maintenance.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.clients.list');
    $trail->push('Contrats de maintenance', route('admin.clients.tous-contrats-maintenance.list'));
});

Breadcrumbs::for('admin.clients.toutes-demandes-interventions.archives', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.clients.toutes-demandes-interventions.list');
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.toutes-demandes-interventions.archives'));
});

Breadcrumbs::for('admin.clients.demandes-interventions.edit', function (BreadcrumbTrail $trail, Client $client, DemandeIntervention $demande): void {
    $trail->parent('admin.clients.demandes-interventions.list', $client);
    $trail->push(
        $demande->titre !== null && $demande->titre !== ''
            ? (string) $demande->titre
            : 'Demande n° '.$demande->numero_ticket_client,
        route('admin.clients.demandes-interventions.edit', [$client, $demande]),
    );
});

Breadcrumbs::for('admin.clients.demandes-interventions.interventions.list', function (BreadcrumbTrail $trail, Client $client, DemandeIntervention $demande): void {
    $trail->parent('admin.clients.demandes-interventions.edit', $client, $demande);
    $trail->push('Comptes-rendus', route('admin.clients.demandes-interventions.interventions.list', [$client, $demande]));
});

Breadcrumbs::for('admin.clients.demandes-interventions.interventions.edit', function (BreadcrumbTrail $trail, Client $client, DemandeIntervention $demande, Intervention $intervention): void {
    $trail->parent('admin.clients.demandes-interventions.edit', $client, $demande);
    $trail->push('Compte-rendu n° '.$intervention->numero_sequence);
});

/* Envoi de la fiche par e-mail (Phase 10, legacy clt_tache_mail.php). Fiche imprimable et PDF : hors layout admin, sans fil d'Ariane. */

Breadcrumbs::for('admin.clients.objets-compte-rendu.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Objets de compte-rendu', route('admin.clients.objets-compte-rendu.list', $client));
});

Breadcrumbs::for('admin.clients.objets-compte-rendu.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.objets-compte-rendu.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.objets-compte-rendu.archives', $client));
});

Breadcrumbs::for('admin.clients.objets-compte-rendu.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.objets-compte-rendu.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.objets-compte-rendu.create', $client));
});

Breadcrumbs::for('admin.clients.objets-compte-rendu.edit', function (BreadcrumbTrail $trail, Client $client, ObjetCompteRendu $objetCompteRendu): void {
    $trail->parent('admin.clients.objets-compte-rendu.list', $client);
    $trail->push((string) $objetCompteRendu->libelle);
});

/* Clients & annuaire (legacy clt.php, clt_service.php, clt_utilisateur.php, clt_site_pop.php). */

Breadcrumbs::for('admin.clients.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Clients', route('admin.clients.list'));
});

Breadcrumbs::for('admin.clients.archives', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.clients.list');
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.archives'));
});

Breadcrumbs::for('admin.clients.edit', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.list');
    $trail->push((string) $client->raison_sociale, route('admin.clients.edit', $client));
});

/* Services internes */

Breadcrumbs::for('admin.clients.services.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Services', route('admin.clients.services.list', $client));
});

Breadcrumbs::for('admin.clients.services.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.services.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.services.archives', $client));
});

Breadcrumbs::for('admin.clients.services.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.services.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.services.create', $client));
});

Breadcrumbs::for('admin.clients.services.edit', function (BreadcrumbTrail $trail, Client $client, Service $service): void {
    $trail->parent('admin.clients.services.list', $client);
    $trail->push((string) $service->nom);
});

/* Sites (établissements) */

Breadcrumbs::for('admin.clients.sites.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Sites', route('admin.clients.sites.list', $client));
});

Breadcrumbs::for('admin.clients.sites.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.sites.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.sites.archives', $client));
});

Breadcrumbs::for('admin.clients.sites.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.sites.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.sites.create', $client));
});

Breadcrumbs::for('admin.clients.sites.edit', function (BreadcrumbTrail $trail, Client $client, Site $site): void {
    $trail->parent('admin.clients.sites.list', $client);
    $trail->push((string) $site->nom);
});

/* Annuaire des utilisateurs */

Breadcrumbs::for('admin.clients.utilisateurs.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Utilisateurs', route('admin.clients.utilisateurs.list', $client));
});

Breadcrumbs::for('admin.clients.utilisateurs.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.utilisateurs.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.utilisateurs.archives', $client));
});

Breadcrumbs::for('admin.clients.utilisateurs.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.utilisateurs.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.utilisateurs.create', $client));
});

Breadcrumbs::for('admin.clients.utilisateurs.edit', function (BreadcrumbTrail $trail, Client $client, Utilisateur $utilisateur): void {
    $trail->parent('admin.clients.utilisateurs.list', $client);
    $trail->push($utilisateur->nomComplet());
});

/* Licences logicielles du client */

Breadcrumbs::for('admin.clients.logiciels.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Logiciels', route('admin.clients.logiciels.list', $client));
});

Breadcrumbs::for('admin.clients.logiciels.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.logiciels.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.logiciels.archives', $client));
});

Breadcrumbs::for('admin.clients.logiciels.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.logiciels.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.logiciels.create', $client));
});

Breadcrumbs::for('admin.clients.logiciels.edit', function (BreadcrumbTrail $trail, Client $client, ClientLogiciel $logiciel): void {
    $trail->parent('admin.clients.logiciels.list', $client);
    $trail->push((string) $logiciel->logiciel?->nom);
});

/* Procédures documentaires du client */

Breadcrumbs::for('admin.clients.procedures.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Procédures', route('admin.clients.procedures.list', $client));
});

Breadcrumbs::for('admin.clients.procedures.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.procedures.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.procedures.create', $client));
});

/* Postes informatiques */

Breadcrumbs::for('admin.clients.postes.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Postes', route('admin.clients.postes.list', $client));
});

Breadcrumbs::for('admin.clients.postes.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.postes.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.postes.archives', $client));
});

Breadcrumbs::for('admin.clients.postes.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.postes.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.postes.create', $client));
});

Breadcrumbs::for('admin.clients.postes.edit', function (BreadcrumbTrail $trail, Client $client, Poste $poste): void {
    $trail->parent('admin.clients.postes.list', $client);
    $trail->push((string) $poste->nom, route('admin.clients.postes.edit', [$client, $poste]));
});

/* Configurations réseau d'un poste */

Breadcrumbs::for('admin.clients.postes.protocoles.create', function (BreadcrumbTrail $trail, Client $client, Poste $poste): void {
    $trail->parent('admin.clients.postes.edit', $client, $poste);
    $trail->push('Ajouter un protocole', route('admin.clients.postes.protocoles.create', [$client, $poste]));
});

Breadcrumbs::for('admin.clients.postes.protocoles.edit', function (BreadcrumbTrail $trail, Client $client, Poste $poste, PosteProtocole $protocole): void {
    $trail->parent('admin.clients.postes.edit', $client, $poste);
    $trail->push((string) $protocole->protocole?->libelle);
});

/* Contrats de maintenance */

Breadcrumbs::for('admin.clients.contrats-maintenance.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Contrats de maintenance', route('admin.clients.contrats-maintenance.list', $client));
});

Breadcrumbs::for('admin.clients.contrats-maintenance.edit', function (BreadcrumbTrail $trail, Client $client, ContratMaintenance $contratMaintenance): void {
    $trail->parent('admin.clients.contrats-maintenance.list', $client);
    $trail->push(
        (string) $contratMaintenance->numero_contrat,
        route('admin.clients.contrats-maintenance.edit', [$client, $contratMaintenance]),
    );
});

/* Imprimantes installées chez le client */

Breadcrumbs::for('admin.clients.imprimantes.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Imprimantes', route('admin.clients.imprimantes.list', $client));
});

Breadcrumbs::for('admin.clients.imprimantes.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.imprimantes.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.imprimantes.archives', $client));
});

Breadcrumbs::for('admin.clients.imprimantes.create', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.imprimantes.list', $client);
    $trail->push(trans('action.add'), route('admin.clients.imprimantes.create', $client));
});

Breadcrumbs::for('admin.clients.imprimantes.edit', function (BreadcrumbTrail $trail, Client $client, Imprimante $imprimante): void {
    $trail->parent('admin.clients.imprimantes.list', $client);
    $trail->push((string) $imprimante->nom);
});

/* Éléments réseau */

Breadcrumbs::for('admin.clients.elements-reseau.list', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.edit', $client);
    $trail->push('Éléments réseau', route('admin.clients.elements-reseau.list', $client));
});

Breadcrumbs::for('admin.clients.elements-reseau.archives', function (BreadcrumbTrail $trail, Client $client): void {
    $trail->parent('admin.clients.elements-reseau.list', $client);
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.clients.elements-reseau.archives', $client));
});

/* Écrans transverses (Phase 10, legacy suivi_clients_csv.php et export_heures_client.php). */

Breadcrumbs::for('admin.clients.journal-connexions.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.clients.list');
    $trail->push('Journal des connexions', route('admin.clients.journal-connexions.list'));
});

Breadcrumbs::for('admin.clients.recherche-postes', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.clients.list');
    $trail->push('Recherche de postes', route('admin.clients.recherche-postes'));
});
