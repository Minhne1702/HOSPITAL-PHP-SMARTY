<?php
/*************************************************************************
Clinic Doctor Weekdays
**************************************************************************/

$templateFile = 'doctor-weekdays.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $messages, $amessages;

$isAdminContext = clinicIsAdminContext();

if (!$isAdminContext) {
    $_SESSION['template'] = 'clinic';
    $userTemplate = 'clinic';
    $template_dir = array(ROOT_PATH . TEMPLATE_PATH . '/clinic/');
    $template->assign('userTemplate', 'clinic');
}

$clinicUserInfo->checkPermission('doctor-weekdays', 'view');

$canEdit = $clinicUserInfo->isClinicAdmin()
    || (int)$clinicUserInfo->getPermission('doctor-weekdays', 'edit') === 1;

$template->assign('can_edit', $canEdit ? 1 : 0);

include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorweekdayinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php';

$doctorsDao   = new ClinicDoctors();
$weekDao      = new ClinicDoctorWeekdays();
$timeslotsDao = new ClinicTimeslots();
$mapSlotDao   = new ClinicDoctorWeekdayTimeslots();

function redirectDoctorWeekdaysConfig($doctorId = 0, $notice = '')
{
    global $isAdminContext;

    $doctorId = (int)$doctorId;

    $staffQuery = '';
    $adminQuery = 'op=clinic_admin&act=doctor-weekdays&mod=list';

    if ($doctorId > 0) {
        $staffQuery .= ($staffQuery === '' ? '' : '&') . 'doctor_id=' . $doctorId;
        $adminQuery .= '&doctor_id=' . $doctorId;
    }

    if ($notice !== '') {
        $staffQuery .= ($staffQuery === '' ? '' : '&') . 'notice=' . urlencode($notice);
        $adminQuery .= '&notice=' . urlencode($notice);
    }

    clinicEntityReturnRedirect('doctor-weekdays', $staffQuery, $adminQuery);
}

$weekdayLabels = array(
    1 => $messages['clinic_doc_weekday_monday']    ?? 'Thứ 2',
    2 => $messages['clinic_doc_weekday_tuesday']   ?? 'Thứ 3',
    3 => $messages['clinic_doc_weekday_wednesday'] ?? 'Thứ 4',
    4 => $messages['clinic_doc_weekday_thursday']  ?? 'Thứ 5',
    5 => $messages['clinic_doc_weekday_friday']    ?? 'Thứ 6',
    6 => $messages['clinic_doc_weekday_saturday']  ?? 'Thứ 7',
    7 => $messages['clinic_doc_weekday_sunday']    ?? 'Chủ nhật',
);

$notice = '';

if (isset($_GET['notice'])) {
    $notice = strtolower(trim((string)$_GET['notice']));
}

if ($notice === '') {
    $notice = strtolower(trim((string)$request->element('notice')));
}

if ($notice === '') {
    $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    $params = array();

    if ($query) {
        parse_str($query, $params);
    }

    if (isset($params['notice'])) {
        $notice = strtolower(trim((string)$params['notice']));
    }
}

if ($notice === 'save-success') {
    $template->assign('success_message', 'Lưu cấu hình lịch làm việc thành công.');
} elseif ($notice === 'save-fail') {
    $template->assign('error_message', 'Không thể lưu cấu hình lịch làm việc.');
}

$doctorRows = array();

$doctorObjs = $doctorsDao->getObjects(
    1,
    '`is_active` = 1',
    array('full_name' => 'ASC'),
    300
);

if ($doctorObjs) {
    foreach ($doctorObjs as $d) {
        $doctorRows[] = array(
            'id'        => (int)$d->getId(),
            'full_name' => trim((string)$d->getFullName()),
        );
    }
}

$doctorIdPost = 0;

if (isset($_GET['doctor_id'])) {
    $doctorIdPost = (int)$_GET['doctor_id'];
}

if ($doctorIdPost <= 0 && isset($_POST['doctor_id'])) {
    $doctorIdPost = (int)$_POST['doctor_id'];
}

if ($doctorIdPost <= 0) {
    $doctorIdPost = (int)$request->element('doctor_id');
}

if ($doctorIdPost <= 0) {
    $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    $params = array();

    if ($query) {
        parse_str($query, $params);
    }

    if (isset($params['doctor_id'])) {
        $doctorIdPost = (int)$params['doctor_id'];
    }
}

