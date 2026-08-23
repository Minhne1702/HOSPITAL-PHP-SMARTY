<?php
/*************************************************************************
Diseases Delete - Soft Delete
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('diseases', 'delete');

include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseaseinfo.class.php';

$listUrl  = clinicEntityReturnUrl('diseases', '', 'op=clinic_admin&act=diseases&mod=list');
$addUrl   = clinicEntityReturnUrl('diseases', 'action=create', 'op=clinic_admin&act=diseases&mod=add');
$cleanUrl = clinicEntityReturnUrl('diseases', 'action=cleantrash', 'op=clinic_admin&act=diseases&mod=cleantrash');

$template->assign('topNav', array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_diseases'] ?? 'Quản lý bệnh' => $listUrl,
    $amessages['delete_item'] ?? 'Xóa' => ''
));

$template->assign('listTabs', array(
    'Danh sách' => $listUrl,
    'Thêm mới' => $addUrl,
    'Dọn rác'  => $cleanUrl
));
$template->assign('currentTab', 1);

$dao = new ClinicDiseases();
$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
        'diseases',
        'notice=delete-fail',
        'op=clinic_admin&act=diseases&mod=list&notice=delete-fail'
    );
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    clinicEntityReturnRedirect(
        'diseases',
        'notice=delete-fail',
        'op=clinic_admin&act=diseases&mod=list&notice=delete-fail'
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $confirm = (int)($_POST['confirm_delete'] ?? 0);

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        clinicEntityReturnRedirect(
            'diseases',
            'notice=delete-fail',
            'op=clinic_admin&act=diseases&mod=list&notice=delete-fail'
        );
    }

    $upd = new ClinicDiseaseInfo(
        (int)$obj->getCategoryId(),
        trim((string)$obj->getIcdCode()),
        trim((string)$obj->getDiseaseName()),
        trim((string)$obj->getDescription()),
        trim((string)$obj->getCommonSymptoms()),
        -1,
        method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
        method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
        method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
        $itemId
    );

    if ($dao->updateData($upd, $itemId)) {
        clinicEntityReturnRedirect(
            'diseases',
            'notice=delete-success',
            'op=clinic_admin&act=diseases&mod=list&notice=delete-success'
        );
    }

    clinicEntityReturnRedirect(
        'diseases',
        'notice=delete-fail',
        'op=clinic_admin&act=diseases&mod=list&notice=delete-fail'
    );
}

if (!$template->getTemplateVars('disease_delete_action')) {
    $template->assign(
        'disease_delete_action',
        '/admin.php?op=clinic_admin&act=diseases&mod=delete&id=' . $itemId
    );
}

if (!$template->getTemplateVars('disease_back_url')) {
    $template->assign(
        'disease_back_url',
        '/admin.php?op=clinic_admin&act=diseases&mod=list'
    );
}

$template->assign('id', $itemId);
$template->assign('item', diseaseDeleteToArray($obj));
$template->assign('admin_clinic_action', 'delete');

function diseaseDeleteToArray($obj)
{
    return array(
        'id'             => (int)$obj->getId(),
        'icd_code'        => trim((string)$obj->getIcdCode()),
        'name'            => trim((string)$obj->getDiseaseName()),
        'disease_name'    => trim((string)$obj->getDiseaseName()),
        'category_id'     => (int)$obj->getCategoryId(),
        'description'     => trim((string)$obj->getDescription()),
        'symptoms'        => trim((string)$obj->getCommonSymptoms()),
        'common_symptoms' => trim((string)$obj->getCommonSymptoms()),
        'is_active'       => (int)$obj->getIsActive(),
        'slug'            => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
    );
}

$templateFile = 'diseases.tpl.html';
?>