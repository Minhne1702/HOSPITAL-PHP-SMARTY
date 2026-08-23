<?php

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

include_once(ROOT_PATH . "classes/dao/uploads.class.php");
include_once(ROOT_PATH . "classes/dao/uploadalbums.class.php");
include_once(ROOT_PATH . 'classes/dao/ads.class.php');
include_once(ROOT_PATH . 'classes/dao/static.class.php');

$uploadAlbums = new UploadAlbums($storeId);
$uploads = new Uploads($storeId);
$template->assign('uploads', $uploads);
$ads = new Ads($storeId);
$statics = new StaticPage($storeId);


$templateFile = 'intro.tpl.html';

$topNav = [
    ["name" => "Trang chủ", "url" => "/"],
    ["name" => "Về chúng tôi", "url" => "/ve-chung-toi"],
];

if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));

# About us banner
$aboutUsBanner = $ads->getObjects(1, "`status` = '1' AND gid = '4' ", array("id" => "ASC"), 999);
// var_dump($aboutUsBanner);die;
if ($aboutUsBanner) $template->assign('aboutUsBanner', $aboutUsBanner);

# About us static content
$aboutUsStatic = $statics->getObject(92);
if ($aboutUsStatic) $template->assign('aboutUsStatic', $aboutUsStatic);

if ($aboutUsBanner) {
    $aboutUs = $aboutUsBanner[0];

    $pageKeywords = $aboutUs->getProperty('custom_meta_keyword');
    $pageDescription = $aboutUs->getProperty('custom_captionSeo');
    $pageTitle = $aboutUs->getProperty('custom_titleSeo');
    
    $template->assign('pageKeywords', $pageKeywords);
    $template->assign('pageDescription', $pageDescription);
    $template->assign('pageTitle', $pageTitle);
    $template->assign('titlePage', $pageTitle);
}
