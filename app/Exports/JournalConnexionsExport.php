<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Http\Listings\Clients\JournalConnexionsListing;
use Axn\AuthenticationLogs\Models\AuthenticationLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur du journal des connexions clients (legacy `suivi_clients_csv.php`).
 *
 * Comme PostesExport, il réutilise le listing de l'écran (filtres et tri) : le fichier contient
 * les lignes affichées. NeutraliseLesFormules : des raisons sociales commencent par « == ».
 */
class JournalConnexionsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    use FormateLeTableur;
    use NeutraliseLesFormules;

    public function __construct(private readonly JournalConnexionsListing $listing) {}

    /**
     * Parcours par tranches : le tri `login_at` n'étant pas unique, un tri secondaire sur la clé
     * primaire évite doublons et omissions.
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        /** @var Builder<AuthenticationLog> $query */
        $query = $this->listing->applySearchAndSort($this->listing->buildQuery());

        return $query->orderBy('authentication_logs.id');
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A:A' => self::FORMAT_DATE_HEURE,
            'G:G' => self::FORMAT_DATE_HEURE,
        ];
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
            $this->dateExcel($row->login_at),
            $row->client_raison_sociale,
            $row->identifiant_utilise,
            $row->ip_address,
            $row->browser,
            $row->platform,
            $this->dateExcel($row->logout_at),
        ];
    }
}
