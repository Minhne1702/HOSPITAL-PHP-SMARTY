<?php
/**
 * Admin-only login entry point.
 * Truy cập: /clinic_admin.php
 * Chỉ tài khoản có role = 'admin' mới được phép đăng nhập.
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__FILE__) . '/');
}

error_reporting(E_ALL);
ini_set('display_errors', FALSE);
ini_set('log_errors', TRUE);
ini_set('error_log', ROOT_PATH . 'debug/php_error.log');

// ── Bootstrap (giống index.php) ───────────────────────────────────────────────
include_once(ROOT_PATH . 'includes/constant.inc.php');
include_once(ROOT_PATH . 'classes/security/boot.class.php');
$boots = new Boot();

if (defined('MAINTENANCE') && MAINTENANCE) {
    header('Location: /maintenance.html');
    exit;
}
if (function_exists('date_default_timezone_set') && defined('TIME_ZONE')) {
    date_default_timezone_set(TIME_ZONE);
}

include_once(ROOT_PATH . 'includes/config.inc.php');
include_once(ROOT_PATH . 'includes/functions.inc.php');
include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/database/mysql.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_auditlogs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_auditloginfo.class.php');

$db = new DB();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['csrf_token'];

// ── Route ?op=manage → proper admin.php entry ─────────────────
if (!empty($_GET['op']) && $_GET['op'] === 'manage') {
    $act = $_GET['act'] ?? 'dashboard';
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    $qs = str_replace('op=manage', 'op=clinic_admin', $qs);
    header('Location: /admin.php?' . $qs);
    exit;
}

// Đã đăng nhập với role admin → vào admin dashboard
if (!empty($_SESSION['clinic_user_id']) && isset($_SESSION['clinic_role']) && $_SESSION['clinic_role'] === 'admin') {
    header('Location: /admin/dashboard');
    exit;
}

$error   = '';
$emailIn = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailIn  = trim((string)($_POST['email']    ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $postedCsrf = (string)($_POST['csrf_token'] ?? '');

    if ($postedCsrf === '' || !hash_equals($csrfToken, $postedCsrf)) {
        http_response_code(403);
        $error = 'Invalid CSRF token.';
    } elseif ($emailIn === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        $usersDao = new ClinicUsers();
        $user     = filter_var($emailIn, FILTER_VALIDATE_EMAIL)
                    ? $usersDao->getByEmail(strtolower($emailIn))
                    : $usersDao->getByPhone($emailIn);

        if (!$user) {
            $error = 'Tài khoản không tồn tại.';
        } elseif (strtolower(trim((string)$user->getRole())) !== 'admin') {
            $error = 'Chỉ tài khoản quản trị mới được phép đăng nhập tại đây.';
        } elseif ((int)$user->getIsActive() !== 1) {
            $error = 'Tài khoản đang bị khóa.';
        } else {
            $hash  = (string)$user->getPasswordHash();
            $valid = function_exists('clinicVerifyPassword')
                ? clinicVerifyPassword($password, $hash)
                : password_verify($password, $hash);

            if (!$valid) {
                $error = 'Mật khẩu không chính xác.';
                try {
                    $log = new ClinicAuditLogs();
                    $log->addData(new ClinicAuditLogInfo(
                        0, 'admin_login_failed', 'user', (int)$user->getId(),
                        (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                        (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
                        json_encode(array('email' => $emailIn, 'reason' => 'wrong_password')),
                        date('Y-m-d H:i:s')
                    ));
                } catch (Throwable $e) {}
            } elseif ((int)$user->getIsActive() !== 1) {
                if (method_exists($user, 'getVerifyToken') && $user->getVerifyToken() !== '') {
                    $error = 'Tài khoản chưa xác thực email. Vui lòng kiểm tra hộp thư đến để kích hoạt.';
                } else {
                    $error = 'Tài khoản đang bị khóa.';
                }
            } else {
                session_regenerate_id(true);
                unset($_SESSION['store_customerId'], $_SESSION['username']);
                $_SESSION['clinic_user_id']    = (int)$user->getId();
                $_SESSION['clinic_role']       = 'admin';
                $_SESSION['clinic_admin_authenticated'] = 1;
                $_SESSION['clinic_user_name']  = (string)$user->getFullName();
                $_SESSION['clinic_full_name']  = (string)$user->getFullName();
                $_SESSION['clinic_user_email'] = (string)$user->getEmail();
                $_SESSION['template']          = 'clinic_admin';

                try {
                    $log = new ClinicAuditLogs();
                    $log->addData(new ClinicAuditLogInfo(
                        (int)$user->getId(), 'admin_login', 'user', (int)$user->getId(),
                        (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                        (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
                        json_encode(array('email' => $emailIn)),
                        date('Y-m-d H:i:s')
                    ));
                } catch (Throwable $e) {}

                header('Location: /admin/dashboard');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản trị hệ thống — MedicalCare</title>
  <link rel="stylesheet" href="/templates/clinic/css/vendor/fontawesome/css/all.min.css?v=6.5.0">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #0f172a 100%);
      font-family: 'Segoe UI', sans-serif;
    }
    .card {
      background: #fff;
      border-radius: 16px;
      padding: 40px 36px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 24px 60px rgba(0,0,0,.4);
    }
    .card__header { text-align: center; margin-bottom: 28px; }
    .card__icon {
      width: 56px; height: 56px;
      background: #0f172a;
      border-radius: 14px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 14px;
    }
    .card__icon i { color: #fff; font-size: 24px; }
    .card__header h1 { font-size: 20px; color: #0f172a; font-weight: 700; }
    .card__header p  { font-size: 13px; color: #64748b; margin-top: 4px; }
    .alert {
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #b91c1c;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 13px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .form-group { margin-bottom: 18px; }
    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #374151;
      margin-bottom: 6px;
    }
    .input-wrap { position: relative; }
    .input-wrap i {
      position: absolute; left: 12px; top: 50%;
      transform: translateY(-50%);
      color: #94a3b8; font-size: 14px;
    }
    .input-wrap input {
      width: 100%;
      padding: 11px 12px 11px 36px;
      border: 1.5px solid #e2e8f0;
      border-radius: 8px;
      font-size: 14px;
      color: #1e293b;
      outline: none;
      transition: border-color .2s;
    }
    .input-wrap input:focus { border-color: #0f172a; }
    .btn {
      width: 100%;
      padding: 13px;
      background: #0f172a;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      transition: background .2s;
      margin-top: 8px;
    }
    .btn:hover { background: #1e3a5f; }
    .footer-note {
      text-align: center;
      margin-top: 20px;
      font-size: 12px;
      color: #94a3b8;
    }
  </style>
</head>
<body>
<div class="card">
  <div class="card__header">
    <div class="card__icon"><i class="fa-solid fa-shield-halved"></i></div>
    <h1>Quản trị hệ thống</h1>
    <p>Chỉ dành cho tài khoản quản trị viên</p>
  </div>

  <?php if ($error): ?>
  <div class="alert">
    <i class="fa-solid fa-circle-exclamation"></i>
    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
  </div>
  <?php endif; ?>

  <form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <div class="form-group">
      <label>Email quản trị</label>
      <div class="input-wrap">
        <i class="fa-regular fa-envelope"></i>
        <input type="email" name="email"
               value="<?= htmlspecialchars($emailIn, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="admin@example.com" required autofocus autocomplete="username">
      </div>
    </div>
    <div class="form-group">
      <label>Mật khẩu</label>
      <div class="input-wrap">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="password"
               placeholder="••••••••" required autocomplete="current-password">
      </div>
    </div>
    <button type="submit" class="btn">
      <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập quản trị
    </button>
  </form>

  <div class="footer-note">
    <i class="fa-solid fa-lock"></i> Mọi thao tác được ghi nhận vào audit log
  </div>
</div>
</body>
</html>
