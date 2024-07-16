<?php

/*
 * Ce script permet de générer des clés pour l'Encrypter.
 *
 *  Pour l'utiliser veuillez commenter la ligne ci-dessous.
 */

exit("Mais qu'est-ce que tu fais là Doudou dis donc ?");

echo "<p>First key:</p><pre>";
echo base64_encode(openssl_random_pseudo_bytes(32));
echo "</pre>";
echo "<p>Second key:</p><pre>";
echo base64_encode(openssl_random_pseudo_bytes(64));
echo "</pre>";
