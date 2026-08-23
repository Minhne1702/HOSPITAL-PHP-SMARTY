<?php
/*************************************************************************
Doctor Slot Blocks
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

adminClinicSetTemplateContext($template);
if (!isset($mod) || $mod === '') { $mod = 'list'; }
global $clinicUserInfo;

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('doctor-slot-blocks', 'view');
global $amessages;

include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php';

$timeslotsDao = new ClinicTimeslots();
$mapSlotDao = new ClinicDoctorWeekdayTimeslots();
$blocksDao = new ClinicDoctorSlotBlocks();

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $doctorId = (int)$request->element('doctor_id');
    $blockDate = trim((string)$request->element('block_date'));
    $comment = trim((string)$request->element('comment'));
    $picked = $request->element('timeslot_ids');
    if (!is_array($picked)) {
        $picked = array($picked);
    }
    $picked = array_values(array_filter(array_map('intval', $picked), function ($value) {
        return $value > 0;
    }));

    if ($doctorId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $blockDate) && count($picked) > 0) {
        $dowPost = function_exists('clinicBookingPhpWeekdayFromDate')
            ? (int)clinicBookingPhpWeekdayFromDate($blockDate)
            : (int)date('N', strtotime($blockDate . ' 12:00:00'));
        $allowedRows = $mapSlotDao->listActiveJoinedForDoctorWeekday($doctorId, $dowPost);
        $allowed = array();
        if ($allowedRows && is_array($allowedRows)) {
            foreach ($allowedRows as $allowedRow) {
                $allowed[(int)($allowedRow['timeslot_id'] ?? 0)] = 1;
            }
        }

        $validCount = 0;
        $now = date('Y-m-d H:i:s');
        $blockedTimeslotIds = array();
        foreach ($picked as $timeslotId) {
            if (empty($allowed[$timeslotId])) {
                continue;
            }
            $timeslotRow = $timeslotsDao->getRowById($timeslotId);
            if (!$timeslotRow || (int)($timeslotRow['is_active'] ?? 0) !== 1) {
                continue;
            }
            $blockedTimeslotIds[] = $timeslotId;
        }

        if (count($blockedTimeslotIds) > 0) {
            $blocksDao->delete("`doctor_id` = '" . $doctorId . "' AND `block_date` = '" . addslashes($blockDate) . "'");
            foreach ($blockedTimeslotIds as $timeslotId) {
                $blocksDao->add(array(
                    'doctor_id' => $doctorId,
                    'block_date' => $blockDate,
                    'timeslot_id' => $timeslotId,
                    'comment' => ($comment !== '' ? $comment : null),
                    'is_active' => 1,
                    'created_at' => $now,
                ), 'id', 'NULL');
                $validCount++;
            }
        }

        if ($validCount > 0) {
            clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'create', 'doctor_slot_block', 0, json_encode(array(
                'doctor_id' => $doctorId,
                'block_date' => $blockDate,
                'slots' => $picked,
                'count' => $validCount,
                'success' => true
            ), JSON_UNESCAPED_UNICODE));
            $okMsg = urlencode($amessages['clinic_slot_block_saved'] ?? $messages['clinic_slot_block_saved'] ?? 'Đã lưu chặn ca bác sĩ.');
            $returnQuery = 'doctor_id=' . $doctorId
                . '&block_date=' . rawurlencode($blockDate)
                . '&filter_doctor_id=' . $doctorId
                . '&filter_from=' . rawurlencode($blockDate)
                . '&filter_to=' . rawurlencode($blockDate)
                . '&notice=success&msg=' . $okMsg;
            clinicEntityReturnRedirect(
                'doctor-slot-blocks',
                $returnQuery,
                'op=clinic_admin&act=doctor-slot-blocks&mod=list&' . $returnQuery
            );
        }
    }

    $errMsg = urlencode($amessages['clinic_slot_block_invalid_input'] ?? $messages['clinic_slot_block_invalid_input'] ?? 'Vui lòng chọn bác sĩ, ngày và ít nhất một ca.');
    clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'create', 'doctor_slot_block', 0, json_encode(array(
        'doctor_id' => $doctorId,
        'block_date' => $blockDate,
        'error' => 'invalid_or_empty_input',
        'success' => false
    ), JSON_UNESCAPED_UNICODE));
    clinicEntityReturnRedirect(
        'doctor-slot-blocks',
        'notice=error&msg=' . $errMsg,
        'op=clinic_admin&act=doctor-slot-blocks&mod=list&notice=error&msg=' . $errMsg
    );
}
$adminListUrl  = clinicEntityReturnUrl('doctor-slot-blocks', '', 'op=clinic_admin&act=doctor-slot-blocks&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('doctor-slot-blocks', '', 'op=clinic_admin&act=doctor-slot-blocks&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('doctor-slot-blocks', '', 'op=clinic_admin&act=doctor-slot-blocks&mod=cleantrash');

# Top navigation
$topNav = array(
    $amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    ($amessages['manage_doctor_slot_blocks'] ?? 'Quản lý chặn ca bác sĩ') => $adminListUrl,
    $amessages['list_item'] => ''
);
$template->assign('topNav', $topNav);
# Tabs
$listTabs = array(
    $amessages['list_item'] => $adminListUrl,
    $amessages['add_new'] => $adminAddUrl,
    $amessages['clean_trash'] => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

if (!$template->getTemplateVars('doctor_slot_block_back_url')) {
    $template->assign('doctor_slot_block_back_url', $adminListUrl);
}
if (!$template->getTemplateVars('doctor_slot_block_delete_action')) {
    $template->assign('doctor_slot_block_delete_action', clinicEntityReturnUrl('doctor-slot-blocks', 'mod=delete', 'op=clinic_admin&act=doctor-slot-blocks&mod=delete'));
}

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id','doctor_id','block_date','start_time');
$sort_key = $request->element('sk','id');
if(!in_array($sort_key,$allow_sort_keys)) $sort_key='id';
$template->assign('sk',$sort_key);
$sort_direction = $request->element('sd','DESC');
$template->assign('sd',$sort_direction);

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctor-slot-blocks', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctor-slot-blocks', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctor-slot-blocks', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctor-slot-blocks', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

$templateFile = 'doctor-slot-blocks.tpl.html';
include_once ROOT_PATH . 'modules/clinic/doctor-slot-blocks.module.php';
