<?php
/*************************************************************************
Appointments Clean Trash
*************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('appointments', 'clean');

include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

$dao         = new ClinicAppointments();
$patientsDao = new ClinicPatients();
$doctorsDao  = new ClinicDoctors();

# Top navigation
$topNav = array(
    $amessages['dash_board']         => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website']     => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_appointments']=> '/' . clinicAdminScript() . '?op=manage&act=appointments',
    $amessages['clean_trash']        => ''
);
$template->assign('topNav', $topNav);

# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=appointments';

$listTabs = array(
    $amessages['list_item']   => $tabLink . '&mod=list',
    $amessages['add_new']     => $tabLink . '&mod=add',
    $amessages['clean_trash'] => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

function appointmentCleanTrashToArray($obj, $patientsDao, $doctorsDao)
{
    $pid = (int)$obj->getPatientId();
    $did = (int)$obj->getDoctorId();

    $patientName = 'BN #' . $pid;
    if ($pid > 0) {
        $p = $patientsDao->getObject($pid);
        if ($p) {
            $patientName = trim((string)$p->getFullName());
        }
    }

    $doctorName = 'BS #' . $did;
    if ($did > 0) {
        $d = $doctorsDao->getObject($did);
        if ($d) {
            $doctorName = trim((string)$d->getFullName());
        }
    }

    $aptTime = trim((string)$obj->getAppointmentTime());

    return array(
        'id'               => (int)$obj->getId(),
        'code'             => trim((string)$obj->getBookingCode()),
        'patient_name'     => $patientName,
        'doctor_name'      => $doctorName,
        'appointment_date' => $aptTime ? substr($aptTime,0,10) : '',
        'appointment_time' => $aptTime ? substr($aptTime,11,5) : '',
        'status'           => trim((string)$obj->getStatus()),
        'cancel_reason'    => trim((string)$obj->getCancelReason())
    );
}

/*
|--------------------------------------------------------------------------
| Lấy danh sách thùng rác
|--------------------------------------------------------------------------
*/
$trashObjects = $dao->getObjects(
    1,
    "`is_active` = 0",
    array('id' => 'DESC'),
    9999
);

$appointments = array();

if ($trashObjects && is_array($trashObjects)) {
    foreach ($trashObjects as $obj) {
        $appointments[] = appointmentCleanTrashToArray(
            $obj,
            $patientsDao,
            $doctorsDao
        );
    }
}

$template->assign('appointments', $appointments);

/*
|--------------------------------------------------------------------------
| Item cần xóa vĩnh viễn
|--------------------------------------------------------------------------
*/
$itemId = (int)$request->element('id');

if ($itemId > 0) {

    $obj = $dao->getObject($itemId);

    if ($obj && (int)$obj->getIsActive() === 0) {

        $template->assign(
            'item',
            appointmentCleanTrashToArray(
                $obj,
                $patientsDao,
                $doctorsDao
            )
        );

        $template->assign('id', $itemId);
    }
}

/*
|--------------------------------------------------------------------------
| Xóa vĩnh viễn
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (string)$request->element('doo') === 'submit') {

    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $itemId = (int)($_POST['id'] ?? 0);

    if (isset($_POST['confirm_delete']) && $itemId > 0) {

        $obj = $dao->getObject($itemId);

        if ($obj && (int)$obj->getIsActive() === 0) {

            $dao->delete("`id` = '$itemId'");

            header(
                'Location: /admin/appointments/list?notice=clean-success'
            );
            exit;
        }
    }

    header(
        'Location: /admin/appointments/list?notice=clean-fail'
    );
    exit;
}

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'appointments.tpl.html';