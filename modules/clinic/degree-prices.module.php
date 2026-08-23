<?php
/*************************************************************************
Clinic Degree Prices
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'degree-prices.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('degree-prices', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctordegreeinfo.class.php';

$dao = null;
try {
    $dao = new ClinicDoctorDegrees();
} catch (Exception $e) {
    error_log('[degree-prices] dao: ' . $e->getMessage());
}

if (!$dao || !is_object($dao)) {
    $template->assign('degree_rows', array());
    $template->assign('surcharge_percent', 0);
    $template->assign('slot_day_start_h', defined('CLINIC_BOOKING_SLOT_DAY_START_H') ? (int)CLINIC_BOOKING_SLOT_DAY_START_H : 8);
    $template->assign('slot_day_end_h', defined('CLINIC_BOOKING_SLOT_DAY_END_H') ? (int)CLINIC_BOOKING_SLOT_DAY_END_H : 20);
    return;
}
//% cho ngày lễ
$surchargePct = 0;

$firstDegree = $dao->getObjects(1, '`is_active` = 1 AND `surcharge_percent` > 0', array('id' => 'ASC'), 1);

if ($firstDegree && is_array($firstDegree) && isset($firstDegree[0])) {
    $surchargePct = method_exists($firstDegree[0], 'getSurchargePercent')
        ? (float)$firstDegree[0]->getSurchargePercent()
        : 0;
}
// Mảng chứa danh sách học vị và giá khám để hiển t
$rows = array();
try {
    $objs = $dao->getObjects(1, '1>0', array('name' => 'ASC'), 500);
    if ($objs && is_array($objs)) {
        foreach ($objs as $o) {
            if (!is_object($o)) {
                continue;
            }
            $pr = method_exists($o, 'getPriceRegularVnd') ? (int)$o->getPriceRegularVnd() : 0;
            $ph = method_exists($o, 'getPriceHolidayVnd') ? (int)$o->getPriceHolidayVnd() : 0;
            if ($pr <= 0 && $ph <= 0) {
                $mn = (int)$o->getPriceMinVnd();
                $mx = (int)$o->getPriceMaxVnd();
                if ($mn > 0 && $mx > 0) {
                    $pr = $mn;
                    $ph = $mx;
                }
            }
            $phCalc = ($pr > 0 && $surchargePct > 0) ? clinicConsultFeeWithSurchargeVnd($pr, $surchargePct) : ($ph > 0 ? $ph : $pr);
            $rows[] = array(
                'id'            => $o->getId(),
                'name'           => $o->getName(),
                'price_regular'  => $pr,
                'price_holiday_display' => $phCalc,
                'surcharge_percent' => method_exists($o, 'getSurchargePercent') ? (float)$o->getSurchargePercent() : 0,
            );
        }
    }
} catch (Exception $e) {
    error_log('[degree-prices] load: ' . $e->getMessage());
}

$template->assign('degree_rows', $rows);
$template->assign('surcharge_percent', $surchargePct);
$template->assign('slot_day_start_h', defined('CLINIC_BOOKING_SLOT_DAY_START_H') ? (int)CLINIC_BOOKING_SLOT_DAY_START_H : 8);
$template->assign('slot_day_end_h', defined('CLINIC_BOOKING_SLOT_DAY_END_H') ? (int)CLINIC_BOOKING_SLOT_DAY_END_H : 20);
