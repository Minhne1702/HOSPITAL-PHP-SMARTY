<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$userTemplate = 'clinic';
$templateFolder = 'clinic/';
$template->assign('userTemplate', $userTemplate);
$templateFile = '404.tpl.html';
$error['error']['message'][] = 'Duong dan khong hop le.';
$template->assign('error', $error);
