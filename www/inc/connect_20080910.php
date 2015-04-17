<?
$CST_ServerMode = "";

if ($CST_ServerMode == "LOC")
{
	$host	= "localhost";
	$user	= "root";
	$pass	= "";
	$bdd	= "parc";
}
else		// OVH
{
	$host	= "localhost";
	$user	= "parc";
	$pass	= "1KWtqU";
	$bdd	= "parc";
}

@mysql_connect($host,$user,$pass)
	or die("<br><br>Impossible de se connecter à MySQL");
@mysql_select_db("$bdd")
	or die("<br><br>Impossible de se connecter à la base AXN");
?>