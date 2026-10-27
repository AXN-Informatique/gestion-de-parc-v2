<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Client;
use App\Models\Imprimante;
use App\Models\Poste;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Tiroir de prévisualisation d'un sous-domaine client (postes, imprimantes…)
 * depuis la fiche client, sans quitter la page.
 *
 * Un seul composant pour tous les domaines : ajouter un domaine se fait en
 * ajoutant une entrée à `domaines()`, pas en créant un nouveau composant.
 *
 * Volontairement limité à un aperçu (8 lignes, une recherche simple) : la
 * recherche avancée, le tri par colonne, l'export et la pagination restent
 * sur la page complète existante (lien « Ouvrir la liste complète »), qui
 * n'est pas dupliquée ici.
 */
class ClientDomainDrawer extends Component
{
    public Client $client;

    public ?string $domaine = null;

    public string $recherche = '';

    public function mount(Client $client): void
    {
        $this->client = $client;
    }

    #[On('ouvrir-domaine-client')]
    public function ouvrir(string $domaine): void
    {
        $this->domaine = $domaine;
        $this->recherche = '';
    }

    public function fermer(): void
    {
        $this->domaine = null;
    }

    public function render(): View
    {
        $definition = $this->domaine !== null ? ($this->domaines()[$this->domaine] ?? null) : null;

        return view('livewire.client-domain-drawer', [
            'definition' => $definition,
            'lignes' => $definition ? $definition['lignes']($this->recherche) : collect(),
            'total' => $definition ? $definition['total']() : 0,
        ]);
    }

    /**
     * Registre des domaines pris en charge par le tiroir.
     *
     * @return array<string, array{label: string, icone: string, route: string, colonnes: array<string, string>, total: Closure():int, lignes: Closure(string):Collection<int, array<string, string>>}>
     */
    private function domaines(): array
    {
        return [
            'postes' => [
                'label' => 'Postes',
                'icone' => 'desktop',
                'route' => route('admin.clients.postes.list', $this->client),
                // Les postes archivés sont hors aperçu, comme sur la liste
                // complète : ils ont leur propre écran d'archives.
                'colonnes' => ['nom' => 'Nom', 'modele' => 'Modèle'],
                'total' => fn (): int => $this->client->postes()->count(),
                'lignes' => fn (string $recherche): Collection => $this->client->postes()
                    ->with('modelePoste')
                    ->when($recherche !== '', fn (Builder $query) => $query->where('nom', 'like', "%{$recherche}%"))
                    ->orderBy('nom')
                    ->limit(8)
                    ->get()
                    ->map(fn (Poste $poste): array => [
                        'nom' => $poste->nom,
                        'modele' => $poste->modelePoste?->libelleComplet() ?? '—',
                    ]),
            ],
            'imprimantes' => [
                'label' => 'Imprimantes',
                'icone' => 'print',
                'route' => route('admin.clients.imprimantes.list', $this->client),
                // Même règle que les postes : pas d'archives dans l'aperçu.
                'colonnes' => ['nom' => 'Nom', 'modele' => 'Modèle'],
                'total' => fn (): int => $this->client->imprimantes()->count(),
                'lignes' => fn (string $recherche): Collection => $this->client->imprimantes()
                    ->with('modeleImprimante')
                    ->when($recherche !== '', fn (Builder $query) => $query->where('nom', 'like', "%{$recherche}%"))
                    ->orderBy('nom')
                    ->limit(8)
                    ->get()
                    ->map(fn (Imprimante $imprimante): array => [
                        'nom' => $imprimante->nom,
                        'modele' => $imprimante->modeleImprimante?->libelleComplet() ?? '—',
                    ]),
            ],
        ];
    }
}
