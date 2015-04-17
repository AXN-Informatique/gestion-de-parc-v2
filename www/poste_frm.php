<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Fiche Poste", "img_titre_poste.gif");
?>

<form action="poste_frm.php" method="post" name="frm" onsubmit="return false">
<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td valign="top">
<?
			WriteBoxDataBegin("Identification du poste", "center");
?>
						<table width="100%" border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="TDFormTitre">Nom poste</td>
								<td colspan="2"><input type="text" value="Caisse"></td>
							</tr><tr>
								<td class="TDFormTitre">Service</td>
								<td><input type="text" size="5" value="002"></td>
								<td><select><option>Boutique</option><option>-------------------------</option></select></td>
							</tr><tr>
								<td class="TDFormTitre">N° poste</td>
								<td><input type="text" size="5" value="004"></td>
								<td>
									<table border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td class="BTNValidOff" onMouseOver="this.className='BTNValidOver';frm.img_btn_1.src='img/ico_flecheD1.gif';" onMouseOut="this.className='BTNValidOff';frm.img_btn_1.src='img/ico_flecheD2.gif';" name="submit" id="submit" onclick="frm.submit()"><img src="img/ico_flecheD2.gif" align="absmiddle" name="img_btn_1">&nbsp;Enregistrer</td>
										</tr>
									</table>
								</td>
							</tr>			
						</table>
<?
			WriteBoxDataEnd();
?>
		</td>
		<td align="right" valign="top">
<?
			WriteBoxDataBegin("Accès rapide", "center");
?>
						<table width="100%" border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="TDFormTitre">Nom</td>
								<td><select><option>Caisse</option><option>-------------------------</option></select></td>
							</tr><tr>
								<td class="TDFormTitre">N° poste</td>
								<td><select><option>004</option><option>-------------------------</option></select></td>
							</tr>
						</table>
<?
			WriteBoxDataEnd();
?>
		</td>
	</tr>
</table>
</form>

<table border="0" width="95%" cellspacing="1" cellpadding="2" align="center" _style="border:solid 1px #ECE9D8;">
	<tr>
		<td width="50%" valign="top">
