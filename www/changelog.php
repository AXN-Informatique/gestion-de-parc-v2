<?php
$CST_PageTitle = "Changelog - Extranet de Gestion de Parc";
include "inc/haut.php";

include('parsedown/Parsedown.php');

$html = file_get_contents('../CHANGELOG.md');

$Parsedown = new Parsedown();

echo "<div style='padding-left: 15px; font-family:Arial, Helvetica;'>";
echo $Parsedown->text($html);
echo "</div>";


include "inc/bas.php";