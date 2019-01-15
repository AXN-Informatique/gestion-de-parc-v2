<?
function verifDev(){
	return (strrpos($_SERVER["HTTP_HOST"], ".axn") == (strlen($_SERVER["HTTP_HOST"])-4) || strrpos($_SERVER["HTTP_HOST"], ".local") == (strlen($_SERVER["HTTP_HOST"])-6)) ? true : false ;
}

if (verifDev()) $CST_ServerMode = "LOC";

	//$user    = "parc";
	//$pass    = "HFhfFJt6uerxvQD3";
	$user	= "root";
	$pass	= "";
	$bdd	= "parc";

if ($CST_ServerMode == "LOC")
{
	$host	= "localhost";
    @mysql_connect($host,$user,$pass)
	or die("<br><br>Impossible de se connecter à MySQL");
}
else		// OVH
{
	$host	= "87.98.151.183";
    @mysql_connect($host,$user,$pass, false, MYSQL_CLIENT_SSL)
	or die("<br><br>Impossible de se connecter à MySQL");
}

@mysql_select_db("$bdd")
	or die("<br><br>Impossible de se connecter à la base AXN");
?>