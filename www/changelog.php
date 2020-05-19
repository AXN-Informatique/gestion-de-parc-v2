<?php

include "inc/haut.php";

include('parsedown/Parsedown.php');

$html = file_get_contents('../CHANGELOG.md');

$Parsedown = new Parsedown();

echo "<div style='padding-left: 15px'>";
echo $Parsedown->text($html);
echo "</div>";


include "inc/bas.php";