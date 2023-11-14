
					</td>
				</tr><tr>
					<td style="border-top:solid 4px #f79421;background:#fdeabc;text-align:center;">
						<a href="http://www.axn.fr" target="_blank" style="font-family:trebuchet ms;font-weight:bold;font-size:14px;color:#017dc5;letter-spacing:2px;">www.axn.fr</a>

                        <?php
                        // affichage de la version uniquement pour les utilisateurs AXN
                        if ($LogProfil == 'ADM'){
                            echo '<br>'
                                . "\n"
                                . '<a href="changelog.php" target="_blank" style="font-family:trebuchet ms;font-weight:bold;font-size:10px;">'
                                . "\n"
                                . file_get_contents('../version')
                                . "\n"
                                .'</a>';
                        }
                        ?>
					</td>
					<td style="border-top:solid 2px #f79421;font-family:arial;font-weight:bold;background:#fdeabc;">
						<div style="color:#f79421;font-style:italic;font-size:18px;border-top:solid 2px #f79421;width:170px;padding-left:10px;">AXN Informatique</div>
						<div style="font-size:16px;padding-left:10px;">
							2 rue Claude Bernard <img src="img/puce_orange.gif" align="absmiddle">
							41800 MONTOIRE SUR LE LOIR <img src="img/puce_orange.gif" align="absmiddle">
							02.54.67.00.10 <img src="img/puce_orange.gif" align="absmiddle">
							info@axn.fr
						</div>
					</td>
				</tr>
		
		</td>
	</tr>
</table>
<?php
$fin = getmicrotime();
//echo 'Page générée en ' . round($fin-$debut, 4) . ' secondes.';
?>
</body>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
$(function(){
    $('select').select2();

    jQuery(document).on('select2:open', function (e) {
        window.setTimeout(function() {
            jQuery(".select2-container--open .select2-search__field").get(0).focus();
        }, 200);
    });
})
</SCRIPT>

</html>