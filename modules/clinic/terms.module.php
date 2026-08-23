<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Wed Jun 03 2026
Coder: 
**************************************************************************/

$templateFile = 'terms.tpl.html';

$topNav = [
    [
        "name" => $messages['clinic_terms_breadcrumb_home'],
        "url" => "/"
    ],
    [
        "name" => $messages['clinic_terms_breadcrumb_terms'],
        "url" => "/dieu-khoan-su-dung"
    ],
];

if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));

$template->assign('pageKeywords', $messages['clinic_terms_page_keywords']);
$template->assign('pageDescription', $messages['clinic_terms_page_description']);
$template->assign('pageTitle', $messages['clinic_terms_page_title']);
$template->assign('titlepage', $messages['clinic_terms_titlepage']);
