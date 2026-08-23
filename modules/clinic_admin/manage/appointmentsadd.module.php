<?php
/*************************************************************************
Appointments Add
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('appointments', 'add');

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

    $amessages['add_new'] ?? 'Thêm mới'
        => ''
);

$template->assign('topNav', $topNav);


$tabLink = '/admin.php?op=clinic_admin&act=appointments';

$listTabs = array(
    'Danh sách' => $tabLink . '&mod=list',
    'Thêm mới' => $tabLink . '&mod=add',
    'Dọn rác'  => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

$appointmentsDao = new ClinicAppointments();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;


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
            'id'        => (int)$p->getId(),
            'full_name' => trim((string)$p->getFullName()),
            'phone'     => trim((string)$p->getPhone())
        );
    }
}

$template->assign('patient_list', $patientList);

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
            'id'        => (int)$d->getId(),
            'full_name' => trim((string)$d->getFullName()),
            'specialty' => trim((string)$d->getSpecialty())
        );
    }
}

$template->assign('doctor_list', $doctorList);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)$request->element('doo') === 'submit') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateAppointmentData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        $pid      = (int)$request->element('patient_id');
        $did      = (int)$request->element('doctor_id');
        $aptDate  = trim((string)$request->element('apt_date'));
        $slotTime = trim((string)$request->element('slot_start'));
        $type     = strtolower(trim((string)$request->element('apt_type')));
        $symptoms = trim((string)$request->element('symptoms'));

        if ($type !== 'online' && $type !== 'offline') {
            $type = 'offline';
        }

     
        if (preg_match('/^\d{2}:\d{2}$/', $slotTime)) {
            $appointmentTime = $aptDate . ' ' . $slotTime . ':00';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}(:\d{2})?$/', $slotTime)) {
            $appointmentTime = $slotTime;
            if (strlen($appointmentTime) === 16) {
                $appointmentTime .= ':00';
            }
        } else {
            /*
             * Fallback nếu select timeslot_id trả về giờ.
             */
            $timeslotId = trim((string)$request->element('timeslot_id'));

            if (preg_match('/^\d{2}:\d{2}$/', $timeslotId)) {
                $appointmentTime = $aptDate . ' ' . $timeslotId . ':00';
            } else {
                $appointmentTime = $aptDate . ' 08:00:00';
            }
        }

      
        if (strtotime($appointmentTime) < time()) {
            $template->assign('error_message', 'Không thể tạo lịch hẹn trong quá khứ.');
        } else {
            include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');

            $code = $appointmentsDao->generateBookingCode();

           $paymentDeadline = null;

            $info = new ClinicAppointmentInfo(
                $code,
                $pid,
                $did,
                0,
                0,
                date('Y-m-d H:i:s'),
                $appointmentTime,
                $symptoms,
                $type,
                'confirmed',
                0,
                $paymentDeadline,
                '',
                1,
                $clinicStaffId,
                date('Y-m-d H:i:s')
            );

            $newApptId = $appointmentsDao->addData($info);

            if ($newApptId) {
                if (function_exists('clinicWriteAuditLog')) {
                    clinicWriteAuditLog(
                        $clinicStaffId,
                        'create',
                        'appointment',
                        (int)$newApptId,
                        array(
                            'patient_id'   => $pid,
                            'doctor_id'    => $did,
                            'booking_code' => $code
                        )
                    );
                }

                header('Location: /admin/appointments/list?notice=add-success');
                exit;
            }

            $template->assign(
                'error_message',
                $amessages['save_error'] ?? 'Không thể lưu lịch hẹn.'
            );
        }
    }
}

function validateAppointmentData($request) {
    global $amessages;

    include_once(ROOT_PATH . 'classes/data/validate.class.php');

    $validate = new Validate();

    $error = array();
    $error['invalid'] = 0;

    $patientId = trim((string)$request->element('patient_id'));
    $doctorId  = trim((string)$request->element('doctor_id'));
    $aptDate   = trim((string)$request->element('apt_date'));
    $slotStart = trim((string)$request->element('slot_start'));
    $timeSlot  = trim((string)$request->element('timeslot_id'));
    $aptType   = trim((string)$request->element('apt_type'));
    $symptoms  = trim((string)$request->element('symptoms'));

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

    $error['INPUT']['apt_date'] = $validate->pasteString($aptDate);
    $error['INPUT']['apt_date']['value'] = $aptDate;

    $error['INPUT']['slot_start'] = $validate->pasteString($slotStart);
    $error['INPUT']['slot_start']['value'] = $slotStart;

    $error['INPUT']['timeslot_id'] = $validate->pasteString($timeSlot);
    $error['INPUT']['timeslot_id']['value'] = $timeSlot;

    $error['INPUT']['apt_type'] = $validate->pasteString($aptType);
    $error['INPUT']['apt_type']['value'] = $aptType === '' ? 'offline' : $aptType;

    $error['INPUT']['symptoms'] = $validate->pasteString($symptoms);
    $error['INPUT']['symptoms']['value'] = $symptoms;

    if ((int)$patientId <= 0) {
        $error['INPUT']['patient_id']['error'] = 1;
        $error['INPUT']['patient_id']['message'] = 'Vui lòng chọn bệnh nhân.';
    }

    if ((int)$doctorId <= 0) {
        $error['INPUT']['doctor_id']['error'] = 1;
        $error['INPUT']['doctor_id']['message'] = 'Vui lòng chọn bác sĩ.';
    }

    if ($aptDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $aptDate)) {
        $error['INPUT']['apt_date']['error'] = 1;
        $error['INPUT']['apt_date']['message'] = 'Vui lòng chọn ngày khám hợp lệ.';
    }

    if ($slotStart === '' && $timeSlot === '') {
        $error['INPUT']['slot_start']['error'] = 1;
        $error['INPUT']['slot_start']['message'] = 'Vui lòng chọn khung giờ khám.';
    }

    if (
        !empty($error['INPUT']['patient_id']['error']) ||
        !empty($error['INPUT']['doctor_id']['error']) ||
        !empty($error['INPUT']['apt_date']['error']) ||
        !empty($error['INPUT']['slot_start']['error'])
    ) {
        $error['invalid'] = 1;
    }

    return $error;
}

$template->assign('admin_clinic_action', 'add');

$templateFile = 'appointments.tpl.html';