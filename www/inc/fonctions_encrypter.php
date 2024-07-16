<?php

require_once dirname(__FILE__).'/../encrypter/Encrypter.php';

function encrypt($string)
{
    return Encrypter::encrypt($string);
}

function decrypt($string)
{
    return Encrypter::decrypt($string);
}
