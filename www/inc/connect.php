<?
$CST_ServerMode = "LOC";

if ($CST_ServerMode == "LOC")
{
	$host	= "localhost";
	$user	= "parc";
	$pass	= "HFhfFJt6uerxvQD3";
	$bdd	= "parc";
}
else		// OVH
{
	$host	= "87.98.151.183";
	$user	= "parc";
	$pass	= "HFhfFJt6uerxvQD3";
	$bdd	= "parc";
}
@mysql_connect($host,$user,$pass, false, MYSQL_CLIENT_SSL)
	or die("<br><br>Impossible de se connecter à MySQL");
@mysql_select_db("$bdd")
	or die("<br><br>Impossible de se connecter à la base AXN");
?>