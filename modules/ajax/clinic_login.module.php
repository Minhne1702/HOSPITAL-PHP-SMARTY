<?php

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');


$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

$result = clinicApiLoginCheck($username, $password);

if (!$result['success']) {
    exit(json_encode(array(
        'success' => false,
        'field' => $result['field'],
        'message' => $result['message']
    ), JSON_UNESCAPED_UNICODE));
}

$user = $result['user'];

include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'includes/admin/functions.inc.php');
$role = strtolower(trim((string)$user->getRole()));
$mfaEnabled = clinicMfaDoctorEnabled();

if ($role === CLINIC_ROLE_DOCTOR && $mfaEnabled) {
    $token = clinicMfaCreateToken($user->getId(), 'email');

    sendClinicMfaMail($user->getEmail(),$user->getFullName(),$token);
    $_SESSION['mfa_pending_user_id']   = $user->getId();
    $_SESSION['mfa_pending_role']      = $user->getRole();
    $_SESSION['mfa_pending_full_name'] = $user->getFullName();
    $_SESSION['mfa_pending_email']     = $user->getEmail();
    $_SESSION['mfa_pending_phone']     = $user->getPhone();


    exit(json_encode(array(
        'success' => true,
        'field' => '',
        'message' => 'Vui lòng nhập mã xác thực MFA.',
        'mfa_required' => true,
        'redirect' => '/mfa-verify'
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

$_SESSION['clinic_user_id']   = $user->getId();
$_SESSION['clinic_role']      = $user->getRole();
$_SESSION['clinic_full_name'] = $user->getFullName();
$_SESSION['clinic_email']     = $user->getEmail();
$_SESSION['clinic_phone']     = $user->getPhone();

exit(json_encode(array(
    'success' => true,
    'field' => '',
    'message' => $result['message'],
    'redirect' => '/dashboard'
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>