<?
			WriteBoxData2Begin("", "&nbsp;Matériel", "", "ico_modif.gif", "Modifier le matériel", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="0">
				<tr>
					<td class="TDFormTitre" nowrap>Procésseur</td>
					<td class="TDFormData" nowrap>Pentium IV - 2,8 Mhz</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Disque dur</td>
					<td class="TDFormData" nowrap>80 Go</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Mémoire</td>
					<td class="TDFormData" nowrap>256 SDRAM</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Nb slots présents</td>
					<td class="TDFormData" nowrap>4 dont 2 libres</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
		<td width="50%" valign="top" height="100%">
<?
			WriteBoxData2Begin("", "&nbsp;Système d'exploitation", "", "ico_modif.gif", "Modifier l'OS", "");
?>
			<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td class="TDFormTitre" nowrap>Système</td>
					<td class="TDFormData" nowrap>Windows XP Professionnel</td>
				</tr><tr>
					<td colspan="2">&nbsp;</td>
				</tr><tr>
					<td colspan="2" class="TDFormTitre" nowrap><b>Garantie</b></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Date d'achat</td>
					<td class="TDFormData" nowrap>24/01/2004</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Durée garantie</td>
					<td class="TDFormData" nowrap>1 an</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Date de fin de garantie</td>
					<td class="TDFormData" nowrap>24/01/2005</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td colspan="2">
<?
			WriteBoxData2Begin("TR_reso", "&nbsp;Protocoles réseau", "", "ico_new.gif", "Ajouter un protocole", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_reso">
				<tr class="TDDataListTitre">
					<td nowrap>Protocole</td>
					<td nowrap>Adresse IP</td>
					<td nowrap>Domaine</td>
					<td nowrap align="center">Modif.</td>
				</tr><tr class="TDDataList1">
					<td nowrap>TCP/IP Carte réseau</td>
					<td nowrap>136.136.9.207</td>
					<td nowrap>Caisse</td>
					<td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick"></td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>

		</td>
	</tr><tr>
		<td colspan="2">
<?
			WriteBoxData2Begin("TR_logiciel", "&nbsp;Logiciels", "", "ico_new.gif", "Ajouter un logiciel", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_logiciel">
				<tr class="TDDataListTitre">
					<td nowrap>Nom logiciel</td>
					<td nowrap>Éditeur</td>
					<td align="center" nowrap>Desc.</td>
					<td nowrap>Licence</td>
					<td nowrap>Nb postes</td>
					<td nowrap>N° Série</td>
					<td nowrap>Date d'achat</td>
					<td nowrap align="center">Modif.</td>
				</tr><tr class="TDDataList1">
					<td nowrap>Autoroute Express 98</td>
					<td nowrap>Microsoft</td>
					<td align="center" nowrap><img src="img/ico_info.gif" alt="Afficher la description du logiciel" class="imgClick"></td>
					<td nowrap>Open</td>
					<td nowrap>5</td>
					<td nowrap>FKK5...</td>
					<td nowrap>31/03/1999</td>
					<td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick"></td>
				</tr><tr class="TDDataList1">
					<td nowrap>Norton Antivirus 2003</td>
					<td nowrap>Symantec</td>
					<td align="center" nowrap><img src="img/ico_info.gif" alt="Afficher la description du logiciel" class="imgClick"></td>
					<td nowrap>Open</td>
					<td nowrap>5</td>
					<td nowrap>FKK5...</td>
					<td nowrap>31/03/1999</td>
					<td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick"></td>
				</tr><tr class="TDDataList1">
					<td nowrap>Pack Office 2000 PME</td>
					<td nowrap>Microsoft</td>
					<td align="center" nowrap><img src="img/ico_info.gif" alt="Afficher la description du logiciel" class="imgClick"></td>
					<td nowrap>Monoposte</td>
					<td nowrap>1</td>
					<td nowrap>FKK5...</td>
					<td nowrap>31/03/1999</td>
					<td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick"></td>
				</tr><tr class="TDDataList1">
					<td nowrap>Photoshop Album V1.0</td>
					<td nowrap>Adobe</td>
					<td align="center" nowrap><img src="img/ico_info.gif" alt="Afficher la description du logiciel" class="imgClick"></td>
					<td nowrap>Monoposte</td>
					<td nowrap>1</td>
					<td nowrap>FKK5...</td>
					<td nowrap>31/03/1999</td>
					<td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick"></td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td colspan="2">
			<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td style="background-color:#ECE9D8;font-weight:bold;">IMPRIMANTES</td>
					<td style="background-color:#ECE9D8;font-weight:bold;" align="right"><input type="button" value="Ajouter"></td>
				</tr>
			</table>
			<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr _bgcolor="#ECE9D8">
					<td style="font-weight:bold;">Code</td>
					<td style="font-weight:bold;">Modèle</td>
					<td style="font-weight:bold;">Marque</td>
					<td style="font-weight:bold;">Technologie</td>
					<td style="font-weight:bold;">Couleur</td>
					<td style="font-weight:bold;">Locale</td>
					<td style="font-weight:bold;">Partage</td>
					<td style="font-weight:bold;">N° série</td>
					<td style="font-weight:bold;" align="right">Modif.</td>
				</tr><tr>
					<td>006</td>
					<td>2381 M</td>
					<td>IBM</td>
					<td>Matricielle</td>
					<td><input type="checkbox"></td>
					<td><input type="checkbox" checked></td>
					<td>&nbsp;</td>
					<td>&nbsp;</td>
					<td align="right"><input type="button" value="&gt;&gt;"></td>
				</tr>
			</table>
		</td>
	</tr><tr>
		<td colspan="2">
			<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td style="background-color:#ECE9D8;font-weight:bold;">PÉRIPHÉRIQUES</td>
					<td style="background-color:#ECE9D8;font-weight:bold;" align="right"><input type="button" value="Ajouter"></td>
				</tr>
			</table>
			<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr _bgcolor="#ECE9D8">
					<td style="font-weight:bold;">Type</td>
					<td style="font-weight:bold;">Marque</td>
					<td style="font-weight:bold;">Caractéristiques</td>
					<td style="font-weight:bold;" align="right">Modif.</td>
				</tr><tr>
					<td>-</td>
					<td>-</td>
					<td>-</td>
					<td align="right"><input type="button" value="&gt;&gt;"></td>
				</tr>
			</table>
		</td>
	</tr>
</table>
<br>
<table border="0" width="90%" cellspacing="1" cellpadding="2" align="center" style="border:solid 1px #ECE9D8;">
	<tr>
		<td width="50%" style="border-right:solid 1px #ECE9D8;" valign="top">
			<div style="background-color:#ECE9D8;font-weight:bold;">TACHES A RÉALISER / RÉALISÉES</div>
			<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td style="font-weight:bold;">Date demande</td>
					<td style="font-weight:bold;">Description</td>
					<td style="font-weight:bold;">Date réalisation</td>
					<td style="font-weight:bold;">Intervenant</td>
					<td style="font-weight:bold;" align="right">Modif.</td>
				</tr><tr>
					<td>25/08/2004</td>
					<td>Nettoyage du disque dur</td>
					<td>30/08/2004</td>
					<td>Olivier</td>
					<td align="right"><input type="button" value="&gt;&gt;"></td>
				</tr><tr>
					<td>17/09/2004</td>
					<td>Mise à niveau Windows Update</td>
					<td>25/09/2004</td>
					<td>Bayram</td>
					<td align="right"><input type="button" value="&gt;&gt;"></td>
				</tr><tr>
					<td>30/09/2004</td>
					<td>Archivage messages Outlook</td>
					<td>-</td>
					<td>-</td>
					<td align="right"><input type="button" value="&gt;&gt;"></td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<? include "inc/bas.php"; ?>

