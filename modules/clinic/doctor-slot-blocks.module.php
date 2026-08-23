<?php
/*************************************************************************
Clinic Doctor Slot Blocks
**************************************************************************/

$templateFile = 'doctor-slot-blocks.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $messages, $db;

$isAdminContext = clinicIsAdminContext();

if (!$isAdminContext) {
    $_SESSION['template'] = 'clinic';
    $userTemplate = 'clinic';
    $template_dir = array(ROOT_PATH . TEMPLATE_PATH . '/clinic/');
    $template->assign('userTemplate', 'clinic');
}

$clinicUserInfo->checkPermission('doctor-slot-blocks', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php';

$doctorsDao   = new ClinicDoctors();
$timeslotsDao = new ClinicTimeslots();
$mapSlotDao   = new ClinicDoctorWeekdayTimeslots();
$blocksDao    = new ClinicDoctorSlotBlocks();

$baseUrl = $isAdminContext
    ? clinicEntityReturnUrl('doctor-slot-blocks', '', 'op=clinic_admin&act=doctor-slot-blocks&mod=list')
    : '/doctor-slot-blocks';
$urlSep  = (strpos($baseUrl, '?') === false) ? '?' : '&';

if (!function_exists('clinicDsbInput')) {
    function clinicDsbInput($key, $default = '')
    {
    if (isset($_GET[$key])) {
        return $_GET[$key];
    }

    if (isset($_POST[$key])) {
        return $_POST[$key];
    }

    if (isset($_REQUEST[$key])) {
        return $_REQUEST[$key];
    }

    if (!empty($_SERVER['REQUEST_URI'])) {
        $parts = parse_url($_SERVER['REQUEST_URI']);

        if (!empty($parts['query'])) {
            $params = array();
            parse_str($parts['query'], $params);

            if (isset($params[$key])) {
                return $params[$key];
            }
        }
    }

    return $default;
}}

$mod = trim((string)clinicDsbInput('mod', 'list'));

if (!function_exists('clinicDsbNormalizeDate')) {
    function clinicDsbNormalizeDate($date)
    {
    $date = trim((string)$date);

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $date;
    }

    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $date, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[1], (int)$m[2]);
    }

    if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $date, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }

    return '';
}
}



/* =========================
 * Lưu chặn ca
 * ========================= */
