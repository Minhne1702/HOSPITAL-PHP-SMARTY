<?php
/*************************************************************************
Doctor Slot Blocks Clean Trash
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages, $messages;

if (clinicIsAdminContext()) {
    adminClinicSetTemplateContext($template);
}

$clinicUserInfo->checkPermission('doctor-slot-blocks', 'clean');

include_once ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php';

$blocksDao = new ClinicDoctorSlotBlocks();

$listUrl = clinicEntityReturnUrl('doctor-slot-blocks', '', 'op=clinic_admin&act=doctor-slot-blocks&mod=list');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $confirm = (int)($_POST['confirm_clean'] ?? 0);

    $failMsg = urlencode($amessages['clinic_slot_block_delete_fail'] ?? 'Không xóa được bản ghi.');
    $okMsg = urlencode($messages['clinic_slot_block_cleaned'] ?? 'Đã dọn rác chặn ca bác sĩ.');

    if ($confirm !== 1) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'clean',
                'doctor_slot_block',
                0,
                json_encode(array('error' => 'confirm_invalid', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        header('Location: ' . $listUrl . '&notice=error&msg=' . $failMsg);
        exit;
    }

    $blocksDao->delete("`is_active` = -1");

    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'clean',
            'doctor_slot_block',
            0,
            json_encode(array(
                'success' => true
            ), JSON_UNESCAPED_UNICODE)
        );
    }

    header('Location: ' . $listUrl . '&notice=success&msg=' . $okMsg);
    exit;
}

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'doctor-slot-blocks.tpl.html';