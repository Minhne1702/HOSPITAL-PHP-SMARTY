<?php
/*************************************************************************
Appointments Edit
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('appointments', 'edit');

include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    $amessages['manage_appointments'] ?? 'Quản lý lịch hẹn'
        => '/admin.php?op=clinic_admin&act=appointments',

    $amessages['edit_item'] ?? 'Sửa'
        => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$tabLink = '/admin.php?op=clinic_admin&act=appointments';

$listTabs = array(
    'Danh sách' => $tabLink . '&mod=list',
    'Thêm mới' => $tabLink . '&mod=add',
    'Dọn rác'  => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

/*
 * DAO
 */
$dao         = new ClinicAppointments();
$patientsDao = new ClinicPatients();
$doctorsDao  = new ClinicDoctors();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
        'appointments',
        'notice=edit-fail',
        'op=clinic_admin&act=appointments&mod=list&notice=edit-fail'
    );
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    clinicEntityReturnRedirect(
        'appointments',
        'notice=edit-fail',
        'op=clinic_admin&act=appointments&mod=list&notice=edit-fail'
    );
}

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

/*
 * Load patients
 */
$patientObjects = $patientsDao->getObjects(
    1,
    '`is_active` = 1',
    array('full_name' => 'ASC'),
    1000
);

$patientList = array();

if ($patientObjects && is_array($patientObjects)) {
    foreach ($patientObjects as $p) {
        $patientList[] = array(
            'id'       => (int)$p->getId(),
            'full_name' => trim((string)$p->getFullName()),
            'phone'     => trim((string)$p->getPhone())
        );
    }
}

$template->assign('patient_list', $patientList);

/*
 * Load doctors
 */
$doctorObjects = $doctorsDao->getObjects(
    1,
    '`is_active` = 1',
    array('full_name' => 'ASC'),
    1000
);

$doctorList = array();

if ($doctorObjects && is_array($doctorObjects)) {
    foreach ($doctorObjects as $d) {
        $doctorList[] = array(
            'id'       => (int)$d->getId(),
            'full_name' => trim((string)$d->getFullName()),
            'specialty' => trim((string)$d->getSpecialty())
        );
    }
}

$template->assign('doctor_list', $doctorList);

/*
 * POST update
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)$request->element('doo') === 'submit') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateAppointmentEditData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('item', appointmentToArray($obj, $itemId));
        $template->assign('id', $itemId);
    } else {
        $pid      = (int)$request->element('patient_id');
        $did      = (int)$request->element('doctor_id');
        $aptDate  = trim((string)$request->element('appointment_date'));
        $aptTime  = trim((string)$request->element('appointment_time'));
        $atype    = strtolower(trim((string)$request->element('appointment_type')));
        $status   = strtolower(trim((string)$request->element('status')));
        $symptoms = trim((string)$request->element('symptoms_initial'));
        $cancelReason = trim((string)$request->element('cancel_reason'));
        $active   = (int)$request->element('is_active');

        if ($atype !== 'online' && $atype !== 'offline') {
            $atype = 'offline';
        }

        $allowStatus = array(
            'pending',
            'confirmed',
            'completed',
            'cancelled',
            CLINIC_APT_STATUS_PENDING_CONFIRMATION,
            CLINIC_APT_STATUS_WAITING_EXAM,
            CLINIC_APT_STATUS_IN_EXAM,
            CLINIC_APT_STATUS_PENDING_PAYMENT,
            CLINIC_APT_STATUS_PENDING_DISPENSE,
            CLINIC_APT_STATUS_COMPLETED,
            CLINIC_APT_STATUS_CANCELLED
        );

        if (!in_array($status, $allowStatus, true)) {
            $status = 'confirmed';
        }

        if ($active !== 0 && $active !== 1) {
            $active = 1;
        }

        $appointmentDateTime = $aptDate . ' ' . $aptTime . ':00';

        include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');

        /*
         * Nếu payment_deadline trong DB đã cho NULL,
         * thì giữ null nếu object cũ đang rỗng.
         */
        $paymentDeadline = $obj->getPaymentDeadline();

        if ($paymentDeadline === '' || $paymentDeadline === '0000-00-00 00:00:00') {
            $paymentDeadline = null;
        }

        $upd = new ClinicAppointmentInfo(
            (string)$obj->getBookingCode(),
            $pid,
            $did,
            (int)$obj->getDoctorScheduleId(),
            (int)$obj->getClinicId(),
            (string)$obj->getBookTime(),
            $appointmentDateTime,
            $symptoms,
            $atype,
            $status,
            (int)$obj->getIsPaid(),
            $paymentDeadline,
            $cancelReason,
            $active,
            (int)$obj->getCreatedBy(),
            (string)$obj->getCreatedAt(),
            $itemId,
            (string)$obj->getBookingSource(),
            (int)$obj->getConsultFeeVnd()
        );

        if ($dao->updateData($upd, $itemId)) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    $clinicStaffId,
                    'update',
                    'appointment',
                    (int)$itemId,
                    array(
                        'patient_id'   => $pid,
                        'doctor_id'    => $did,
                        'booking_code' => $obj->getBookingCode()
                    )
                );
            }

            clinicEntityReturnRedirect(
                'appointments',
                'notice=edit-success',
                'op=clinic_admin&act=appointments&mod=list&notice=edit-success'
            );
        }

        $template->assign(
            'error_message',
            $amessages['save_error'] ?? 'Không thể cập nhật lịch hẹn.'
        );

        $template->assign('item', appointmentToArray($obj, $itemId));
        $template->assign('id', $itemId);
    }
} else {
    $template->assign('item', appointmentToArray($obj, $itemId));
    $template->assign('id', $itemId);
}

