<?php
/**
 * Shim ext/mysql -> PDO_MySQL, pour PHP 5.6 sans ext/mysql ni mysqli
 * (image axndeveloppement/php5.6-node8 ne fournit que pdo_mysql).
 * Chargé via auto_prepend_file (.docker/php/conf.d/zz-mysql-compat.ini) : ne touche à aucun
 * fichier du projet. Couvre uniquement les fonctions mysql_* réellement appelées dans le code.
 */

if (!extension_loaded('pdo_mysql') || function_exists('mysql_connect')) {
    return;
}

const MYSQL_BOTH = 3;
const MYSQL_ASSOC = 2;
const MYSQL_NUM = 1;
if (!defined('MYSQL_CLIENT_SSL')) {
    define('MYSQL_CLIENT_SSL', 2048);
}

$GLOBALS['__mysql_compat_link'] = null;
$GLOBALS['__mysql_compat_error'] = '';

function mysql_connect($host = null, $user = null, $password = null, $new_link = false, $client_flags = 0)
{
    try {
        $pdo = new PDO("mysql:host={$host};charset=latin1", $user, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $GLOBALS['__mysql_compat_link'] = $pdo;
        return $pdo;
    } catch (PDOException $e) {
        $GLOBALS['__mysql_compat_error'] = $e->getMessage();
        return false;
    }
}

function mysql_select_db($dbname, $link = null)
{
    $link = $link ?: $GLOBALS['__mysql_compat_link'];
    return $link ? ($link->exec('USE `' . $dbname . '`') !== false) : false;
}

function mysql_query($query, $link = null)
{
    $link = $link ?: $GLOBALS['__mysql_compat_link'];
    return $link ? $link->query($query) : false;
}

function mysql_error($link = null)
{
    $link = $link ?: $GLOBALS['__mysql_compat_link'];
    if (!$link) {
        return $GLOBALS['__mysql_compat_error'];
    }
    $info = $link->errorInfo();
    return isset($info[2]) ? $info[2] : '';
}

function mysql_fetch_array($result, $type = MYSQL_BOTH)
{
    if (!$result) {
        return false;
    }
    $map = array(MYSQL_BOTH => PDO::FETCH_BOTH, MYSQL_ASSOC => PDO::FETCH_ASSOC, MYSQL_NUM => PDO::FETCH_NUM);
    $row = $result->fetch(isset($map[$type]) ? $map[$type] : PDO::FETCH_BOTH);
    return $row === false ? false : $row;
}

function mysql_fetch_assoc($result)
{
    return $result ? $result->fetch(PDO::FETCH_ASSOC) : false;
}

function mysql_fetch_row($result)
{
    return $result ? $result->fetch(PDO::FETCH_NUM) : false;
}

function mysql_num_rows($result)
{
    return $result ? $result->rowCount() : 0;
}

function mysql_insert_id($link = null)
{
    $link = $link ?: $GLOBALS['__mysql_compat_link'];
    return $link ? $link->lastInsertId() : false;
}

function mysql_real_escape_string($string, $link = null)
{
    $link = $link ?: $GLOBALS['__mysql_compat_link'];
    if (!$link) {
        return addslashes($string);
    }
    $quoted = $link->quote($string);
    return substr($quoted, 1, -1);
}

function mysql_close($link = null)
{
    $GLOBALS['__mysql_compat_link'] = null;
    return true;
}

function mysql_result($result, $row, $field = 0)
{
    if (!$result) {
        return false;
    }
    $rows = $result->fetchAll(PDO::FETCH_BOTH);
    return isset($rows[$row][$field]) ? $rows[$row][$field] : false;
}
