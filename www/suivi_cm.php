<?php
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM")
{
    WriteTitrePage("Exporter la liste des contrats de maintenance", "");
?>
<table border="0" width="100%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td valign="top">
		    <table border="0" width="100%" cellspacing="0" cellpadding="2" align="center">
				<tr>
					<td>
						<form name="export" id="export" action="suivi_cm_csv.php" method="get">
                            <? WriteBoxData2Begin("Recherche", "&nbsp;Recherche", "", "", "", ""); ?>
    						<table width="100%" border="0" cellspacing="01" cellpadding="01" id="Export">
    							<tr class="TDDataListTitre">
    								<td>Mois</td>
                						<td><input type="text" name="mois" value="<?php echo date('m/Y', mktime(12, 0, 0, date('m'),0, date('Y'))); ?>" size="6"></td>
                						<td><input type="Submit" value="Exporter" class="BTNValidOff"></td>
    							</tr>
    						</table>
                            <? WriteBoxData2End(); ?>
						</form>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<?
}

include "inc/bas.php";
?>