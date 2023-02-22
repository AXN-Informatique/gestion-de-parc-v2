# Gestion de parc

### Particularités

  - ce projet contient des balises courtes PHP **<?** au lieu de **<?php**
    - ajouter dans le fichier .htaccess la ligne **php_value short_open_tag 1** 
    - pour une meilleure colorisation de la syntaxe, le préciser dans la montée du projet de votre éditeur 
  - le fichier de connexion **connect.php** contient une connexion avec SSL.
    - en local, supprimer ce paramètre pour qu'il fonctionne 

### Fichiers

  - le fichier **/.htaccess** est propre à chacun (redirection vers l'URL)
  - le répertoire **/\_procedure_fichier/** doit exister (gitkeep à l'intérieur) et son contenu ignoré (données client)
  - le répertoire **/stats/** est à ignorer

### Encodage

  - L'encodage du projet est `windows-1252`. Votre IDE pourrait imposer l'`UTF-8`, vérifiez que ce n'est pas le cas. 