<?php

/*************************************************************************
Index page
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: 30/05/2012
Coder: Mai Minh
Reviewed by: Mai Minh (03/06/2025)
**************************************************************************/
$time_start = microtime(true);
error_reporting(9);
if (!defined('ROOT_PATH')) {
	define('ROOT_PATH', dirname(__FILE__).'/');
	
}
include_once(ROOT_PATH.'includes/constant.inc.php');
include_once(ROOT_PATH.'classes/security/boot.class.php');
$boots = new Boot();

# Redirect to maintenance page
if(MAINTENANCE) {
	header("location: /maintenance.html");	
	exit;
}

# Setting time zone
ini_set('date.timezone',TIME_ZONE);

# Initialize query count variable
$query_count = 0;

# Set the debug options
if(DEBUG && $_SERVER['REMOTE_ADDR'] == DEBUG_IP) {
	$debug_file = ROOT_PATH.'debug/'.DEBUG_IP.'.txt';
	file_put_contents($debug_file, "***** Start runtime: ".date("Y-m-d H:i:s")." *****\n", DEBUG_FILE_APPEND);
	$debugText = '';
	$time_start = microtime(true);
	error_reporting(E_ALL);
	ini_set('display_errors', TRUE);
	ini_set('display_startup_errors', TRUE);
} else {
	error_reporting(E_ALL);
	ini_set('display_errors', TRUE);
	ini_set('display_startup_errors', FALSE);
	ini_set('log_errors', TRUE);
	ini_set('error_log', ROOT_PATH . 'debug/php_error.log');
}

# include
include_once(ROOT_PATH.'includes/config.inc.php');
include_once(ROOT_PATH.'classes/data/translator.class.php');
include_once(ROOT_PATH.'includes/functions.inc.php');
include_once(ROOT_PATH.'classes/database/mysql.class.php');
include_once(ROOT_PATH.'classes/template/smarty.class.php');
include_once(ROOT_PATH.'classes/http/request.class.php');
include_once(ROOT_PATH.'classes/http/url.class.php');
include_once(ROOT_PATH.'classes/dao/users.class.php');
include_once(ROOT_PATH.'classes/dao/estores.class.php');
include_once(ROOT_PATH.'classes/dao/languages.class.php');
include_once(ROOT_PATH.'classes/dao/customers.class.php');
include_once(ROOT_PATH.'classes/dao/currencies.class.php');
// include_once(ROOT_PATH.'truycap.php');

# Setting time zone
if(function_exists('date_default_timezone_set')) date_default_timezone_set(TIME_ZONE);

# Database connection
$db = new DB();
$url = new Url();

# Template engine
// $template_dir = array(ROOT_PATH.TEMPLATE_PATH.'/default/');
$template_dir = array(ROOT_PATH.TEMPLATE_PATH.'/default/');
$template = new Smarty;
$template->compile_check = TEMPLATE_COMPILE;
$template->debugging = TEMPLATE_DEBUG;

# Initialize some variables
$sort_key = '';
$sort_direction = '';
// $pageTitle = '';
// $pageKeywords = '';
// $pageDescription = '';
$defaultlogo = ECOMMERCE_PROTOCOL.DOMAIN."/templates/digitrust/img/logo/logo-top.webp";		

# E-store configuration
$templateFolder = 'standard/';
$userTemplate = 'standard';
$templateFile = 'index.tpl.html';

# HTTP Request manager
$request = new Request;
$op = $request->element('op'); 
$act = $request->element('act');
$mod = $request->element('mod');
$page = $request->element('page');

# Bootstrap
$sId = $boots->checkBootstrap();

# Checking if this is an e-store.
$requestPath = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
$pathParts = $requestPath === '' ? array() : explode('/', $requestPath);

# Clinic pretty URL: ưu tiên các route clinic public trước khi bootstrap đẩy sang estore.
if (count($pathParts) > 1 && in_array(strtolower($pathParts[0]), array('vn', 'en'), true)) {
	array_shift($pathParts);
	$requestPath = implode('/', $pathParts);
}
if ($requestPath !== '' && strpos($requestPath, '/') === false) {
	$clinicRouteAliases = array(
		'about' => 'intro',
		'forgot-password' => 'forgetpass',
		'forget-password' => 'forgetpass',
		'quen-mat-khau' => 'forgetpass',
		'reset-password' => 'resetpassword',
		'dieu-khoan-su-dung' => 'terms',
		'chinh-sach-bao-mat' => 'privacy',
		'accessdenied' => 'accessdenied',
		'register' => 'signin',
	);
	$clinicPathAct = isset($clinicRouteAliases[$requestPath]) ? $clinicRouteAliases[$requestPath] : $requestPath;
	if (preg_match('/^[a-z0-9-]+$/', $clinicPathAct)
		&& is_file(ROOT_PATH . 'modules/clinic/' . $clinicPathAct . '.module.php')) {
		$op = 'clinic';
		$act = $clinicPathAct;
	}
}
if($sId && !$op) $op = 'estore';
if (!$op && in_array($requestPath, array('', 'index.php', 'index.html'), true)) {
	if ($sId) {
		$op = 'estore';
	} else {
		$op = 'clinic';
		if (!$act) {
			$act = 'index';
		}
	}
}

