<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'verifyuser.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'classes/dao/customers.class.php');
include_once(ROOT_PATH . 'classes/dao/passwordreset.class.php');

$customers = new Customers(1);
$passwordReset = new PasswordReset(1);

$token = $_GET['token'] ?? '';

if (!$token) {
    header("Location: /404.html");
    exit;
}

// breadcrumb
$topNav = [
    ["name" => $messages['clinic_terms_breadcrumb_home'], "url" => "/"],
    ["name" => $messages['clinic_verify_breadcrumb'], "url" => "/verify-user?token={$token}"],
];
$template->assign('topNav', $topNav);

$user = $customers->getObject($token, 'verify_token');

if (!$user) {
    $template->assign('error', [$messages['clinic_verify_error_invalid_token']]);
    return;
}

if (strtotime($user->getVerifyExpiredAt()) < time()) {
    $template->assign('error', [$messages['clinic_verify_error_expired_token']]);
    return;
}

if ($user->getStatus()) {
    $template->assign('success', $messages['clinic_verify_already_confirmed']);
    return;
}

$template->assign('token_pending', $token);

$title = $messages['clinic_verify_title'];
$template->assign('pageKeywords', $title);
$template->assign('pageDescription', $title);
$template->assign('pageTitle', $title);
$template->assign('titlePage', $title);
