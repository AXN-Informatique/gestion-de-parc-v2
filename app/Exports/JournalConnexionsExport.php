<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\NeutraliseLesFormules;
use App\Http\Listings\Clients\JournalConnexionsListing;
use Axn\AuthenticationLogs\Models\AuthenticationLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur du journal des connexions clients (legacy
 * `suivi_clients_csv.php`, qui produisait une table HTML servie en
 * `application/vnd.ms-excel`).
 *
 * Même parti pris que PostesExport : l'export réutilise le listing de l'écran de
 * liste, donc ses filtres et son tri — le fichier contient exactement les lignes
 * affichées, et aucune requête n'est construite à partir d'une entrée
 * utilisateur.
 *
 * NeutraliseLesFormules : la raison sociale et l'identifiant de connexion sortent
 * tels qu'ils ont été saisis, et des raisons sociales réelles commencent par
 * « == » (cf. le concern).
 */
class JournalConnexionsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping
{
    use NeutraliseLesFormules;

    public function __construct(private readonly JournalConnexionsListing $listing) {}

    /**
     * L'export parcourt la requête par tranches : le tri du listing (`login_at`)
     * n'étant pas unique, un tri secondaire sur la clé primaire est ajouté, sans
     * quoi deux connexions simultanées pourraient être dupliquées ou omises
     * entre deux tranches.
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        /** @var Builder<AuthenticationLog> $query */
        $query = $this->listing->applySearchAndSort($this->listing->buildQuery());

        return $query->orderBy('authentication_logs.id');
    }

    /**
     * @return array<int, mixed>
     */
    public function headings(): array
    {
        return [
            'Date et heure',
            'Client',
            'Identifiant utilisé',
            'Adresse IP',
            'Navigateur',
            'Plateforme',
            'Déconnexion',
        ];
    }

    /**
     * @param  AuthenticationLog  $row
     * @return array<array-key, mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row->login_at?->format('d/m/Y H:i:s'),
            $row->client_raison_sociale,
            $row->identifiant_utilise,
            $row->ip_address,
            $row->browser,
            $row->platform,
            $row->logout_at?->format('d/m/Y H:i:s'),
        ];
    }
}
