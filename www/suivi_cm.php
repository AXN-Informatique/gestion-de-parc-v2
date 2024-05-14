<?php
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM")
{
    WriteTitrePage("Exporter la liste des contrats de maintenance", "");
?>
<table border="0" width="100%" cellspacing="30" cellpadding="30" align="center" style='font-family:"Arial"',>
	<tr>
		<td valign="top">
			Cet export est accessible depuis le menu Export de Savane :<b>Suivi solde CM</b>
		</td>
	</tr>
</table>

<?
}

include "inc/bas.php";
?>