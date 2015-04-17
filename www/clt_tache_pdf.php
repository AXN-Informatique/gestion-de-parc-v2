<?php

include_once(dirname(__FILE__).'/inc/config.php');

if (isset($_GET['id_intervention']) || isset($_GET['id_demande_tache']))
{
	$pdf = true;
    ob_start();
    include(dirname(__FILE__).'/clt_tache_print_html.php');
    $content = ob_get_clean();
}
else
{
    ERROR("L'action demandée est impossible.");
}


// convert in PDF
require_once(dirname(__FILE__).'/html2pdf/html2pdf.class.php');
try
{
    $html2pdf = new HTML2PDF('P', 'A4', 'fr', false, 'iso-8859-1', array(10,7,10,7));
    //      $html2pdf->setModeDebug();
    $html2pdf->setDefaultFont('arial');
    $html2pdf->writeHTML($content, isset($_GET['vuehtml']));
    if ($_GET["id_intervention"] != "") {
        $titre_pdf = 'fiche-intervention-'.$num_tache_client.'-'.$num_intervention_demande.'.pdf';
    }
    else {
        $titre_pdf = 'fiche-intervention-'.$num_tache_client.'.pdf';
    }
    
    
    if (!isset($envoi_mail))
    {
        $html2pdf->Output($titre_pdf);
    }
}
catch(HTML2PDF_exception $e)
{
    echo $e;
    exit;
}