<?php
/*************************************************************************
Degree Prices Delete - Soft Delete
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon Jun 08 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('degree-prices', 'delete');

include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegreeinfo.class.php');

$dao = new ClinicDoctorDegrees();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    header('Location: ' . clinicEntityReturnUrl('degree-prices', 'notice=delete-fail'));
    exit;
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    header('Location: ' . clinicEntityReturnUrl('degree-prices', 'notice=delete-fail'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $confirm = (int)($_POST['confirm_delete'] ?? 0);

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        header('Location: ' . clinicEntityReturnUrl('degree-prices', 'notice=delete-fail'));
        exit;
    }

    $deleted = $dao->update(
        array('is_active' => -1),
        "`id` = '$itemId'"
    );

    if ($deleted) {
        clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'delete', 'doctor_degree', $itemId, json_encode(array(
            'name' => trim((string)$obj->getName()),
            'price_regular' => (int)$obj->getPriceRegularVnd(),
            'price_holiday' => (int)$obj->getPriceHolidayVnd(),
            'success' => true
        ), JSON_UNESCAPED_UNICODE));
        header('Location: ' . clinicEntityReturnUrl('degree-prices', 'notice=delete-success'));
        exit;
    }

    clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'delete', 'doctor_degree', $itemId, json_encode(array(
        'error' => 'soft_delete_failed',
        'success' => false
    ), JSON_UNESCAPED_UNICODE));
    header('Location: ' . clinicEntityReturnUrl('degree-prices', 'notice=delete-fail'));
    exit;
}

$template->assign('id', $itemId);
$template->assign('item', array(
    'id' => $itemId,
    'name' => trim((string)$obj->getName()),
    'price_regular' => (int)$obj->getPriceRegularVnd(),
    'price_holiday' => (int)$obj->getPriceHolidayVnd(),
    'slug' => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
));

$template->assign('admin_clinic_action', 'delete');
$templateFile = 'degree-prices.tpl.html';