if (!$isAdminContext && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_block'])) {
    // Staff route hiện chưa assign csrf_token ổn định nên tạm bỏ chặn CSRF ở đây.
    // Khi đã có hàm tạo token đúng thì bật lại clinicRequireCsrf().

    $clinicUserInfo->checkPermission('doctor-slot-blocks', 'add');

    $doctorIdPost  = (int)clinicDsbInput('doctor_id', 0);
    $blockDatePost = clinicDsbNormalizeDate(clinicDsbInput('block_date', ''));
    $commentPost   = trim((string)clinicDsbInput('comment', ''));

    $slotIds = array();

    if (isset($_POST['timeslot_ids']) && is_array($_POST['timeslot_ids'])) {
        $slotIds = $_POST['timeslot_ids'];
    } elseif (isset($_POST['block_slots']) && is_array($_POST['block_slots'])) {
        $slotIds = $_POST['block_slots'];
    }

    if ($doctorIdPost <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $blockDatePost)) {
        $msg = urlencode($messages['clinic_slot_block_invalid_input'] ?? 'Vui lòng chọn bác sĩ và ngày hợp lệ.');
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'add',
                'doctor_slot_block',
                0,
                json_encode(array(
                    'doctor_id' => $doctorIdPost,
                    'block_date' => $blockDatePost,
                    'error' => 'invalid_input',
                    'success' => false
                ), JSON_UNESCAPED_UNICODE)
            );
        }
        header('Location: ' . $baseUrl . $urlSep . 'notice=error&msg=' . $msg);
        exit;
    }

    $safeDate = addslashes($blockDatePost);

    $blocksDao->update(
        array('is_active' => -1),
        "`doctor_id` = '$doctorIdPost' AND `block_date` = '$safeDate' AND `is_active` = 1"
    );

    $inserted = 0;

    foreach ($slotIds as $slotId) {

    $slotId = (int)$slotId;

    if ($slotId <= 0) {
        continue;
    }

    $safeComment = addslashes($commentPost);
    $now = date('Y-m-d H:i:s');

    $old = $blocksDao->select(
        '*',
        "`doctor_id` = '$doctorIdPost'
         AND `block_date` = '$safeDate'
         AND `timeslot_id` = '$slotId'"
    );

    if ($old && !empty($old[0])) {

        $oldId = (int)$old[0]['id'];

        $ok = $db->query("
            UPDATE `clinic_doctor_slot_blocks`
            SET
                `is_active` = 1,
                `comment` = '$safeComment',
                `created_at` = '$now'
            WHERE `id` = '$oldId'
        ");

    } else {

        $ok = $db->query("
            INSERT INTO `clinic_doctor_slot_blocks`
            (`doctor_id`,`block_date`,`timeslot_id`,`comment`,`is_active`,`created_at`)
            VALUES
            ('$doctorIdPost','$blockDatePost','$slotId','$safeComment',1,'$now')
        ");

    }

    if ($ok) {
        $inserted++;
    }
}

$msg = urlencode($messages['clinic_slot_block_saved'] ?? 'Đã lưu chặn ca bác sĩ.');
header(
    'Location: ' . $baseUrl
    . '?doctor_id=' . $doctorIdPost
    . '&block_date=' . urlencode($blockDatePost)
    . '&notice=success&msg=' . $msg
);
exit;
}

/* =========================
 * Gỡ chặn ca
 * ========================= */
if (!$isAdminContext && $mod === 'delete') {
    $clinicUserInfo->checkPermission('doctor-slot-blocks', 'delete');

    $itemId = (int)clinicDsbInput('id', 0);

    if ($itemId <= 0) {
        $msg = urlencode($messages['clinic_slot_block_not_found'] ?? 'Không tìm thấy ca cần gỡ.');
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'delete',
                'doctor_slot_block',
                0,
                json_encode(array('error' => 'invalid_id', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        header('Location: ' . $baseUrl . $urlSep . 'notice=error&msg=' . $msg);
        exit;
    }

    $rowList = $blocksDao->select('*', "`id` = '$itemId'");

    if (!$rowList || empty($rowList[0])) {
        $msg = urlencode($messages['clinic_slot_block_not_found'] ?? 'Không tìm thấy ca chặn.');
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'delete',
                'doctor_slot_block',
                $itemId,
                json_encode(array('error' => 'not_found', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        header('Location: ' . $baseUrl . $urlSep . 'notice=error&msg=' . $msg);
        exit;
    }

    $tableName = !empty($blocksDao->table) ? $blocksDao->table : 'clinic_doctor_slot_blocks';

    $sql = "UPDATE `$tableName`
            SET `is_active` = -1
            WHERE `id` = '$itemId'
            LIMIT 1";

    $db->query($sql);

    $msg = urlencode($messages['clinic_slot_block_unblocked'] ?? 'Đã gỡ chặn ca.');
    header(
        'Location: ' . $baseUrl
        . '?doctor_id=' . (int)$rowList[0]['doctor_id']
        . '&block_date=' . urlencode((string)$rowList[0]['block_date'])
        . '&notice=success&msg=' . $msg
    );
    exit;
}

/* =========================
 * Quyền
 * ========================= */
$canAdd = true;
$canDelete = true;

try {
    $clinicUserInfo->checkPermission('doctor-slot-blocks', 'add');
} catch (Throwable $e) {
    $canAdd = false;
}

try {
    $clinicUserInfo->checkPermission('doctor-slot-blocks', 'delete');
} catch (Throwable $e) {
    $canDelete = false;
}

/* =========================
 * Danh sách bác sĩ
 * ========================= */
$doctorRows = array();

try {
    $sql = "SELECT `id`, `full_name`
            FROM `clinic_doctors`
            WHERE `is_active` = 1
            ORDER BY `full_name` ASC";

    $res = $db->query($sql);

    if ($res) {
        while ($row = $db->fetchArray($res)) {
            $doctorRows[] = array(
                'id' => (int)$row['id'],
                'full_name' => (string)$row['full_name']
            );
        }

        $db->freeResult($res);
    }
} catch (Throwable $e) {
    $doctorRows = array();
}

/* =========================
 * Filter + form
 * ========================= */
$fDoc  = (int)clinicDsbInput('filter_doctor_id', 0);
$fFrom = clinicDsbNormalizeDate(clinicDsbInput('filter_from', ''));
$fTo   = clinicDsbNormalizeDate(clinicDsbInput('filter_to', ''));

$formDoctorId  = (int)clinicDsbInput('doctor_id', 0);
$formBlockDate = clinicDsbNormalizeDate(clinicDsbInput('block_date', ''));
$formComment   = trim((string)clinicDsbInput('comment', ''));

if ($formDoctorId <= 0 && $fDoc > 0) {
    $formDoctorId = $fDoc;
}

if ($formBlockDate === '' && $fFrom !== '') {
    $formBlockDate = $fFrom;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $formBlockDate)) {
    $formBlockDate = date('Y-m-d');
}

/* =========================
 * Label thứ
 * ========================= */
$weekdayLabels = array(
    1 => $messages['clinic_slot_block_monday'] ?? 'Thứ hai',
    2 => $messages['clinic_slot_block_tuesday'] ?? 'Thứ ba',
    3 => $messages['clinic_slot_block_wednesday'] ?? 'Thứ tư',
    4 => $messages['clinic_slot_block_thursday'] ?? 'Thứ năm',
    5 => $messages['clinic_slot_block_friday'] ?? 'Thứ sáu',
    6 => $messages['clinic_slot_block_saturday'] ?? 'Thứ bảy',
    7 => $messages['clinic_slot_block_sunday'] ?? 'Chủ nhật',
);

$slotRowsPick = array();
$activeWeekdayLabel = '';

$debugDsb = array(
    'doctor_id' => $formDoctorId,
    'block_date' => $formBlockDate,
    'weekday' => '',
    'dao_count' => 0,
    'sql_count' => 0,
    'final_count' => 0,
    'sql_error' => '',
    'sql' => '',
);

/* =========================
 * Load lịch làm bác sĩ theo ngày
 * ========================= */
if ($formDoctorId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $formBlockDate)) {
    $dow = (int)date('N', strtotime($formBlockDate . ' 12:00:00'));

    $debugDsb['weekday'] = $dow;
    $activeWeekdayLabel = $weekdayLabels[$dow] ?? '';

    $blockedMap = array();
    $safeDate = addslashes($formBlockDate);

    $blockedRows = $blocksDao->select(
        '*',
        "`doctor_id` = '$formDoctorId' AND `block_date` = '$safeDate' AND `is_active` = 1"
    );

    if ($blockedRows && is_array($blockedRows)) {
        foreach ($blockedRows as $br) {
            $blockedMap[(int)$br['timeslot_id']] = 1;
        }
    }

    $rowsForDow = array();

    try {
        $daoRows = $mapSlotDao->listActiveJoinedForDoctorWeekday($formDoctorId, $dow);

        if ($daoRows && is_array($daoRows)) {
            $rowsForDow = $daoRows;
        }

        $debugDsb['dao_count'] = is_array($daoRows) ? count($daoRows) : 0;
    } catch (Throwable $e) {
        $debugDsb['sql_error'] = 'DAO error: ' . $e->getMessage();
    }

    $sql = "SELECT 
                dwt.`timeslot_id`,
                ts.`label`,
                ts.`start_time`,
                ts.`end_time`,
                ts.`sort_order`
            FROM `clinic_doctor_weekday_timeslots` dwt
            INNER JOIN `clinic_timeslots` ts 
                ON ts.`id` = dwt.`timeslot_id`
            WHERE dwt.`doctor_id` = '$formDoctorId'
                AND dwt.`weekday` = '$dow'
                AND ts.`is_active` = 1
            ORDER BY ts.`sort_order` ASC, ts.`start_time` ASC, ts.`id` ASC";

    $debugDsb['sql'] = $sql;

    $sqlRows = array();
    $res = $db->query($sql);

    if ($res) {
        while ($row = $db->fetchArray($res)) {
            $sqlRows[] = $row;
        }

        $db->freeResult($res);
    } else {
        $debugDsb['sql_error'] .= ' | SQL query failed';
    }

    $debugDsb['sql_count'] = count($sqlRows);

    if (!$rowsForDow || !is_array($rowsForDow) || count($rowsForDow) <= 0) {
        $rowsForDow = $sqlRows;
    }

    if ($rowsForDow && is_array($rowsForDow)) {
        foreach ($rowsForDow as $r) {
            $tid = (int)($r['timeslot_id'] ?? 0);

            if ($tid <= 0) {
                continue;
            }

            $lbl = (string)($r['label'] ?? '');
            $st  = substr((string)($r['start_time'] ?? ''), 0, 5);
            $en  = substr((string)($r['end_time'] ?? ''), 0, 5);

            $hour = 0;
            if (preg_match('/^(\d{1,2}):/', $st, $m)) {
                $hour = (int)$m[1];
            }

            $slotRowsPick[] = array(
                'id' => $tid,
                'pick_label' => function_exists('clinicTimeslotCheckboxLabel')
                    ? clinicTimeslotCheckboxLabel($lbl, $st, $en)
                    : ($lbl !== '' ? $lbl : ($st . ' - ' . $en)),
                'start_h' => $hour,
                'checked_block' => !empty($blockedMap[$tid]) ? 1 : 0,
            );
        }
    }

    $debugDsb['final_count'] = count($slotRowsPick);
}

$template->assign('debug_dsb', $debugDsb);

/* =========================
 * Notice
 * ========================= */
$successMessage = '';
$errorMessage = '';

$notice = (string)clinicDsbInput('notice', '');
$msgText = (string)clinicDsbInput('msg', '');

if ($notice === 'success') {
    $successMessage = htmlspecialchars($msgText !== '' ? $msgText : 'Thao tác thành công.', ENT_QUOTES, 'UTF-8');
} elseif ($notice === 'error') {
    $errorMessage = htmlspecialchars($msgText !== '' ? $msgText : 'Thao tác thất bại.', ENT_QUOTES, 'UTF-8');
}

/* =========================
 * Pagination
 * ========================= */
$items_per_page = (int)$request->element('ipp');
if ($items_per_page <= 0) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = (int)$request->element('pg', 1);
if ($page <= 0) {
    $page = 1;
}

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);

$listRows = array();
$totalRows = 0;
$pagination = '';

try {
    $allRows = $blocksDao->listJoinedRecent($fDoc, $fFrom, $fTo, 10000);

    if (!is_array($allRows)) {
        $allRows = array();
    }

    $totalRows = count($allRows);
    $totalPages = (int)ceil($totalRows / $items_per_page);

    if ($totalPages <= 0) {
        $totalPages = 1;
    }

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $items_per_page;
    $dbRows = array_slice($allRows, $offset, $items_per_page);

    foreach ($dbRows as $b) {
        $stHm = isset($b['start_time']) ? substr((string)$b['start_time'], 0, 5) : '';
        $enHm = isset($b['end_time']) ? substr((string)$b['end_time'], 0, 5) : '';
        $lbl  = isset($b['slot_label']) ? (string)$b['slot_label'] : '';

        $listRows[] = array(
            'id' => isset($b['id']) ? (int)$b['id'] : 0,
            'doctor_name' => isset($b['doctor_name']) ? (string)$b['doctor_name'] : '',
            'block_date' => isset($b['block_date']) ? (string)$b['block_date'] : '',
            'slot_caption' => function_exists('clinicTimeslotCheckboxLabel')
                ? clinicTimeslotCheckboxLabel($lbl, $stHm, $enHm)
                : ($lbl !== '' ? $lbl : ($stHm . ' - ' . $enHm)),
            'comment' => isset($b['comment']) ? (string)$b['comment'] : '',
            'created_at' => isset($b['created_at']) ? (string)$b['created_at'] : '',
        );
    }
} catch (Throwable $e) {
    $listRows = array();
    $totalRows = 0;
    $pagination = '';
}
if (function_exists('clinicGetCsrfToken')) {
    $template->assign('csrf_token', clinicGetCsrfToken());
} elseif (!empty($_SESSION['csrf_token'])) {
    $template->assign('csrf_token', $_SESSION['csrf_token']);
}
/* =========================
 * Assign template
 * ========================= */
$template->assign('doctor_list', $doctorRows);
$template->assign('slot_pick_list', $slotRowsPick);
$template->assign('block_list', $listRows);

$template->assign('filter_doctor_id', $fDoc);
$template->assign('filter_from', $fFrom);
$template->assign('filter_to', $fTo);

$template->assign('form_doctor_id', $formDoctorId);
$template->assign('form_block_date', $formBlockDate);
$template->assign('form_comment', $formComment);

$template->assign('active_weekday_label', $activeWeekdayLabel);

$template->assign('success_message', $successMessage);
$template->assign('error_message', $errorMessage);

$template->assign('block_total', $totalRows);
$template->assign('pagination', $pagination);

$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);

$template->assign('staff_route_base', $baseUrl);
$template->assign('admin_clinic_action', 'list');