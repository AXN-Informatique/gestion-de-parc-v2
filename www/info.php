<?php

/**
 * Note VGR du 15/07/2024
 *
 * La fonction phpinfo() expose des informartions particulièrement sensibles
 * en ce qui concerne la sécurité.
 *
 * En particulier sur ce projet qui tourne en PHP 5.3 ; version
 * qui n'a plus aucun correctif de sécurité depuis le 06 janvier 2011 !
 *
 * Plus aucun correctif de sécurité depuis plus de 13 ans !
 *
 * Exposer ces informations c'est comme donner les clés du serveur aux hackers...
 *
 * Pour afficher les informations, commenter la ligne exit('...
 *
 * N'oubliez PAS de la décommenter après avoir trouvé l'information que vous cherchiez.
 */

exit('Pour afficher les infos veuillez vous rendre dans le fichier et commenter cette ligne (voir les notes dans ce fichier).');

phpinfo();
