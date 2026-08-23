<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'resetpassword.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH . 'classes/dao/passwordreset.class.php');

$clinicUsers = new ClinicUsers();
$passwordReset = new PasswordReset(1);

$token = trim((string)($_GET['token'] ?? ''));
$status = '';
$message = '';
$isTokenValid = false;

if (!$token) {
    $status = 'error';
    $message = $messages['clinic_reset_error_missing_token'];
} else {
    $data = $passwordReset->getValidToken($token);
    if ($data) {
        $isTokenValid = true;
    } else {
        $status = 'error';
        $message = $amessages['patient_reset_invalid'];
    }
}

$clinicUserId = $isTokenValid ? (int)$data['customer_id'] : 0;

// breadcrumb
$topNav = [
    ["name" => $messages['clinic_terms_breadcrumb_home'], "url" => "/"],
    ["name" => $messages['clinic_reset_breadcrumb'], "url" => "/reset-password?token={$token}"],
];
$template->assign('topNav', $topNav);

$template->assign('status', $status);
$template->assign('message', $message);
$template->assign('isTokenValid', $isTokenValid);

$title = $messages['clinic_reset_title'];
$template->assign('pageKeywords', $title);
$template->assign('pageDescription', $title);
$template->assign('pageTitle', $title);
$template->assign('titlePage', $title);