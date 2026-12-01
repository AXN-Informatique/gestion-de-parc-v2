<?php

declare(strict_types=1);

namespace App\Services\Interventions;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentPdf;

/**
 * Rendu PDF de la fiche d'intervention, commun à l'administration, à l'espace
 * client et à l'envoi par e-mail.
 *
 * La numérotation « page / total » est posée sur le canevas après le rendu :
 * dompdf ne résout pas `counter(pages)` dans une boîte en position fixe (le
 * pied affichait « 1/0 »).
 */
class PdfFicheIntervention
{
    /**
     * Gris du pied de page (#5d6b73), en composantes 0-1 pour le canevas dompdf.
     *
     * @var array<int, float>
     */
    private const array COULEUR_PAGINATION = [0.365, 0.42, 0.451];

    /**
     * @param  array<string, mixed>  $donnees  données de DonneesFicheIntervention::pour()
     */
    public function generer(array $donnees): DocumentPdf
    {
        $pdf = Pdf::loadView('admin.clients.demandes-interventions.fiche', $donnees)->setPaper('a4');
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canevas = $dompdf->getCanvas();
        $police = $dompdf->getFontMetrics()->getFont('Figtree');

        // Aligné à droite du pied : marge de 14 mm, ligne de base du pied.
        $canevas->page_text(
            $canevas->get_width() - 39.7 - 24,
            $canevas->get_height() - 29,
            '{PAGE_NUM} / {PAGE_COUNT}',
            $police,
            7.5,
            self::COULEUR_PAGINATION,
        );

        return $pdf;
    }
}
