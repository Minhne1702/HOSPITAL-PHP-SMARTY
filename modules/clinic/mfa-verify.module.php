<?php

$templateFile = 'mfa-verify.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $template, $amessages;

$template->assign('amessages', $amessages);

$userId = isset($_SESSION['mfa_pending_user_id']) ? (int)$_SESSION['mfa_pending_user_id'] : 0;

if ($userId <= 0) {
    header('Location: /login');
    exit;
}

$error_message = '';
$success_message = '';

if ($_POST) {
    clinicRequireCsrf();

    $token = isset($_POST['token']) ? trim((string)$_POST['token']) : '';

    if ($token === '') {
        $error_message = $amessages['clinic_mfa_required'] ?? 'Vui lòng nhập mã xác thực.';
    } elseif (!preg_match('/^[0-9]{6}$/', $token)) {
        $error_message = $amessages['clinic_mfa_invalid'] ?? 'Mã xác thực không hợp lệ.';
    } elseif (clinicMfaVerifyToken($userId, $token)) {
        $_SESSION['clinic_user_id']   = $_SESSION['mfa_pending_user_id'];
        $_SESSION['clinic_role']      = $_SESSION['mfa_pending_role'];
        $_SESSION['clinic_full_name'] = $_SESSION['mfa_pending_full_name'];
        $_SESSION['clinic_email']     = $_SESSION['mfa_pending_email'];
        $_SESSION['clinic_phone']     = $_SESSION['mfa_pending_phone'];

        unset($_SESSION['mfa_pending_user_id']);
        unset($_SESSION['mfa_pending_role']);
        unset($_SESSION['mfa_pending_full_name']);
        unset($_SESSION['mfa_pending_email']);
        unset($_SESSION['mfa_pending_phone']);

        header('Location: /dashboard');
        exit;
    } else {
        $error_message = $amessages['clinic_mfa_invalid'] ?? 'Mã xác thực không đúng hoặc đã hết hạn.';
    }
}

$template->assign('error_message', $error_message);
$template->assign('success_message', $success_message);