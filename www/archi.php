<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Détail du contrats de maintenance", "");?>

<table border="0" width="95%" cellspacing="0" cellpadding="2" align="center">
<tr>
	<td rowspan="2" height="100%">

<?			WriteBoxData2Begin("", "&nbsp;Identification du contrat", "", "", "", "");?>

			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td class="TDFormTitre" nowrap align="right">N° CM</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr>
					<tr>
					<td class="TDFormTitre" nowrap align="right">Intitulé CM</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Date début</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Durée</td>
					<td class="TDFormData"><input type="text" name="num_serie" size="1"> mois</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Date fin</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Type de CM</td>
					<td><select name="quick_nom_poste">
							<option value="">Global</option>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">État</td>
					<td><select name="quick_nom_poste">
							<option value="">En cours (signé)</option>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Commentaire contrat</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Commentaire AXN</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Email envoi contrat</td>
					<td><input type="text" name="num_serie" size="20"></td>
				</tr>
			</table>

<?			WriteBoxData2End();?>

	</td><td height="100%">

<?			WriteBoxData2Begin("", "&nbsp;Élements de facturation", "", "", "", "");?>

			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td class="TDFormTitre" nowrap align="right">Qté vendue</td>
					<td><input type="text" name="num_serie" size="5">
						<select name="quick_nom_poste">
							<option value="">Heure</option>
						</select>
					</td>
				</tr>
					<tr>
					<td class="TDFormTitre" nowrap align="right">Prix unitaire</td>
					<td class="TDFormData nowrap"><input type="text" name="num_serie" size="10"> € HT</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Périodicité</td>
					<td><select name="quick_nom_poste">
							<option value="">Annuel</option>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Mode de paiment</td>
					<td><select name="quick_nom_poste">
							<option value="">Echéancier</option>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Excédent autorisé</td>
					<td class="TDFormData" nowrap><input type="text" name="num_serie" size="5"> Même unité que Qté vendue</td>
				</tr>
			</table>

<?			WriteBoxData2End();?>

	</td>
</tr><tr>
	<td height="100%">
	
<?			WriteBoxData2Begin("", "&nbsp;Frais de déplacements", "", "", "", "");?>

			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td class="TDFormTitre" align="center">Site</td>
					<td class="TDFormTitre" align="left" width="100%">&nbsp;&nbsp;Heure</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">&nbsp;Site AAAA&nbsp;</td>
					<td><input type="text" name="num_serie" size="5"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">&nbsp;Site BBBB&nbsp;</td>
					<td><input type="text" name="num_serie" size="5"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">&nbsp;Site CCCC&nbsp;</td>
					<td><input type="text" name="num_serie" size="5"></td>
				</tr>
			</table>

<?			WriteBoxData2End();?>

	</td>
</tr><tr>
	<td colspan="2">

<?			WriteBoxData3Begin();?>

					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Solde initial</td>
							<td><input type="text" name="num_serie" size="20"></td>
						</tr><tr>
							<td class="TDFormTitre" nowrap align="right">Télémaintenance</td>
							<td><input type="checkbox" name="NetViewer" value="1" checked></td>
						</tr><tr>
							<td class="TDFormTitre" align="right">Mode d'envoi du suivi</td>
							<td>
								<select name="quick_nom_poste">
									<option value="">Lien mail</option>
								</select>
							</td>
						</tr>
					</table>

<?			WriteBoxData3End();?>

	</td>
</tr>
</table>

<table border="0" width="95%" cellspacing="1" cellpadding="2" align="center" _style="border:solid 1px #ECE9D8;">
	<tr>
		<td colspan="5">
