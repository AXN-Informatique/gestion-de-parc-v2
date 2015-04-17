<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

if ($Log_id_client == "")	// connecté en tant que client
{
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "index.php"
//-->
</SCRIPT>
<?
}

WriteTitrePage("Éditions", "img_titre_modele_imprimante.gif");
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
			<div align="center" class="TexteFort">
				<img src="img/ico_tache_imprimante.gif" align="absmiddle">&nbsp;Les éditions du parc informatique sont en cours de réalisation.<br><br>
				<img src="img/etat1_temp.gif" align="top">
				<img src="img/etat0_temp.gif" align="absmiddle">
			</div>
		</td>
	</tr>
</table>
<br>

<? include "inc/bas.php"; ?>

