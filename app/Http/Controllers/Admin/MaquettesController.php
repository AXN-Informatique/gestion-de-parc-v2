<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Models\DemandeIntervention;
use Illuminate\View\View;

/**
 * Maquettes de refonte visuelle (environnement local uniquement, cf. routes).
 *
 * Chaque thème est un build SASS complet (resources/sass/admin/themes/{theme})
 * et quatre vues Blade (resources/views/admin/maquettes/{theme}/{ecran}.blade.php),
 * alimentées avec les vraies données de l'application.
 */
class MaquettesController
{
    public const THEMES = [
        'horizon' => 'Horizon',
    ];

    public const ECRANS = [
        'dashboard' => 'Tableau de bord',
        'clients' => 'Liste des clients',
        'client' => 'Fiche client',
        'demande' => 'Demande d’intervention',
    ];

    public function index(): View
    {
        return view('admin.maquettes.index', [
            'title' => 'Maquettes de refonte',
            'titlePage' => 'Maquettes de refonte',
            'breadcrumbs' => false,
            'themes' => self::THEMES,
            'ecrans' => self::ECRANS,
        ]);
    }

    public function show(string $theme, string $ecran, DashboardController $dashboard): View
    {
        abort_unless(isset(self::THEMES[$theme], self::ECRANS[$ecran]), 404);

        $client = Client::query()->withCount('demandesInterventions')->orderBy('id')->firstOrFail();

        return view("admin.maquettes.{$theme}.{$ecran}", [
            ...$dashboard->index()->getData(),
            'theme' => $theme,
            'ecran' => $ecran,
            'themes' => self::THEMES,
            'ecrans' => self::ECRANS,
            'clients' => Client::query()->orderBy('raison_sociale')->limit(12)->get(),
            'client' => $client,
            'demande' => DemandeIntervention::query()->with(['client', 'etat'])->latest()->firstOrFail(),
        ]);
    }
}
