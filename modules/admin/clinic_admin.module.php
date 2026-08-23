<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/clinic_admin/sessions.inc.php';

if ($op === 'login') {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$clinicRole = strtolower(trim((string)($_SESSION['clinic_role'] ?? '')));

if ($clinicUserId <= 0 || ($clinicRole !== CLINIC_ROLE_ADMIN && !adminClinicUsersIsStaffRole($clinicRole))) {
    header('Location: /' . clinicAdminScript());
    exit;
}

global $clinicUserInfo;
if (!class_exists('ClinicUsers', false)) {
    include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
}
$tmpUsers = new ClinicUsers();
$freshUser = $tmpUsers->getObject($clinicUserId, 'id');
if ($freshUser instanceof ClinicUserInfo) {
    $clinicUserInfo = $freshUser;
    $template->assign('authClinicUser', $clinicUserInfo);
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

$act = isset($act) ? strtolower(trim((string)$act)) : '';
$mod = isset($mod) ? strtolower(trim((string)$mod)) : '';

if ($act === '' && isset($_REQUEST['act'])) {
    $act = strtolower(trim((string)$_REQUEST['act']));
}

if ($mod === '' && isset($_REQUEST['mod'])) {
    $mod = strtolower(trim((string)$_REQUEST['mod']));
}

/* Convert legacy ?action= query param to $mod (e.g. action=create -> mod=add) */
$__originalAction = '';
if ($mod === '' && isset($_GET['action'])) {
    $legacyAction = strtolower(trim((string)$_GET['action']));
    if ($legacyAction !== '') {
        $__originalAction = $legacyAction;
        $mod = clinicRouteLegacyActionToMod($legacyAction);
    }
}

/* Special: manage?mod=userspermission -> users+permission */
if ($act === 'manage' && $mod === 'userspermission') {
    $act = 'users';
    $mod = 'permission';
}

/* Set admin template context before any standalone/module render */
if (function_exists('adminClinicSetTemplateContext')) {
    adminClinicSetTemplateContext($template);
}

/* Common template variables needed by layout (sidebar/footer) */
$template->assign('csrf_token', clinicGetCsrfToken());
$_realRole = ($clinicRole !== '' && $clinicRole !== CLINIC_ROLE_GUEST) ? $clinicRole : CLINIC_ROLE_ADMIN;
$template->assign('current_user_role', $_realRole);
$template->assign('current_user_name', trim((string)($_SESSION['clinic_full_name'] ?? $_SESSION['clinic_user_name'] ?? 'Admin')));
$template->assign('active_page', $act);
$template->assign('notification_count', 0);
if (isset($amessages) && is_array($amessages)) $template->assign('amessages', $amessages);
if (isset($messages) && is_array($messages)) $template->assign('messages', $messages);

/* Fallback: if no manage module, try clinic front module */
if ($act !== '') {
    $_clinicAdminStandalone = ROOT_PATH . 'modules/clinic_admin/' . strtolower($act) . '.module.php';
    if (is_file($_clinicAdminStandalone)) {
        include_once $_clinicAdminStandalone;
        return;
    }

    $_testFile = ROOT_PATH . 'modules/clinic_admin/manage/' . strtolower($act . ($mod ? $mod : 'list')) . '.module.php';
    if (!is_file($_testFile) && is_file(ROOT_PATH . 'modules/clinic/' . $act . '.module.php')) {
        // Middleware admin fallback: route admin dùng module clinic vẫn phải kiểm tra quyền.
        if (function_exists('clinicPermissionGuardRoute')) {
            clinicPermissionGuardRoute('clinic_admin', $act, 'list', false);
        }
        adminClinicSetTemplateContext($template);
        $template->assign('current_user_role', ($clinicRole !== '' && $clinicRole !== CLINIC_ROLE_GUEST) ? $clinicRole : CLINIC_ROLE_ADMIN);
        $template->assign('current_user_name', trim((string)($_SESSION['clinic_full_name'] ?? $_SESSION['clinic_user_name'] ?? 'Admin')));
        $template->assign('active_page', $act);
        $template->assign('admin_clinic_action', 'list');
        $template->assign('notification_count', 0);
        $templateFile = $act . '.tpl.html';
        if (!is_file(ROOT_PATH . 'templates/clinic_admin/' . $templateFile)) {
            $templateFile = 'dashboard.tpl.html';
        }
        $GLOBALS['_clinic_manage_data_only'] = 1;
        include_once ROOT_PATH . 'modules/clinic/' . $act . '.module.php';
        unset($GLOBALS['_clinic_manage_data_only']);
        return;
    }
}

/* Default act */
if ($act === '') {
    $act = 'dashboard';
}
if ($mod === '') {
    $mod = 'list';
}

/* Build module path: act + mod */
$file = strtolower($act . $mod);
$modulePath = ROOT_PATH . 'modules/clinic_admin/manage/' . $file . '.module.php';

/* Map action to template value */
$__displayAction = $__originalAction !== '' ? $__originalAction : $mod;
if ($__displayAction === 'create') { $__displayAction = 'add'; }
if ($__displayAction === 'clean') { $__displayAction = 'cleantrash'; }
$template->assign('admin_clinic_action', $__displayAction);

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
    );

    $_roleDefaultFeatures = array(
        'doctor'       => array('dashboard', 'queue', 'appointments', 'patients', 'examination', 'prescriptions', 'reports', 'diseases', 'drugs', 'profile'),
        'receptionist' => array('dashboard', 'checkin', 'queue', 'appointments', 'walk-in', 'patients', 'patient-new', 'doctors'),
        'cashier'      => array('dashboard', 'billing', 'pending', 'history', 'advance', 'insurance', 'reports'),
        'pharmacist'   => array('dashboard', 'prescriptions', 'dispensing', 'inventory', 'stock-in', 'low-stock', 'expiring', 'drugs', 'drug-categories', 'reports'),
        'patient'      => array('dashboard', 'book', 'appointments', 'records', 'prescriptions', 'test-results', 'notifications', 'profile'),
    );
    $_roleDefaults = isset($_roleDefaultFeatures[$clinicRole]) ? $_roleDefaultFeatures[$clinicRole] : array();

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

$templateFile = $act . '.tpl.html';
if (!is_file(ROOT_PATH . 'templates/clinic_admin/' . $templateFile)) {
    $templateFile = 'dashboard.tpl.html';
}

if (is_file($modulePath)) {
    include_once $modulePath;
} else if ($mod !== 'list') {
    $fallbackPath = ROOT_PATH . 'modules/clinic_admin/manage/' . $act . 'list.module.php';
    if (is_file($fallbackPath)) {
        include_once $fallbackPath;
    }
}
