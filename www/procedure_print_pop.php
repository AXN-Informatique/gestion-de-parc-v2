<?php
include "inc/haut_pop.php";

$id_procedure 	= ($_GET["id_procedure"]) ? $_GET["id_procedure"] : die("Aucune procédure passée en paramètre");

$query = "SELECT * FROM ".$TblProcedure." WHERE id_procedure = ".$id_procedure;
$result = mysql_query($query);
if (mysql_num_rows($result) > 0) {
	$data = mysql_fetch_array($result);
	$description	= $data["description"];
}
?>


<pre id="div_decription_print" name="div_decription_print"><?php echo $description; ?></pre>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
//document.getElementById("div_decription_print").innerText = window.opener.frm.description.value.replace("\n", "<br>");
//document.getElementById("div_decription_print").innerText = window.opener.frm.description.value;
self.print();
self.close();
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>