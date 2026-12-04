<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\ElementTelecomRequest;
use App\Models\Client;
use App\Models\ElementTelecom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Éléments télécom d'un client (legacy `clt_element_telecom.php`).
 *
 * Saisis dans un champ texte et affichés en tags dans l'onglet Parc de la fiche
 * client ; client imposé par la route. Ajout et suppression définitive seulement.
 */
class ElementsTelecomController
{
    public function store(Client $client, ElementTelecomRequest $request): RedirectResponse
    {
        Gate::authorize('create', ElementTelecom::class);

        $libelles = $request->validated('libelles');

        DB::transaction(function () use ($client, $libelles): void {
            foreach ($libelles as $libelle) {
                $client->elementsTelecom()->create(['libelle' => $libelle]);
            }
        });

        notify()->success(\count($libelles) > 1 ? \count($libelles).' éléments télécom ont été créés.' : 'L’élément télécom a été créé.');

        return $this->retourFiche($client);
    }

    public function destroy(Client $client, ElementTelecom $elementTelecom): RedirectResponse
    {
        Gate::authorize('update', $elementTelecom);

        $elementTelecom->delete();

        notify()->success('L’élément télécom a été supprimé.');

        return $this->retourFiche($client);
    }

    private function retourFiche(Client $client): RedirectResponse
    {
        return to_route('admin.clients.edit', $client)->withFragment('parc');
    }
}