<?
			WriteBoxData2Begin("", "&nbsp;Détail du mois d'avril", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="1" cellpadding="02" id="TR_users">
				<tr class="TDDataListTitre">
					<td align="center">N° Demande</td>
					<td align="center">N° Affaire</td>
					<td align="center" width="15%">Demandeur</td>
					<td align="center">Demande</td>
					<td align="center" width="30%">Description</td>
					<td align="center">Durée</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap align="center">156</td>
					<td nowrap align="center"></td>
					<td nowrap align="center">CHN</td>
					<td nowrap>02/04/2007</td>
					<td>Description de la demande</td>
					<td align="center">1,50 h</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap align="center">132</td>
					<td nowrap align="center"></td>
					<td nowrap align="center">CHN</td>
					<td nowrap>07/04/2007</td>
					<td>Description de la demande</td>
					<td align="center">1,00 h</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap align="center">112</td>
					<td nowrap align="center"></td>
					<td nowrap align="center">BDD</td>
					<td nowrap>09/04/2007</td>
					<td>Description de la demande</td>
					<td align="center">0,50 h</td>
				</tr><tr>
					<td nowrap align="center"></td>
					<td nowrap></td>
					<td></td>
					<td align="center"></td>
					<td align="right" class="TDDataListTitre">3 demandes pour un total de </td>
					<td align="center" class="TDDataListTitre" nowrap>3,00 h</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td colspan="5">
<?
			WriteBoxData2Begin("", "&nbsp;Contrats de maintenance", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="1" cellpadding="02" id="TR_users">
				<tr class="TDDataListTitre">
					<td>CM</td>
					<td>Type</td>
					<td>Mode fact.</td>
					<td>Périodicité</td>
					<td>Début</td>
					<td>Fin</td>
					<td>Qté mensuel</td>
					<td>État</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>N° 124</td>
					<td>Global</td>
					<td>Facturation</td>
					<td>Trimestrielle</td>
					<td>01/09/2006</td>
					<td>01/09/2007</td>
					<td>16,00 h</td>
					<td>En cours</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>N° 102</td>
					<td>Global</td>
					<td>Échéancier</td>
					<td>Mensuelle</td>
					<td>01/09/2005</td>
					<td>01/09/2006</td>
					<td>10,00 h</td>
					<td>Terminé</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>N° 89</td>
					<td>Matériel</td>
					<td>Échéancier</td>
					<td>Mensuelle</td>
					<td>01/09/2004</td>
					<td>01/09/2005</td>
					<td>4,00 h</td>
					<td>Terminé</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td colspan="5">
<?
			WriteBoxData2Begin("", "&nbsp;Contrats de maintenance", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="1" cellpadding="02" id="TR_users">
				<tr class="TDDataListTitre">
					<td>Client</td>
					<td>CM</td>
					<td>Type</td>
					<td>Mode fact.</td>
					<td>Périodicité</td>
					<td>Début</td>
					<td>Fin</td>
					<td>Qté mensuel</td>
					<td>État</td>
					<td>Prix</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>Icopal</td>
					<td>N° 124</td>
					<td>Global</td>
					<td>Facturation</td>
					<td>Trimestrielle</td>
					<td>01/09/2006</td>
					<td>01/09/2007</td>
					<td>16,00 h</td>
					<td>En cours</td>
					<td>160€</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>Minier</td>
					<td>N° 102</td>
					<td>Global</td>
					<td>Échéancier</td>
					<td>Mensuelle</td>
					<td>01/09/2006</td>
					<td>01/09/2007</td>
					<td>10,00 h</td>
					<td>En cours</td>
					<td>100€</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>Atelier 41</td>
					<td>N° 89</td>
					<td>Matériel</td>
					<td>Échéancier</td>
					<td>Mensuelle</td>
					<td>01/09/2006</td>
					<td>01/09/2007</td>
					<td>4,00 h</td>
					<td>En cours</td>
					<td>40€</td>
				</tr><tr>
					<td colspan="2" class="TDDataListTitre">Total de 3 CM</td>
					<td></td>
					<td></td>
					<td></td>
					<td></td>
					<td></td>
					<td class="TDDataListTitre">20,00 h</td>
					<td align="right" class="TDDataListTitre">TOTAL :</td>
					<td align="center" class="TDDataListTitre">200€</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td>
<?			WriteBoxData2Begin("", "&nbsp;Demande", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Temps : </td>
							<td><input type="text" name="num_serie" size="1" value="6:30"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervention N°1", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Temps : </td>
							<td><input type="text" name="num_serie" size="1" value="4:00"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervention N°2", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Temps : </td>
							<td><input type="text" name="num_serie" size="1" value="2:30"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervenant A", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Sur site : </td>
							<td><input type="text" name="num_serie" size="1" value="2:30"></td>
						</tr><tr>
							<td class="TDFormTitre" nowrap align="right">Au bureau : </td>
							<td><input type="text" name="num_serie" size="1" value="0:00"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervenant B", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Sur site : </td>
							<td><input type="text" name="num_serie" size="1" value="1:30"></td>
						</tr><tr>
							<td class="TDFormTitre" nowrap align="right">Au bureau : </td>
							<td><input type="text" name="num_serie" size="1" value="0:00"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td>
	</tr><tr>
		<td>
<?			WriteBoxData2Begin("", "&nbsp;Demande", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Temps : </td>
							<td><input type="text" name="num_serie" size="1" value="2:30"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervention N°1", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Temps : </td>
							<td><input type="text" name="num_serie" size="1" value="2:30"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervention N°2", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Temps : </td>
							<td><input type="text" name="num_serie" size="1" value="2:30"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervenant A", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Sur site : </td>
							<td><input type="text" name="num_serie" size="1" value="1:00"></td>
						</tr><tr>
							<td class="TDFormTitre" nowrap align="right">Au bureau : </td>
							<td><input type="text" name="num_serie" size="1" value="0:00"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td><td>
<?			WriteBoxData2Begin("", "&nbsp;Intervenant C", "", "", "", ""); ?>
					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Sur site : </td>
							<td><input type="text" name="num_serie" size="1" value="1:00"></td>
						</tr><tr>
							<td class="TDFormTitre" nowrap align="right">Au bureau : </td>
							<td><input type="text" name="num_serie" size="1" value="0:30"></td>
						</tr>
					</table>
<?			WriteBoxData2End();?>
		</td>
	</tr><tr>
		<td colspan="5">
<?
			WriteBoxData2Begin("", "&nbsp;Détail par mois", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="1" cellpadding="02" id="TR_users">
				<tr class="TDDataListTitre">
					<td align="center">Mois</td>
					<td align="center">Solde</td>
					<td align="center">Consommés</td>
					<td align="center">Restant</td>
					<td align="center">Excédent</td>
					<td align="center">Excédent facturé</td>
					<td align="center">A reporter</td>
					<td align="center">Interv.</td>
					<td align="center">Excéd.</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>Mars</td>
					<td align="right">6,00 h</td>
					<td align="right">9,00 h</td>
					<td align="right">-3,00 h</td>
					<td align="right">3,00 h</td>
					<td align="right"><input type="text" name="num_serie" size="1" style="text-align:center;" value="3"> h <input type="text" name="num_serie" size="1" style="text-align:center;" value="00"></td>
					<td align="right">0,00 h</td>
					<td align="center"><input type="checkbox" name="NetViewer" value="1" checked></td>
					<td align="center"><input type="checkbox" name="NetViewer" value="1" checked></td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>Avril</td>
					<td align="right">4,00 h</td>
					<td align="right">3,00 h</td>
					<td align="right">1,00 h</td>
					<td align="right">0,00 h</td>
					<td align="right"><input type="text" name="num_serie" size="1" style="text-align:center;" value="0"> h <input type="text" name="num_serie" size="1" style="text-align:center;" value="00"></td>
					<td align="right">1,00 h</td>
					<td align="center"><input type="checkbox" name="NetViewer" value="1" checked></td>
					<td align="center"><input type="checkbox" name="NetViewer" value="1" checked></td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td>Mai</td>
					<td align="right">5,00 h</td>
					<td align="right">4,00 h</td>
					<td align="right">1,00 h</td>
					<td align="right">0,00 h</td>
					<td align="right"><input type="text" name="num_serie" size="1" style="text-align:center;" value="0"> h <input type="text" name="num_serie" size="1" style="text-align:center;" value="00"></td>
					<td align="right">1,00 h</td>
					<td align="center"><input type="checkbox" name="NetViewer" value="1"></td>
					<td align="center"><input type="checkbox" name="NetViewer" value="1"></td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td colspan="5">
<?
			WriteBoxData2Begin("", "&nbsp;Interventions", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="1" cellpadding="02" id="TR_users">
				<tr class="TDDataListTitre">
					<td align="center">N°</td>
					<td align="left">Date</td>
					<td align="left">Lieu</td>
					<td align="left">Sujet</td>
					<td align="right">Temps</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td align="center">9 - 1</td>
					<td align="left">07/03/2006</td>
					<td align="left">Vendôme</td>
					<td align="left">Matériel</td>
					<td align="right">1,50h</td>
				</tr><tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td align="center">9 - 2</td>
					<td align="left">08/03/2006</td>
					<td align="left">Vendôme</td>
					<td align="left">Réseau</td>
					<td align="right">1,00h</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr>
</table>

<?
include "inc/bas.php"; ?>