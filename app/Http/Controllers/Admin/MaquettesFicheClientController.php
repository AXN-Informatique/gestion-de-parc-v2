<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Clients\ClientsController;
use App\Models\Client;
use Illuminate\View\View;

/**
 * Maquettes de la fiche client (environnement local uniquement, cf. routes).
 *
 * Chaque variante est une vue Blade qui reçoit exactement les données de la
 * vraie fiche (ClientsController::edit) : mêmes compteurs, même historique.
 */
class MaquettesFicheClientController
{
    public const VARIANTES = [
        'onglets' => 'Dossier à onglets',
        'tableau-de-bord' => 'Tableau de bord client',
        'sommaire' => 'Sommaire ancré',
        'lecture' => 'Lecture puis édition par section',
        'hub' => 'Hub de domaines',
    ];

    public function index(): View
    {
        $client = $this->clientDeDemonstration();

        return view('admin.maquettes.fiche-client.index', [
            'title' => 'Maquettes de la fiche client',
            'titlePage' => 'Maquettes de la fiche client',
            'breadcrumbs' => false,
            'variantes' => self::VARIANTES,
            'client' => $client,
        ]);
    }

    public function show(string $variante, Client $client, ClientsController $fiche): View
    {
        abort_unless(isset(self::VARIANTES[$variante]), 404);

        return view("admin.maquettes.fiche-client.{$variante}", [
            ...$fiche->edit($client)->getData(),
            'variante' => $variante,
            'variantes' => self::VARIANTES,
        ]);
    }

    private function clientDeDemonstration(): Client
    {
        return Client::query()
            ->withCount('demandesInterventions')
            ->orderByDesc('demandes_interventions_count')
            ->firstOrFail();
    }
}