/*
 * Validate
 */
function validateAppointmentEditData($request) {
    global $amessages;

    include_once(ROOT_PATH . 'classes/data/validate.class.php');

    $validate = new Validate();

    $error = array();
    $error['invalid'] = 0;

    $patientId = trim((string)$request->element('patient_id'));
    $doctorId  = trim((string)$request->element('doctor_id'));
    $aptDate   = trim((string)$request->element('appointment_date'));
    $aptTime   = trim((string)$request->element('appointment_time'));
    $status    = trim((string)$request->element('status'));
    $atype     = trim((string)$request->element('appointment_type'));
    $symptoms  = trim((string)$request->element('symptoms_initial'));
    $cancelReason = trim((string)$request->element('cancel_reason'));
    $active    = trim((string)$request->element('is_active'));

    $error['INPUT']['patient_id'] = $validate->validInteger(
        $patientId,
        $amessages['patient_id'] ?? 'Bệnh nhân'
    );
    $error['INPUT']['patient_id']['value'] = $patientId;

    $error['INPUT']['doctor_id'] = $validate->validInteger(
        $doctorId,
        $amessages['doctor_id'] ?? 'Bác sĩ'
    );
    $error['INPUT']['doctor_id']['value'] = $doctorId;

    $error['INPUT']['appointment_date'] = $validate->pasteString($aptDate);
    $error['INPUT']['appointment_date']['value'] = $aptDate;

    $error['INPUT']['appointment_time'] = $validate->pasteString($aptTime);
    $error['INPUT']['appointment_time']['value'] = $aptTime;

    $error['INPUT']['status'] = $validate->pasteString($status);
    $error['INPUT']['status']['value'] = $status;

    $error['INPUT']['appointment_type'] = $validate->pasteString($atype);
    $error['INPUT']['appointment_type']['value'] = $atype;

    $error['INPUT']['symptoms_initial'] = $validate->pasteString($symptoms);
    $error['INPUT']['symptoms_initial']['value'] = $symptoms;

    $error['INPUT']['cancel_reason'] = $validate->pasteString($cancelReason);
    $error['INPUT']['cancel_reason']['value'] = $cancelReason;

    $error['INPUT']['is_active'] = $validate->pasteString($active);
    $error['INPUT']['is_active']['value'] = $active === '' ? '1' : $active;

    if ((int)$patientId <= 0) {
        $error['INPUT']['patient_id']['error'] = 1;
        $error['INPUT']['patient_id']['message'] = 'Vui lòng chọn bệnh nhân.';
    }

    if ((int)$doctorId <= 0) {
        $error['INPUT']['doctor_id']['error'] = 1;
        $error['INPUT']['doctor_id']['message'] = 'Vui lòng chọn bác sĩ.';
    }

    if ($aptDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $aptDate)) {
        $error['INPUT']['appointment_date']['error'] = 1;
        $error['INPUT']['appointment_date']['message'] = 'Vui lòng chọn ngày hẹn hợp lệ.';
    }

    if ($aptTime === '' || !preg_match('/^\d{2}:\d{2}$/', $aptTime)) {
        $error['INPUT']['appointment_time']['error'] = 1;
        $error['INPUT']['appointment_time']['message'] = 'Vui lòng chọn giờ hẹn hợp lệ.';
    }

    if (
        !empty($error['INPUT']['patient_id']['error']) ||
        !empty($error['INPUT']['doctor_id']['error']) ||
        !empty($error['INPUT']['appointment_date']['error']) ||
        !empty($error['INPUT']['appointment_time']['error'])
    ) {
        $error['invalid'] = 1;
    }

    return $error;
}

/*
 * Convert object to array for Smarty
 */
function appointmentToArray($obj, $id) {
    if (!$obj || !is_object($obj)) {
        return array();
    }

    $aptTime = trim((string)$obj->getAppointmentTime());

    $datePart = '';
    $timePart = '';

    if ($aptTime !== '') {
        $datePart = substr($aptTime, 0, 10);
        $timePart = substr($aptTime, 11, 5);
    }

    return array(
        'id'              => (int)$id,
        'code'             => trim((string)$obj->getBookingCode()),
        'patient_id'       => (int)$obj->getPatientId(),
        'doctor_id'        => (int)$obj->getDoctorId(),
        'appointment_date' => $datePart,
        'appointment_time' => $timePart,
        'symptoms_initial' => trim((string)$obj->getSymptomsInitial()),
        'appointment_type' => trim((string)$obj->getAppointmentType()),
        'status'           => trim((string)$obj->getStatus()),
        'cancel_reason'    => trim((string)$obj->getCancelReason()),
        'is_active'        => ((int)$obj->getIsActive() === 1) ? 1 : 0,
        'is_paid'          => (int)$obj->getIsPaid(),
        'payment_deadline' => $obj->getPaymentDeadline(),
    );
}

$template->assign('admin_clinic_action', 'edit');

$templateFile = 'appointments.tpl.html';