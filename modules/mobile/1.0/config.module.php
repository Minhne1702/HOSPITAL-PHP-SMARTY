<?php
header('Content-type: application/json');
/*************************************************************************
Estore category module
----------------------------------------------------------------
DeraCMS 3.0 Project
Company: Derasoft Co., Ltd                                  
Email: info@derasoft.com                                  
 **************************************************************************/

include_once(ROOT_PATH . 'classes/dao/estores.class.php');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$domain = $protocol . $_SERVER['HTTP_HOST'] . '/';
$config = array(
    'key' => "value",
    'terms_of_use' => $domain . "dieu-khoan-su-dung",
    'privacy_policy' => $domain . "chinh-sach-bao-mat"
);
exit(json_encode($config));
