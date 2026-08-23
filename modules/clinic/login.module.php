<?php

$templateFile = 'login.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!empty($_SESSION['clinic_user_id'])) {
    header('Location: /dashboard');
    exit;
}

$form = array(
    'username' => '',
    'email' => '',
    'otp_code' => '',
);

$template->assign('error_message', '');
$template->assign('success_message', '');
$template->assign('login_otp_sent', 0);
$template->assign('doctor_mfa_pending', 0);
$template->assign('form', $form);
