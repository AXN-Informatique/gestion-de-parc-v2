<?php

/*
 * Ce script a pour but de tester l'Encrypter.
 *
 *  Pour l'utiliser veuillez commenter la ligne ci-dessous.
 */

exit("Mais qu'est-ce que tu fais là Doudou dis donc ?");


require_once dirname(__FILE__).'/Encrypter.php';

$string = $crypted = $decrypted = null;

if (! empty($_POST['input'])) {
    $string = $_POST['input'];

    $crypted = Encrypter::encrypt($string);

    $decrypted = Encrypter::decrypt($crypted);
}

?>

<h1>Test encrypter</h1>

<form action="test.php" method="POST">
    <p>
        CYPHER : <code><?php echo ENCRYPTER_CYPHER; ?></code>
        <br>
        HMAC ALGO : <code><?php echo ENCRYPTER_HMAC_ALGO; ?></code>
    </p>
    <p><textarea name="input" rows="10" cols="255"><?php echo $string; ?></textarea></p>
    <p>
        <button type="submit">CHIFFRER</button>
    </p>
</form>

<?php if ($string !== null): ?>
    <h2>Chaine de base</h2>
    <p><strong><?php echo strlen($string); ?></strong> caractères</p>
    <pre><?php echo nl2br($string); ?></pre>
<?php endif; ?>

<?php if ($crypted !== null): ?>
    <h2>Chaine chiffrée</h2>
    <p><strong><?php echo strlen($crypted); ?></strong> caractères</p>
    <pre><?php echo nl2br($crypted); ?></pre>
<?php endif; ?>

<?php if ($decrypted !== null): ?>
    <h2>Chaine déchiffrée</h2>
    <p><strong><?php echo strlen($decrypted); ?></strong> caractères</p>
    <pre><?php echo nl2br($decrypted); ?></pre>
<?php endif; ?>
