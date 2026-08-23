<?php

/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
 **************************************************************************/

// ── Session ─────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Role & auth state ───────────────────────────────────────────────
$_validRoles = array(
    CLINIC_ROLE_GUEST,
    CLINIC_ROLE_PATIENT,
    CLINIC_ROLE_ADMIN,
    CLINIC_ROLE_DOCTOR,
    CLINIC_ROLE_RECEPTIONIST,
    CLINIC_ROLE_CASHIER,
    CLINIC_ROLE_PHARMACIST
);

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower(trim((string)$_SESSION['clinic_role'])) : CLINIC_ROLE_GUEST;
if ($currentRole === CLINIC_ROLE_PHARMACY_ALIAS) {
    $currentRole = CLINIC_ROLE_PHARMACIST;
}
if (!in_array($currentRole, $_validRoles, true)) {
    $currentRole = CLINIC_ROLE_GUEST;
}
$isLoggedIn = ($clinicUserId > 0);
if (!$isLoggedIn) {
    $currentRole = CLINIC_ROLE_GUEST;
}
$_SESSION['clinic_role'] = $currentRole;

$_currentUserName = !empty($_SESSION['clinic_full_name']) ? trim((string)$_SESSION['clinic_full_name']) : '';

// Load clinic user info object (can cho checkPermission trong module)
global $clinicUserInfo;
$clinicUserInfo = null;
if ($clinicUserId > 0) {
    if (!class_exists('ClinicUsers', false)) {
        include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
    }
    $_tmpUsers = new ClinicUsers();
    $_tmpRow = $_tmpUsers->getObject($clinicUserId, 'id');
    if ($_tmpRow instanceof ClinicUserInfo) {
        $clinicUserInfo = $_tmpRow;
    }
}

