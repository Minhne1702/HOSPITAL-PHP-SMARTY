<?php
/*************************************************************************
Diseases Clean Trash
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('diseases', 'clean');

include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';

$listUrl  = clinicEntityReturnUrl('diseases', '', 'op=clinic_admin&act=diseases&mod=list');
$addUrl   = clinicEntityReturnUrl('diseases', 'action=create', 'op=clinic_admin&act=diseases&mod=add');
$cleanUrl = clinicEntityReturnUrl('diseases', 'action=cleantrash', 'op=clinic_admin&act=diseases&mod=cleantrash');

$template->assign('topNav', array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_diseases'] ?? 'Quản lý bệnh' => $listUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => ''
));

$template->assign('listTabs', array(
    'Danh sách' => $listUrl,
    'Thêm mới' => $addUrl,
    'Dọn rác'  => $cleanUrl
));
$template->assign('currentTab', 3);

$dao = new ClinicDiseases();

$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục bệnh thành công.');
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', 'Không thể khôi phục bệnh.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn bệnh khỏi hệ thống.');
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', 'Không thể xóa vĩnh viễn bệnh.');
}

$itemId = (int)$request->element('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $do = strtolower(trim((string)($_POST['do'] ?? '')));

    if ($postId <= 0) {
        clinicEntityReturnRedirect(
            'diseases',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=diseases&mod=cleantrash&notice=clean-fail'
        );
    }

    $obj = $dao->getObject($postId);

    if (!$obj || (int)$obj->getIsActive() !== -1) {
        clinicEntityReturnRedirect(
            'diseases',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=diseases&mod=cleantrash&notice=clean-fail'
        );
    }

    if ($do === 'restore') {
        include_once ROOT_PATH . 'classes/dao/clinic_diseaseinfo.class.php';

        $upd = new ClinicDiseaseInfo(
            (int)$obj->getCategoryId(),
            trim((string)$obj->getIcdCode()),
            trim((string)$obj->getDiseaseName()),
            trim((string)$obj->getDescription()),
            trim((string)$obj->getCommonSymptoms()),
            1,
            method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
            method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
            method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
            $postId
        );

        if ($dao->updateData($upd, $postId)) {
            clinicEntityReturnRedirect(
                'diseases',
                'action=cleantrash&notice=restore-success',
                'op=clinic_admin&act=diseases&mod=cleantrash&notice=restore-success'
            );
        }

        clinicEntityReturnRedirect(
            'diseases',
            'action=cleantrash&notice=restore-fail',
            'op=clinic_admin&act=diseases&mod=cleantrash&notice=restore-fail'
        );
    }

    if ($do === 'confirm_delete') {
        $dao->delete("`id` = '$postId'");

        clinicEntityReturnRedirect(
            'diseases',
            'action=cleantrash&notice=clean-success',
            'op=clinic_admin&act=diseases&mod=cleantrash&notice=clean-success'
        );
    }

    clinicEntityReturnRedirect(
        'diseases',
        'action=cleantrash&notice=clean-fail',
        'op=clinic_admin&act=diseases&mod=cleantrash&notice=clean-fail'
    );
}

if (!$template->getTemplateVars('disease_cleantrash_url')) {
    $template->assign(
        'disease_cleantrash_url',
        '/admin.php?op=clinic_admin&act=diseases&mod=cleantrash'
    );
}

if (!$template->getTemplateVars('disease_restore_url')) {
    $template->assign(
        'disease_restore_url',
        '/admin.php?op=clinic_admin&act=diseases&mod=cleantrash'
    );
}

if (!$template->getTemplateVars('disease_back_url')) {
    $template->assign(
        'disease_back_url',
        '/admin.php?op=clinic_admin&act=diseases&mod=list'
    );
}

if ($itemId > 0) {
    $obj = $dao->getObject($itemId);

    if (!$obj) {
        $template->assign('error_message', 'Không tìm thấy bệnh trong thùng rác.');
    } elseif ((int)$obj->getIsActive() !== -1) {
        $template->assign('error_message', 'Bệnh này chưa nằm trong thùng rác nên không thể xóa hẳn.');
    } else {
        $template->assign('item', diseaseTrashToArray($obj));
        $template->assign('id', $itemId);
        $template->assign('confirm_clean', 1);
    }
}

$trashObjects = $dao->getObjects(
    1,
    "`is_active` = -1",
    array('id' => 'DESC'),
    1000
);

$trashItems = array();

if ($trashObjects && is_array($trashObjects)) {
    foreach ($trashObjects as $obj) {
        $trashItems[] = diseaseTrashToArray($obj);
    }
}

$template->assign('trash_items', $trashItems);

function diseaseTrashToArray($obj)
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

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'diseases.tpl.html';
?>