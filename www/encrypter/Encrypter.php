<?php
/**
 * Cette classe a pour but de chiffrer/déchiffrer des données.
 *
 * Elle se base sur deux méthodes statiques :
 * - Encrypter::encrypt($string)
 * - Encrypter::decrypt($string)
 *
 * Afin d'assurer un chiffrage robuste (même si c'est compliqué en PHP 5.3...)
 * il est nécessaire de définir deux clés dans le fichier `config.php` de ce répertoire.
 * Un fichier modèle `config.php.dist` est à votre disposition.
 *
 * Pour vous aider à générer ces clés vous DEVEZ utiliser le script
 * `generate_encrypter_key.php` également présent dans ce répertoire.
 *
 * Afin de simplifier l'utilisation au sein de l'application des fonctions globales
 * sont directement disponibles dans le fichier `/inc/fonctions_encrypter.php`
 * - encrypt($string)
 * - decrypt($string)
 *
 * Enfin : pour tester le chiffrage/déchiffrage un autre script `test.php`
 * est à votre disposition.
 */

require_once dirname(__FILE__).'/config.php';

class Encrypter
{
    public static function encrypt($string)
    {
        $ivlen = openssl_cipher_iv_length(self::cipher());

        $iv = openssl_random_pseudo_bytes($ivlen);

        $cipherTextRaw = openssl_encrypt($string, self::cipher(), self::firstKey(), OPENSSL_RAW_DATA, $iv);

        $hmac = hash_hmac(self::hmacAlgo(), $cipherTextRaw, self::secondKey(), true);

        return base64_encode($iv.$hmac.$cipherTextRaw);
    }

    public static function decrypt($string)
    {
        // #18033
        if (empty($string)) {
            return;
        }

        $c = base64_decode($string);

        $ivlen = openssl_cipher_iv_length(self::cipher());

        $iv = substr($c, 0, $ivlen);

        $hmac = substr($c, $ivlen, 32);

        $cipherTextRaw = substr($c, $ivlen+32);

        $originalPlainText = openssl_decrypt($cipherTextRaw, self::cipher(), self::firstKey(), OPENSSL_RAW_DATA, $iv);

        $calcmac = hash_hmac(self::hmacAlgo(), $cipherTextRaw, self::secondKey(), true);

        if (self::hashEquals($hmac, $calcmac)) {
            return $originalPlainText;
        }

        trigger_error('Unable to decrypt the given '.htmlspecialchars($string).' string', E_USER_ERROR);
    }

    private static function firstKey()
    {
        static $firstKey = null;

        if ($firstKey === null) {
            $firstKeyConstantValue = defined('ENCRYPTER_FIRST_KEY') ? ENCRYPTER_FIRST_KEY : null;

            if (empty($firstKeyConstantValue)) {
                trigger_error('You MUST give a first encryption key to use the Encrypter', E_USER_ERROR);
                $firstKey = false;
            }

            $firstKey = base64_decode($firstKeyConstantValue);
        }

        return $firstKey;
    }

    private static function secondKey()
    {
        static $secondKey = null;

        if ($secondKey === null) {
            $secondKeyConstantValue = defined('ENCRYPTER_SECOND_KEY') ? ENCRYPTER_SECOND_KEY : null;

            if (empty($secondKeyConstantValue)) {
                trigger_error('You MUST give a second encryption key to use the Encrypter', E_USER_ERROR);
                $secondKey = false;
            }

            $secondKey = base64_decode($secondKeyConstantValue);
        }

        return $secondKey;
    }

    private static function cipher()
    {
        static $cipher = null;

        if ($cipher === null) {
            if (in_array(ENCRYPTER_CYPHER, openssl_get_cipher_methods())) {
                $cipher = ENCRYPTER_CYPHER;
            } else {
                trigger_error('Unexpected cypher '.ENCRYPTER_CYPHER.' given', E_USER_ERROR);
                $cipher = false;
            }
        }

        return $cipher;
    }

    private static function hmacAlgo()
    {
        static $hmacAlgo = null;

        if ($hmacAlgo === null) {
            $hmacAlgo = ENCRYPTER_HMAC_ALGO;
        }

        return $hmacAlgo;
    }

    private static function hashEquals($knownString, $userInput)
    {
        if (! is_string($knownString)) {
            trigger_error('Expected known_string to be a string, '.gettype($knownString).' given', E_USER_WARNING);

            return false;
        }

        if (! is_string($userInput)) {
            trigger_error('Expected user_input to be a string, '.gettype($userInput).' given', E_USER_WARNING);

            return false;
        }

        $knownLen = strlen($knownString);
        $userLen = strlen($userInput);

        if ($knownLen !== $userLen) {
            return false;
        }

        $result = 0;

        for ($i = 0; $i < $knownLen; ++$i) {
            $result |= ord($knownString[$i]) ^ ord($userInput[$i]);
        }

        return 0 === $result;
    }
}