// ── Build extra sidebar items from permissions ───────────────────────
$_extraItems = array();
if ($clinicUserInfo instanceof ClinicUserInfo && !$clinicUserInfo->isClinicAdmin()) {
    $_sidebarMap = array(
        'appointments'              => array('page' => 'appointments', 'label' => 'Lịch hẹn', 'icon' => 'fa-solid fa-calendar-check'),
        'patients'                  => array('page' => 'patients', 'label' => 'Bệnh nhân', 'icon' => 'fa-solid fa-hospital-user'),
        'patient-new'               => array('page' => 'patient-new', 'label' => 'Thêm bệnh nhân', 'icon' => 'fa-solid fa-user-plus'),
        'doctors'                   => array('page' => 'doctors', 'label' => 'Bác sĩ', 'icon' => 'fa-solid fa-user-doctor'),
        'diseases'                  => array('page' => 'diseases', 'label' => 'Bệnh (ICD-10)', 'icon' => 'fa-solid fa-virus'),
        'drugs'                     => array('page' => 'drugs', 'label' => 'Thuốc', 'icon' => 'fa-solid fa-pills'),
        'drug-categories'           => array('page' => 'drug-categories', 'label' => 'Nhóm thuốc', 'icon' => 'fa-solid fa-layer-group'),
        'specialties'               => array('page' => 'specialties', 'label' => 'Chuyên khoa', 'icon' => 'fa-solid fa-stethoscope'),
        'timeslots'                 => array('page' => 'timeslots', 'label' => 'Khung giờ', 'icon' => 'fa-solid fa-clock'),
        'doctor-weekdays'           => array('page' => 'doctor-weekdays', 'label' => 'Ngày làm BS', 'icon' => 'fa-regular fa-calendar'),
        'doctor-slot-blocks'        => array('page' => 'doctor-slot-blocks', 'label' => 'Chặn ca BS', 'icon' => 'fa-solid fa-calendar-xmark'),
        'degree-prices'             => array('page' => 'degree-prices', 'label' => 'Mức phí học vị', 'icon' => 'fa-solid fa-graduation-cap'),
        'public-holidays'           => array('page' => 'public-holidays', 'label' => 'Ngày lễ', 'icon' => 'fa-solid fa-calendar-day'),
        'settings'                  => array('page' => 'settings', 'label' => 'Cài đặt', 'icon' => 'fa-solid fa-gear'),
        'reports'                   => array('page' => 'reports', 'label' => 'Báo cáo', 'icon' => 'fa-solid fa-chart-bar'),
        'audit-log'                 => array('page' => 'audit-log', 'label' => 'Audit Log', 'icon' => 'fa-solid fa-shield-halved'),
        'drug-disease-map'          => array('page' => 'drug-disease-map', 'label' => 'Map thuốc-bệnh', 'icon' => 'fa-solid fa-diagram-project'),
        'special-booking-approval'  => array('page' => 'special-booking-approval', 'label' => 'Duyệt đặc biệt', 'icon' => 'fa-solid fa-clipboard-check'),
        'advance'                   => array('page' => 'advance', 'label' => 'Tạm ứng', 'icon' => 'fa-solid fa-hand-holding-dollar'),
        'billing'                   => array('page' => 'billing', 'label' => 'Thanh toán', 'icon' => 'fa-solid fa-file-invoice-dollar'),
        'checkin'                   => array('page' => 'checkin', 'label' => 'Check-in', 'icon' => 'fa-solid fa-qrcode'),
        'dispensing'                => array('page' => 'dispensing', 'label' => 'Phát thuốc', 'icon' => 'fa-solid fa-capsules'),
        'examination'               => array('page' => 'examination', 'label' => 'Khám bệnh', 'icon' => 'fa-solid fa-notes-medical'),
        'expiring'                  => array('page' => 'expiring', 'label' => 'Hết hạn', 'icon' => 'fa-regular fa-calendar-xmark'),
        'insurance'                 => array('page' => 'insurance', 'label' => 'Bảo hiểm y tế', 'icon' => 'fa-solid fa-shield-heart'),
        'history'                   => array('page' => 'history', 'label' => 'Lịch sử thanh toán', 'icon' => 'fa-solid fa-clock-rotate-left'),
        'inventory'                 => array('page' => 'inventory', 'label' => 'Tồn kho', 'icon' => 'fa-solid fa-boxes-stacked'),
        'low-stock'                 => array('page' => 'low-stock', 'label' => 'Sắp hết hàng', 'icon' => 'fa-solid fa-triangle-exclamation'),
        'pending'                   => array('page' => 'pending', 'label' => 'Chờ thanh toán', 'icon' => 'fa-solid fa-clock'),
        'prescriptions'             => array('page' => 'prescriptions', 'label' => 'Đơn thuốc', 'icon' => 'fa-solid fa-prescription'),
        'queue'                     => array('page' => 'queue', 'label' => 'Hàng chờ', 'icon' => 'fa-solid fa-list-ol'),
        'stock-in'                  => array('page' => 'stock-in', 'label' => 'Nhập kho', 'icon' => 'fa-solid fa-truck-ramp-box'),
        'walk-in'                   => array('page' => 'walk-in', 'label' => 'Đăng ký tại chỗ', 'icon' => 'fa-solid fa-person-walking-arrow-right'),
        'debt'                      => array('page' => 'debt', 'label' => 'Công nợ', 'icon' => 'fa-solid fa-file-invoice-dollar'),
    );

    $_roleDefaultFeatures = array(
        'doctor'       => array('dashboard', 'queue', 'appointments', 'patients', 'examination', 'prescriptions', 'reports', 'diseases', 'drugs', 'profile'),
        'receptionist' => array('dashboard', 'checkin', 'queue', 'appointments', 'walk-in', 'patients', 'patient-new', 'doctors'),
        'cashier'      => array('dashboard', 'billing', 'pending', 'history', 'advance', 'insurance', 'reports'),
        'pharmacist'   => array('dashboard', 'prescriptions', 'dispensing', 'inventory', 'stock-in', 'low-stock', 'expiring', 'drugs', 'drug-categories', 'reports'),
        'patient'      => array('dashboard', 'book', 'appointments', 'records', 'prescriptions', 'test-results', 'notifications', 'profile'),
    );
    $_roleDefaults = isset($_roleDefaultFeatures[$currentRole]) ? $_roleDefaultFeatures[$currentRole] : array();

    foreach ($_sidebarMap as $_fk => $_info) {
        if (in_array($_fk, $_roleDefaults, true)) {
            continue;
        }
        if ((int)$clinicUserInfo->getPermission($_fk, 'view') === 1) {
            $_extraItems[] = array(
                'page'   => $_info['page'],
                'label'  => $_info['label'],
                'icon'   => $_info['icon'],
                'active' => $_fk,
            );
        }
    }
}
$template->assign('extra_menu_items', $_extraItems);

// ── Template context ────────────────────────────────────────────────
include_once(ROOT_PATH . 'classes/dao/templates.class.php');
$templates = new Templates();
$estores   = new EStores();
$estore    = $estores->getObject(1);

$lang = strtolower(trim((string)($request->element('lang')
    ?: (preg_match('#^/en(?:/|$)#', $_SERVER['REQUEST_URI'] ?? '') ? 'en' : ''))));
if (!$lang && isset($_SESSION['clinic_lang'])) {
    $lang = $_SESSION['clinic_lang'];
}
if (!$lang) {
    $lang = 'vn';
}
$messages = array();
$_SESSION['clinic_lang'] = $lang;
if ($lang === 'en') {
    include ROOT_PATH . 'languages/en.php';
} else {
    include ROOT_PATH . 'languages/vn.php';
}
$template->assign('lang', $lang);
$template->assign('messages', $messages);

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$templateId  = $estore ? $estore->getProperty('domain_template_id') : 0;
$userTemplate = $templates->getTemplateFolderFromId($templateId);

if ($request->element('template')) {
    $_SESSION['template'] = trim((string)$request->element('template'));
}

if ($act === 'verify-clinic-email') {
    $userTemplate = 'clinic';
    $_SESSION['template'] = 'clinic';
}
elseif (isset($_SESSION['template']) && $_SESSION['template']) {
    $userTemplate = trim((string)$_SESSION['template']);
}



