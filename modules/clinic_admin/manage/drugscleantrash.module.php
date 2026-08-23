<?php
/*************************************************************************
Drugs Clean Trash - Hard Delete
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $request, $template, $amessages;

$clinicUserInfo->checkPermission('drugs', 'clean');

include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';

$adminListUrl  = clinicEntityReturnUrl('drugs', '', 'op=clinic_admin&act=drugs&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('drugs', 'action=create', 'op=clinic_admin&act=drugs&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('drugs', 'action=cleantrash', 'op=clinic_admin&act=drugs&mod=cleantrash');

$template->assign('topNav', array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_drugs'] ?? 'Quản lý thuốc' => $adminListUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => ''
));

$template->assign('listTabs', array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Thùng rác' => $adminCleanUrl
));
$template->assign('currentTab', 3);

$dao = new ClinicDrugs();

$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục thuốc thành công.');
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', 'Không thể khôi phục thuốc.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn thuốc khỏi hệ thống.');
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', 'Không thể xóa vĩnh viễn thuốc.');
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
            'drugs',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=drugs&mod=cleantrash&notice=clean-fail'
        );
    }

    $obj = $dao->getObject($postId);

    if (!$obj || (int)$obj->getIsActive() !== -1) {
        clinicEntityReturnRedirect(
            'drugs',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=drugs&mod=cleantrash&notice=clean-fail'
        );
    }

    if ($do === 'restore') {
        include_once ROOT_PATH . 'classes/dao/clinic_druginfo.class.php';

        $upd = new ClinicDrugInfo(
            (int)$obj->getCategoryId(),
            method_exists($obj, 'getDrugCode') ? trim((string)$obj->getDrugCode()) : '',
            trim((string)$obj->getDrugName()),
            trim((string)$obj->getDosageForm()),
            trim((string)$obj->getUnit()),
            trim((string)$obj->getStrength()),
            trim((string)$obj->getSideEffects()),
            trim((string)$obj->getContraindications()),
            method_exists($obj, 'getPrice') ? (float)$obj->getPrice() : 0,
            1,
            method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
            method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
            method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
            $postId
        );

        if ($dao->updateData($upd, $postId)) {
            clinicEntityReturnRedirect(
                'drugs',
                'action=cleantrash&notice=restore-success',
                'op=clinic_admin&act=drugs&mod=cleantrash&notice=restore-success'
            );
        }

        clinicEntityReturnRedirect(
            'drugs',
            'action=cleantrash&notice=restore-fail',
            'op=clinic_admin&act=drugs&mod=cleantrash&notice=restore-fail'
        );
    }

    if ($do === 'confirm_delete') {
        $dao->delete("`id` = '$postId'");
        clinicEntityReturnRedirect(
            'drugs',
            'action=cleantrash&notice=clean-success',
            'op=clinic_admin&act=drugs&mod=cleantrash&notice=clean-success'
        );
    }

    clinicEntityReturnRedirect(
        'drugs',
        'action=cleantrash&notice=clean-fail',
        'op=clinic_admin&act=drugs&mod=cleantrash&notice=clean-fail'
    );
}

if ($itemId > 0) {
    $obj = $dao->getObject($itemId);

    if (!$obj) {
        $template->assign('error_message', 'Không tìm thấy thuốc trong thùng rác.');
    } elseif ((int)$obj->getIsActive() !== -1) {
        $template->assign('error_message', 'Thuốc này chưa nằm trong thùng rác nên không thể xóa hẳn.');
    } else {
        $template->assign('item', drugTrashObjectToArray($obj));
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
        $trashItems[] = drugTrashObjectToArray($obj);
    }
}

$template->assign('trash_items', $trashItems);

if (!$template->getTemplateVars('drug_cleantrash_url')) {
    $template->assign('drug_cleantrash_url', '/admin.php?op=clinic_admin&act=drugs&mod=cleantrash');
}

if (!$template->getTemplateVars('drug_restore_url')) {
    $template->assign('drug_restore_url', '/admin.php?op=clinic_admin&act=drugs&mod=cleantrash');
}

if (!$template->getTemplateVars('drug_back_url')) {
    $template->assign('drug_back_url', '/admin.php?op=clinic_admin&act=drugs&mod=list');
}

function drugTrashObjectToArray($obj)
{
    return array(
        'id' => (int)$obj->getId(),
        'drug_name' => trim((string)$obj->getDrugName()),
        'name' => trim((string)$obj->getDrugName()),
        'drug_code' => method_exists($obj, 'getDrugCode') ? trim((string)$obj->getDrugCode()) : '',
        'category_id' => (int)$obj->getCategoryId(),
        'dosage_form' => trim((string)$obj->getDosageForm()),
        'strength' => trim((string)$obj->getStrength()),
        'unit' => trim((string)$obj->getUnit()),
        'price' => method_exists($obj, 'getPrice') ? (float)$obj->getPrice() : 0,
        'is_active' => (int)$obj->getIsActive(),
        'slug' => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
        'side_effects' => trim((string)$obj->getSideEffects()),
        'contraindications' => trim((string)$obj->getContraindications()),
    );
}

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'drugs.tpl.html';
?>