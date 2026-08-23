<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Wed Jun 03 2026
Coder: 
**************************************************************************/

$templateFile = 'privacy.tpl.html';

$topNav = [
    [
        "name" => $messages['clinic_privacy_breadcrumb_home'],
        "url" => "/"
    ],
    [
        "name" => $messages['clinic_privacy_breadcrumb'],
        "url" => "/chinh-sach-bao-mat"
    ],
];

if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));

$template->assign('pageKeywords', $messages['clinic_privacy_page_keywords']);
$template->assign('pageDescription', $messages['clinic_privacy_page_description']);
$template->assign('pageTitle', $messages['clinic_privacy_page_title']);
$template->assign('titlepage', $messages['clinic_privacy_titlepage']);