if ($doctorIdPost <= 0 && !empty($doctorRows[0]['id'])) {
    $doctorIdPost = (int)$doctorRows[0]['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int)$request->element('save_weekdays') === 1) {
    $clinicUserInfo->checkPermission('doctor-weekdays', 'edit');

    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $doctorId = (int)$request->element('doctor_id');

    if ($doctorId <= 0) {
        redirectDoctorWeekdaysConfig(0, 'save-fail');
    }

    $postedWeekdays = $request->element('weekdays');

    if (!is_array($postedWeekdays)) {
        $postedWeekdays = array();
    }

    $activeWeekdays = array();

    foreach ($postedWeekdays as $wd) {
        $wd = (int)$wd;

        if ($wd >= 1 && $wd <= 7) {
            $activeWeekdays[$wd] = 1;
        }
    }

    $slotWd = isset($_POST['slot_wd']) && is_array($_POST['slot_wd'])
        ? $_POST['slot_wd']
        : array();

    $success = true;

    foreach ($weekdayLabels as $wd => $_label) {
        $wd = (int)$wd;
        $isActive = !empty($activeWeekdays[$wd]) ? 1 : 0;

        $info = new ClinicDoctorWeekdayInfo(
            $doctorId,
            $wd,
            $isActive,
            date('Y-m-d H:i:s'),
            0
        );

        if (!$weekDao->replaceRow($info)) {
            $success = false;
            break;
        }

        $selectedSlots = array();

        if ($isActive && isset($slotWd[$wd]) && is_array($slotWd[$wd])) {
            foreach ($slotWd[$wd] as $sid) {
                $sid = (int)$sid;

                if ($sid > 0) {
                    $selectedSlots[$sid] = $sid;
                }
            }
        }

        $mapSlotDao->replaceDoctorWeekdaySlots(
            $doctorId,
            $wd,
            array_values($selectedSlots)
        );
    }

    if ($success) {
        redirectDoctorWeekdaysConfig($doctorId, 'save-success');
    }

    redirectDoctorWeekdaysConfig($doctorId, 'save-fail');
}

$allTimeslotRows = array();

try {
    $tsList = $timeslotsDao->listAllSorted(true);

    if ($tsList && is_array($tsList)) {
        foreach ($tsList as $r) {
            $label = isset($r['label']) ? trim((string)$r['label']) : '';
            $start = isset($r['start_time']) ? substr((string)$r['start_time'], 0, 5) : '';
            $end   = isset($r['end_time']) ? substr((string)$r['end_time'], 0, 5) : '';

            $pickLabel = $label !== '' ? $label : ($start . ' - ' . $end);

            $allTimeslotRows[] = array(
                'id'         => (int)($r['id'] ?? 0),
                'label'      => $label,
                'start_time' => $start,
                'end_time'   => $end,
                'pick_label' => $pickLabel,
            );
        }
    }
} catch (Throwable $e) {
    $template->assign('error_message', 'Không thể tải danh sách khung giờ.');
}

$checkedWeekdays = array();
$slotCheckedByWeekday = array();

if ($doctorIdPost > 0) {
    try {
        $map = $weekDao->listDoctorWeekdays($doctorIdPost);

        if ($map && is_array($map)) {
            foreach ($map as $wd => $active) {
                if ((int)$active === 1) {
                    $checkedWeekdays[(int)$wd] = 1;
                }
            }
        }
    } catch (Throwable $e) {
        $map = array();
    }

    foreach ($weekdayLabels as $wdKey => $_lbl) {
        try {
            $slotCheckedByWeekday[$wdKey] = $mapSlotDao->mapDoctorWeekdaySlotIds(
                $doctorIdPost,
                (int)$wdKey
            );

            if (!is_array($slotCheckedByWeekday[$wdKey])) {
                $slotCheckedByWeekday[$wdKey] = array();
            }
        } catch (Throwable $e) {
            $slotCheckedByWeekday[$wdKey] = array();
        }
    }
}

$template->assign('doctor_id', $doctorIdPost);
$template->assign('doctor_list', $doctorRows);
$template->assign('weekday_labels', $weekdayLabels);
$template->assign('checked_weekdays', $checkedWeekdays);
$template->assign('all_timeslots', $allTimeslotRows);
$template->assign('slot_checked_wd', $slotCheckedByWeekday);
?>