<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Données communes", "img_titre_logiciel.gif")
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Logiciel", "", "ico_new.gif", "", "")
?>
		<form action="logiciel_frm.php" method="post" name="frm" onsubmit="return false">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du logiciel</td>
				<td colspan="2"><input type="text" value="<?=$nom_logiciel;?>"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Description</td>
				<td><textarea cols="40" rows="10" name="edscription"><?=$description;?></textarea></td>
			</tr>
		</table>
		<table border="0" cellspacing="0" cellpadding="0" align="center">
			<tr>
				<td class="BTNValidOff" onMouseOver="this.className='BTNValidOver';frm.img_btn_1.src='img/ico_flecheD1.gif';" onMouseOut="this.className='BTNValidOff';frm.img_btn_1.src='img/ico_flecheD2.gif';" onclick="frm.submit()"><img src="img/ico_flecheD2.gif" align="absmiddle" name="img_btn_1">&nbsp;Enregistrer</td>
				<td class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';frm.img_btn_2.src='img/ico_flecheD2.gif';" onMouseOut="this.className='BTNAnnulOff';frm.img_btn_2.src='img/ico_flecheD1.gif';" onclick="frm.reset()"><img src="img/ico_flecheD1.gif" align="absmiddle" name="img_btn_2">&nbsp;Annuler</td>
			</tr>
		</table>
		</form>
<?
WriteBoxData2End()
?>
		</td>
	</tr>
</table>

<? include "inc/bas.php"; ?>