if (!$userTemplate) {
    $userTemplate = 'clinic';
}

/*
 * Cổng clinic (op=clinic) luôn dùng template clinic, tránh bị kẹt template clinic_admin
 * khi ngườii dùng vừa thoát khỏi admin portal hoặc session template chưa reset.
 */
if ($userTemplate === 'clinic_admin') {
    $userTemplate = 'clinic';
}
$_SESSION['template'] = $userTemplate;

$tplBase = ROOT_PATH . TEMPLATE_PATH . '/';
if (!is_dir($tplBase . $userTemplate) || !is_file($tplBase . $userTemplate . '/index.tpl.html')) {
    foreach (array('clinic', STANDARD_TEMPLATE, 'default') as $candidate) {
        if ($candidate && is_dir($tplBase . $candidate) && is_file($tplBase . $candidate . '/index.tpl.html')) {
            $userTemplate = $candidate;
            break;
        }
    }
}
if (!$userTemplate) {
    $userTemplate = 'default';
}
$_SESSION['template'] = $userTemplate;

$template_dir[] = $tplBase . $userTemplate . '/';
$template->assign('userTemplate', $userTemplate);
$template->assign('clinic_user_id', $clinicUserId);
$template->assign('current_user_role', $currentRole);
$template->assign('current_user_name', $_currentUserName);

$notificationCount = 0;
if ($clinicUserId > 0) {
    include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');
    $notificationsDao = new ClinicNotifications();
    $notificationCount = (int)$notificationsDao->countUnread($clinicUserId);
}
$template->assign('notification_count', $notificationCount);

$crpg = getCurrentPage();
$template->assign('crpg', $crpg);
$currentUrlx = getCurrentUrlNoLang($crpg, DOMAIN);
$template->assign('currentUrlx1', PROTOCOL . DOMAIN . '/' . ltrim($currentUrlx, '/'));
$template->assign('rootUrl', PROTOCOL . DOMAIN);
$template->assign('estore', $estore);

// ── Auth gate: chan truy cap trang yeu cau login ──────────────────
$_publicRoutes = array(
    'login',
    'signin',
    'forgetpass',
    'resetpassword',
    'verifyuser',
    'verify-clinic-email',
    'index',
    'intro',
    'contact',
    'services',
    'doctors',
    'search',
    'appointments',
    'appointment-pay',
    'details',
    'terms',
    'privacy',
    'accessdenied',
    'sitemap',
    '404',
);
if (!$isLoggedIn && $act && !in_array($act, $_publicRoutes, true)) {
    header('Location: /login');
    exit;
}

// ── Logout ──────────────────────────────────────────────────────────
if ($act === 'logout') {
    $logUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
    unset(
        $_SESSION['clinic_user_id'],
        $_SESSION['clinic_role'],
        $_SESSION['clinic_full_name'],
        $_SESSION['clinic_portal_level'],
        $_SESSION['clinic_portal_level_schema'],
        $_SESSION['store_customerId'],
        $_SESSION['clinic_admin_authenticated']
    );
    $_SESSION['template'] = 'clinic';
    header('Location: /login');
    exit;
}

// ── Flash messages từ clinicRedirect ────────────────────────────────
if (isset($_SESSION['flash_success'])) {
    $template->assign('success_message', $_SESSION['flash_success']);
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_errors'])) {
    $template->assign('error_message', is_array($_SESSION['flash_errors']) ? implode('<br>', array_unique($_SESSION['flash_errors'])) : (string)$_SESSION['flash_errors']);
    unset($_SESSION['flash_errors']);
}

// ── Dispatch ────────────────────────────────────────────────────────
if ($act) {
    // Middleware route clinic: kiểm tra quyền trước khi include module theo act.
    if (function_exists('clinicPermissionGuardRoute')) {
        clinicPermissionGuardRoute('clinic', $act, '', false);
    }

    // Chỉ include module khi file tồn tại để tránh warning/fatal error nếu act sai.
    $moduleFile = ROOT_PATH . 'modules/clinic/' . strtolower($act) . '.module.php';
    if (is_file($moduleFile)) {
        include_once($moduleFile);
    } else {
        $templateFile = '404.tpl.html';
        if (!is_file($tplBase . $userTemplate . '/' . $templateFile)) {
            header('Location: /404');
            exit;
        }
    }
}

// Fallback: neu templateFile van la 'index.tpl.html' (default) nhung act khong phai index
if (isset($templateFile) && $templateFile === 'index.tpl.html' && $act && $act !== 'index') {
    $tpl = $act . '.tpl.html';
    if (isset($tplBase) && is_file($tplBase . $userTemplate . '/' . $tpl)) {
        $templateFile = $tpl;
    }
}

$CustomerId = isset($_SESSION['store_customerId']) ? (int)$_SESSION['store_customerId'] : 0;
$template->assign('CustomerId', $CustomerId);
