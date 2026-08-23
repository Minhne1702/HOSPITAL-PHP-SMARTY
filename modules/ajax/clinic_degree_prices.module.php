<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode([
        'success' => false,
        'field'   => 'auth',
        'message' => $amessages['ajax_login_required_msg'],
        'redirect' => '/login',
    ]);
    exit;
}

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
global $clinicUserInfo;
$clinicUserInfo->checkPermission('degree-prices', 'edit');

include_once(ROOT_PATH.'classes/dao/clinic_doctordegrees.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctordegreeinfo.class.php');

$dao = null;
try {
    $dao = new ClinicDoctorDegrees();
} catch (Exception $e) {
    error_log('[degree-prices-ajax] dao: ' . $e->getMessage());
}

if (!$dao || !is_object($dao)) {
    echo json_encode([
        'success' => false,
        'field'   => 'db',
        'message' => $amessages['clinic_degree_price_connect_fail'],
    ]);
    exit;
}

$newPct = isset($_POST['surcharge_percent']) ? (int)preg_replace('/\D/', '', (string)$_POST['surcharge_percent']) : 0;
$newPct = max(0, min(500, $newPct));
$pctSaved = true;
$pctSaved = (bool)clinicConsultFeeSurchargePercentSave($newPct);
$surchargePct = $newPct;

$ids  = isset($_POST['id']) && is_array($_POST['id']) ? $_POST['id'] : [];
$regs = isset($_POST['price_regular']) && is_array($_POST['price_regular']) ? $_POST['price_regular'] : [];
$saved = 0;
foreach ($ids as $idx => $rid) {
    $id = (int)$rid;
    if ($id <= 0) {
        continue;
    }
    $obj = $dao->getObject($id);
    if (!$obj || !is_object($obj)) {
        continue;
    }
    $pr = isset($regs[$idx]) ? (int)preg_replace('/\D/', '', (string)$regs[$idx]) : 0;
    $ph = ($pr > 0 && $surchargePct > 0) ? clinicConsultFeeWithSurchargeVnd($pr, $surchargePct) : $pr;
    $obj->setPriceRegularVnd($pr);
    $obj->setPriceHolidayVnd($ph);
    $obj->setPriceMinVnd($pr);
    $obj->setPriceMaxVnd($ph);
    $obj->setUpdatedAt(date('Y-m-d H:i:s'));
    try {
        if ($dao->updateData($obj, $id)) {
            $saved++;
        }
    } catch (Exception $e) {
        error_log('[degree-prices-ajax] ' . $e->getMessage());
    }
}

if ($pctSaved) {
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => sprintf($amessages['clinic_degree_price_saved'], $newPct, $saved),
    ]);
} else {
    echo json_encode([
        'success' => false,
        'field'   => 'surcharge_percent',
        'message' => sprintf($amessages['clinic_degree_price_warn_partial'], $saved),
    ]);
}
exit;
