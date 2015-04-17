<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("L'équipe AXN", "img_titre_contact.gif");

function affiche_service($service, $td_avant = true) {
	if ($td_avant === true) {
?>
				<tr>
					<td class="TDDataBoxData" style="border:none;" colspan="2" width="700">&nbsp;</td>
				</tr>
<?php
	}
?>
				<tr>
					<td class="TDTitreBoxData2" colspan="2" style="padding-left:4px;">Service <?php echo $service; ?></td>
				</tr>
<?
}

function affiche_axn($nom, $fonction) {
?>
				<tr>
					<td class="TDDataBoxData" style="border:none;padding-left:10px;border-bottom:dashed 1px #ccc;" valign="top"><?php echo $nom; ?></td>
					<td class="TDDataBoxData" style="border:none;color:#585858;border-bottom:dashed 1px #e2e0e0;" valign="top"><?php echo $fonction; ?></td>
				</tr>
<?
}
?>
<br>
<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td valign="top" align="center">
<?
			//WriteBoxDataBegin("<img src=\"img/www.axn.fr2.gif\" align=\"absmiddle\" width=\"30\">&nbsp;AXN Informatique -390 Bd Roosevelt 41100 Vendôme - Tél. 02 54 67 00 10 - Fax 02 54 67 00 70&nbsp;", "center");
			WriteBoxDataBegin("Liste partielle de l'effectif AXN", "center");
?>
			<table width="100%" border="0" cellspacing="02" cellpadding="0" bgcolor="#FFF6E4">
<?php
affiche_service("administratif et commercial", false);
affiche_axn('Nicolas ARNOUX', 'Gérant - Formateur');
affiche_axn('Arthur ROUSSEL', 'Directeur commercial');
affiche_axn('Isabelle ARNOUX', 'Responsable administrative');
affiche_axn('Cathy RODOLPHE', 'Assistante administrative');
affiche_axn('Olivier LABBE', 'Responsable boutique Vendôme');

affiche_service("technique");
affiche_axn('Damien BARRE', 'Responsable technique sédentaire');
affiche_axn('Bayram AVCI', 'Responsable technique');
affiche_axn('Mathieu LAVICE', 'Technicien');

affiche_service("formation");
affiche_axn('Gwenaël BIRLOUEZ', 'Responsable formation');
affiche_axn('Sébastien FOURMY', 'Formateur');

affiche_service("développement et développement web");
affiche_axn('Virginie DESTOMBES', 'Responsable développement - Technicienne - Formatrice');
affiche_axn('Valérie LECLERC', 'Développeuse - Formatrice');
affiche_axn('Philippe MARTIN', 'Concepteur Web - Formateur');
affiche_axn('Luc FOURRIER', 'Concepteur Web - Formateur');
affiche_axn('Mathieu AUBERT', 'Développeur - Concepteur Web');
?>
			</table>
<?
			WriteBoxDataend();
?>
		</td>
	</tr>
</table>
<br>
<? include "inc/bas.php"; ?>

