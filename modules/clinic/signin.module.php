<?php
$templateFile = 'signin.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['clinic_user_id'])) {
    header('Location: /dashboard');
    exit;
}

$form = array(
    'fullName' => '',
    'phone' => '',
    'email' => '',
    'otp' => '',
    'birthday' => '',
    'gender' => '',
);

$template->assign('error_message', '');
$template->assign('success_message', '');
$template->assign('form', $form);
