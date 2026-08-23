<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * Module Name / Class Name
 * -------------------------------------------------------------
 *************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('degree-prices', 'edit');

include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');

$dao = new ClinicDoctorDegrees();
$itemId = (int)$request->element('id');
$item = $itemId > 0 ? $dao->getObject($itemId) : null;

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
        if ($item) $template->assign('item', $item);
    } else {
        $name   = trim((string)$request->element('name'));
        $reg    = (int)$request->element('price_regular');
        $hol    = (int)$request->element('price_holiday');
        $active = (int)$request->element('is_active');

        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_doctordegreeinfo.class.php');
        $textFilter = new TextFilter();
        $slugInput = trim((string)$request->element('slug'));
        if ($slugInput === '') { $slugInput = $name; }
        $slug = $textFilter->urlize($slugInput, false, '-');
        if ($slug === '') $slug = 'item';
        $i = 0; $dup = 1;
        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $dao->checkDuplicate($test, 'slug', "`id` <> '$itemId'");
            if ($dup) $i++;
        }
        $slug .= $i ? '-' . $i : '';

        $upd = new ClinicDoctorDegreeInfo($name, 'info', $active, '', date('Y-m-d H:i:s'), $itemId, 0, 0, $reg, $hol, '', $slug);
        if ($dao->updateData($upd, $itemId)) {
            clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'update', 'doctor_degree', $itemId, json_encode(array(
                'name' => $name,
                'price_regular' => $reg,
                'success' => true
            ), JSON_UNESCAPED_UNICODE));
            header('Location: ' . clinicEntityReturnUrl('degree-prices', 'notice=edit-success'));
            exit;
        }
        clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'update', 'doctor_degree', $itemId, json_encode(array(
            'name' => $name,
            'error' => 'update_failed',
            'success' => false
        ), JSON_UNESCAPED_UNICODE));
        $template->assign('error_message', $amessages['save_error']);
    }
} else {
    if ($item) $template->assign('item', $item);
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['name'] = $validate->validString($request->element('name'), $amessages['degree_name']);
    $error['INPUT']['price_regular'] = $validate->validPlusInteger($request->element('price_regular'), $amessages['price_regular']);
    $error['INPUT']['price_holiday'] = $validate->validPlusInteger($request->element('price_holiday'), $amessages['price_holiday']);
    $error['INPUT']['is_active'] = $validate->pasteString($request->element('is_active'));
    if ($error['INPUT']['name']['error'] || $error['INPUT']['price_regular']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'degree-prices.tpl.html';