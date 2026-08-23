<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'contact.tpl.html';

include_once(ROOT_PATH.'classes/dao/contacts.class.php');
$contacts = new Contacts(1);


$topNav = [
    [
        "name" => $messages['clinic_terms_breadcrumb_home'],
        "url" => "/"
    ],
    [

        "name" => $messages['clinic_nav_contact'],
        "url" => "/lien-he"
    ],
];

if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));


$template->assign('pageKeywords', $messages['clinic_contact_page_keywords']);
$template->assign('pageDescription', $messages['clinic_contact_page_description']);
$template->assign('pageTitle', $messages['clinic_contact_page_title']);
$template->assign('titlepage', $messages['clinic_contact_titlepage']);