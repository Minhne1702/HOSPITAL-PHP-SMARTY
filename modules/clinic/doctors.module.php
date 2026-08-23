<?php
/*************************************************************************
Doctors
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$_clinicRoleForDoctors = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;

// ── NHÁNH 1: ADMIN ────────────────────────────────────────────────────
if ($_clinicRoleForDoctors === CLINIC_ROLE_ADMIN) {
    $templateFile = 'doctors.tpl.html';
    include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
    global $clinicUserInfo;
    $clinicUserInfo->checkPermission('doctors', 'view');
    clinicPortalRedirectManageEntity('doctors');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

    $doctorsDao = new ClinicDoctors();
    $usersDao   = new ClinicUsers();
    $clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
    // URL gốc dùng cho redirect: /admin/doctors khi đang trong template clinic_admin, /doctors trong trường hợp còn lại.
    $adminDoctorsPath = (!empty($_SESSION['template']) && (string)$_SESSION['template'] === 'clinic_admin') ? '/admin/doctors' : '/doctors';

    // Đọc action + id để rẽ nhánh.
    $action   = strtolower(trim((string)(isset($_GET['action']) ? $_GET['action'] : '')));
    $doctorId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

    // Lịch BS theo tuần — cấu hình tại «Ngày làm BS»
    // Action 'schedule' chỉ là shortcut redirect sang trang /admin/doctor-weekdays để cấu hình ngày làm việc của BS.
    if ($action === 'schedule' && $doctorId > 0) {
        header('Location: /admin/doctor-weekdays?doctor_id=' . $doctorId);
        exit;
    }

    // ── ACTION: degrees — quản lý danh mục học hàm/học vị (clinic_doctor_degrees).
    //   • POST save_degree: thêm mới hoặc update theo edit_degree_id; chống trùng tên (case sensitive theo DAO).
    //   • GET ?notice=degree-add-success / degree-edit-success: hiển thị flash.
    //   • GET edit_degree_id=N: prefill form với degree N để chỉnh sửa.
    if ($action === 'degrees') {
        $template->assign('admin_clinic_action', 'degrees');
        include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_doctordegreeinfo.class.php');
        if (!class_exists('ClinicDoctorDegrees', false) || !class_exists('ClinicDoctorDegreeInfo', false)) {
            $template->assign('error_message', $messages['clinic_doctors_missing_degree_class']);
            $template->assign('degree_rows', adminClinicLoadDoctorDegreeRows(false));
            return;
        }
        $degreeDao = new ClinicDoctorDegrees();
        if (!empty($_GET['notice']) && $_GET['notice'] === 'degree-add-success') {
            $template->assign('success_message', $messages['clinic_doctors_degree_add_success']);
        }
        if (!empty($_GET['notice']) && $_GET['notice'] === 'degree-edit-success') {
            $template->assign('success_message', $messages['clinic_doctors_degree_edit_success']);
        }
        $editDegreeId = (int)($_GET['edit_degree_id'] ?? 0);
        $editDegree = null;
        if ($editDegreeId > 0) {
            $editDegree = $degreeDao->getObject($editDegreeId);
            if (!$editDegree) {
                $editDegreeId = 0;
                $editDegree = null;
            }
        }
        $template->assign('edit_degree_id', $editDegreeId);
        $template->assign('edit_degree', array(
            'name' => $editDegree ? trim((string)$editDegree->getName()) : '',
            'name_en' => $editDegree && method_exists($editDegree, 'getNameEn') ? trim((string)$editDegree->getNameEn()) : '',
            'is_active' => $editDegree ? (int)$editDegree->getIsActive() : 1,
        ));
        $template->assign('degree_rows', adminClinicLoadDoctorDegreeRows(false));
        return;
    }

    // ── CREATE ────────────────────────────────────────────────────────
    // Tạo mới bác sĩ: yêu cầu họ tên + email + mật khẩu (mật khẩu sẽ hash bcrypt).
    //   1) Tạo trước record clinic_users với role=DOCTOR (lưu thông tin tài khoản đăng nhập).
    //   2) Sinh doctor_code "BS-XXXXXX" theo user id và tạo record clinic_doctors gắn user_id đó.
    //   3) Validate email trùng (chống tạo 2 user cùng email) trước khi insert.
    //   4) Audit log + redirect kèm flash add-success.
    if ($action === 'create') {
        $template->assign('admin_clinic_action', 'add');
        if (!empty($_GET['notice']) && $_GET['notice'] === 'add-success') {
            $template->assign('success_message', $messages['clinic_doctors_add_success']);
        }
        $template->assign('specialties', adminClinicLoadSpecialtyPickerRows(false));

        // Load danh mục bằng cấp active từ DB (chỉ active) → fill dropdown "Bằng cấp" trên form thêm BS.
        // Sử dụng $seenDegree để khử trùng tên (DB có thể có entry trùng do nhập tay).
        $degreeOptions = array();
        include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
        if (class_exists('ClinicDoctorDegrees', false)) {
            try {
                $degreeDao  = new ClinicDoctorDegrees();
                $degreeObjs = $degreeDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
                if ($degreeObjs && is_array($degreeObjs)) {
                    $seenDegree = array();
                    foreach ($degreeObjs as $deg) {
                        if (!is_object($deg) || !method_exists($deg, 'getName')) {
                            continue;
                        }
                        $degName = trim((string)$deg->getName());
                        if ($degName === '' || isset($seenDegree[$degName])) {
                            continue;
                        }
                        $seenDegree[$degName] = true;
                        $degreeOptions[] = array('value' => $degName, 'label' => $degName);
                    }
                }
            } catch (Throwable $e) {
                error_log('[doctors create degree load] ' . $e->getMessage());
            }
        }
        $template->assign('degree_options', $degreeOptions);
        return;
    }

    // ── EDIT ──────────────────────────────────────────────────────────
    // Chỉnh sửa BS: cập nhật cả clinic_users (full_name/email/phone/password) và clinic_doctors
    //   (full_name/specialty/degree/license_number/is_active). Chống email trùng tài khoản khác.
    //   Mật khẩu để trống → giữ nguyên hash cũ; có nhập → hash bcrypt và update.
    if ($action === 'edit' && $doctorId > 0) {
        $template->assign('admin_clinic_action', 'edit');
        $doctorObj = $doctorsDao->getObject($doctorId);
        if (!$doctorObj) {
            clinicRedirect($adminDoctorsPath);
        }
        $userObj = $usersDao->getObject((int)$doctorObj->getUserId());
        if (!empty($_GET['notice']) && $_GET['notice'] === 'edit-success') {
            $template->assign('success_message', $messages['clinic_doctors_edit_success']);
        }
        $specRows = adminClinicLoadSpecialtyPickerRows(false);
        $specPick = adminClinicDoctorSpecialtyDisplayAndPickerId((string)$doctorObj->getSpecialty(), $specRows);
        $degRaw = trim((string)$doctorObj->getDegree());
        if ($degRaw === '') {
            $degRaw = trim((string)$doctorObj->getLicenseNumber());
        }
        if ($degRaw === '') {
            $degRaw = '';
        }
        $degreeOptions = array();
        $seenDegree    = array();
        include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
        if (class_exists('ClinicDoctorDegrees', false)) {
            try {
                $degreeDao  = new ClinicDoctorDegrees();
                $degreeObjs = $degreeDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
                if ($degreeObjs && is_array($degreeObjs)) {
                    foreach ($degreeObjs as $deg) {
                        if (!is_object($deg) || !method_exists($deg, 'getName')) {
                            continue;
                        }
                        $degName = trim((string)$deg->getName());
                        if ($degName === '' || isset($seenDegree[$degName])) {
                            continue;
                        }
                        $seenDegree[$degName] = true;
                        $degreeOptions[] = array('value' => $degName, 'label' => $degName);
                    }
                }
            } catch (Throwable $e) {
                error_log('[doctors edit degree load] ' . $e->getMessage());
            }
        }
        // Nếu degree hiện tại của BS không có trong danh mục active (đã bị tắt hoặc nhập tay)
        // thì prepend vào đầu options để dropdown vẫn hiển thị giá trị cũ — tránh mất dữ liệu khi save lại.
        if ($degRaw !== '' && !isset($seenDegree[$degRaw])) {
            array_unshift($degreeOptions, array('value' => $degRaw, 'label' => $degRaw));
        }
        $template->assign('degree_options', $degreeOptions);
        $template->assign('id', $doctorId);
        $template->assign('item', array(
            '_id'        => $doctorId,
            'full_name'  => $doctorObj->getFullName(),
            'specialty_id' => (int)$specPick['picker_id'],
            'email'      => $userObj ? $userObj->getEmail() : '',
            'phone'      => $userObj ? $userObj->getPhone() : '',
            'degree'     => $degRaw,
            'is_active'  => (int)$doctorObj->getIsActive(),
        ));
        $template->assign('specialties', $specRows);
        return;
    }

    // ── DELETE ────────────────────────────────────────────────────────
    // Xoá mềm BS: chỉ set is_active = 0 trong clinic_doctors (giữ nguyên dữ liệu cho audit).
    // Yêu cầu confirm_delete trong POST để chống xoá nhầm. Audit log trước khi redirect.
    if ($action === 'delete' && $doctorId > 0) {
        $template->assign('admin_clinic_action', 'delete');
        $template->assign('doctor_remove_mode', 'delete');
        $doctorObj = $doctorsDao->getObject($doctorId);
        if (!$doctorObj) {
            clinicRedirect($adminDoctorsPath);
        }
        if (!empty($_GET['notice']) && $_GET['notice'] === 'delete-success') {
            $template->assign('success_message', $messages['clinic_doctors_delete_success']);
        }
        $template->assign('id', $doctorId);
        $template->assign('item', array(
            '_id'       => $doctorId,
            'full_name' => $doctorObj->getFullName(),
            'email'     => '',
        ));
        return;
    }

    // ── CLEAN (hard delete DB) ─────────────────────────────────────────
    // Xóa hẳn bản ghi bác sĩ + tài khoản user liên quan (nếu có) cùng session/token/phân quyền.
    // Có thể thất bại khi còn dữ liệu ràng buộc FK (vd. lịch hẹn đã phát sinh) -> báo lỗi để admin xử lý.
    if ($action === 'clean' && $doctorId > 0) {
        $template->assign('admin_clinic_action', 'cleantrash');
        $template->assign('doctor_remove_mode', 'clean');
        $doctorObj = $doctorsDao->getObject($doctorId);
        if (!$doctorObj) {
            clinicRedirect($adminDoctorsPath);
        }

        $template->assign('id', $doctorId);
        $template->assign('item', array(
            '_id'       => $doctorId,
            'full_name' => $doctorObj->getFullName(),
            'email'     => '',
        ));
        return;
    }

    // ── LIST (default) ────────────────────────────────────────────────
    // Danh sách BS với bộ lọc: q (keyword tìm tên/code/SĐT/license/degree), specialty (id hoặc tên), status (active/inactive).
    // Filter specialty hỗ trợ cả id (digit) và tên (so sánh strcasecmp). Lọc keyword bằng helper adminClinicDoctorsContainsKeyword.
    $template->assign('admin_clinic_action', 'list');
    if (!empty($_GET['notice'])) {
        $noticeMap = array(
            'add-success'    => $messages['clinic_doctors_add_success'],
            'edit-success'   => $messages['clinic_doctors_edit_success'],
            'delete-success' => $messages['clinic_doctors_delete_inactive'],
            'clean-success'  => $messages['clinic_doctors_clean_success'],
        );
        $notice = (string)$_GET['notice'];
        if (isset($noticeMap[$notice])) {
            $template->assign('success_message', $noticeMap[$notice]);
        }
    }

    $statusIn = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : 'active';
    if ($statusIn === '') {
        $statusIn = 'active';
    }
    $filter = array(
        'q'         => trim((string)(isset($_GET['q'])         ? $_GET['q']         : '')),
        'specialty' => trim((string)(isset($_GET['specialty']) ? $_GET['specialty'] : '')),
        'status'    => $statusIn,
    );
    if (!in_array($filter['status'], array('active', 'inactive', 'all'), true)) {
        $filter['status'] = 'active';
    }

    // Mặc định chỉ hiển thị BS đang hoạt động; delete (ẩn) set is_active=0 nên sẽ biến khỏi danh sách mặc định.
    $condition = '1>0';
    if ($filter['status'] === 'active') {
        $condition .= " AND is_active = 1";
    } elseif ($filter['status'] === 'inactive') {
        $condition .= " AND is_active = 0";
    }

    // Lấy danh sách BS theo điều kiện đã build, sắp id giảm dần (BS mới nhất lên đầu).
    $doctorObjects = $doctorsDao->getObjects(1, $condition, array('id' => 'DESC'), 1000);
    if (!$doctorObjects) {
        $doctorObjects = array();
    }

    // specialtyOptions: cho dropdown filter (kèm option "Tất cả"). specRows: rows raw để map id↔tên.
    // usersCache: cache user theo userId tránh query lặp khi nhiều BS cùng được duyệt.
    $specialtyOptions = adminClinicLoadSpecialtyPickerRows(true);
    $specRows = adminClinicLoadSpecialtyPickerRows(false);
    $usersCache = array();
    $doctors = array();

    foreach ($doctorObjects as $d) {
        $doctorId = (int)$d->getId();
        if ($doctorId <= 0) {
            continue;
        }

        $specPick = adminClinicDoctorSpecialtyDisplayAndPickerId((string)$d->getSpecialty(), $specRows);
        $specialtyLabel = trim((string)$specPick['display']);
        if ($specialtyLabel === '') {
            $specialtyLabel = $messages['clinic_doctors_uncategorized'];
        }
        $specialtyFilterId = (int)$specPick['picker_id'];

        $fullName = trim((string)$d->getFullName());
        $doctorCode = trim((string)$d->getDoctorCode());
        $licenseNumber = trim((string)$d->getLicenseNumber());
        $degreeVal = trim((string)$d->getDegree());
        if ($degreeVal === '') {
            $degreeVal = $licenseNumber;
        }
        $isActive = ((int)$d->getIsActive() === 1) ? 1 : 0;
        $userId = (int)$d->getUserId();

        if ($filter['specialty'] !== '') {
            $fs = trim((string)$filter['specialty']);
            if ($fs !== '' && ctype_digit($fs)) {
                if ((string)$specialtyFilterId !== (string)(int)$fs) {
                    continue;
                }
            } elseif (strcasecmp($specialtyLabel, $fs) !== 0) {
                continue;
            }
        }

        $linkedUser = null;
        if ($userId > 0) {
            if (!isset($usersCache[$userId])) {
                $usersCache[$userId] = $usersDao->getObject($userId);
            }
            $linkedUser = $usersCache[$userId];
        }
        $phone = $linkedUser ? trim((string)$linkedUser->getPhone()) : '';

        if (!adminClinicDoctorsContainsKeyword(array($fullName, $doctorCode, $specialtyLabel, $phone, $licenseNumber, $degreeVal), $filter['q'])) {
            continue;
        }

        $avatar = trim((string)$d->getAvatar());
        $doctors[] = array(
            '_id'         => $doctorId,
            'full_name'   => $fullName ? $fullName : $messages['clinic_doctor_default'],
            'doctor_code' => $doctorCode,
            'specialty'   => $specialtyLabel,
            'degree'      => $degreeVal !== '' ? $degreeVal : $messages['clinic_doctors_bs'],
            'is_active'   => $isActive,
            'phone'       => $phone,
            'avatar'      => $avatar,
            'schedule'    => '',
            'bio'         => trim((string)$d->getBio()),
            'rating'      => '5.0',
            'review_count' => 0,
        );
    }

    $template->assign('doctors', $doctors);
    $template->assign('specialties', $specialtyOptions);
    $template->assign('filter', $filter);
    return;
}

include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');

// Helper: load list chuyên khoa active để dùng cho cả nhánh public và doctor read-only.
// Format đơn giản (_id=name, name=name) — public page filter theo tên thay vì id.


// ── NHÁNH 2: DOCTOR + RECEPTIONIST ────────────────────────────────────
// Doctor + Receptionist: read-only list
// Bác sĩ và lễ tân chỉ được xem danh sách (không được CRUD), dùng để chọn/tham khảo BS.
// Yêu cầu permission 'doctors.view'; render với filter rỗng để template không hiển thị bộ lọc.
if (in_array($_clinicRoleForDoctors, array(CLINIC_ROLE_DOCTOR, CLINIC_ROLE_RECEPTIONIST), true)) {
    $_doctorListUid = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
    if ($_doctorListUid <= 0) {
        return;
    }
    include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
    global $clinicUserInfo;
    $clinicUserInfo->checkPermission('doctors', 'view');

    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    $doctorsDao = new ClinicDoctors();
    $doctorObjects = $doctorsDao->getObjects(1, 'is_active = 1', array('full_name' => 'ASC'), 200);
    $doctors = array();
    if ($doctorObjects) {
        foreach ($doctorObjects as $d) {
            $avatar = trim((string)$d->getAvatar());
            $degree = trim((string)$d->getDegree());
            if ($degree === '') {
                $degree = trim((string)$d->getLicenseNumber());
            }
            $doctors[] = array(
                '_id' => $d->getId(), 'full_name' => $d->getFullName(),
                'doctor_code' => $d->getDoctorCode(), 'specialty' => $d->getSpecialty(),
                'degree' => $degree, 'is_active' => (int)$d->getIsActive(),
                'phone' => '', 'avatar' => $avatar,
                'bio' => trim((string)$d->getBio()),
            );
        }
    }
    $template->assign('doctors', $doctors);
    $template->assign('filter', array('q' => '', 'specialty' => '', 'status' => ''));
    return;
}

// ── NHÁNH 3: PUBLIC PAGE ──────────────────────────────────────────────
$templateFile = 'doctors.tpl.html';
$lang = isset($lang) ? $lang : 'vn';
$isEn = ($lang === 'en');
$topNav = array(
    array("name" => $messages['clinic_nav_home'], "url" => "/"),
    array("name" => $messages['clinic_nav_doctors'],    "url" => "/doctors"),
);
$template->assign('topNav', $topNav);
$template->assign('pageTitle', $messages['clinic_doctors_page_title']);

include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
$doctorsDao = new ClinicDoctors();

$filterQ = trim((string)(isset($_GET['q']) ? $_GET['q'] : ''));
$filterSpec = trim((string)(isset($_GET['spec']) ? $_GET['spec'] : ''));
$condition = 'is_active = 1';
if ($filterQ !== '') {
    $q = addslashes($filterQ);
    $condition .= " AND (full_name LIKE '%$q%' OR specialty LIKE '%$q%')";
}
if ($filterSpec !== '') {
    $condition .= " AND specialty = '" . addslashes($filterSpec) . "'";
}

include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
$specsDaoPub = new ClinicSpecialtys();
$degreeDaoPub = new ClinicDoctorDegrees();
try {
    $specObjsPub = $specsDaoPub->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
} catch (Throwable $e) {
    $specObjsPub = array();
}

$doctorObjects = $doctorsDao->getObjects(1, $condition, array('full_name' => 'ASC'), 9999);
$doctors = array();

# Build specialties list cho filter
$specialties = array();
if ($specObjsPub && is_array($specObjsPub)) {
    foreach ($specObjsPub as $spObj) {
        if (!is_object($spObj) || !method_exists($spObj, 'getName')) continue;
        $rawName = trim((string)$spObj->getName());
        if ($rawName === '') continue;
        $specialties[] = array(
            '_id' => $rawName,
            'value' => $rawName,
            'name' => trim((string)$spObj->getName($lang)),
        );
    }
}

if ($doctorObjects) {
    foreach ($doctorObjects as $d) {
        $avatar = trim((string)$d->getAvatar());
        $degree = trim((string)$d->getDegree());
        if ($degree === '') $degree = trim((string)$d->getLicenseNumber());
        $rawSpec = trim((string)$d->getSpecialty());
        $displaySpec = method_exists($specsDaoPub, 'getLocalizedNameByName')
            ? $specsDaoPub->getLocalizedNameByName($rawSpec, $lang)
            : $rawSpec;
        $displayDegree = method_exists($degreeDaoPub, 'getLocalizedNameByName')
            ? $degreeDaoPub->getLocalizedNameByName($degree, $lang)
            : $degree;
        $displayBio = trim((string)$d->getBio($lang));

        $doctors[] = array(
            '_id'         => $d->getId(),
            'full_name'   => $d->getFullName(),
            'doctor_code' => $d->getDoctorCode(),
            'specialty'   => $displaySpec,
            'specialty_value' => $rawSpec,
            'degree'      => $displayDegree !== '' ? $displayDegree : $messages['clinic_doctor_default'],
            'is_active'   => (int)$d->getIsActive(),
            'phone'       => '',
            'avatar'      => $avatar,
            'bio'         => $displayBio,
            'rating'      => '5.0',
            'review_count' => 0,
        );
    }
}
$template->assign('doctors', $doctors);
$template->assign('specialties', $specialties);
$template->assign('filter', array('q' => $filterQ, 'specialty' => $filterSpec, 'status' => ''));
?>
