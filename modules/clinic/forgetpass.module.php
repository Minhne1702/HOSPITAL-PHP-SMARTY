<?php
$templateFile = 'forgetpass.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['clinic_user_id'])) {
    header('Location: /dashboard');
    exit;
}

$template->assign('status', '');
$template->assign('message', '');