if($page && (!$op || !in_array($op, $ops, true))) {
  # Hỗ trợ flow cũ dạng ?page=forgetpass nhưng vẫn resolve về module clinic nếu có.
  $clinicPageAct = strtolower(trim((string)$page));
  if (preg_match('/^[a-z0-9-]+$/', $clinicPageAct)
	  && is_file(ROOT_PATH . 'modules/clinic/' . $clinicPageAct . '.module.php')) {
    $op = 'clinic';
    $act = $clinicPageAct;
  } elseif ($sId) {
    $op = 'estore';
  } else {
    $op = 'clinic';
    $act = $page;
  }
}

if(!$op) $op = DEFAULT_OP;
if(!$act) $act = DEFAULT_ACT;
if (!isset($storeId)) {
	$storeId = $sId ? (int)$sId : 0;
}


# Put this code any where in the modules
#foreach($addons->getAddonFromEvent('ORDER_NEW') as $addon) {include_once(ROOT_PATH."addons/$addon/addon.php");}

# Session manager
include_once(ROOT_PATH.'includes/session.inc.php');
# CSRF TOKEN
if(empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$template->assign('csrf_token', $_SESSION['csrf_token']);
# Include action module
// echo 12345;

if (in_array($op,$ops)) include_once(ROOT_PATH.'modules/'.strtolower($op).'/main.module.php');
$full_header = 1;

# Some global variables
$template->assign('templatePath',TEMPLATE_PATH);
$template->assign('domain',DOMAIN);
$template->assign('host',$_SERVER['HTTP_HOST']);
// $template->assign("count", $count);
$template->assign('op',$op);
$template->assign('act',$act);
$template->assign('mod',$mod);
if($sort_key) $template->assign('sk',$sort_key);
if($sort_direction) $template->assign('sd',$sort_direction);
// $template->assign('pageTitle',$pageTitle);
// $template->assign('pageKeywords',$pageKeywords);
// $template->assign('pageDescription',$pageDescription);
$template->assign('defaultlogo',$defaultlogo);
$template->assign('full_header',$full_header);
if(isset($storeId)) $template->assign('storeId',$storeId);

# Display the web page
$template->template_dir = $template_dir;
$template->display($templateFile);
//var_dump(ROOT_PATH.'modules/'.strtolower($op).'/main.module.php');
# User log

$userId = 0;
$usertype = 0;
$username = 'Guest';
if(isset($_SESSION['userId']) && $_SESSION['userId'] && $userInfo) {$userId = $_SESSION['userId']; $username = $userInfo->getUsername(); $usertype = $userInfo->getType();}
if(isset($_SESSION['store_customerId']) && $_SESSION['store_customerId'] && $customerInfo) {$userId = $_SESSION['store_customerId']; $usertype = 4; $username = $customerInfo->getUsername();}
if($act != "logout") userLog($storeId,$userId,$username,$usertype,$_SERVER['REQUEST_URI']);
increaseHit($storeId);

if(DEBUG && $_SERVER['REMOTE_ADDR'] == DEBUG_IP) {	
	$debug_file = "debug/".DEBUG_IP.".txt";
	$time_end = microtime(true);
	$time = $time_end - $time_start;
	if(!isset($plus))	$plus = '';
	if(!isset($slug))	$slug = '';
	$debugText .= "* op-act-plus-slug-email: $op-$act-$plus-$slug<br />\n";
	$debugText .= "* Templates: ".print_r($template_dir,true)."<br />\n";
	$debugText .= "* Template file: ".$templateFile."<br />\n";
	$debugText .= "* Session: ".print_r($_SESSION,true)."<br />\n";
	// $debugText .= "* Last errors: ".print_r(error_get_last(),true)."<br />\n";
	$debugText .= "* Last errors: <br />\n";
	$debugText .= "* Queries: ".$query_count.'-'.memory_get_usage()." <br />\n";
	$debugText .= "* Execute time: ".$time."s <br />\n";
	if(DEBUG_DISPLAY) echo $debugText;
	
	# Write to debug file
	file_put_contents($debug_file, $debugText, FILE_APPEND);		
	file_put_contents($debug_file, "***** End runtime *****\n\n", FILE_APPEND);
}
?>
