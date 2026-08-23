<?php
/*************************************************************************
Doctor Slot Blocks Add
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('doctor-slot-blocks', 'add');

include_once ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php';

$blocksDao = new ClinicDoctorSlotBlocks();

$doctorId  = (int)$request->element('doctor_id');
$blockDate = trim((string)$request->element('block_date'));
$comment   = trim((string)$request->element('comment'));

$slotIds = array();

if (isset($_POST['timeslot_ids']) && is_array($_POST['timeslot_ids'])) {
    $slotIds = $_POST['timeslot_ids'];
} elseif (isset($_POST['block_slots']) && is_array($_POST['block_slots'])) {
    $slotIds = $_POST['block_slots'];
}

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    if ($doctorId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $blockDate)) {
        $errMsg = urlencode($amessages['clinic_slot_block_invalid_input'] ?? $messages['clinic_slot_block_invalid_input'] ?? 'Vui lòng chọn bác sĩ và ngày hợp lệ.');
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'add',
                'doctor_slot_block',
                0,
                json_encode(array(
                    'doctor_id' => $doctorId,
                    'block_date' => $blockDate,
                    'error' => 'invalid_input',
                    'success' => false
                ), JSON_UNESCAPED_UNICODE)
            );
        }
        $staffQuery = 'notice=error&msg=' . $errMsg;
        $adminQuery = 'op=clinic_admin&act=doctor-slot-blocks&mod=list&notice=error&msg=' . $errMsg;
        clinicEntityReturnRedirect('doctor-slot-blocks', $staffQuery, $adminQuery);
    }

    $safeDate = addslashes($blockDate);

    // Xóa mềm các chặn cũ của bác sĩ trong ngày này
    $blocksDao->update(
        array('is_active' => -1),
        "`doctor_id` = '$doctorId' AND `block_date` = '$safeDate' AND `is_active` = 1"
    );

    $inserted = 0;

    foreach ($slotIds as $slotId) {
        $slotId = (int)$slotId;

        if ($slotId <= 0) {
            continue;
        }

        $data = array(
            'doctor_id'   => $doctorId,
            'block_date'  => $blockDate,
            'timeslot_id' => $slotId,
            'comment'     => $comment,
            'is_active'   => 1,
            'created_at'  => date('Y-m-d H:i:s')
        );

        if ($blocksDao->add($data, 'id', 'NULL')) {
            $inserted++;
        }
    }

    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'add',
            'doctor_slot_block',
            0,
            json_encode(array(
                'doctor_id' => $doctorId,
                'block_date' => $blockDate,
                'slot_count' => $inserted,
                'success' => true
            ), JSON_UNESCAPED_UNICODE)
        );
    }

    $okMsg = urlencode($amessages['clinic_slot_block_saved'] ?? $messages['clinic_slot_block_saved'] ?? 'Đã lưu chặn ca bác sĩ.');
    $staffQuery = 'doctor_id=' . $doctorId
        . '&block_date=' . urlencode($blockDate)
        . '&notice=success&msg=' . $okMsg;
    $adminQuery = 'op=clinic_admin&act=doctor-slot-blocks&mod=list'
        . '&doctor_id=' . $doctorId
        . '&block_date=' . urlencode($blockDate)
        . '&notice=success&msg=' . $okMsg;
    clinicEntityReturnRedirect('doctor-slot-blocks', $staffQuery, $adminQuery);
}

$template->assign('admin_clinic_action', 'add');
$templateFile = 'doctor-slot-blocks.tpl.html';
include_once ROOT_PATH . 'modules/clinic/doctor-slot-blocks.module.php';