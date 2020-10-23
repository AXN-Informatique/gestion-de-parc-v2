<script language="JavaScript">
function change_valeur(nom_poste, elementid){
	if (document.getElementById(elementid).value == ""){
		document.getElementById(elementid).value = nom_poste;
	}
}

function calcul_amortissement(date_precise,date_calcul,affiche_resultat){
		date1 		= document.getElementById("date_debut_immo").value;
		if(date_precise != ""){date2 = date_precise;}else{date2 = document.getElementById(date_calcul).value;}
		mois_amort 	= document.getElementById("duree_immo").value;
		prix 		= document.getElementById("prix_achat").value;
		//remplace la , par un point sinon le calcul affiche Nan
		prix = prix.toString();
		prix = prix.replace(",",".");
		//remplace la , par un point sinon le calcul affiche Nan
		
	if (prix != 0 && prix != "" && date2 != "" && mois_amort != "" && mois_amort != 0){
		dat1 = date1.split("/");
	   	dat2 = date2.split("/");
		
		//Gestion des année sur 2 chiffres
		//si les années sont sur 2 chiffres{si années  >= 30}{"19"+années			 }else{"20"+années			  }}
		if (dat1[2].length == 2){if (parseInt(dat1[2]) >= 30){dat1[2] = "19"+dat1[2];}else{dat1[2] = "20"+dat1[2];}}
		if (dat2[2].length == 2){if (parseInt(dat2[2]) >= 30){dat2[2] = "19"+dat2[2];}else{dat2[2] = "20"+dat2[2];}}
		//Gestion des année sur 2 chiffres
		
		var amort_jour 	= prix/(mois_amort*30);												//taux d'amortissement/jour
	   	var nb_mois 	= ((dat2[2]-dat1[2])*12 + (dat2[1]-dat1[1]))-1;						//nombre de mois plein
		var nb_jour 	= (parseInt(nb_mois)*30)+(30-parseInt(dat1[0]))+parseInt(dat2[0]);	//Nb de jour jusqu'à aujourd'hui
		
		//Calcul
		var vnc			= prix-(amort_jour*nb_jour);
		
		//Arrondi 2 chiffre après la virgule
		vnc 			= ((Math.round(vnc*100))/100);
		
		//Remplace . par une ,
		vnc				= vnc.toString();
		vnc				= vnc.replace('.',',');
		
		document.getElementById(affiche_resultat).value	= vnc+" €";
	}else{
		document.getElementById(affiche_resultat).value	= "0 €";
	}
}
</script>
<?
function operation_immo($id_element,$id_type_element_fk,$type_operation){
	if ($_POST["date_achat_immo"] 		== "") { $date_achat_immo 		= "NULL"; 						} else { $date_achat_immo		= "'".dateFRtoUS($_POST["date_achat_immo"])."'";}
	if ($_POST["date_debut_immo"] 		== "") { $date_debut_immo 		= "NULL"; 						} else { $date_debut_immo		= "'".dateFRtoUS($_POST["date_debut_immo"])."'";}
	if ($_POST["date_sortie"] 		 	== "") { $date_sortie 			= "NULL"; 						} else { $date_sortie		 	= "'".dateFRtoUS($_POST["date_sortie"])."'";	}
	if ($_POST["libelle_comptable"] 	== "") { $libelle_comptable 	= "'".$_POST["nom_poste"]."'"; 	} else { $libelle_comptable	= "'".$_POST["libelle_comptable"]."'";				}
	if ($_POST["duree_immo"] 			== "") { $duree_immo 			= "NULL"; 						} else { $duree_immo			= $_POST["duree_immo"];							}
	
	if (GetRecordCount(tblimmo,"id_element_fk = ".$id_element." AND id_type_element_fk = ".$id_type_element_fk) != 0 && $type_operation == "update"){
		$query = 	"UPDATE ".tblimmo." SET 
					immobilise				= '".$_POST["immobilise"]."',
					libelle_comptable		= ".$libelle_comptable.",
					num_immo_comptable		= '".$_POST["num_immo_comptable"]."',
					commentaires_immo    	= '".$_POST["commentaires_immo"]."',
					prix_achat				= '".str_replace(',','.',$_POST["prix_achat"])."',
					date_achat_immo			= ".$date_achat_immo.",
					date_debut_immo			= ".$date_debut_immo.",
					duree_immo				= ".$duree_immo.",
					present					= '".$_POST["present"]."',
					date_sortie				= ".$date_sortie.",
					cause_absence			= '".$_POST["cause_absence"]."'
					WHERE id_element_fk		= ".$id_element." 
					AND id_type_element_fk	= ".$id_type_element_fk;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	}else{
		$query = 	"INSERT INTO ".tblimmo." (
				 id_type_element_fk,
				 id_element_fk,
				 immobilise,
				 libelle_comptable,
				 num_immo_comptable,
				 commentaires_immo,
				 prix_achat,
				 date_achat_immo,
				 date_debut_immo,
				 duree_immo,
				 present,
				 date_sortie,
				 cause_absence
				 )
				 VALUES
				 (
				 ".$id_type_element_fk.",
				 ".$id_element.",
				 '".$_POST["immobilise"]."',
				 ".$libelle_comptable.",
				 '".$_POST["num_immo_comptable"]."',
				 '".$_POST["commentaires_immo"]."',
				 '".str_replace(',','.',$_POST["prix_achat"])."',
				 ".$date_achat_immo.",
				 ".$date_debut_immo.",
				 ".$duree_immo.",
				 '".$_POST["present"]."',
				 ".$date_sortie.",
				 '".$_POST["cause_absence"]."'
				 )";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	}
}

