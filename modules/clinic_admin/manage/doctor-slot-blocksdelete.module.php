<?php
/*************************************************************************
Doctor Slot Blocks Delete - Soft Delete
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('doctor-slot-blocks', 'delete');

include_once ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

$dao = new ClinicDoctorSlotBlocks();
$timeslotsDao = new ClinicTimeslots();

$itemId = (int)$request->element('id');

$listUrl = clinicEntityReturnUrl('doctor-slot-blocks', '', 'op=clinic_admin&act=doctor-slot-blocks&mod=list');

$invalidMsg = urlencode($amessages['clinic_slot_block_invalid_id'] ?? 'ID không hợp lệ.');
$failMsg = urlencode($amessages['clinic_slot_block_delete_fail'] ?? 'Không xóa được bản ghi.');
$unblockMsg = urlencode($amessages['clinic_slot_block_unblocked'] ?? 'Đã gỡ chặn ca.');

if ($itemId <= 0) {
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'delete',
            'doctor_slot_block',
            0,
            json_encode(array('error' => 'invalid_id', 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    header('Location: ' . $listUrl . '&notice=error&msg=' . $invalidMsg);
    exit;
}

$rowList = $dao->select('*', "`id` = '$itemId' AND `is_active` = 1");

if (!$rowList || empty($rowList[0])) {
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'delete',
            'doctor_slot_block',
            $itemId,
            json_encode(array('error' => 'not_found_or_already_unblocked', 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    header('Location: ' . $listUrl . '&notice=error&msg=' . $invalidMsg);
    exit;
}

$row = $rowList[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId  = (int)($_POST['id'] ?? 0);
    $confirm = (int)($_POST['confirm_delete'] ?? 0);

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'delete',
                'doctor_slot_block',
                $itemId,
                json_encode(array('error' => 'confirm_invalid', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        header('Location: ' . $listUrl . '&notice=error&msg=' . $failMsg);
        exit;
    }

    $deleted = $dao->update(
        array('is_active' => -1),
        "`id` = '$itemId'"
    );

    if ($deleted) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'delete',
                'doctor_slot_block',
                $itemId,
                json_encode(array(
                    'doctor_id'   => (int)($row['doctor_id'] ?? 0),
                    'block_date'  => (string)($row['block_date'] ?? ''),
                    'timeslot_id' => (int)($row['timeslot_id'] ?? 0),
                    'success'     => true
                ), JSON_UNESCAPED_UNICODE)
            );
        }

        header('Location: ' . $listUrl . '&notice=success&msg=' . $unblockMsg);
        exit;
    }

    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'delete',
            'doctor_slot_block',
            $itemId,
            json_encode(array(
                'error'   => 'soft_delete_failed',
                'success' => false
            ), JSON_UNESCAPED_UNICODE)
        );
    }

    header('Location: ' . $listUrl . '&notice=error&msg=' . $failMsg);
    exit;
}

$slotLabel = '—';
$slotRow = $timeslotsDao->getRowById((int)($row['timeslot_id'] ?? 0));

if ($slotRow) {
    $label = trim((string)($slotRow['label'] ?? ''));
    $start = substr((string)($slotRow['start_time'] ?? ''), 0, 5);
    $end = substr((string)($slotRow['end_time'] ?? ''), 0, 5);

    $slotLabel = $label !== '' ? $label : ($start . ' - ' . $end);
}

$template->assign('id', $itemId);
$template->assign('item', array(
    'id'          => $itemId,
    'block_date'  => (string)($row['block_date'] ?? ''),
    'doctor_id'   => (int)($row['doctor_id'] ?? 0),
    'timeslot_id' => (int)($row['timeslot_id'] ?? 0),
    'name'        => 'Ngày ' . (string)($row['block_date'] ?? '') . ' - BS #' . (int)($row['doctor_id'] ?? 0) . ' - ' . $slotLabel,
));

$template->assign('admin_clinic_action', 'delete');
$templateFile = 'doctor-slot-blocks.tpl.html';