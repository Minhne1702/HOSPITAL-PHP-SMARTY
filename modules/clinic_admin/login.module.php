<?php
/*************************************************************************
Clinic Admin Login
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

$templateFolder = 'clinic_admin/';
$userTemplate = 'clinic_admin';
$templateFile = 'login.tpl.html';
if ($template) {
	$template->assign('userTemplate', $userTemplate);
	if (function_exists('clinicGetCsrfToken')) {
		$template->assign('csrf_token', clinicGetCsrfToken());
	}
}

if (!function_exists('clinicAdminNormalizeRoleFromLogin')) {
	function clinicAdminNormalizeRoleFromLogin($rawRole)
	{
		$role = strtolower(trim((string)$rawRole));
		if ($role === CLINIC_ROLE_PHARMACY_ALIAS) {
			$role = CLINIC_ROLE_PHARMACIST;
		}
		$allowedRoles = array(CLINIC_ROLE_ADMIN, CLINIC_ROLE_DOCTOR, CLINIC_ROLE_PATIENT, CLINIC_ROLE_PHARMACIST, CLINIC_ROLE_RECEPTIONIST, CLINIC_ROLE_CASHIER);
		if (!in_array($role, $allowedRoles, true)) {
			return CLINIC_ROLE_PATIENT;
		}
		return $role;
	}
}

$clinicUsers = new ClinicUsers();
$errorMessage = '';
$form = array('username' => '');

$currentRole = strtolower(trim((string)($_SESSION['clinic_role'] ?? '')));
$isClinicAdminSession = !empty($_SESSION['clinic_admin_authenticated']) && !empty($_SESSION['clinic_user_id']) && $currentRole === CLINIC_ROLE_ADMIN;
	if (!empty($_SESSION['userId']) || $isClinicAdminSession) {
		header('Location: /admin/dashboard');
		exit;
	}

	if (!empty($_SESSION['clinic_user_id']) && !$isClinicAdminSession && $currentRole !== '' && $currentRole !== CLINIC_ROLE_GUEST && $currentRole !== CLINIC_ROLE_ADMIN) {
		header('Location: /admin/dashboard');
		exit;
	}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (function_exists('clinicRequireCsrf')) {
		clinicRequireCsrf();
	}
	$loginInput = trim((string)($_POST['username'] ?? $_POST['email'] ?? ''));
	$password = (string)($_POST['password'] ?? '');
	$form['username'] = $loginInput;

	if ($loginInput === '' || $password === '') {
		$errorMessage = 'Vui long nhap day du tai khoan va mat khau.';
	} else {
		$user = '';
		if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
			$user = $clinicUsers->getByEmail(strtolower($loginInput));
		} elseif (preg_match('/^(0|\\+84)[0-9]{9,10}$/', $loginInput)) {
			$user = $clinicUsers->getByPhone($loginInput);
		} else {
			$user = $clinicUsers->getObject($loginInput, 'full_name');
			if (!$user) {
				$safePrefix = strtolower($loginInput);
				$byEmailPrefix = $clinicUsers->getObjects(1, "LOWER(email) LIKE '" . addslashes($safePrefix) . "@%'", array('id' => 'ASC'), 1);
				if ($byEmailPrefix && is_array($byEmailPrefix) && !empty($byEmailPrefix[0])) {
					$user = $byEmailPrefix[0];
				}
			}
		}

		if (!$user) {
			$errorMessage = 'Tai khoan khong ton tai.';
			clinicWriteAuditLog(0, 'login_failed', 'user', 0, json_encode(array(
				'input' => substr($loginInput, 0, 100),
				'reason' => 'account_not_found',
				'error' => $errorMessage
			), JSON_UNESCAPED_UNICODE));
		} elseif ((int)$user->getIsActive() !== 1) {
			$errorMessage = 'Tai khoan dang bi khoa hoac chua kich hoat.';
			clinicWriteAuditLog((int)$user->getId(), 'login_failed', 'user', (int)$user->getId(), json_encode(array(
				'input' => substr($loginInput, 0, 100),
				'reason' => 'account_disabled',
				'error' => $errorMessage
			), JSON_UNESCAPED_UNICODE));
		} else {
			$storedHash = (string)$user->getPasswordHash();
			$isPasswordValid = function_exists('clinicVerifyPassword')
				? clinicVerifyPassword($password, $storedHash)
				: password_verify($password, $storedHash);

			if (!$isPasswordValid) {
				$errorMessage = 'Mat khau khong chinh xac.';
				clinicWriteAuditLog((int)$user->getId(), 'login_failed', 'user', (int)$user->getId(), json_encode(array(
					'input' => substr($loginInput, 0, 100),
					'reason' => 'wrong_password',
					'error' => $errorMessage
				), JSON_UNESCAPED_UNICODE));
			} else {
				$normalizedRole = clinicAdminNormalizeRoleFromLogin($user->getRole());
				if ($normalizedRole !== CLINIC_ROLE_ADMIN) {
					$errorMessage = 'Tai khoan khong co quyen truy cap trang quan tri.';
					clinicWriteAuditLog((int)$user->getId(), 'login_failed', 'user', (int)$user->getId(), json_encode(array(
						'input' => substr($loginInput, 0, 100),
						'reason' => 'not_admin',
						'role' => $normalizedRole,
						'error' => $errorMessage
					), JSON_UNESCAPED_UNICODE));
				} else {
					session_regenerate_id(true);
					unset($_SESSION['userId'], $_SESSION['userName'], $_SESSION['userType'], $_SESSION['adminId']);

					$_SESSION['clinic_user_id'] = (int)$user->getId();
					$_SESSION['clinic_role'] = CLINIC_ROLE_ADMIN;
					$_SESSION['clinic_admin_authenticated'] = 1;
					$_SESSION['clinic_user_name'] = (string)$user->getFullName();
					$_SESSION['clinic_full_name'] = (string)$user->getFullName();
					$_SESSION['clinic_user_email'] = (string)$user->getEmail();
					if (!function_exists('clinicPortalHydrateSessionLevel')) {
						include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
					}
					clinicPortalHydrateSessionLevel((int)$user->getId());

					clinicWriteAuditLog((int)$user->getId(), 'login', 'user', (int)$user->getId(), json_encode(array(
						'role' => CLINIC_ROLE_ADMIN,
						'success' => true
					), JSON_UNESCAPED_UNICODE));

					header('Location: /admin/dashboard');
					exit;
				}
			}
		}
	}
}

if ($errorMessage) {
	$template->assign('error_message', $errorMessage);
}
$template->assign('form', $form);