function affiche_immobilisation($id_element_fk, $id_type_element_fk){
	if ($id_element_fk){
		$query = "SELECT * FROM ".tblimmo." WHERE id_element_fk = ".$id_element_fk." AND id_type_element_fk = ".$id_type_element_fk;
		$result = mysql_query($query);
		if (mysql_num_rows($result) > 0){
			$data = mysql_fetch_array($result);
			$immobilise				= $data["immobilise"]; 
			$libelle_comptable		= $data["libelle_comptable"];
			$num_immo_comptable    	= $data["num_immo_comptable"];
			$commentaires_immo		= $data["commentaires_immo"];
			$prix_achat				= $data["prix_achat"];
			$date_achat_immo		= dateUStoFR($data["date_achat_immo"]);
			$date_debut_immo		= dateUStoFR($data["date_debut_immo"]);
			$duree_immo				= $data["duree_immo"];
			$present				= $data["present"];
			$date_sortie			= dateUStoFR($data["date_sortie"]);
			$cause_absence			= $data["cause_absence"];
		}
	}
	WriteBoxData2Begin("", "&nbsp;Immobilisation", "", "", "", "");
?>
	<table border="0" cellspacing="02" cellpadding="0" width="100%">
		<tr>
			<td width="40%" valign="top">
				<table border="0" cellspacing="02" cellpadding="0">
					<tr>
						<td class="TDFormTitre" nowrap>Immobilisé</td>
						<td class="TDFormData" nowrap><input type="checkbox" name="immobilise" value="1"<? if($immobilise == "1") { ?> checked<? } ?> <?=$Disabled;?>></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Libellé comptable</td>
						<td class="TDFormData" nowrap><input type="text" id="libelle_comptable" name="libelle_comptable" size="34" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$libelle_comptable;?>"></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>N° immo comptable</td>
						<td class="TDFormData" nowrap><input type="text" name="num_immo_comptable" size="34" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$num_immo_comptable?>"></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Commentaires</td>
						<td class="TDFormData" nowrap><textarea cols="26" rows="8" name="commentaires_immo" <?=$ReadOnly;?> class="<?=$ClassForm;?>"><?=$commentaires_immo;?></textarea></td>
					</tr>
				</table>
			</td><td>
				<table border="0" cellspacing="02" cellpadding="0">
					<tr>
						<td class="TDFormTitre" nowrap>Prix d'achat HT</td>
						<td class="TDFormData" nowrap><input type="text" name="prix_achat" onchange="calcul_toutes_vnc();" id="prix_achat" size="28" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=str_replace('.',',',$prix_achat);?>"></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Date d'achat</td>
						<td class="TDFormData" nowrap><input type="text" onchange="change_valeur(this.value,'date_debut_immo');calcul_toutes_vnc();" name="date_achat_immo" size="28" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$date_achat_immo;?>"></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Date début<br>d'immobilisation</td>
						<td class="TDFormData" nowrap><input type="text" name="date_debut_immo" id="date_debut_immo" onchange="calcul_toutes_vnc();" size="28" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$date_debut_immo;?>"></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Durée<br>immobilisation</td>
						<td class="TDFormData" nowrap><input type="text" name="duree_immo" id="duree_immo" onchange="calcul_toutes_vnc();" size="22" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$duree_immo;?>"> mois</td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Valeur résiduelle<br>à la date du jour</td>
						<td class="TDFormData" nowrap><input type="text" name="valeur_residuelle" id="valeur_residuelle" readonly="" size="28" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value=""></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Présent</td>
						<td class="TDFormData" nowrap><input type="checkbox" name="present" value="1"<? if($present == "1" || !isset($id_element_fk)) { ?> checked<? } ?> <?=$Disabled;?>></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Date sortie</td>
						<td class="TDFormData" nowrap><input type="text" name="date_sortie" size="28" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$date_sortie;?>"></td>
					</tr><tr>
						<td class="TDFormTitre" nowrap>Cause sortie</td>
						<td class="TDFormData" nowrap>
							<select name="cause_absence">
								<option value=""></option>
<?
$query = "SELECT * FROM ".TblListe." WHERE famille = 'immo_absence' AND t00_actif='1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result)){
	if ($data["id_liste"] == $cause_absence) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
							</select>
						</td>
					</tr><tr>
						<td colspan="2">
							<fieldset>
								<legend class="TDFormTitre">Calcul VNC</legend>
								<table cellpadding="5" cellspacing="0" border="0" class="TDFormData">
									<tr>
										<td>Date sortie simulation</td>
										<td><input type="Text" name="date_simul" id="date_simul" size="8" value="<?php echo date("d/m/Y");?>"></td>
										<td><input type="button" onclick="calcul_amortissement('','date_simul','result_simulation');" value="Calculer"></td>
										<td><input type="Text" id="result_simulation" name="result_simulation" size="8" value=""></td>
									</tr>
								</table>
							</fieldset>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
<script language="JavaScript">
function calcul_toutes_vnc(){
	//calcul de l'amortissement pour la VNC à la date du jour
	calcul_amortissement('<?=date("d/m/Y");?>','','valeur_residuelle');

	//calcul de l'amortissement pour la VNC à la date du jour (dans le cadre simulation)
	calcul_amortissement('<?=date("d/m/Y");?>','','result_simulation');
}
calcul_toutes_vnc();
</script>
<?
	WriteBoxData2End();
}
?>