<?php
$templateFile = 'specialties.tpl.html';
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo;
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$_roleSp = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';

if ($clinicUserId <= 0) {
    return;
}

/*
 * Đảm bảo cổng staff luôn dùng template clinic, không bị kẹt clinic_admin.
 */
$_SESSION['template'] = 'clinic';
$userTemplate = 'clinic';
$template_dir = array(ROOT_PATH . TEMPLATE_PATH . '/clinic/');
$template->assign('userTemplate', 'clinic');

$clinicUserInfo->checkPermission('specialties', 'view');

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('specialties', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('specialties', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('specialties', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('specialties', 'clean') === 1;

$action = strtolower(trim((string)(isset($_GET['action']) ? $_GET['action'] : '')));
$spId_req = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($action === 'create') {
    $clinicUserInfo->checkPermission('specialties', 'add');

    $_GET['mod'] = 'add';
    $template->assign('admin_clinic_action', 'add');
    $template->assign('specialty_form_action', '/specialties?action=create');
    $template->assign('specialty_back_url', '/specialties');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/specialtiesadd.module.php';
    return;
}

if ($action === 'edit' && $spId_req > 0) {
    $clinicUserInfo->checkPermission('specialties', 'edit');

    $_GET['id'] = $spId_req;
    $_GET['mod'] = 'edit';
    $template->assign('admin_clinic_action', 'edit');
    $template->assign('specialty_form_action', '/specialties?action=edit&id=' . $spId_req);
    $template->assign('specialty_back_url', '/specialties');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/specialtiesedit.module.php';
    return;
}

if ($action === 'delete' && $spId_req > 0) {
    $clinicUserInfo->checkPermission('specialties', 'delete');

    $_GET['id'] = $spId_req;
    $_GET['mod'] = 'delete';
    $template->assign('admin_clinic_action', 'delete');
    $template->assign('specialty_delete_action', '/specialties?action=delete&id=' . $spId_req);
    $template->assign('specialty_back_url', '/specialties');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/specialtiesdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    $clinicUserInfo->checkPermission('specialties', 'clean');

    $_GET['mod'] = 'cleantrash';
    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('specialty_cleantrash_url', '/specialties?action=cleantrash');
    $template->assign('specialty_restore_url', '/specialties?action=cleantrash');
    $template->assign('specialty_back_url', '/specialties');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/specialtiescleantrash.module.php';
    return;
}

$template->assign('can_add',    $canAdd ? 1 : 0);
$template->assign('can_edit',   $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean',  $canClean ? 1 : 0);

$notice = strtolower(trim((string)(isset($_GET['notice']) ? $_GET['notice'] : '')));

$noticeMap = array(
    'add-success'    => array('success', $amessages['clinic_specialty_add_success'] ?? 'Thêm chuyên khoa thành công.'),
    'add-fail'       => array('error',   $amessages['clinic_specialty_add_fail'] ?? 'Không thể thêm chuyên khoa.'),
    'edit-success'   => array('success', $amessages['clinic_specialty_edit_success'] ?? 'Cập nhật chuyên khoa thành công.'),
    'edit-fail'      => array('error',   $amessages['clinic_specialty_edit_fail'] ?? 'Không thể cập nhật chuyên khoa.'),
    'delete-success' => array('success', $amessages['clinic_specialty_delete_success'] ?? 'Đã ẩn chuyên khoa.'),
    'delete-fail'    => array('error',   $amessages['clinic_specialty_delete_fail'] ?? 'Không thể ẩn chuyên khoa.'),
    'restore-success'=> array('success', $amessages['clinic_specialty_restore_success'] ?? 'Khôi phục chuyên khoa thành công.'),
    'restore-fail'   => array('error',   $amessages['clinic_specialty_restore_fail'] ?? 'Không thể khôi phục chuyên khoa.'),
    'clean-success'  => array('success', $amessages['clinic_specialty_clean_success'] ?? 'Đã xóa vĩnh viễn chuyên khoa.'),
    'clean-fail'     => array('error',   $amessages['clinic_specialty_clean_fail'] ?? 'Không thể xóa vĩnh viễn chuyên khoa.'),
);

if ($notice !== '' && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

$template->assign('admin_clinic_action', 'list');

include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

$spDao    = new ClinicSpecialtys();
$docDao   = new ClinicDoctors();

$spObjects = $spDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 200);
$specialties = array();
if ($spObjects && is_array($spObjects)) {
    foreach ($spObjects as $sp) {
        $spId = (int)$sp->getId();
        $docCount = $docDao->countItems('id', "specialty = '$spId' AND is_active = 1");
        $specialties[] = array(
            'id'          => $spId,
            'name'         => (string)$sp->getName(),
            'description'  => (string)$sp->getDescription(),
            'doctor_count' => (int)$docCount,
        );
    }
}

$template->assign('specialties', $specialties);
