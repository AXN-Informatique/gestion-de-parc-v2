<?php

declare(strict_types=1);

namespace App\Exports\Concerns;

use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Mise en forme commune des exports tableur.
 *
 * À associer à `WithStyles` (ligne d'en-tête) et, selon l'export, à `WithColumnFormatting`.
 *
 * Les dates sont de vraies dates Excel (numéro de série), triables et filtrables ; le format
 * JJ/MM/AAAA est porté par la colonne. Seule la ligne d'en-tête est stylée : un style par
 * cellule explose le temps et la mémoire au-delà de 60 000 lignes.
 */
trait FormateLeTableur
{
    /** Format d'affichage d'une date (colonne pleine, sans heure). */
    private const string FORMAT_DATE = 'dd/mm/yyyy';

    /** Format d'affichage d'une date avec heure. */
    private const string FORMAT_DATE_HEURE = 'dd/mm/yyyy hh:mm:ss';

    /** Format d'un mois (le premier jour du mois est stocké). */
    private const string FORMAT_MOIS = 'mm/yyyy';

    /** Entier avec séparateur de milliers. */
    private const string FORMAT_ENTIER = '#,##0';

    /** Nombre à deux décimales avec séparateur de milliers. */
    private const string FORMAT_DECIMAL = '#,##0.00';

    /** Montant en euros. */
    private const string FORMAT_EURO = '#,##0.00 "€"';

    /**
     * En-tête en gras sur fond gris, première ligne figée, filtre automatique.
     *
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $derniereColonne = $sheet->getHighestColumn();

        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:'.$derniereColonne.'1');

        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E5E7EB'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }

    /**
     * Numéro de série Excel d'une date (ou date et heure), `null` si absente.
     */
    private function dateExcel(?DateTimeInterface $date): ?float
    {
        return $date === null ? null : Date::dateTimeToExcel($date);
    }
}
