<?php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'includes/functions.inc.php');
include_once(ROOT_PATH . 'includes/admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/data/validate.class.php');

function clinicApiLoginCheck($username, $password)
{
    global $amessages;

    $clinicUsersDao = new ClinicUsers();

    $username = trim((string)$username);
    $password = trim((string)$password);

    if ($username == '' && $password == '') {
        return array(
            'success' => false,
            'field' => 'form',
            'message' => $amessages['clinic_login_empty_form']
        );
    }

    if ($username == '') {
        return array(
            'success' => false,
            'field' => 'username',
            'message' => $amessages['clinic_login_empty_username']
        );
    }

    if ($password == '') {
        return array(
            'success' => false,
            'field' => 'password',
            'message' => $amessages['clinic_login_empty_password']
        );
    }

    $user = $clinicUsersDao->getObject($username, 'email');

    if (!$user) {
        $user = $clinicUsersDao->getObject($username, 'phone');
    }

    if (!$user) {
        return array(
            'success' => false,
            'field' => 'username',
            'message' => $amessages['clinic_login_user_not_found']
        );
    }

    if (method_exists($user, 'getIsActive')) {
        if ((int)$user->getIsActive() !== 1) {
            if (method_exists($user, 'getVerifyToken') && $user->getVerifyToken() !== '') {
                return array(
                    'success' => false,
                    'field' => 'not_verified',
                    'message' => 'Tài khoản chưa xác thực email. Vui lòng kiểm tra hộp thư đến hoặc liên hệ quản trị viên.'
                );
            }
            return array(
                'success' => false,
                'field' => 'username',
                'message' => $amessages['clinic_login_user_locked']
            );
        }
    }

    $hash = (string)$user->getPasswordHash();

    if ($hash == '' || !password_verify($password, $hash)) {
        return array(
            'success' => false,
            'field' => 'password',
            'message' => $amessages['clinic_login_wrong_password']
        );
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_login_success'],
        'user' => $user
    );
}
function clinicApiLoginOtpSend($login)
{
    global $amessages;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $clinicUsersDao = new ClinicUsers();

    $login = trim((string)$login);

    if ($login == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_empty_login']
        );
    }

    $user = $clinicUsersDao->getObject($login, 'email');

    if (!$user) {
        $user = $clinicUsersDao->getObject($login, 'phone');
    }

    if (!$user) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_user_not_found']
        );
    }

    $email = $user->getEmail();

    if ($email == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_email_missing']
        );
    }

    $otpCode = rand(100000, 999999);

    $_SESSION['clinic_login_otp_user_id'] = $user->getId();
    $_SESSION['clinic_login_otp_code'] = password_hash($otpCode, PASSWORD_DEFAULT);
    $_SESSION['clinic_login_otp_expired'] = time() + 300;

    if (!headers_sent()) {
        setcookie(session_name(), session_id(), time() + 300, '/');
    }

    $sent = sendClinicLoginOTPMail(
        $email,
        $user->getFullName(),
        $otpCode
    );

    if (!$sent) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_mail_failed']
        );
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_login_otp_sent'],
        'session_name' => session_name(),
        'session_id' => session_id()
    );
}

function clinicApiLoginOtpVerify($otpCode)
{
    global $amessages;
    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $clinicUsersDao = new ClinicUsers();
    $validator = new Validate();

    $otpCode = trim((string)$otpCode);

    $check = $validator->validClinicOtp($otpCode, 'OTP');
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_wrong'] ?? 'Mã OTP không hợp lệ.'
        );
    }

    if ($otpCode == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_empty_code']
        );
    }

    if (
        empty($_SESSION['clinic_login_otp_user_id']) ||
        empty($_SESSION['clinic_login_otp_code']) ||
        empty($_SESSION['clinic_login_otp_expired'])
    ) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_required']
        );
    }

    if (time() > $_SESSION['clinic_login_otp_expired']) {
        unset($_SESSION['clinic_login_otp_user_id']);
        unset($_SESSION['clinic_login_otp_code']);
        unset($_SESSION['clinic_login_otp_expired']);

        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_expired']
        );
    }

    if (!password_verify($otpCode, $_SESSION['clinic_login_otp_code'])) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_wrong']
        );
    }

    $user = $clinicUsersDao->getObject($_SESSION['clinic_login_otp_user_id']);

    if (!$user) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_login_otp_user_not_found']
        );
    }

    if (method_exists($user, 'getIsActive') && (int)$user->getIsActive() !== 1) {
        return array(
            'success' => false,
            'message' => 'Tài khoản chưa được kích hoạt. Vui lòng xác thực email trước khi đăng nhập.'
        );
    }

    unset($_SESSION['clinic_login_otp_user_id']);
    unset($_SESSION['clinic_login_otp_code']);
    unset($_SESSION['clinic_login_otp_expired']);

    return array(
        'success' => true,
        'message' => $amessages['clinic_login_otp_success'],
        'user' => $user
    );
}
function clinicApiUserData($user)
{
    return array(
        'user_id'      => (int)$user->getId(),
        'full_name'    => (string)$user->getFullName(),
        'email'        => (string)$user->getEmail(),
        'phone'        => (string)$user->getPhone(),
        'role'         => (string)$user->getRole(),
        'device_token' => (string)$user->getDeviceToken()
    );
}

function clinicApiSaveDeviceToken($user, $token)
{
    $token = trim((string)$token);

    if ($token == '') {
        return;
    }

    $clinicUsersDao = new ClinicUsers();

    $properties = $user->getProperties();

    if (!is_array($properties)) {
        $properties = array();
    }

    $properties['device_token'] = $token;

    $clinicUsersDao->updateData(array(
        'device_token' => $token,
        'device_token_updated' => date('Y-m-d H:i:s'),
        'properties' => serialize($properties)
    ), $user->getId());
}

function clinicApiNotifyUser($userId, $title, $data = array())
{
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'modules/mobile/functions/send_notification.php');

    $usersDao = new ClinicUsers();
    $user = $usersDao->getObject((int)$userId);

    if (!$user || !method_exists($user, 'getDeviceToken')) {
        return array(
            'sent' => 0,
            'message' => 'Không tìm thấy user hoặc user không có getDeviceToken.',
            'user_id' => (int)$userId
        );
    }

    $deviceToken = trim((string)$user->getDeviceToken());

    if ($deviceToken == '') {
        return array(
            'sent' => 0,
            'message' => 'Device token rỗng.',
            'user_id' => (int)$userId
        );
    }

    $result = funcSendNotification($title, $deviceToken, $data);

    return array(
        'sent' => (isset($result['http_code']) && (int)$result['http_code'] == 200) ? 1 : 0,
        'user_id' => (int)$userId,
        'result' => $result
    );
}

function clinicApiNotifyRole($role, $title, $data = array())
{
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'modules/mobile/functions/send_notification.php');

    $usersDao = new ClinicUsers();

    $role = addslashes(trim((string)$role));

    $users = $usersDao->getObjects(
        1,
        "`role` = '$role' AND `is_active` = 1 AND `device_token` IS NOT NULL AND `device_token` <> ''",
        array('id' => 'ASC'),
        100
    );

    $sent = 0;
    $results = array();

    if ($users) {
        foreach ($users as $user) {
            if (!method_exists($user, 'getDeviceToken')) {
                continue;
            }

            $deviceToken = trim((string)$user->getDeviceToken());

            if ($deviceToken == '') {
                continue;
            }

            $result = funcSendNotification($title, $deviceToken, $data);

            $ok = isset($result['http_code']) && (int)$result['http_code'] == 200;

            if ($ok) {
                $sent++;
            }

            $results[] = array(
                'user_id' => (int)$user->getId(),
                'sent' => $ok ? 1 : 0,
                'result' => $result
            );
        }
    }

    return array(
        'sent' => $sent,
        'role' => $role,
        'results' => $results
    );
}

function clinicApiGetPatientUserFromAppointment($apt)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    $usersDao = new ClinicUsers();
    $patientsDao = new ClinicPatients();

    $patientId = (int)$apt->getPatientId();

    $user = $usersDao->getObject($patientId);

    if ($user && method_exists($user, 'getRole') && $user->getRole() === 'patient') {
        return $user;
    }

    $patient = $patientsDao->getObject($patientId);

    if ($patient && method_exists($patient, 'getUserId')) {
        return $usersDao->getObject((int)$patient->getUserId());
    }

    return 0;
}

function clinicApiGetDoctorUserFromAppointment($apt)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

    $usersDao = new ClinicUsers();
    $doctorsDao = new ClinicDoctors();

    $doctorId = (int)$apt->getDoctorId();

    $user = $usersDao->getObject($doctorId);

    if ($user && method_exists($user, 'getRole') && $user->getRole() === 'doctor') {
        return $user;
    }

    $doctor = $doctorsDao->getObject($doctorId);

    if ($doctor && method_exists($doctor, 'getUserId')) {
        return $usersDao->getObject((int)$doctor->getUserId());
    }

    return 0;
}

function clinicApiSigninSendOtp($email, $phone)
{
    global $amessages;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $clinicUsersDao = new ClinicUsers();
    $validator = new Validate();

    $email = trim((string)$email);
    $phone = trim((string)$phone);

    if ($email == '' || $phone == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_empty_email_phone']
        );
    }

    $check = $validator->validEmail($email, 'Email');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $check = $validator->validClinicPhone($phone, 'Số điện thoại');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    if ($clinicUsersDao->getObject($email, 'email')) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_email_exists']
        );
    }

    if ($clinicUsersDao->getObject($phone, 'phone')) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_phone_exists']
        );
    }

    $otpCode = rand(100000, 999999);

    $_SESSION['clinic_signin_email'] = $email;
    $_SESSION['clinic_signin_phone'] = $phone;
    $_SESSION['clinic_signin_otp_code'] = password_hash($otpCode, PASSWORD_DEFAULT);
    $_SESSION['clinic_signin_otp_expired'] = time() + 300;

    if (!headers_sent()) {
        setcookie(session_name(), session_id(), time() + 300, '/');
    }
    if (function_exists('sendClinicSigninOTPMail')) {
        $sent = sendClinicSigninOTPMail($email, $otpCode);

    } else {
        $sent = false;
    }

    if (!$sent) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_otp_send_failed']
        );
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_signin_otp_sent'],
        'session_id' => session_id()
    );
}

function clinicApiSigninCreate($data)
{
    global $amessages;

    $clinicUsersDao = new ClinicUsers();
    $validator = new Validate();

    $full_name = trim((string)($data['full_name'] ?? ''));

    $phone = trim((string)($data['phone'] ?? ''));

    $email = trim((string)($data['email'] ?? ''));
 
    $otp = trim((string)($data['otp'] ?? ''));
  
    $birthday = trim((string)($data['birthday'] ?? ($data['birth_date'] ?? ($data['birth_day'] ?? ''))));
  
    $gender = trim((string)($data['gender'] ?? ''));

    $password = trim((string)($data['password'] ?? ''));

    $confirm_password = trim((string)($data['confirm_password'] ?? ''));

    $check = $validator->validClinicRequiredFields(
        array(
            'full_name' => $full_name,
            'phone' => $phone,
            'email' => $email,
            'otp' => $otp,
            'birthday' => $birthday,
            'gender' => $gender,
            'password' => $password,
            'confirm_password' => $confirm_password
        ),
        array(
            'full_name' => 'Họ tên',
            'phone' => 'Số điện thoại',
            'email' => 'Email',
            'otp' => 'OTP',
            'birthday' => 'Ngày sinh',
            'gender' => 'Giới tính',
            'password' => 'Mật khẩu',
            'confirm_password' => 'Nhập lại mật khẩu'
        ),
        $amessages['clinic_signin_empty_info'] ?? 'Vui lòng nhập đầy đủ thông tin.'
    );

    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'field' => $check['field'],
            'message' => $check['message']
        );
    }

    $check = $validator->validEmail($email, 'Email');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $check = $validator->validClinicPhone($phone, 'Phone');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $check = $validator->validClinicOtp($otp, 'OTP');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $check = $validator->validClinicDate($birthday, 'Birthday');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $check = $validator->validClinicGender($gender, 'Gender');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $check = $validator->validClinicPasswordSimple($password, 'Mật khẩu', 8);
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'field' => 'password',
            'message' => $amessages['clinic_signin_password_short'] ?? $check['message']
        );
    }

    $check = $validator->validClinicConfirmPassword($password, $confirm_password, 'Nhập lại mật khẩu');
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'field' => 'confirm_password',
            'message' => $amessages['clinic_signin_password_not_match'] ?? $check['message']
        );
    }

    if (
        empty($_SESSION['clinic_signin_email']) ||
        empty($_SESSION['clinic_signin_phone']) ||
        empty($_SESSION['clinic_signin_otp_code']) ||
        empty($_SESSION['clinic_signin_otp_expired'])
    ) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_otp_required']
        );
    }

    if ($email !== $_SESSION['clinic_signin_email'] || $phone !== $_SESSION['clinic_signin_phone']) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_otp_info_not_match']
        );
    }

    if (time() > $_SESSION['clinic_signin_otp_expired']) {
        unset($_SESSION['clinic_signin_email']);
        unset($_SESSION['clinic_signin_phone']);
        unset($_SESSION['clinic_signin_otp_code']);
        unset($_SESSION['clinic_signin_otp_expired']);

        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_otp_expired']
        );
    }

    if (!password_verify($otp, $_SESSION['clinic_signin_otp_code'])) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_otp_wrong']
        );
    }

    if ($clinicUsersDao->getObject($email, 'email')) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_email_exists']
        );
    }

    if ($clinicUsersDao->getObject($phone, 'phone')) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_phone_exists']
        );
    }

    $properties = array(
        'birthday' => $birthday,
        'gender' => $gender
    );

    $fields = array(
        'role' => 'patient',
        'phone' => $phone,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'full_name' => $full_name,
        'birth_date' => $birthday,
        'is_active' => 1,
        'created_by' => 0,
        'created_at' => date('Y-m-d H:i:s'),
        'properties' => serialize($properties)
    );

    $result = $clinicUsersDao->addData($fields);

    if (!$result) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_signin_create_failed']
        );
    }

    $clinicPatientsDao = new ClinicPatients();
    $clinicPatientsDao->ensureProfileForUser((int)$result, $birthday, $gender);

    $newUser = $clinicUsersDao->getObject($email, 'email');

    unset($_SESSION['clinic_signin_email']);
    unset($_SESSION['clinic_signin_phone']);
    unset($_SESSION['clinic_signin_otp_code']);
    unset($_SESSION['clinic_signin_otp_expired']);

    return array(
        'success' => true,
        'message' => $amessages['clinic_signin_success'],
        'user' => $newUser
    );
}
function clinicApiForgotPassword($email)
{
    global $amessages;

    $clinicUsersDao = new ClinicUsers();
    $validator = new Validate();

    $email = trim((string)$email);

    if ($email == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_forgot_empty_email']
        );
    }

    $check = $validator->validEmail($email, 'Email');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $user = $clinicUsersDao->getObject($email, 'email');

    if (!$user) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_forgot_email_not_found']
        );
    }

    try {
        $newPassword = bin2hex(random_bytes(4));
    } catch (Exception $e) {
        $newPassword = substr(md5(uniqid('', true)), 0, 8);
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

    $updated = $clinicUsersDao->updateData(array(
        'password_hash' => $passwordHash
    ), $user->getId());

    if (!$updated) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_forgot_update_failed']
        );
    }

    if (!function_exists('sendClinicForgotPasswordMail')) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_forgot_mail_function_missing']
        );
    }

    $sent = sendClinicForgotPasswordMail(
        $user->getEmail(),
        $user->getFullName(),
        $newPassword
    );

    if (!$sent) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_forgot_mail_failed']
        );
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_forgot_success']
    );
}

function clinicApiSearchDiseases($keyword, $limit = 20)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');

    $keyword = trim((string)$keyword);

    if ($keyword == '') {
        return array(
            'success' => true,
            'results' => array()
        );
    }

    $dao = new ClinicDiseases();
    $safeKw = addslashes($keyword);
    $cond = "`is_active` = 1 AND (`disease_name` LIKE '%$safeKw%' OR `icd_code` LIKE '%$safeKw%')";
    $results = $dao->getObjects(1, $cond, array('disease_name' => 'ASC'), (int)$limit);

    $out = array();
    if ($results) {
        foreach ($results as $d) {
            $out[] = array(
                'id'              => (int)$d->getId(),
                'name'            => $d->getDiseaseName(),
                'icd_code'        => $d->getIcdCode(),
                'description'     => $d->getDescription(),
                'common_symptoms' => $d->getCommonSymptoms(),
                'category_id'     => (int)$d->getCategoryId()
            );
        }
    }

    return array(
        'success' => true,
        'results' => $out
    );
}

function clinicApiSearchDrugs($keyword, $limit = 20)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    $keyword = trim((string)$keyword);

    if ($keyword == '') {
        return array(
            'success' => true,
            'results' => array()
        );
    }

    $dao = new ClinicDrugs();
    $safeKw = addslashes($keyword);
    $cond = "`is_active` = 1 AND (`drug_name` LIKE '%$safeKw%' OR `drug_code` LIKE '%$safeKw%')";
    $results = $dao->getObjects(1, $cond, array('drug_name' => 'ASC'), (int)$limit);

    $out = array();
    if ($results) {
        foreach ($results as $d) {
            $out[] = array(
                'id'                => (int)$d->getId(),
                'name'              => $d->getDrugName(),
                'drug_code'         => $d->getDrugCode(),
                'dosage_form'       => $d->getDosageForm(),
                'unit'              => $d->getUnit(),
                'strength'          => $d->getStrength(),
                'price'             => $d->getPrice(),
                'category_id'       => (int)$d->getCategoryId()
            );
        }
    }

    return array(
        'success' => true,
        'results' => $out
    );
}

function clinicApiSearchDiseaseDrugs($diseaseId, $keyword = '', $limit = 20)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3s.class.php');

    $diseaseId = (int)$diseaseId;
    $keyword = trim((string)$keyword);

    if ($diseaseId <= 0) {
        return array(
            'success' => false,
            'message' => 'Invalid disease ID',
            'results' => array()
        );
    }

    $map3Dao = new ClinicMapLayer3s();
    $mapCond = "`disease_id` = '$diseaseId' AND `is_active` = 1";
    $maps = $map3Dao->getObjects(1, $mapCond, array('priority' => 'ASC'), 100);

    $drugIds = array();
    if ($maps) {
        foreach ($maps as $m) {
            $drugIds[] = (int)$m->getDrugId();
        }
    }

    if (empty($drugIds)) {
        return array(
            'success' => true,
            'results' => array()
        );
    }

    $dao = new ClinicDrugs();
    $idList = implode(',', $drugIds);
    $cond = "`is_active` = 1 AND `id` IN ($idList)";
    if ($keyword !== '') {
        $safeKw = addslashes($keyword);
        $cond .= " AND (`drug_name` LIKE '%$safeKw%' OR `drug_code` LIKE '%$safeKw%')";
    }
    $results = $dao->getObjects(1, $cond, array('drug_name' => 'ASC'), (int)$limit);

    $out = array();
    if ($results) {
        foreach ($results as $d) {
            $out[] = array(
                'id'          => (int)$d->getId(),
                'name'        => $d->getDrugName(),
                'drug_code'   => $d->getDrugCode(),
                'strength'    => $d->getStrength(),
                'dosage_form' => $d->getDosageForm(),
                'unit'        => $d->getUnit(),
                'price'       => $d->getPrice()
            );
        }
    }

    return array(
        'success' => true,
        'results' => $out
    );
}

function clinicApiGetProfile($userId)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

    $userId = (int)$userId;

    if($userId <=0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_profile_invalid_user_id']
        );
    }

    $usersDao = new ClinicUsers();
    $user = $usersDao->getObject($userId);

    if (!$user) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_profile_user_not_found']
        );
    }

    $role = (string)$user->getRole();

    $data = array(
        'user_id' => (int)$user->getId(),
        'role' => $role,
        'full_name' => (string)$user->getFullName(),
        'email' => (string)$user->getEmail(),
        'phone' => (string)$user->getPhone()
    );

    if ($role === 'patient') {
        include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

        $patientsDao = new ClinicPatients();
        $patient = $patientsDao->getObject($userId, 'user_id');

        if ($patient) {
            $data['patient'] = array(
                'id' => (int)$patient->getId(),
                'full_name' => (string)$patient->getFullName(),
                'birth_date' => (string)$patient->getBirthDate(),
                'birthday' => (string)$patient->getBirthDate(),
                'phone' => (string)$patient->getPhone(),
                'email' => (string)$patient->getEmail(),
                'address' => (string)$patient->getAddress(),
                'cccd' => (string)$patient->getCccd(),
                'gender' => (string)$patient->getGender(),
                'bhyt_code' => (string)$patient->getBhytCode(),
                'medical_history' => (string)$patient->getMedicalHistory(),
                'drug_allergies' => (string)$patient->getDrugAllergies(),
                'is_active' => (int)$patient->getIsActive()
            );
        } else {
            $data['patient'] = array(
                'id' => 0,
                'full_name' => (string)$user->getFullName(),
                'birth_date' => '',
                'birthday' => '',
                'phone' => (string)$user->getPhone(),
                'email' => (string)$user->getEmail(),
                'address' => '',
                'cccd' => '',
                'gender' => '',
                'bhyt_code' => '',
                'medical_history' => '',
                'drug_allergies' => '',
                'is_active' => 1
            );
        }
    }

    if ($role === 'doctor') {
        include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

        $doctorsDao = new ClinicDoctors();
        $doctor = $doctorsDao->getByUserId($userId);

        if ($doctor) {
            $data['doctor'] = array(
                'id' => (int)$doctor->getId(),
                'user_id' => (int)$doctor->getUserId(),
                'doctor_code' => (string)$doctor->getDoctorCode(),
                'full_name' => (string)$doctor->getFullName(),
                'specialty' => (string)$doctor->getSpecialty(),
                'degree' => (string)$doctor->getDegree(),
                'bio' => (string)$doctor->getBio(),
                'avatar' => method_exists($doctor, 'getAvatar') ? (string)$doctor->getAvatar() : ''
            );
        } else {
            $data['doctor'] = array();
        }
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_profile_get_success'],
        'data' => $data
    );
}

function clinicApiUpdateProfileInfo($userId, $role, $data)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

    $userId = (int)$userId;
    $role = trim((string)$role);
    $validator = new Validate();

    if ($userId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_profile_invalid_user_id']
        );
    }

    $usersDao = new ClinicUsers();
    $user = $usersDao->getObject($userId);

    if (!$user) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_profile_user_not_found']
        );
    }

    $fullName = isset($data['full_name']) ? trim((string)$data['full_name']) : '';
    $phone = isset($data['phone']) ? trim((string)$data['phone']) : '';

    if ($fullName == '') {
        return array(
            'success' => false,
            'field' => 'full_name',
            'message' => $amessages['clinic_profile_empty_name']
        );
    }

    if ($phone !== '') {
        $check = $validator->validClinicPhone($phone, 'Phone');
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'phone', 'message' => $check['message']);
        }
    }

    $usersDao->update(
        array(
            'full_name' => addslashes($fullName),
            'phone' => addslashes($phone)
        ),
        "`id` = '$userId'"
    );

    if ($role === 'doctor') {
        include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

        $doctorsDao = new ClinicDoctors();
        $doctor = $doctorsDao->getByUserId($userId);

        if ($doctor) {
            $specialty = isset($data['specialty']) ? addslashes(trim((string)$data['specialty'])) : '';
            $gender = isset($data['gender']) ? addslashes(trim((string)$data['gender'])) : '';
            $bio = isset($data['bio']) ? addslashes(strip_tags(trim((string)$data['bio']))) : '';

            $degree = '';
            if (isset($data['degree']) && is_array($data['degree'])) {
                $degree = addslashes(implode(', ', array_values(array_filter(array_map('trim', $data['degree'])))));
            } elseif (isset($data['degree'])) {
                $degree = addslashes(trim((string)$data['degree']));
            }

            $doctorsDao->update(
                array(
                    'full_name' => addslashes($fullName),
                    'specialty' => $specialty,
                    'degree' => $degree,
                    'bio' => $bio
                ),
                "`id` = '" . (int)$doctor->getId() . "'"
            );
        }
    } elseif ($role === 'patient') {
        include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');

        $patientsDao = new ClinicPatients();
        $patient = $patientsDao->getObject($userId, 'user_id');

        $birthday = '';
        if (isset($data['birthday'])) {
            $birthday = trim((string)$data['birthday']);
        } elseif (isset($data['birth_date'])) {
            $birthday = trim((string)$data['birth_date']);
        }

        $gender = isset($data['gender']) ? trim((string)$data['gender']) : '';
        $cccd = isset($data['cccd']) ? trim((string)$data['cccd']) : '';
        $bhytCode = isset($data['bhyt_code']) ? trim((string)$data['bhyt_code']) : '';
        $address = isset($data['address']) ? trim((string)$data['address']) : '';
        $medicalHistory = isset($data['medical_history']) ? trim((string)$data['medical_history']) : '';
        $drugAllergies = isset($data['drug_allergies']) ? trim((string)$data['drug_allergies']) : '';

        $check = $validator->validClinicOptionalDate($birthday, 'Ngày sinh');
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'birthday', 'message' => $check['message']);
        }

        if ($gender !== '') {
            $check = $validator->validClinicGender($gender, 'Giới tính');
            if (!empty($check['error'])) {
                return array('success' => false, 'field' => 'gender', 'message' => $check['message']);
            }
        }

        $check = $validator->validClinicCccd($cccd, 'CCCD/CMND', false);
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'cccd', 'message' => $check['message']);
        }

        $check = $validator->validClinicBhytCode($bhytCode, 'BHYT', false);
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'bhyt_code', 'message' => $check['message']);
        }

        if ($patient) {
            $patient->setFullName(addslashes($fullName));
            $patient->setPhone(addslashes($phone));
            $patient->setBirthDate(addslashes($birthday));
            $patient->setGender(addslashes($gender));
            $patient->setCccd(addslashes($cccd));
            $patient->setBhytCode(addslashes($bhytCode));
            $patient->setAddress(addslashes($address));

            if (isset($data['medical_history'])) {
                $patient->setMedicalHistory(addslashes($medicalHistory));
            }

            if (isset($data['drug_allergies'])) {
                $patient->setDrugAllergies(addslashes($drugAllergies));
            }

            $patientsDao->updateData($patient, $patient->getId());
        } else {
            $newPat = new ClinicPatientInfo(
                $userId,
                addslashes($cccd),
                addslashes($fullName),
                addslashes($birthday),
                addslashes($gender),
                addslashes($bhytCode),
                addslashes($phone),
                (string)$user->getEmail(),
                addslashes($address),
                addslashes($medicalHistory),
                addslashes($drugAllergies),
                1,
                $userId,
                date('Y-m-d H:i:s')
            );

            $patientsDao->addData($newPat);
        }
    }

    $profile = clinicApiGetProfile($userId);

    return array(
        'success' => true,
        'message' => $amessages['clinic_profile_update_success'],
        'data' => isset($profile['data']) ? $profile['data'] : array()
    );
}

function clinicApiUpdatePatientHealth($userId, $medicalHistory)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    $userId = (int)$userId;
    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($userId, 'user_id');

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_profile_not_found']
        );
    }

    $patient->setMedicalHistory(addslashes(trim((string)$medicalHistory)));
    $ok = $patientsDao->updateData($patient, $patient->getId());

    return array(
        'success' => $ok ? true : false,
        'message' => $ok ? $amessages['clinic_profile_update_success'] : $amessages['clinic_profile_update_failed']
    );
}

function clinicApiUpdatePatientAllergy($userId, $drugAllergies)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    $userId = (int)$userId;
    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($userId, 'user_id');

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_profile_not_found']
        );
    }

    $patient->setDrugAllergies(addslashes(trim((string)$drugAllergies)));
    $ok = $patientsDao->updateData($patient, $patient->getId());

    return array(
        'success' => $ok ? true : false,
        'message' => $ok ? $amessages['clinic_profile_update_success'] : $amessages['clinic_profile_update_failed']
    );
}

function clinicApiChangeProfilePassword($userId, $data)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

    $userId = (int)$userId;

    $usersDao = new ClinicUsers();
    $user = $usersDao->getObject($userId);

    if (!$user) {
        return array(
            'success' => false,
            'field' => 'form',
            'message' => $amessages['clinic_profile_user_not_found']
        );
    }

    $current = (string)($data['current_password'] ?? '');
    $new = (string)($data['new_password'] ?? '');
    $confirm = (string)($data['confirm_password'] ?? '');

    $hash = (string)$user->getPasswordHash();
    $valid = false;

    if ($hash !== '') {
        $info = password_get_info($hash);
        if (!empty($info['algo'])) {
            $valid = password_verify($current, $hash);
        }

        if (!$valid && hash_equals($hash, $current)) {
            $valid = true;
        }
    }

    if (!$valid) {
        return array(
            'success' => false,
            'field' => 'current_password',
            'message' => $amessages['clinic_profile_wrong_password']
        );
    }

    if (strlen($new) < 6) {
        return array(
            'success' => false,
            'field' => 'new_password',
            'message' => $amessages['clinic_profile_password_short']
        );
    }

    if ($new !== $confirm) {
        return array(
            'success' => false,
            'field' => 'confirm_password',
            'message' => $amessages['clinic_profile_password_mismatch']
        );
    }

    $usersDao->update(
        array('password_hash' => password_hash($new, PASSWORD_DEFAULT)),
        "`id` = '$userId'"
    );

    return array(
        'success' => true,
        'message' => $amessages['clinic_profile_password_changed']
    );
}
// Appointment
function clinicApiGetAppointments(
    $userId,
    $role = 'patient',
    $status = '',
    $page = 1,
    $limit = 20
) {
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');

    $userId = (int)$userId;
    $role = strtolower(trim((string)$role));
    $status = strtolower(trim((string)$status));
    $page = max(1, (int)$page);
    $limit = min(100, max(1, (int)$limit));

    $validator = new Validate();

    if ($userId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_apt_user_invalid']
                ?? 'Người dùng không hợp lệ.',
            'data' => array()
        );
    }

    $check = $validator->validClinicRole($role, 'Vai trò');

    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_apt_role_invalid']
                ?? $check['message'],
            'data' => array()
        );
    }

    $usersDao = new ClinicUsers();
    $appointmentsDao = new ClinicAppointments();
    $patientsDao = new ClinicPatients();
    $doctorsDao = new ClinicDoctors();

    $specialtysDao = class_exists('ClinicSpecialtys')
        ? new ClinicSpecialtys()
        : null;

    $condition = "`is_active` = 1";

    /*
     * =====================================================
     * BỆNH NHÂN
     * =====================================================
     *
     * Cách chuẩn:
     * $userId = clinic_users.id
     * clinic_patients.user_id = clinic_users.id
     *
     * Tương thích route cũ:
     * $userId có thể đang là clinic_patients.id
     */
    if ($role === 'patient') {
        $patientProfile = null;
        $resolvedPatientId = 0;
        $resolvedUserId = 0;
        $inputIdType = '';

        /*
         * Kiểm tra xem ID nhận vào có phải clinic_users.id hay không.
         */
        $userObject = $usersDao->getObject($userId);

        if (
            $userObject &&
            method_exists($userObject, 'getRole') &&
            strtolower(trim((string)$userObject->getRole())) === 'patient'
        ) {
            /*
             * Trường hợp chuẩn:
             * ID nhận vào là clinic_users.id.
             */
            $patientProfile = $patientsDao->getObject($userId, 'user_id');

            if ($patientProfile) {
                $resolvedPatientId = (int)$patientProfile->getId();
                $resolvedUserId = $userId;
                $inputIdType = 'user_id';
            }
        } else {
            /*
             * Trường hợp route cũ:
             * ID nhận vào có thể là clinic_patients.id.
             */
            $patientById = $patientsDao->getObject($userId);

            if ($patientById) {
                $patientProfile = $patientById;
                $resolvedPatientId = (int)$patientById->getId();

                if (method_exists($patientById, 'getUserId')) {
                    $resolvedUserId = (int)$patientById->getUserId();
                }

                $inputIdType = 'patient_id';
            }
        }

        /*
         * Dự phòng thêm:
         * Có user nhưng role/getRole không đúng định dạng,
         * vẫn thử tìm clinic_patients.user_id.
         */
        if (!$patientProfile) {
            $patientByUserId = $patientsDao->getObject(
                $userId,
                'user_id'
            );

            if ($patientByUserId) {
                $patientProfile = $patientByUserId;
                $resolvedPatientId = (int)$patientByUserId->getId();
                $resolvedUserId = $userId;
                $inputIdType = 'user_id';
            }
        }

        if (!$patientProfile || $resolvedPatientId <= 0) {
            return array(
                'success' => false,
                'message' => 'Không tìm thấy hồ sơ bệnh nhân liên kết với tài khoản này.',
                'received_id' => $userId,
                'role' => $role,
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => 0,
                'data' => array()
            );
        }

        $condition .= " AND `patient_id` = '$resolvedPatientId'";

    /*
     * =====================================================
     * BÁC SĨ
     * =====================================================
     */
    } elseif ($role === 'doctor') {
        $doctorProfile = null;
        $resolvedDoctorId = 0;
        $inputIdType = '';

        $userObject = $usersDao->getObject($userId);

        if (
            $userObject &&
            method_exists($userObject, 'getRole') &&
            strtolower(trim((string)$userObject->getRole())) === 'doctor'
        ) {
            /*
             * Trường hợp chuẩn:
             * $userId là clinic_users.id.
             */
            if (method_exists($doctorsDao, 'getByUserId')) {
                $doctorProfile = $doctorsDao->getByUserId($userId);
            } else {
                $doctorProfile = $doctorsDao->getObject(
                    $userId,
                    'user_id'
                );
            }

            if ($doctorProfile) {
                $resolvedDoctorId = (int)$doctorProfile->getId();
                $inputIdType = 'user_id';
            }
        } else {
            /*
             * Tương thích trường hợp route truyền clinic_doctors.id.
             */
            $doctorById = $doctorsDao->getObject($userId);

            if ($doctorById) {
                $doctorProfile = $doctorById;
                $resolvedDoctorId = (int)$doctorById->getId();
                $inputIdType = 'doctor_id';
            }
        }

        /*
         * Dự phòng tìm lại theo user_id.
         */
        if (!$doctorProfile) {
            if (method_exists($doctorsDao, 'getByUserId')) {
                $doctorByUserId = $doctorsDao->getByUserId($userId);
            } else {
                $doctorByUserId = $doctorsDao->getObject(
                    $userId,
                    'user_id'
                );
            }

            if ($doctorByUserId) {
                $doctorProfile = $doctorByUserId;
                $resolvedDoctorId = (int)$doctorByUserId->getId();
                $inputIdType = 'user_id';
            }
        }

        if (!$doctorProfile || $resolvedDoctorId <= 0) {
            return array(
                'success' => false,
                'message' => 'Không tìm thấy hồ sơ bác sĩ liên kết với tài khoản này.',
                'received_id' => $userId,
                'role' => $role,
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => 0,
                'data' => array()
            );
        }

        $condition .= " AND `doctor_id` = '$resolvedDoctorId'";

    /*
     * =====================================================
     * NHÂN VIÊN
     * =====================================================
     */
    } elseif (
        $role === 'admin' ||
        $role === 'receptionist' ||
        $role === 'cashier' ||
        $role === 'pharmacist'
    ) {
        /*
         * Các vai trò này được xem tất cả lịch hẹn.
         * Không thêm điều kiện patient_id hoặc doctor_id.
         */

    } else {
        return array(
            'success' => false,
            'message' => $amessages['clinic_apt_role_invalid']
                ?? 'Vai trò không hợp lệ.',
            'data' => array()
        );
    }

    /*
 * =====================================================
 * LỌC TRẠNG THÁI
 * Hỗ trợ tên trạng thái app gửi cho bệnh nhân và lễ tân.
 * =====================================================
 */
if ($status !== '' && $status !== 'all') {
    /*
     * Các lịch đang chờ xác nhận hoặc chờ duyệt.
     */
    if (in_array(
        $status,
        array(
            'pending',
            'pending_confirmation',
            'pending_approval'
        ),
        true
    )) {
        $condition .= " AND `status` IN (
            '" . addslashes(CLINIC_APT_STATUS_PENDING_CONFIRMATION) . "',
            '" . addslashes(CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL) . "'
        )";

    /*
     * Lễ tân: lịch chưa check-in.
     *
     * Lịch đã xác nhận nhưng chưa chuyển sang waiting_exam
     * được xem là chưa check-in.
     */
    } elseif (in_array(
        $status,
        array(
            'not_checked_in',
            'not_checkin',
            'unchecked',
            'uncheck',
            'waiting_checkin',
            'pending_checkin',
            'confirmed'
        ),
        true
    )) {
        $condition .= " AND `status` IN (
            '" . addslashes(CLINIC_APT_STATUS_CONFIRMED) . "',
            '" . addslashes(CLINIC_APT_STATUS_PENDING_CONFIRMATION) . "',
            '" . addslashes(CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL) . "'
        )";

    /*
     * Lễ tân: đã check-in.
     *
     * Sau khi check-in, lịch thường chuyển sang waiting_exam.
     */
    } elseif (in_array(
        $status,
        array(
            'checked_in',
            'checkin',
            'checked',
            'waiting',
            'waiting_exam'
        ),
        true
    )) {
        $condition .= " AND `status` IN (
            '" . addslashes(CLINIC_APT_STATUS_WAITING_EXAM) . "',
            '" . addslashes(CLINIC_APT_STATUS_IN_EXAM) . "',
            '" . addslashes(CLINIC_APT_STATUS_PENDING_PAYMENT) . "',
            '" . addslashes(CLINIC_APT_STATUS_PENDING_DISPENSE) . "',
            '" . addslashes(CLINIC_APT_STATUS_COMPLETED) . "'
        )";

    /*
     * Lễ tân: bệnh nhân tới muộn.
     *
     * Giờ khám đã qua nhưng lịch vẫn chưa check-in.
     */
    } elseif (in_array(
        $status,
        array(
            'late',
            'late_arrival',
            'overdue'
        ),
        true
    )) {
        $condition .= "
            AND `appointment_time` < '" .
                addslashes(date('Y-m-d H:i:s')) .
            "'
            AND `status` IN (
                '" . addslashes(CLINIC_APT_STATUS_CONFIRMED) . "',
                '" . addslashes(CLINIC_APT_STATUS_PENDING_CONFIRMATION) . "'
            )
        ";

    /*
     * Đã hủy.
     */
    } elseif (in_array(
        $status,
        array(
            'cancelled',
            'canceled'
        ),
        true
    )) {
        $condition .= " AND `status` = '" .
            addslashes(CLINIC_APT_STATUS_CANCELLED) .
        "'";

    /*
     * Các trạng thái thật trong database.
     */
    } else {
        $allowedStatuses = array(
            CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL,
            CLINIC_APT_STATUS_PENDING_CONFIRMATION,
            CLINIC_APT_STATUS_CONFIRMED,
            CLINIC_APT_STATUS_WAITING_EXAM,
            CLINIC_APT_STATUS_IN_EXAM,
            CLINIC_APT_STATUS_PENDING_PAYMENT,
            CLINIC_APT_STATUS_PENDING_DISPENSE,
            CLINIC_APT_STATUS_COMPLETED,
            CLINIC_APT_STATUS_CANCELLED
        );

        if (in_array($status, $allowedStatuses, true)) {
            $condition .= " AND `status` = '" .
                addslashes($status) .
            "'";
        }
    }
}

    /*
     * =====================================================
     * ĐẾM TỔNG LỊCH HẸN
     * =====================================================
     */
    $totalObjects = $appointmentsDao->getObjects(
        1,
        $condition,
        array(),
        10000
    );

    $total = $totalObjects
        ? count($totalObjects)
        : 0;

    /*
     * =====================================================
     * LẤY DANH SÁCH LỊCH HẸN
     * =====================================================
     */
    $appointmentObjects = $appointmentsDao->getObjects(
        $page,
        $condition,
        array(
            'appointment_time' => 'DESC',
            'id' => 'DESC'
        ),
        $limit
    );

    $statusLabels = array(
        CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL =>
            $amessages['clinic_apt_status_pending_special_approval']
                ?? 'Chờ duyệt đặc biệt',

        CLINIC_APT_STATUS_PENDING_CONFIRMATION =>
            $amessages['clinic_apt_status_pending_confirmation']
                ?? 'Chờ xác nhận',

        CLINIC_APT_STATUS_CONFIRMED =>
            $amessages['clinic_apt_status_confirmed']
                ?? 'Đã xác nhận',

        CLINIC_APT_STATUS_WAITING_EXAM =>
            $amessages['clinic_apt_status_waiting_exam']
                ?? 'Chờ khám',

        CLINIC_APT_STATUS_IN_EXAM =>
            $amessages['clinic_apt_status_in_exam']
                ?? 'Đang khám',

        CLINIC_APT_STATUS_PENDING_PAYMENT =>
            $amessages['clinic_apt_status_pending_payment']
                ?? 'Chờ thanh toán',

        CLINIC_APT_STATUS_PENDING_DISPENSE =>
            $amessages['clinic_apt_status_pending_dispense']
                ?? 'Chờ phát thuốc',

        CLINIC_APT_STATUS_COMPLETED =>
            $amessages['clinic_apt_status_completed']
                ?? 'Hoàn thành',

        CLINIC_APT_STATUS_CANCELLED =>
            $amessages['clinic_apt_status_cancelled']
                ?? 'Đã hủy'
    );

    $data = array();
    $now = date('Y-m-d H:i:s');

    if ($appointmentObjects) {
        foreach ($appointmentObjects as $apt) {
            $appointmentId = (int)$apt->getId();
            $patientId = (int)$apt->getPatientId();
            $doctorId = (int)$apt->getDoctorId();

            $patient = $patientsDao->getObject($patientId);
            $doctor = $doctorsDao->getObject($doctorId);

            $aptTime = method_exists($apt, 'getAppointmentTime')
                ? trim((string)$apt->getAppointmentTime())
                : '';

            $rawStatus = method_exists($apt, 'getStatus')
                ? trim((string)$apt->getStatus())
                : '';

            $bookingCode = method_exists($apt, 'getBookingCode')
                ? trim((string)$apt->getBookingCode())
                : '';

            $statusText = isset($statusLabels[$rawStatus])
                ? $statusLabels[$rawStatus]
                : $rawStatus;

            $appointmentDate = '';
            $appointmentHour = '';

            if ($aptTime !== '') {
                $appointmentDate = substr($aptTime, 0, 10);
                $appointmentHour = substr($aptTime, 11, 5);
            }

            /*
             * =================================================
             * CHUYÊN KHOA
             * =================================================
             */
            $doctorSpecialty = '';

            if (
                $doctor &&
                method_exists($doctor, 'getSpecialty')
            ) {
                $doctorSpecialty = trim(
                    (string)$doctor->getSpecialty()
                );
            }

            $specialtyName = $doctorSpecialty;

            if (
                $specialtyName !== '' &&
                ctype_digit($specialtyName) &&
                $specialtysDao
            ) {
                $specialtyObject = $specialtysDao->getObject(
                    (int)$specialtyName
                );

                if ($specialtyObject) {
                    if (
                        method_exists(
                            $specialtyObject,
                            'getName'
                        )
                    ) {
                        $specialtyName = trim(
                            (string)$specialtyObject->getName()
                        );

                    } elseif (
                        method_exists(
                            $specialtyObject,
                            'getSpecialtyName'
                        )
                    ) {
                        $specialtyName = trim(
                            (string)$specialtyObject->getSpecialtyName()
                        );
                    }
                }
            }

            $patientCode = 'BN' . str_pad(
                (string)$patientId,
                5,
                '0',
                STR_PAD_LEFT
            );

            /*
             * =================================================
             * CÓ THỂ HỦY LỊCH HAY KHÔNG
             * =================================================
             */
            $canCancel = 0;

            if (
                $aptTime !== '' &&
                $aptTime > $now &&
                in_array(
                    $rawStatus,
                    array(
                        CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL,
                        CLINIC_APT_STATUS_PENDING_CONFIRMATION,
                        CLINIC_APT_STATUS_CONFIRMED
                    ),
                    true
                )
            ) {
                $canCancel = 1;
            }

            /*
             * =================================================
             * BƯỚC HIỆN TẠI
             * =================================================
             */
            $step = CLINIC_APT_STEP_PENDING;

            if (
                $rawStatus === CLINIC_APT_STATUS_CONFIRMED ||
                $rawStatus === CLINIC_APT_STATUS_WAITING_EXAM
            ) {
                $step = CLINIC_APT_STEP_WAITING;

            } elseif (
                $rawStatus === CLINIC_APT_STATUS_IN_EXAM
            ) {
                $step = CLINIC_APT_STEP_CONSULTING;

            } elseif (
                $rawStatus === CLINIC_APT_STATUS_PENDING_PAYMENT
            ) {
                $step = CLINIC_APT_STEP_BILLING;

            } elseif (
                $rawStatus === CLINIC_APT_STATUS_PENDING_DISPENSE
            ) {
                $step = CLINIC_APT_STEP_PHARMACY;

            } elseif (
                $rawStatus === CLINIC_APT_STATUS_COMPLETED
            ) {
                $step = CLINIC_APT_STEP_COMPLETED;

            } elseif (
                $rawStatus === CLINIC_APT_STATUS_CANCELLED
            ) {
                $step = CLINIC_APT_STEP_CANCELLED;
            }

            /*
             * =================================================
             * CÁC TRƯỜNG TÙY CHỌN
             * =================================================
             */
            $isPaid = method_exists($apt, 'getIsPaid')
                ? (int)$apt->getIsPaid()
                : 0;

            $consultFeeVnd = method_exists(
                $apt,
                'getConsultFeeVnd'
            )
                ? (int)$apt->getConsultFeeVnd()
                : 0;

            $paymentDeadline = method_exists(
                $apt,
                'getPaymentDeadline'
            )
                ? (string)$apt->getPaymentDeadline()
                : '';

            $cancelReason = method_exists(
                $apt,
                'getCancelReason'
            )
                ? (string)$apt->getCancelReason()
                : '';

            $createdAt = method_exists(
                $apt,
                'getCreatedAt'
            )
                ? (string)$apt->getCreatedAt()
                : '';

            $appointmentType = method_exists(
                $apt,
                'getAppointmentType'
            )
                ? (string)$apt->getAppointmentType()
                : '';

            $symptomsInitial = method_exists(
                $apt,
                'getSymptomsInitial'
            )
                ? (string)$apt->getSymptomsInitial()
                : '';

            $patientName = '';

            if (
                $patient &&
                method_exists($patient, 'getFullName')
            ) {
                $patientName = (string)$patient->getFullName();
            }

            $patientPhone = '';

            if (
                $patient &&
                method_exists($patient, 'getPhone')
            ) {
                $patientPhone = (string)$patient->getPhone();
            }

            $doctorName = '';

            if (
                $doctor &&
                method_exists($doctor, 'getFullName')
            ) {
                $doctorName = (string)$doctor->getFullName();
            }

            $data[] = array(
                'id' => $appointmentId,
                'apt_id' => $appointmentId,

                'code' => $bookingCode,
                'booking_code' => $bookingCode,

                'patient_id' => $patientId,
                'patient_name' => $patientName,
                'patient_phone' => $patientPhone,
                'patient_code' => $patientCode,

                'doctor_id' => $doctorId,
                'doctor_name' => $doctorName,
                'doctor_specialty' => $doctorSpecialty,
                'specialty' => $specialtyName,
                'specialty_name' => $specialtyName,

                'appointment_time' => $aptTime,
                'appointment_date' => $appointmentDate,
                'appointment_hour' => $appointmentHour,

                'date' => $appointmentDate,
                'time' => $appointmentHour,
                'time_slot' => $appointmentHour,

                'status' => $rawStatus,
                'status_label' => $statusText,
                'status_text' => $statusText,
                'step' => $step,

                'type' => $appointmentType,
                'symptoms' => $symptomsInitial,
                'symptoms_initial' => $symptomsInitial,

                'can_cancel' => $canCancel,

                'show_mock_pay' => (
                    $isPaid === 0 &&
                    $rawStatus ===
                        CLINIC_APT_STATUS_PENDING_CONFIRMATION
                ) ? 1 : 0,

                'cancel_reason' => $cancelReason,

                'consult_fee_vnd' => $consultFeeVnd,
                'is_paid' => $isPaid,
                'payment_deadline' => $paymentDeadline,

                'is_active' => method_exists(
                    $apt,
                    'getIsActive'
                )
                    ? (int)$apt->getIsActive()
                    : 1,

                'created_at' => $createdAt
            );
        }
    }

    return array(
        'success' => true,
        'total' => (int)$total,
        'page' => (int)$page,
        'limit' => (int)$limit,
        'total_pages' => $limit > 0
            ? (int)ceil($total / $limit)
            : 0,
        'data' => $data
    );
}
//Booking
function clinicApiGetBookingSlots($doctorId, $date)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_bookingslotholds.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $doctorId = (int)$doctorId;
    $date = trim($date);
    $validator = new Validate();

    if ($doctorId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_doctor_invalid'] ?? 'Bác sĩ không hợp lệ.'
        );
    }

    $check = $validator->validClinicDate($date, 'Ngay kham');
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_date_invalid'] ?? 'Ngày khám không hợp lệ.'
        );
    }

    $doctorsDao = new ClinicDoctors();
    $doctor = $doctorsDao->getObject($doctorId);

    if (!$doctor) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_doctor_not_found'] ?? 'Không tìm thấy bác sĩ.'
        );
    }

    $weekday = (int)date('N', strtotime($date));

    $weekdaysDao = new ClinicDoctorWeekdays();
    $workingDay = $weekdaysDao->getRow($doctorId, $weekday);

    if (!$workingDay || (int)$workingDay->getIsActive() !== 1) {
        return array(
            'success' => true,
            'doctor_id' => $doctorId,
            'date' => $date,
            'slots' => array()
        );
    }

    $mapSlotDao = new ClinicDoctorWeekdayTimeslots();
    $appointmentsDao = new ClinicAppointments();
    $blocksDao = new ClinicDoctorSlotBlocks();
    $holdsDao = new ClinicBookingSlotHolds();

    $holdsDao->deleteExpired();

    $slotRows = $mapSlotDao->listActiveJoinedForDoctorWeekday($doctorId, $weekday);
    $blockedMap = $blocksDao->blockedTimeslotIdMapForDoctorDate($doctorId, $date);

    $slots = array();

    if ($slotRows) {
        foreach ($slotRows as $row) {
            $timeslotId = isset($row['timeslot_id']) ? (int)$row['timeslot_id'] : 0;
            $startTime = isset($row['start_time']) ? trim($row['start_time']) : '';
            $endTime = isset($row['end_time']) ? trim($row['end_time']) : '';
            $label = isset($row['label']) ? trim($row['label']) : '';

            if ($timeslotId <= 0 || $startTime == '') {
                continue;
            }

            if (isset($blockedMap[$timeslotId])) {
                continue;
            }

            $slotStart = $date . ' ' . substr($startTime, 0, 5) . ':00';
            $slotTs = strtotime($slotStart);
            $slotIsPast = $slotTs !== false && $slotTs <= time();

            $bookedCond = "`is_active` = 1";
            $bookedCond .= " AND `doctor_id` = '$doctorId'";
            $bookedCond .= " AND `appointment_time` = '$slotStart'";
            $bookedCond .= " AND `status` <> '" . CLINIC_APT_STATUS_CANCELLED . "'";

            $booked = $appointmentsDao->getObjects(1, $bookedCond, array(), 1);

            if ($booked) {
                continue;
            }

            $hold = $holdsDao->getActiveHoldForSlot($doctorId, $slotStart);

            if ($hold && (int)$hold->getPatientId() > 0) {
                continue;
            }

            $slots[] = array(
                'timeslot_id' => $timeslotId,
                'label' => $label != '' ? $label : substr($startTime, 0, 5),
                'start_time' => substr($startTime, 0, 5),
                'end_time' => substr($endTime, 0, 5),
                'slot_start' => $slotStart,
                'available' => $slotIsPast ? 0 : 1,
                'past' => $slotIsPast ? 1 : 0
            );
        }
    }

    return array(
        'success' => true,
        'doctor_id' => $doctorId,
        'date' => $date,
        'slots' => $slots
    );
}


function clinicApiReserveBookingSlot($patientId, $doctorId, $slotStart, $holdMinutes = 15)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_bookingslotholds.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;
    $doctorId = (int)$doctorId;
    $slotStart = trim($slotStart);
    $holdMinutes = (int)$holdMinutes;
    $validator = new Validate();

    if ($holdMinutes <= 0) {
        $holdMinutes = 15;
    }


    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_patient_not_found'] ?? 'Không tìm thấy hồ sơ bệnh nhân.'
        );
    }

    if ($doctorId <= 0 || $slotStart == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_hold_invalid'] ?? 'Thông tin giữ chỗ không hợp lệ.'
        );
    }

    $check = $validator->validDateTime($slotStart, 'Slot');
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_hold_invalid'] ?? 'Thông tin giữ chỗ không hợp lệ.'
        );
    }

    $slotTs = strtotime($slotStart);
    if ($slotTs !== false && $slotTs <= time()) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_past'] ?? 'Khung giờ này đã qua. Vui lòng chọn khung giờ khác.'
        );
    }

    $appointmentsDao = new ClinicAppointments();
    $holdsDao = new ClinicBookingSlotHolds();

    $appointmentsDao->autoCancelExpired();
    $holdsDao->deleteExpired();

    $bookedCond = "`is_active` = 1";
    $bookedCond .= " AND `doctor_id` = '$doctorId'";
    $bookedCond .= " AND `appointment_time` = '" . addslashes($slotStart) . "'";
    $bookedCond .= " AND `status` <> '" . CLINIC_APT_STATUS_CANCELLED . "'";

    $booked = $appointmentsDao->getObjects(1, $bookedCond, array(), 1);

    if ($booked) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_booked'] ?? 'Khung giờ này đã được đặt.'
        );
    }

    $holdId = $holdsDao->upsertPatientHold($doctorId, $slotStart, $patientId, $holdMinutes);

    if (!$holdId) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_hold_failed'] ?? 'Không giữ được chỗ. Vui lòng chọn ca khác.'
        );
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_book_hold_success'] ?? 'Đã giữ chỗ tạm thời.',
        'hold_id' => (int)$holdId,
        'doctor_id' => $doctorId,
        'patient_id' => $patientId,
        'slot_start' => $slotStart
    );
}

function clinicApiComputeAppointmentConsultFee($doctor, $appointmentTime)
{
    if (!function_exists('clinicBookingConsultFeeFromDoctorDegree')) {
        include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
    }

    if (!$doctor || !is_object($doctor) || !method_exists($doctor, 'getDegree')) {
        return function_exists('clinicBookingDefaultConsultFeeVnd') ? clinicBookingDefaultConsultFeeVnd() : 150000;
    }

    include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php');

    $degreesDao = new ClinicDoctorDegrees();
    $holidaysDao = new ClinicPublicHolidays();

    $dateYmd = date('Y-m-d', strtotime($appointmentTime));
    $isHoliday = function_exists('clinicBookingIsHolidayDate')
        ? clinicBookingIsHolidayDate($holidaysDao, $dateYmd)
        : false;
    $outsideStandard = function_exists('clinicBookingSlotStartIsOutsideStandardDayWindow')
        ? clinicBookingSlotStartIsOutsideStandardDayWindow($appointmentTime)
        : false;

    return clinicBookingConsultFeeFromDoctorDegree($doctor, $degreesDao, $isHoliday, $outsideStandard);
}

function clinicApiCreateBooking($patientId, $doctorId, $date, $timeslotId, $appointmentType = 'offline', $symptoms = '', $createdBy = 0)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_timeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_bookingslotholds.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;
    $doctorId = (int)$doctorId;
    $timeslotId = (int)$timeslotId;
    $createdBy = (int)$createdBy;

    $date = trim($date);
    $appointmentType = trim($appointmentType);
    $symptoms = trim($symptoms);
    $validator = new Validate();

    if ($appointmentType == '') {
        $appointmentType = 'offline';
    }

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_patient_not_found'] ?? 'Không tìm thấy hồ sơ bệnh nhân.'
        );
    }

    if ($doctorId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_doctor_invalid'] ?? 'Bác sĩ không hợp lệ.'
        );
    }

    $dateCheck = $validator->validClinicDate($date, 'Ngay kham');
    if (!empty($dateCheck['error']) || $timeslotId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_invalid'] ?? 'Khung giờ không hợp lệ.'
        );
    }

    $check = $validator->validClinicAppointmentType($appointmentType, 'Hinh thuc kham');
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'message' => $check['message']
        );
    }

    $doctorsDao = new ClinicDoctors();
    $timeslotsDao = new ClinicTimeslots();
    $weekdaysDao = new ClinicDoctorWeekdays();
    $mapSlotDao = new ClinicDoctorWeekdayTimeslots();
    $blocksDao = new ClinicDoctorSlotBlocks();
    $appointmentsDao = new ClinicAppointments();
    $holdsDao = new ClinicBookingSlotHolds();

    $doctor = $doctorsDao->getObject($doctorId);

    if (!$doctor) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_doctor_not_found'] ?? 'Không tìm thấy bác sĩ.'
        );
    }

    $timeslot = $timeslotsDao->getRowById($timeslotId);

    if (!$timeslot) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_not_found'] ?? 'Không tìm thấy khung giờ.'
        );
    }

    $weekday = (int)date('N', strtotime($date));

    $workingDay = $weekdaysDao->getRow($doctorId, $weekday);

    if (!$workingDay || (int)$workingDay->getIsActive() !== 1) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_doctor_not_working'] ?? 'Bác sĩ không làm việc ngày này.'
        );
    }

    $hasSlot = $mapSlotDao->doctorHasTimeslotOnWeekday($doctorId, $weekday, $timeslotId);

    if (!$hasSlot) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_invalid'] ?? 'Khung giờ không hợp lệ.'
        );
    }

    $blocked = $blocksDao->isDoctorTimeslotBlockedOnDate($doctorId, $date, $timeslotId);

    if ($blocked) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_blocked'] ?? 'Khung giờ này đã bị khóa.'
        );
    }

    $startTime = isset($timeslot['start_time']) ? trim($timeslot['start_time']) : '';

    if ($startTime == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_invalid'] ?? 'Khung giờ không hợp lệ.'
        );
    }

    $appointmentTime = $date . ' ' . substr($startTime, 0, 5) . ':00';
    $appointmentTs = strtotime($appointmentTime);
    if ($appointmentTs !== false && $appointmentTs <= time()) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_past'] ?? 'Khung giờ này đã qua. Vui lòng chọn khung giờ khác.'
        );
    }

    $appointmentsDao->autoCancelExpired();
    $holdsDao->deleteExpired();

    $bookedCond = "`is_active` = 1";
    $bookedCond .= " AND `doctor_id` = '$doctorId'";
    $bookedCond .= " AND `appointment_time` = '$appointmentTime'";
    $bookedCond .= " AND `status` <> '" . CLINIC_APT_STATUS_CANCELLED . "'";

    $booked = $appointmentsDao->getObjects(1, $bookedCond, array(), 1);

    if ($booked) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_slot_booked'] ?? 'Khung giờ này đã được đặt.'
        );
    }

    $hold = $holdsDao->getActiveHoldForSlot($doctorId, $appointmentTime);

    if (!$hold || (int)$hold->getPatientId() !== $patientId) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_hold_required'] ?? 'Vui lòng giữ chỗ trước khi đặt lịch.'
        );
    }

    $sameDayCond = "`is_active` = 1";
    $sameDayCond .= " AND `patient_id` = '$patientId'";
    $sameDayCond .= " AND DATE(`appointment_time`) = '$date'";
    $sameDayCond .= " AND `status` <> '" . CLINIC_APT_STATUS_CANCELLED . "'";

    $sameDay = $appointmentsDao->getObjects(1, $sameDayCond, array(), 1);

    if ($sameDay) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_patient_has_same_day'] ?? 'Bạn đã có lịch hẹn trong ngày này.'
        );
    }

    $clinicId = 0;

    if (method_exists($doctor, 'getClinicId')) {
        $clinicId = (int)$doctor->getClinicId();
    }

    $bookingCode = $appointmentsDao->generateBookingCode();
    $now = date('Y-m-d H:i:s');
    $paymentDeadline = date('Y-m-d H:i:s', time() + 15 * 60);
    $consultFee = clinicApiComputeAppointmentConsultFee($doctor, $appointmentTime);

    include_once(ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php');
    $holidaysDao = new ClinicPublicHolidays();
    $dateYmd = date('Y-m-d', strtotime($appointmentTime));
    $isHoliday = function_exists('clinicBookingIsHolidayDate')
        ? clinicBookingIsHolidayDate($holidaysDao, $dateYmd)
        : false;

    $bookingStatus = $isHoliday
        ? CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL
        : CLINIC_APT_STATUS_PENDING_CONFIRMATION;

    $info = new ClinicAppointmentInfo(
        $bookingCode,
        $patientId,
        $doctorId,
        0,
        $clinicId,
        $now,
        $appointmentTime,
        addslashes($symptoms),
        $appointmentType,
        $bookingStatus,
        0,
        $paymentDeadline,
        '',
        1,
        $createdBy,
        $now,
        0,
        'web',
        $consultFee
    );

    $appointmentId = (int)$appointmentsDao->addData($info);

    if ($appointmentId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_book_create_failed'] ?? 'Không thể tạo lịch hẹn.'
        );
    }

    $holdsDao->attachAppointment($doctorId, $appointmentTime, $patientId, $appointmentId);
    $holdsDao->deletePatientHolds($patientId);


    return array(
        'success' => true,
        'message' => $amessages['clinic_book_create_success'] ?? 'Đặt lịch thành công.',
        'appointment_id' => $appointmentId,
        'booking_code' => $bookingCode,
        'redirect' => '/appointment-pay?apt_id=' . $appointmentId . '&new=1'
    );
}
function clinicApiCountObjects($dao, $cond)
{
    $items = $dao->getObjects(1, $cond, array(), 10000);
    if (!$items) {
        return 0;
    }

    return count($items);
}

function clinicApiGetDashboardStats($userId, $role = 'patient')
{
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    $userId = (int)$userId;
    $role = strtolower(trim((string)$role));

    $specialtiesDao = new ClinicSpecialtys();
    $doctorsDao = new ClinicDoctors();
    $aptDao = new ClinicAppointments();
    $rxDao = new ClinicPrescriptions();
    $patientsDao = new ClinicPatients();

    $countByCond = function ($dao, $cond) {
        $items = $dao->getObjects(1, $cond, array(), 10000);
        return $items ? count($items) : 0;
    };

   
    $patientId = $userId;

    if ($role === 'patient') {
        $patient = $patientsDao->getObject($userId, 'user_id');

        if ($patient) {
            $patientId = (int)$patient->getId();
        }
    }

    $today = date('Y-m-d');

    $dashboard = array(
        'role' => $role
    );

    $specialties = array();
    $doctors = array();

    $latestBooking = array(
        'id' => '',
        'date' => '',
        'khoa' => '',
        'time' => ''
    );

    if ($role === 'patient') {
        $dashboard['screen'] = 'patient_home';
        $dashboard['title'] = 'Trang chủ bệnh nhân';
        $dashboard['subtitle'] = 'Tra cứu khoa, bác sĩ và lịch hẹn gần nhất.';

        $dashboard['features'] = array(
            'view_specialties',
            'view_doctors',
            'book_appointment',
            'view_latest_booking'
        );

        $dashboard['quick_actions'] = array(
            array('key' => 'view_specialties', 'label' => 'Xem khoa'),
            array('key' => 'view_doctors', 'label' => 'Xem bác sĩ'),
            array('key' => 'book_appointment', 'label' => 'Đặt lịch')
        );

        $specObjs = $specialtiesDao->getObjects(
            1,
            "`is_active` = 1",
            array('name' => 'ASC'),
            100
        );

        if ($specObjs) {
            foreach ($specObjs as $s) {
                $specialties[] = array(
                    'id' => (string)(int)$s->getId(),
                    'name' => (string)$s->getName()
                );
            }
        }

        $doctorObjs = $doctorsDao->getObjects(
            1,
            "`is_active` = 1",
            array('full_name' => 'ASC'),
            20
        );

        if ($doctorObjs) {
            foreach ($doctorObjs as $d) {
                $degree = '';

                if (method_exists($d, 'getDegree')) {
                    $degree = trim((string)$d->getDegree());
                }

                if ($degree === '' && method_exists($d, 'getLicenseNumber')) {
                    $degree = trim((string)$d->getLicenseNumber());
                }

                $doctors[] = array(
                    'id' => (string)(int)$d->getId(),
                    'name' => (string)$d->getFullName(),
                    'url' => method_exists($d, 'getAvatar') ? trim((string)$d->getAvatar()) : '',
                    'học vị' => $degree,
                    'khoa' => method_exists($d, 'getSpecialty') ? trim((string)$d->getSpecialty()) : '',
                    'bio' => method_exists($d, 'getBio') ? trim((string)$d->getBio()) : ''
                );
            }
        }

     
        $cond = "`patient_id` = '$patientId' AND `is_active` = 1";

        $appointments = $aptDao->getObjects(
            1,
            $cond . " AND `appointment_time` >= NOW() AND `status` NOT IN ('cancelled', 'cancel')",
            array('appointment_time' => 'ASC'),
            1
        );

        if (!$appointments) {
            $appointments = $aptDao->getObjects(
                1,
                $cond,
                array('appointment_time' => 'DESC'),
                1
            );
        }

        if ($appointments) {
            $apt = $appointments[0];

            $aptTime = '';

            if (method_exists($apt, 'getAppointmentTime')) {
                $aptTime = trim((string)$apt->getAppointmentTime());
            }

            if ($aptTime === '' && method_exists($apt, 'getBookTime')) {
                $aptTime = trim((string)$apt->getBookTime());
            }

            $date = $aptTime !== '' ? substr($aptTime, 0, 10) : '';
            $time = $aptTime !== '' ? substr($aptTime, 11, 5) : '';

            $specialty = '';
            $specialtyName = '';
            $doctorName = '';
            $doctorId = method_exists($apt, 'getDoctorId') ? (int)$apt->getDoctorId() : 0;

            if ($doctorId > 0) {
                $doctor = $doctorsDao->getObject($doctorId, 'id');

                if (!$doctor) {
                    $doctor = $doctorsDao->getObject($doctorId, 'user_id');
                }

                if ($doctor) {
                    if (method_exists($doctor, 'getFullName')) {
                        $doctorName = trim((string)$doctor->getFullName());
                    }

                    if (method_exists($doctor, 'getSpecialty')) {
                        $specialty = trim((string)$doctor->getSpecialty());
                    }
                }
            }

            if ($specialty !== '' && ctype_digit($specialty)) {
                $specObj = $specialtiesDao->getObject((int)$specialty);
                if ($specObj && method_exists($specObj, 'getName')) {
                    $specialtyName = trim((string)$specObj->getName());
                }
            }

            if ($specialtyName === '') {
                $specialtyName = $specialty;
            }

            $latestBooking = array(
                'id' => method_exists($apt, 'getId') ? (string)(int)$apt->getId() : '',
                'date' => $date,
                'khoa' => $specialtyName,
                'time' => $time,
                'doctor_id' => $doctorId,
                'doctor_name' => $doctorName
            );
        }


        $dashboard['total_appointments'] = $countByCond(
            $aptDao,
            "`patient_id` = '$patientId' AND `is_active` = 1"
        );

        $dashboard['upcoming_appointments'] = $countByCond(
            $aptDao,
            "`patient_id` = '$patientId' AND `is_active` = 1 AND `appointment_time` >= NOW() AND `status` NOT IN ('cancelled', 'cancel')"
        );

        $dashboard['completed_appointments'] = $countByCond(
            $aptDao,
            "`patient_id` = '$patientId' AND `is_active` = 1 AND `status` = 'completed'"
        );

        $dashboard['widgets'] = array(
            array(
                'key' => 'total_appointments',
                'label' => 'Tổng lịch hẹn',
                'value' => (int)$dashboard['total_appointments']
            ),
            array(
                'key' => 'upcoming_appointments',
                'label' => 'Lịch sắp tới',
                'value' => (int)$dashboard['upcoming_appointments']
            ),
            array(
                'key' => 'completed_appointments',
                'label' => 'Lịch hoàn tất',
                'value' => (int)$dashboard['completed_appointments']
            )
        );
    }

   
    elseif ($role === 'doctor') {
        $dashboard['screen'] = 'doctor_schedule';
        $dashboard['title'] = 'Lịch khám bác sĩ';
        $dashboard['subtitle'] = 'Theo dõi lịch hẹn hôm nay và trạng thái khám bệnh.';

        $dashboard['features'] = array(
            'view_my_schedule',
            'view_today_appointments',
            'view_patient_detail'
        );

        $dashboard['quick_actions'] = array(
            array('key' => 'view_my_schedule', 'label' => 'Xem lịch khám'),
            array('key' => 'view_today_appointments', 'label' => 'Lịch hôm nay')
        );

        $dashboard['today_appointments'] = $countByCond(
            $aptDao,
            "`doctor_id` = '$userId' AND DATE(`appointment_time`) = '$today' AND `is_active` = 1"
        );

        $dashboard['waiting_appointments'] = $countByCond(
            $aptDao,
            "`doctor_id` = '$userId' AND DATE(`appointment_time`) = '$today' AND `is_active` = 1 AND `status` IN ('waiting', 'confirmed')"
        );

        $dashboard['examining_appointments'] = $countByCond(
            $aptDao,
            "`doctor_id` = '$userId' AND DATE(`appointment_time`) = '$today' AND `is_active` = 1 AND `status` = 'examining'"
        );

        $dashboard['completed_today'] = $countByCond(
            $aptDao,
            "`doctor_id` = '$userId' AND DATE(`appointment_time`) = '$today' AND `is_active` = 1 AND `status` = 'completed'"
        );

        $dashboard['widgets'] = array(
            array('key' => 'today_appointments', 'label' => 'Lịch hôm nay', 'value' => (int)$dashboard['today_appointments']),
            array('key' => 'waiting_appointments', 'label' => 'Đang chờ', 'value' => (int)$dashboard['waiting_appointments']),
            array('key' => 'examining_appointments', 'label' => 'Đang khám', 'value' => (int)$dashboard['examining_appointments']),
            array('key' => 'completed_today', 'label' => 'Hoàn tất', 'value' => (int)$dashboard['completed_today'])
        );
    }

  
    elseif ($role === 'receptionist') {
        $dashboard['screen'] = 'receptionist_checkin';
        $dashboard['title'] = 'Tiếp nhận - Check-in';
        $dashboard['subtitle'] = 'Quét mã, check-in bệnh nhân và theo dõi hàng chờ.';

        $dashboard['features'] = array(
            'scan_qr',
            'checkin_patient',
            'view_today_appointments',
            'view_queue'
        );

        $dashboard['quick_actions'] = array(
            array('key' => 'scan_qr', 'label' => 'Quét QR'),
            array('key' => 'checkin_patient', 'label' => 'Check-in bệnh nhân')
        );

        $dashboard['today_appointments'] = $countByCond(
            $aptDao,
            "DATE(`appointment_time`) = '$today' AND `is_active` = 1"
        );

        $dashboard['waiting_checkin'] = $countByCond(
            $aptDao,
            "DATE(`appointment_time`) = '$today' AND `is_active` = 1 AND `status` IN ('confirmed', 'pending_confirmation')"
        );

        $dashboard['checked_in'] = $countByCond(
            $aptDao,
            "DATE(`appointment_time`) = '$today' AND `is_active` = 1 AND `status` IN ('waiting', 'checked_in')"
        );

        $dashboard['today_checkins'] = (int)$dashboard['checked_in'];

        $dashboard['widgets'] = array(
            array('key' => 'today_appointments', 'label' => 'Lịch hôm nay', 'value' => (int)$dashboard['today_appointments']),
            array('key' => 'waiting_checkin', 'label' => 'Chờ check-in', 'value' => (int)$dashboard['waiting_checkin']),
            array('key' => 'today_checkins', 'label' => 'Đã check-in', 'value' => (int)$dashboard['today_checkins'])
        );
    }

    
    elseif ($role === 'cashier') {
        $dashboard['screen'] = 'cashier_payment';
        $dashboard['title'] = 'Thu ngân';
        $dashboard['subtitle'] = 'Theo dõi thanh toán và hồ sơ chưa thu.';

        $dashboard['features'] = array(
            'view_unpaid_appointments',
            'confirm_payment'
        );

        $dashboard['unpaid_appointments'] = $countByCond(
            $aptDao,
            "`is_active` = 1 AND `is_paid` = 0"
        );

        $dashboard['pending_payment_today'] = $countByCond(
            $aptDao,
            "DATE(`appointment_time`) = '$today' AND `is_active` = 1 AND `is_paid` = 0"
        );

        $dashboard['paid_today'] = $countByCond(
            $aptDao,
            "`is_active` = 1 AND `is_paid` = 1 AND DATE(`updated_at`) = '$today'"
        );

        $dashboard['widgets'] = array(
            array('key' => 'unpaid_appointments', 'label' => 'Chưa thanh toán', 'value' => (int)$dashboard['unpaid_appointments']),
            array('key' => 'pending_payment_today', 'label' => 'Chờ thu hôm nay', 'value' => (int)$dashboard['pending_payment_today']),
            array('key' => 'paid_today', 'label' => 'Đã thu hôm nay', 'value' => (int)$dashboard['paid_today'])
        );
    }

   
    elseif ($role === 'pharmacist') {
        $dashboard['screen'] = 'pharmacist_prescriptions';
        $dashboard['title'] = 'Nhà thuốc';
        $dashboard['subtitle'] = 'Xem đơn thuốc theo trạng thái phát thuốc.';

        $dashboard['features'] = array(
            'view_prescriptions',
            'view_not_dispensed',
            'view_dispensing',
            'view_dispensed'
        );

        $dashboard['quick_actions'] = array(
            array('key' => 'view_prescriptions', 'label' => 'Xem đơn thuốc'),
            array('key' => 'view_dispensing', 'label' => 'Đang bốc thuốc')
        );

        $dashboard['not_dispensed'] = $countByCond(
            $rxDao,
            "`is_active` = 1 AND `status` IN ('pending', 'not_dispensed', 'created')"
        );

        $dashboard['dispensing'] = $countByCond(
            $rxDao,
            "`is_active` = 1 AND `status` IN ('dispensing', 'processing')"
        );

        $dashboard['dispensed'] = $countByCond(
            $rxDao,
            "`is_active` = 1 AND `status` IN ('dispensed', 'done')"
        );

        $dashboard['today_prescriptions'] = $countByCond(
            $rxDao,
            "DATE(`created_at`) = '$today' AND `is_active` = 1"
        );

        $dashboard['widgets'] = array(
            array('key' => 'not_dispensed', 'label' => 'Chưa phát', 'value' => (int)$dashboard['not_dispensed']),
            array('key' => 'dispensing', 'label' => 'Đang bốc', 'value' => (int)$dashboard['dispensing']),
            array('key' => 'dispensed', 'label' => 'Đã phát', 'value' => (int)$dashboard['dispensed']),
            array('key' => 'today_prescriptions', 'label' => 'Đơn hôm nay', 'value' => (int)$dashboard['today_prescriptions'])
        );
    }

    
    else {
        $dashboard['screen'] = 'unknown';
        $dashboard['title'] = 'Dashboard';
        $dashboard['subtitle'] = 'Vai trò không hợp lệ.';
        $dashboard['features'] = array();
        $dashboard['quick_actions'] = array();
        $dashboard['widgets'] = array();
    }

    $data = array(
        'dashboard' => $dashboard
    );

    if ($role === 'patient') {
        $data['specialties'] = $specialties;
        $data['doctors'] = $doctors;
        $data['latest_booking'] = $latestBooking;
    }

    return array(
        'error' => '0',
        'message' => 'Lấy dữ liệu thành công',
        'data' => $data
    );
}

function clinicApiGetSpecialties()
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');

    $dao = new ClinicSpecialtys();
    $results = $dao->getObjects(1, "`is_active` = 1", array('name' => 'ASC'), 100);

    $out = array();
    if ($results) {
        foreach ($results as $s) {
            $out[] = array(
                'id'          => (int)$s->getId(),
                'code'        => $s->getCode(),
                'name'        => $s->getName(),
                'icon'        => $s->getIcon(),
                'description' => $s->getDescription()
            );
        }
    }

    return array(
        'success' => true,
        'data'    => $out
    );
}

function clinicApiGetTimeslots($doctorId, $date)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

    $doctorId = (int)$doctorId;
    $date = trim((string)$date);
    $validator = new Validate();

    if ($doctorId <= 0 || $date == '') {
        return array(
            'success' => false,
            'message' => $amessages['clinic_timeslot_missing_doctor_date'],
            'slots' => array()
        );
    }

    $check = $validator->validClinicDate($date, 'Ngay kham');
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'message' => $check['message'],
            'slots' => array()
        );
    }

    $weekday = (int)date('N', strtotime($date)); // 1 = Monday, 7 = Sunday

    $mapSlotDao = new ClinicDoctorWeekdayTimeslots();

    $results = $mapSlotDao->listActiveJoinedForDoctorWeekday($doctorId, $weekday);

    $aptDao = new ClinicAppointments();

    $bookedCond = "`doctor_id` = '$doctorId' "
        . "AND DATE(`appointment_time`) = '$date' "
        . "AND `is_active` = 1 "
        . "AND `status` IN ('confirmed', 'waiting', 'examining')";

    $bookedApts = $aptDao->getObjects(1, $bookedCond, array(), 100);

    $bookedTimes = array();

    if ($bookedApts) {
        foreach ($bookedApts as $a) {
            $bookedTimes[] = date('H:i', strtotime($a->getAppointmentTime()));
        }
    }

    $out = array();

    if ($results) {
        foreach ($results as $s) {
            $startTime = isset($s['start_time']) ? substr($s['start_time'], 0, 5) : '';
            $endTime   = isset($s['end_time']) ? substr($s['end_time'], 0, 5) : '';

            $isBooked = in_array($startTime, $bookedTimes, true);

            $out[] = array(
                'id' => isset($s['timeslot_id']) ? (int)$s['timeslot_id'] : 0,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'available' => !$isBooked,
                'label' => $startTime . ' - ' . $endTime
            );
        }
    }

    return array(
        'success' => true,
        'slots' => $out
    );
}

function clinicApiBookAppointment($data)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');

    $patientId = (int)($data['patient_id'] ?? 0);
    $doctorId = (int)($data['doctor_id'] ?? 0);
    $appointmentTime = trim($data['appointment_time'] ?? '');
    $type = trim($data['type'] ?? 'onsite');
    $symptoms = trim($data['symptoms'] ?? '');
    $userId = (int)($data['user_id'] ?? 0);
    $validator = new Validate();

    if ($patientId <= 0 || $doctorId <= 0 || $appointmentTime == '') {
        return array(
            'success' => false,
            'message' => 'Missing required fields'
        );
    }

    $check = $validator->validDateTime($appointmentTime, 'Appointment time');
    if (!empty($check['error'])) {
        return array('success' => false, 'message' => $check['message']);
    }

    $dao = new ClinicAppointments();
    $bookingCode = 'APT-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));

    $info = new ClinicAppointmentInfo(
        $patientId,
        $doctorId,
        $appointmentTime,
        $type,
        'confirmed',
        $symptoms,
        $bookingCode,
        1,
        $userId,
        date('Y-m-d H:i:s')
    );

    $newId = $dao->addData($info);

    if ($newId) {
        return array(
            'success'       => true,
            'message'       => 'Appointment booked successfully',
            'booking_code'  => $bookingCode,
            'appointment_id' => (int)$newId
        );
    }

    return array(
        'success' => false,
        'message' => 'Failed to book appointment'
    );
}

function clinicApiGetPrescriptions($patientId = 0, $doctorId = 0, $limit = 20, $status = '')
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medical_records.class.php');

    $dao = new ClinicPrescriptions();
    $itemsDao = new ClinicPrescriptionItems();
    $drugsDao = new ClinicDrugs();
    $patientsDao = new ClinicPatients();
    $doctorsDao = new ClinicDoctors();
    $recordsDao = new ClinicMedicalRecords();
    $cond = "`is_active` = 1";

    if ((int)$patientId > 0) {
        $safePid = (int)$patientId;
        $cond .= " AND `medical_record_id` IN (SELECT `id` FROM `clinic_medical_records` WHERE `patient_id` = '$safePid')";
    }

    if ((int)$doctorId > 0) {
        $safeDid = (int)$doctorId;
        $cond .= " AND `doctor_id` = '$safeDid'";
    }

    $status = strtolower(trim((string)$status));
    $filterStatuses = array();
    if ($status === 'pending' || $status === 'cho_phat') {
        $filterStatuses = array('pending', 'new', 'created');
    } elseif ($status === 'dispensing' || $status === 'dang_boc') {
        $filterStatuses = array('dispensing', 'processing', 'in_progress');
    } elseif ($status === 'done' || $status === 'da_phat') {
        $filterStatuses = array('done', 'dispensed', 'completed');
    }

    if (!empty($filterStatuses)) {
        $quoted = array();
        foreach ($filterStatuses as $st) {
            $quoted[] = "'" . addslashes($st) . "'";
        }
        $cond .= " AND LOWER(`status`) IN (" . implode(',', $quoted) . ")";
    }

    $results = $dao->getObjects(1, $cond, array('created_at' => 'DESC'), (int)$limit);

    $out = array();
    if ($results) {
        foreach ($results as $p) {
            $rxId = (int)$p->getId();
            $rxItems = $itemsDao->getObjects(1, "`prescription_id` = '$rxId' AND `is_active` = 1", array('id' => 'ASC'), 100);

            $itemsData = array();
            if ($rxItems) {
                foreach ($rxItems as $item) {
                    $drugId = (int)$item->getDrugId();
                    $drug = $drugsDao->getObject($drugId);

                    $itemsData[] = array(
                        'id' => (int)$item->getId(),
                        'drug_id' => $drugId,
                        'drug_name' => $drug ? $drug->getDrugName() : '',
                        'drug_code' => $drug ? $drug->getDrugCode() : '',
                        'strength' => $drug ? $drug->getStrength() : '',
                        'unit' => $drug ? $drug->getUnit() : '',
                        'quantity' => (int)$item->getQuantity(),
                        'dosage_instruction' => $item->getDosageInstruction(),
                        'price_snapshot' => (float)$item->getPriceSnapshot()
                    );
                }
            }

            $recordObj = (int)$p->getMedicalRecordId() > 0 ? $recordsDao->getObject((int)$p->getMedicalRecordId()) : null;
            $recPatientId = $recordObj ? (int)$recordObj->getPatientId() : 0;
            $patientObj = $recPatientId > 0 ? $patientsDao->getObject($recPatientId) : null;
            $docObj = (int)$p->getDoctorId() > 0 ? $doctorsDao->getObject((int)$p->getDoctorId()) : null;

            $out[] = array(
                'id'                => $rxId,
                'medical_record_id' => (int)$p->getMedicalRecordId(),
                'doctor_id'         => (int)$p->getDoctorId(),
                'doctor_name'       => $docObj ? (string)$docObj->getFullName() : '',
                'patient_id'        => $recPatientId,
                'patient_name'      => $patientObj ? (string)$patientObj->getFullName() : '',
                'patient_code'      => $patientObj ? 'BN-' . str_pad((string)$patientObj->getId(), 4, '0', STR_PAD_LEFT) : '',
                'status'            => $p->getStatus(),
                'notes'             => $p->getNotes(),
                'created_at'        => $p->getCreatedAt(),
                'items'             => $itemsData,
                'items_count'       => count($itemsData),
                'total_amount'      => array_sum(array_column($itemsData, 'price_snapshot'))
            );
        }
    }

    return array(
        'success' => true,
        'data'    => $out
    );
}

function clinicApiCancelAppointment($appointmentId, $userId)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

    $appointmentId = (int)$appointmentId;
    $userId = (int)$userId;

    if ($appointmentId <= 0) {
        return array(
            'success' => false,
            'message' => 'Invalid appointment ID'
        );
    }

    $dao = new ClinicAppointments();
    $apt = $dao->getObject($appointmentId);

    if (!$apt) {
        return array(
            'success' => false,
            'message' => 'Appointment not found'
        );
    }

    $ok = $dao->setStatus($appointmentId, CLINIC_APT_STATUS_CANCELLED, 'Cancelled by user #' . $userId);

    if ($ok) {
        return array(
            'success' => true,
            'message' => 'Appointment cancelled successfully'
        );
    }

    return array(
        'success' => false,
        'message' => 'Failed to cancel appointment'
    );
}

function clinicApiSendAppointmentConfirmation($appointmentOrId, $options = array())
{
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');
    include_once(ROOT_PATH . 'includes/admin/functions.inc.php');

    $appointmentsDao = new ClinicAppointments();

    $appointment = is_object($appointmentOrId)
        ? $appointmentOrId
        : $appointmentsDao->getObject((int)$appointmentOrId);

    if (!$appointment || !is_object($appointment)) {
        return array(
            'success' => false,
            'message' => 'Không tìm thấy lịch hẹn.'
        );
    }

    $appointmentId = (int)$appointment->getId();

    $patientsDao = new ClinicPatients();
    $doctorsDao = new ClinicDoctors();

    $patient = $patientsDao->getObject((int)$appointment->getPatientId());

    if (!$patient) {
        $patient = $patientsDao->getObject(
            (int)$appointment->getPatientId(),
            'user_id'
        );
    }

    $doctor = $doctorsDao->getObject((int)$appointment->getDoctorId());

    if (!$patient || !is_object($patient)) {
        return array(
            'success' => false,
            'message' => 'Không tìm thấy bệnh nhân.'
        );
    }

    $statusText = isset($options['status_text']) && trim((string)$options['status_text']) !== ''
        ? trim((string)$options['status_text'])
        : 'Đã xác nhận';

    $mailSubject = isset($options['subject']) && trim((string)$options['subject']) !== ''
        ? trim((string)$options['subject'])
        : 'Xác nhận lịch khám MedicalCare';

    $appointmentTime = (string)$appointment->getAppointmentTime();
    $timestamp = $appointmentTime !== '' ? strtotime($appointmentTime) : false;

    $appointmentDate = $timestamp
        ? date('d/m/Y', $timestamp)
        : '-';

    $slotSummary = $timestamp
        ? date('H:i', $timestamp)
        : '-';

    $consultFeeVnd = (int)$appointment->getConsultFeeVnd();
    if ($consultFeeVnd <= 0 && $doctor && is_object($doctor)) {
        $consultFeeVnd = clinicApiComputeAppointmentConsultFee($doctor, (string)$appointment->getAppointmentTime());
    }
    $feeText = number_format(max(0, $consultFeeVnd), 0, ',', '.') . ' VNĐ';

    $mailSent = false;

    $mailTo = trim((string)$patient->getEmail());

    if (
        $mailTo !== '' &&
        function_exists('sendClinicAppointmentConfirmationMail')
    ) {
        $mailSent = (bool)sendClinicAppointmentConfirmationMail(
            $mailTo,
            trim((string)$patient->getFullName()) ?: $mailTo,
            array(
                'subject' => $mailSubject,
                'patientName' => trim((string)$patient->getFullName()) ?: 'Quý khách',
                'bookingCode' => (string)$appointment->getBookingCode(),
                'doctorName' => $doctor ? (string)$doctor->getFullName() : '-',
                'appointmentDate' => $appointmentDate,
                'slotSummary' => $slotSummary,
                'statusText' => $statusText,
                'consultFeeText' => $feeText
            )
        );
    }

    $notificationSent = false;

    if ((int)$patient->getUserId() > 0) {
        $notificationsDao = new ClinicNotifications();

        $notificationSent = (bool)$notificationsDao->pushWithRealtime(
            (int)$patient->getUserId(),
            'Lịch hẹn đã được xác nhận - Mã: ' . $appointment->getBookingCode(),
            'Lịch khám ngày ' . $appointmentDate . ' lúc ' . $slotSummary . ' đã được xác nhận.',
            'appointment',
            'appointment',
            $appointmentId
        );
    }

    return array(
        'success' => ($mailSent || $notificationSent),
        'mail_sent' => $mailSent ? 1 : 0,
        'notification_sent' => $notificationSent ? 1 : 0,
        'appointment_id' => $appointmentId
    );
}

function clinicApiGetNotifications($userId, $limit = 20, $page = 1)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

    $userId = (int)$userId;
    $limit = max(1, (int)$limit);
    $page = max(1, (int)$page);

    if ($userId <= 0) {
        return array(
            'success' => false,
            'data' => array(),
            'unread_count' => 0
        );
    }

    $dao = new ClinicNotifications();

    $condition = "`user_id` = '$userId' AND `is_active` = 1";
    $results = $dao->getObjects($page, $condition, array('created_at' => 'DESC'), $limit);

    $notifications = array();

    if ($results) {
        foreach ($results as $n) {
            $notifications[] = array(
                'id' => (int)$n->getId(),
                'title' => $n->getTitle(),
                'message' => $n->getContent(),
                'type' => $n->getType(),
                'created_at' => $n->getCreatedAt(),
                'is_read' => $n->getStatus() === 'read' ? 1 : 0,
                'ref_type' => $n->getRefType(),
                'ref_id' => (int)$n->getRefId()
            );
        }
    }

    return array(
        'success' => true,
        'data' => $notifications,
        'unread_count' => $dao->countUnread($userId),
        'page' => $page,
        'limit' => $limit
    );
}

function clinicApiGetQueue($date = '')
{
    include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    if ($date == '') {
        $date = date('Y-m-d');
    }

    $queueDao = new ClinicQueueEntrys();
    $aptDao   = new ClinicAppointments();
    $patDao   = new ClinicPatients();

    $cond = "DATE(`created_at`) = '$date' AND `is_active` = 1";

    $results = $queueDao->getObjects(
        1,
        $cond,
        array('queue_number' => 'ASC'),
        100
    );

    $out = array();

    if ($results) {
        foreach ($results as $q) {
            $appointment = $aptDao->getObject((int)$q->getAppointmentId());
            $patient = $patDao->getObject((int)$q->getPatientId());

            $out[] = array(
                'queue_id'       => (int)$q->getId(),
                'appointment_id' => (int)$q->getAppointmentId(),
                'patient_id'     => (int)$q->getPatientId(),
                'patient_name'   => $patient ? $patient->getFullName() : 'Unknown',
                'queue_number'   => (int)$q->getQueueNumber(),
                'priority'       => (int)$q->getPriority(),
                'status'         => $q->getStatus(),
                'created_at'     => $q->getCreatedAt(),
                'appointment_time' => $appointment ? $appointment->getAppointmentTime() : ''
            );
        }
    }

    return array(
        'success' => true,
        'data' => $out
    );
}

function clinicPatientToArray($patient)
{
    $id = (int)$patient->getId();

    return array(
        'id' => $id,
        'patient_code' => 'BN' . str_pad((string)$id, 5, '0', STR_PAD_LEFT),
        'user_id' => method_exists($patient, 'getUserId') ? (int)$patient->getUserId() : 0,
        'full_name' => (string)$patient->getFullName(),
        'phone' => (string)$patient->getPhone(),
        'email' => (string)$patient->getEmail(),
        'birth_date' => (string)$patient->getBirthDate(),
        'birthday' => (string)$patient->getBirthDate(),
        'gender' => (string)$patient->getGender(),
        'cccd' => (string)$patient->getCccd(),
        'bhyt_code' => (string)$patient->getBhytCode(),
        'bhyt' => $patient->getBhytCode() ? 1 : 0,
        'address' => (string)$patient->getAddress(),
        'medical_history' => (string)$patient->getMedicalHistory(),
        'drug_allergies' => (string)$patient->getDrugAllergies(),
        'is_active' => (int)$patient->getIsActive(),
        'created_at' => (string)$patient->getCreatedAt()
    );
}

if (!function_exists('clinicPatientStatusLabel')) {
    function clinicPatientStatusLabel($status)
    {
        global $amessages;

        if (!isset($amessages) || !is_array($amessages)) {
            $amessages = array();
        }

        $map = array(
            CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL => $amessages['clinic_apt_status_pending_special_approval'] ?? '',
            CLINIC_APT_STATUS_PENDING_CONFIRMATION => $amessages['clinic_apt_status_pending_confirmation'] ?? '',
            CLINIC_APT_STATUS_CONFIRMED => $amessages['clinic_apt_status_confirmed'] ?? '',
            CLINIC_APT_STATUS_WAITING_EXAM => $amessages['clinic_apt_status_waiting_exam'] ?? '',
            CLINIC_APT_STATUS_IN_EXAM => $amessages['clinic_apt_status_in_exam'] ?? '',
            CLINIC_APT_STATUS_PENDING_PAYMENT => $amessages['clinic_apt_status_pending_payment'] ?? '',
            CLINIC_APT_STATUS_PENDING_DISPENSE => $amessages['clinic_apt_status_pending_dispense'] ?? '',
            CLINIC_APT_STATUS_COMPLETED => $amessages['clinic_apt_status_completed'] ?? '',
            CLINIC_APT_STATUS_CANCELLED => $amessages['clinic_apt_status_cancelled'] ?? ''
        );

        $status = (string)$status;

        if (isset($map[$status]) && $map[$status] != '') {
            return $map[$status];
        }

        return $status;
    }
}

function clinicApiGetPatients($q = '', $gender = '', $status = 'active', $limit = 200)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $q = trim((string)$q);
    $gender = trim((string)$gender);
    $status = strtolower(trim((string)$status));
    $limit = (int)$limit;

    if ($limit <= 0) {
        $limit = 200;
    }

    if ($limit > 500) {
        $limit = 500;
    }

    if (!in_array($status, array('active', 'inactive', 'all'), true)) {
        $status = 'active';
    }

    $condition = '1=1';

    if ($status == 'active') {
        $condition .= " AND `is_active` = 1";
    } elseif ($status == 'inactive') {
        $condition .= " AND `is_active` = 0";
    }

    if ($q != '') {
        $safeQ = addslashes($q);
        $condition .= " AND (`full_name` LIKE '%$safeQ%' OR `phone` LIKE '%$safeQ%' OR `cccd` LIKE '%$safeQ%')";
    }

    if (in_array($gender, array('male', 'female', 'other'), true)) {
        $condition .= " AND `gender` = '" . addslashes($gender) . "'";
    }

    $patientsDao = new ClinicPatients();
    $objects = $patientsDao->getObjects(1, $condition, array('full_name' => 'ASC'), $limit);

    $patients = array();

    if ($objects) {
        foreach ($objects as $patient) {
            $patients[] = clinicPatientToArray($patient);
        }
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_patient_list_ok'] ?? '',
        'total' => count($patients),
        'filter' => array(
            'q' => $q,
            'gender' => $gender,
            'status' => $status
        ),
        'data' => $patients
    );
}

function clinicApiGetPatientDetail($patientId)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_invalid'] ?? ''
        );
    }

    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($patientId);

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_not_found'] ?? ''
        );
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_patient_detail_ok'] ?? '',
        'data' => clinicPatientToArray($patient)
    );
}

function clinicApiGetPatientHistory($patientId)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_invalid'] ?? ''
        );
    }

    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($patientId);

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_not_found'] ?? ''
        );
    }

    $doctorsDao = new ClinicDoctors();
    $doctorNames = array();

    $appointmentsDao = new ClinicAppointments();
    $aptObjects = $appointmentsDao->getObjects(
        1,
        "`patient_id` = '$patientId' AND `is_active` = 1",
        array('book_time' => 'DESC'),
        500
    );

    $appointments = array();

    if ($aptObjects) {
        foreach ($aptObjects as $apt) {
            $doctorId = (int)$apt->getDoctorId();

            if (!isset($doctorNames[$doctorId])) {
                $doctor = $doctorId > 0 ? $doctorsDao->getObject($doctorId) : 0;
                $doctorNames[$doctorId] = $doctor ? $doctor->getFullName() : '';
            }

            $appointments[] = array(
                '_id' => (int)$apt->getId(),
                'id' => (int)$apt->getId(),
                'booking_code' => (string)$apt->getBookingCode(),
                'book_time' => (string)$apt->getBookTime(),
                'appointment_time' => (string)$apt->getAppointmentTime(),
                'doctor_id' => $doctorId,
                'doctor_name' => $doctorNames[$doctorId],
                'status' => (string)$apt->getStatus(),
                'status_label' => clinicPatientStatusLabel($apt->getStatus()),
                'symptoms_initial' => method_exists($apt, 'getSymptomsInitial') ? (string)$apt->getSymptomsInitial() : ''
            );
        }
    }

    $recordsDao = new ClinicMedicalRecords();
    $recordObjects = $recordsDao->getObjects(
        1,
        "`patient_id` = '$patientId' AND `is_active` = 1",
        array('created_at' => 'DESC'),
        500
    );

    $rxDao = new ClinicPrescriptions();
    $rxItemsDao = new ClinicPrescriptionItems();
    $drugsDao = new ClinicDrugs();

    $records = array();

    if ($recordObjects) {
        foreach ($recordObjects as $record) {
            $doctorId = (int)$record->getDoctorId();

            if (!isset($doctorNames[$doctorId])) {
                $doctor = $doctorId > 0 ? $doctorsDao->getObject($doctorId) : 0;
                $doctorNames[$doctorId] = $doctor ? $doctor->getFullName() : '';
            }

            $notes = method_exists($record, 'getDiagnosisNotes') ? strip_tags((string)$record->getDiagnosisNotes()) : '';

            if (function_exists('mb_strlen') && function_exists('mb_substr') && mb_strlen($notes, 'UTF-8') > 200) {
                $preview = mb_substr($notes, 0, 200, 'UTF-8') . '…';
            } elseif (strlen($notes) > 200) {
                $preview = substr($notes, 0, 200) . '…';
            } else {
                $preview = $notes;
            }

            $recordId = (int)$record->getId();
            $rx = method_exists($rxDao, 'getByMedicalRecord') ? $rxDao->getByMedicalRecord($recordId) : null;

            $prescription = null;
            if ($rx) {
                $rxId = (int)$rx->getId();
                $rxItems = $rxItemsDao->getObjects(1, "`prescription_id` = '$rxId' AND `is_active` = 1", array('id' => 'ASC'), 100);

                $itemsData = array();
                if ($rxItems) {
                    foreach ($rxItems as $item) {
                        $drugId = (int)$item->getDrugId();
                        $drug = $drugsDao->getObject($drugId);

                        $itemsData[] = array(
                            'id' => (int)$item->getId(),
                            'drug_id' => $drugId,
                            'drug_name' => $drug ? $drug->getDrugName() : '',
                            'quantity' => (int)$item->getQuantity(),
                            'dosage_instruction' => $item->getDosageInstruction()
                        );
                    }
                }

                $prescription = array(
                    'id' => $rxId,
                    'status' => $rx->getStatus(),
                    'notes' => $rx->getNotes(),
                    'items' => $itemsData,
                    'items_count' => count($itemsData)
                );
            }

            $records[] = array(
                '_id' => $recordId,
                'id' => $recordId,
                'created_at' => (string)$record->getCreatedAt(),
                'doctor_id' => $doctorId,
                'doctor_name' => $doctorNames[$doctorId],
                'symptoms' => method_exists($record, 'getSymptoms') ? (string)$record->getSymptoms() : '',
                'diagnosis_notes' => $notes,
                'diagnosis_preview' => $preview,
                'appointment_id' => method_exists($record, 'getAppointmentId') ? (int)$record->getAppointmentId() : 0,
                'prescription' => $prescription
            );
        }
    }

    return array(
        'success' => true,
        'message' => $amessages['clinic_patient_history_ok'] ?? '',
        'data' => array(
            'patient' => clinicPatientToArray($patient),
            'appointments' => $appointments,
            'records' => $records
        )
    );
}

function clinicApiCreatePatient($input, $createdBy = 0)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_userinfo.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $createdBy = (int)$createdBy;

    $fullName = trim((string)($input['full_name'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $birthDate = trim((string)($input['birth_date'] ?? ''));
    $gender = trim((string)($input['gender'] ?? 'other'));
    $cccd = trim((string)($input['cccd'] ?? ''));
    $bhytCode = trim((string)($input['bhyt_code'] ?? ''));
    $address = trim((string)($input['address'] ?? ''));
    $medicalHistory = trim((string)($input['medical_history'] ?? ''));
    $drugAllergies = trim((string)($input['drug_allergies'] ?? ''));
    $validator = new Validate();
    $password = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    if ($fullName == '') {
        return array(
            'success' => false,
            'field' => 'full_name',
            'message' => $amessages['clinic_patient_full_name_required'] ?? ''
        );
    }

    if (strlen($password) < 6) {
        return array(
            'success' => false,
            'field' => 'password',
            'message' => $amessages['clinic_patient_password_required'] ?? ''
        );
    }

    if ($password !== $confirmPassword) {
        return array(
            'success' => false,
            'field' => 'confirm_password',
            'message' => $amessages['clinic_patient_password_confirm_wrong'] ?? ''
        );
    }

    $phoneCheck = $phone != '' ? $validator->validClinicPhone($phone, 'Phone') : array('error' => 1, 'message' => '');
    $emailCheck = $email != '' ? $validator->validEmail($email, 'Email') : array('error' => 1, 'message' => '');
    $phoneOk = $phone != '' && empty($phoneCheck['error']);
    $emailOk = $email != '' && empty($emailCheck['error']);

    if ($phone != '' && !$phoneOk) {
        return array(
            'success' => false,
            'field' => 'phone',
            'message' => $amessages['clinic_patient_phone_invalid'] ?? $phoneCheck['message']
        );
    }

    if ($email != '' && !$emailOk) {
        return array(
            'success' => false,
            'field' => 'email',
            'message' => $amessages['clinic_patient_email_invalid'] ?? $emailCheck['message']
        );
    }

    if ($birthDate !== '') {
        $check = $validator->validClinicDate($birthDate, 'Birth date');
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'birth_date', 'message' => $check['message']);
        }
    }

    $check = $validator->validClinicGender($gender, 'Gender');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'gender', 'message' => $check['message']);
    }

    if (!$phoneOk && !$emailOk) {
        return array(
            'success' => false,
            'field' => 'phone',
            'message' => $amessages['clinic_patient_login_required'] ?? ''
        );
    }

    $usersDao = new ClinicUsers();

    if ($emailOk && $usersDao->getByEmail($email)) {
        return array(
            'success' => false,
            'field' => 'email',
            'message' => $amessages['clinic_patient_email_exists'] ?? ''
        );
    }

    if ($phoneOk && $usersDao->getByPhone($phone)) {
        return array(
            'success' => false,
            'field' => 'phone',
            'message' => $amessages['clinic_patient_phone_exists'] ?? ''
        );
    }

    $userInfo = new ClinicUserInfo(
        CLINIC_ROLE_PATIENT,
        $phoneOk ? $phone : null,
        $emailOk ? $email : null,
        password_hash($password, PASSWORD_DEFAULT),
        $fullName,
        1,
        $createdBy,
        date('Y-m-d H:i:s')
    );

    $newUserId = (int)$usersDao->addData($userInfo);

    if ($newUserId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_user_create_failed'] ?? ''
        );
    }

    $patientsDao = new ClinicPatients();

    $patientInfo = new ClinicPatientInfo(
        $newUserId,
        $cccd,
        $fullName,
        $birthDate,
        $gender,
        $bhytCode,
        $phone,
        $email,
        $address,
        $medicalHistory,
        $drugAllergies,
        1,
        $createdBy,
        date('Y-m-d H:i:s')
    );

    $newPatientId = (int)$patientsDao->addData($patientInfo);

    if ($newPatientId <= 0) {
        $usersDao->delete("`id` = '$newUserId'");

        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_profile_create_failed'] ?? ''
        );
    }

        clinicWriteAuditLog($createdBy, 'create', 'patient', $newPatientId, array(
            'full_name' => $fullName,
            'phone' => $phone,
            'cccd' => $cccd,
            'clinic_user_id' => $newUserId
        ));

    return array(
        'success' => true,
        'message' => $amessages['clinic_patient_create_success'] ?? '',
        'patient_id' => $newPatientId,
        'clinic_user_id' => $newUserId
    );
}

function clinicApiUpdatePatient($patientId, $input, $updatedBy = 0)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;
    $updatedBy = (int)$updatedBy;

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_invalid'] ?? ''
        );
    }

    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($patientId);

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_not_found'] ?? ''
        );
    }

    $fullName = trim((string)($input['full_name'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $birthDate = trim((string)($input['birth_date'] ?? ''));
    $gender = trim((string)($input['gender'] ?? 'other'));
    $cccd = trim((string)($input['cccd'] ?? ''));
    $bhytCode = trim((string)($input['bhyt_code'] ?? ''));
    $address = trim((string)($input['address'] ?? ''));
    $medicalHistory = trim((string)($input['medical_history'] ?? ''));
    $drugAllergies = trim((string)($input['drug_allergies'] ?? ''));

    if ($fullName == '') {
        return array(
            'success' => false,
            'field' => 'full_name',
            'message' => $amessages['clinic_patient_full_name_required'] ?? ''
        );
    }

    if ($email != '') {
        $check = $validator->validEmail($email, 'Email');
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'email', 'message' => $amessages['clinic_patient_email_invalid'] ?? $check['message']);
        }
    }

    if ($phone != '') {
        $check = $validator->validClinicPhone($phone, 'Phone');
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'phone', 'message' => $check['message']);
        }
    }

    if ($birthDate !== '') {
        $check = $validator->validClinicDate($birthDate, 'Birth date');
        if (!empty($check['error'])) {
            return array('success' => false, 'field' => 'birth_date', 'message' => $check['message']);
        }
    }

    $check = $validator->validClinicGender($gender, 'Gender');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'gender', 'message' => $check['message']);
    }

    if ($email != '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return array(
            'success' => false,
            'field' => 'email',
            'message' => $amessages['clinic_patient_email_invalid'] ?? ''
        );
    }

    $data = array(
        'full_name' => $fullName,
        'phone' => $phone,
        'email' => $email,
        'birth_date' => $birthDate,
        'gender' => $gender,
        'cccd' => $cccd == '' ? null : $cccd,
        'bhyt_code' => $bhytCode,
        'address' => $address,
        'medical_history' => $medicalHistory,
        'drug_allergies' => $drugAllergies
    );

    $patientsDao->update($data, "`id` = '$patientId'");

        clinicWriteAuditLog($updatedBy, 'update', 'patient', $patientId, array(
            'full_name' => $fullName,
            'phone' => $phone
        ));

    return array(
        'success' => true,
        'message' => $amessages['clinic_patient_update_success'] ?? '',
        'patient_id' => $patientId
    );
}

function clinicApiDeletePatient($patientId, $deletedBy = 0)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;
    $deletedBy = (int)$deletedBy;

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_invalid'] ?? ''
        );
    }

    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($patientId);

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_not_found'] ?? ''
        );
    }

    $patientsDao->update(array('is_active' => 0), "`id` = '$patientId'");

    $userId = (int)$patient->getUserId();

    if ($userId > 0) {
        $usersDao = new ClinicUsers();
        $usersDao->update(array('is_active' => 0), "`id` = '$userId'");
    }

        clinicWriteAuditLog($deletedBy, 'delete', 'patient', $patientId, array(
            'full_name' => $patient->getFullName()
        ));

    return array(
        'success' => true,
        'message' => $amessages['clinic_patient_delete_success'] ?? '',
        'patient_id' => $patientId
    );
}

function clinicApiCleanPatient($patientId, $cleanedBy = 0)
{
    global $amessages;

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    if (!isset($amessages) || !is_array($amessages)) {
        $amessages = array();
    }

    $patientId = (int)$patientId;
    $cleanedBy = (int)$cleanedBy;

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_invalid'] ?? ''
        );
    }

    $patientsDao = new ClinicPatients();
    $patient = $patientsDao->getObject($patientId);

    if (!$patient) {
        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_not_found'] ?? ''
        );
    }

    try {
        include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_advances.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_bookingslotholds.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_usersessions.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_mfatokens.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

        $pid = $patientId;
        $uid = (int)$patient->getUserId();

        (new ClinicMedicalRecords())->delete("`patient_id` = '$pid'");
        (new ClinicAppointments())->delete("`patient_id` = '$pid'");
        (new ClinicInvoices())->delete("`patient_id` = '$pid'");
        (new ClinicAdvances())->delete("`patient_id` = '$pid'");
        (new ClinicQueueEntrys())->delete("`patient_id` = '$pid'");
        (new ClinicBookingSlotHolds())->delete("`patient_id` = '$pid'");

        $okPatient = (int)$patientsDao->delete("`id` = '$pid'");
        $okUser = 1;

        if ($uid > 0) {
            (new ClinicUserSessions())->delete("`user_id` = '$uid'");
            (new ClinicMfaTokens())->delete("`user_id` = '$uid'");
            (new ClinicNotifications())->delete("`user_id` = '$uid'");
            $okUser = (int)(new ClinicUsers())->delete("`id` = '$uid'");
        }

        if ($okPatient <= 0 || $okUser <= 0) {
            return array(
                'success' => false,
                'message' => $amessages['clinic_patient_clean_failed'] ?? ''
            );
        }

            clinicWriteAuditLog($cleanedBy, 'clean', 'patient', $patientId, array(
                'full_name' => $patient->getFullName()
            ));

        return array(
            'success' => true,
            'message' => $amessages['clinic_patient_clean_success'] ?? '',
            'patient_id' => $patientId
        );
    } catch (Throwable $e) {
        error_log('[clinicApiCleanPatient] ' . $e->getMessage());

        return array(
            'success' => false,
            'message' => $amessages['clinic_patient_clean_related_failed'] ?? ''
        );
    }
}

function clinicApiLimit($limit = 20, $max = 500)
{
    $limit = (int)$limit;
    if ($limit <= 0) {
        $limit = 20;
    }
    $max = (int)$max;
    if ($max <= 0) {
        $max = 500;
    }
    return min($limit, $max);
}

function clinicApiDoctorToArray($doctor)
{
    return array(
        'id' => (int)$doctor->getId(),
        'user_id' => (int)$doctor->getUserId(),
        'clinic_id' => method_exists($doctor, 'getClinicId') ? (int)$doctor->getClinicId() : 0,
        'doctor_code' => (string)$doctor->getDoctorCode(),
        'full_name' => (string)$doctor->getFullName(),
        'specialty' => (string)$doctor->getSpecialty(),
        'degree' => method_exists($doctor, 'getDegree') ? (string)$doctor->getDegree() : '',
        'license_number' => method_exists($doctor, 'getLicenseNumber') ? (string)$doctor->getLicenseNumber() : '',
        'avatar' => method_exists($doctor, 'getAvatar') ? (string)$doctor->getAvatar() : '',
        'bio' => method_exists($doctor, 'getBio') ? (string)$doctor->getBio() : '',
        'bio_en' => method_exists($doctor, 'getBioEn') ? (string)$doctor->getBioEn() : '',
        'is_active' => (int)$doctor->getIsActive(),
        'created_by' => (int)$doctor->getCreatedBy(),
        'created_at' => (string)$doctor->getCreatedAt(),
        'slug' => (string)$doctor->getSlug()
    );
}

function clinicApiDrugToArray($drug)
{
    return array(
        'id' => (int)$drug->getId(),
        'category_id' => (int)$drug->getCategoryId(),
        'drug_code' => (string)$drug->getDrugCode(),
        'name' => (string)$drug->getDrugName(),
        'drug_name' => (string)$drug->getDrugName(),
        'dosage_form' => (string)$drug->getDosageForm(),
        'unit' => (string)$drug->getUnit(),
        'strength' => (string)$drug->getStrength(),
        'side_effects' => (string)$drug->getSideEffects(),
        'contraindications' => (string)$drug->getContraindications(),
        'price' => (float)$drug->getPrice(),
        'is_active' => (int)$drug->getIsActive(),
        'created_by' => (int)$drug->getCreatedBy(),
        'created_at' => (string)$drug->getCreatedAt(),
        'slug' => (string)$drug->getSlug()
    );
}

function clinicApiDiseaseToArray($disease)
{
    return array(
        'id' => (int)$disease->getId(),
        'category_id' => (int)$disease->getCategoryId(),
        'icd_code' => (string)$disease->getIcdCode(),
        'name' => (string)$disease->getDiseaseName(),
        'disease_name' => (string)$disease->getDiseaseName(),
        'description' => (string)$disease->getDescription(),
        'common_symptoms' => (string)$disease->getCommonSymptoms(),
        'is_active' => (int)$disease->getIsActive(),
        'created_by' => (int)$disease->getCreatedBy(),
        'created_at' => (string)$disease->getCreatedAt(),
        'slug' => (string)$disease->getSlug()
    );
}

function clinicApiGetDoctors($q = '', $specialty = '', $status = 'active', $limit = 200)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

    $q = trim((string)$q);
    $specialty = trim((string)$specialty);
    $status = strtolower(trim((string)$status));
    $limit = clinicApiLimit($limit, 500);

    if (!in_array($status, array('active', 'inactive', 'all'), true)) {
        $status = 'active';
    }

    $condition = '1=1';
    if ($status == 'active') {
        $condition .= ' AND `is_active` = 1';
    } elseif ($status == 'inactive') {
        $condition .= ' AND `is_active` = 0';
    }
    if ($q != '') {
        $safeQ = addslashes($q);
        $condition .= " AND (`full_name` LIKE '%$safeQ%' OR `doctor_code` LIKE '%$safeQ%' OR `specialty` LIKE '%$safeQ%')";
    }
    if ($specialty != '') {
        $condition .= " AND `specialty` = '" . addslashes($specialty) . "'";
    }

    $objects = (new ClinicDoctors())->getObjects(1, $condition, array('full_name' => 'ASC'), $limit);
    $data = array();
    if ($objects) {
        foreach ($objects as $doctor) {
            $data[] = clinicApiDoctorToArray($doctor);
        }
    }

    return array('success' => true, 'message' => 'OK', 'total' => count($data), 'data' => $data);
}

function clinicApiGetDoctorDetail($doctorId)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

    $doctorId = (int)$doctorId;
    if ($doctorId <= 0) {
        return array('success' => false, 'message' => 'Bác sĩ không hợp lệ.');
    }

    $doctor = (new ClinicDoctors())->getObject($doctorId);
    if (!$doctor) {
        return array('success' => false, 'message' => 'Không tìm thấy bác sĩ.');
    }

    return array('success' => true, 'message' => 'OK', 'data' => clinicApiDoctorToArray($doctor));
}

function clinicApiGetDrugs($q = '', $categoryId = 0, $status = 'active', $limit = 200)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    $q = trim((string)$q);
    $categoryId = (int)$categoryId;
    $status = strtolower(trim((string)$status));
    $limit = clinicApiLimit($limit, 500);

    if (!in_array($status, array('active', 'inactive', 'all'), true)) {
        $status = 'active';
    }

    $condition = '1=1';
    if ($status == 'active') {
        $condition .= ' AND `is_active` = 1';
    } elseif ($status == 'inactive') {
        $condition .= ' AND `is_active` = 0';
    }
    if ($categoryId > 0) {
        $condition .= " AND `category_id` = '$categoryId'";
    }
    if ($q != '') {
        $safeQ = addslashes($q);
        $condition .= " AND (`drug_name` LIKE '%$safeQ%' OR `drug_code` LIKE '%$safeQ%' OR `strength` LIKE '%$safeQ%')";
    }

    $objects = (new ClinicDrugs())->getObjects(1, $condition, array('drug_name' => 'ASC'), $limit);
    $data = array();
    if ($objects) {
        foreach ($objects as $drug) {
            $data[] = clinicApiDrugToArray($drug);
        }
    }

    return array('success' => true, 'message' => 'OK', 'total' => count($data), 'data' => $data);
}

function clinicApiGetDrugDetail($drugId)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');

    $drugId = (int)$drugId;
    if ($drugId <= 0) {
        return array('success' => false, 'message' => 'Thuốc không hợp lệ.');
    }

    $drug = (new ClinicDrugs())->getObject($drugId);
    if (!$drug) {
        return array('success' => false, 'message' => 'Không tìm thấy thuốc.');
    }

    $data = clinicApiDrugToArray($drug);
    $data['stock'] = (int)(new ClinicInventoryItems())->getStockByDrug($drugId);

    return array('success' => true, 'message' => 'OK', 'data' => $data);
}

function clinicApiGetDiseases($q = '', $categoryId = 0, $status = 'active', $limit = 200)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');

    $q = trim((string)$q);
    $categoryId = (int)$categoryId;
    $status = strtolower(trim((string)$status));
    $limit = clinicApiLimit($limit, 500);

    if (!in_array($status, array('active', 'inactive', 'all'), true)) {
        $status = 'active';
    }

    $condition = '1=1';
    if ($status == 'active') {
        $condition .= ' AND `is_active` = 1';
    } elseif ($status == 'inactive') {
        $condition .= ' AND `is_active` = 0';
    }
    if ($categoryId > 0) {
        $condition .= " AND `category_id` = '$categoryId'";
    }
    if ($q != '') {
        $safeQ = addslashes($q);
        $condition .= " AND (`disease_name` LIKE '%$safeQ%' OR `icd_code` LIKE '%$safeQ%' OR `common_symptoms` LIKE '%$safeQ%')";
    }

    $objects = (new ClinicDiseases())->getObjects(1, $condition, array('disease_name' => 'ASC'), $limit);
    $data = array();
    if ($objects) {
        foreach ($objects as $disease) {
            $data[] = clinicApiDiseaseToArray($disease);
        }
    }

    return array('success' => true, 'message' => 'OK', 'total' => count($data), 'data' => $data);
}

function clinicApiGetDiseaseDetail($diseaseId)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');

    $diseaseId = (int)$diseaseId;
    if ($diseaseId <= 0) {
        return array('success' => false, 'message' => 'Bệnh không hợp lệ.');
    }

    $disease = (new ClinicDiseases())->getObject($diseaseId);
    if (!$disease) {
        return array('success' => false, 'message' => 'Không tìm thấy bệnh.');
    }

    return array('success' => true, 'message' => 'OK', 'data' => clinicApiDiseaseToArray($disease));
}

function clinicApiSearchAll($act, $keyword = '', $limit = 20)
{
    $act = strtolower(trim((string)$act));
    $keyword = trim((string)$keyword);
    $limit = clinicApiLimit($limit, 100);
    $allowActs = array('user', 'doctor', 'patient', 'disease', 'drug', 'specialty', 'prescription');

    if (!in_array($act, $allowActs, true)) {
        return array('success' => false, 'message' => 'Act không hợp lệ.', 'results' => array());
    }

    if ($keyword == '') {
        return array('success' => true, 'message' => 'OK', 'results' => array());
    }

    $safeKw = addslashes($keyword);
    $out = array();

    switch ($act) {
        case 'user':
            include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
            $objects = (new ClinicUsers())->getObjects(1, "(`full_name` LIKE '%$safeKw%' OR `email` LIKE '%$safeKw%' OR `phone` LIKE '%$safeKw%') AND `is_active` = 1", array('full_name' => 'ASC'), $limit);
            if ($objects) {
                foreach ($objects as $u) {
                    $out[] = array('id' => (int)$u->getId(), 'role' => $u->getRole(), 'type' => $u->getType(), 'full_name' => $u->getFullName(), 'email' => $u->getEmail(), 'phone' => $u->getPhone(), 'is_active' => (int)$u->getIsActive(), 'created_by' => (int)$u->getCreatedBy(), 'created_at' => $u->getCreatedAt());
                }
            }
            break;
        case 'doctor':
            $result = clinicApiGetDoctors($keyword, '', 'active', $limit);
            $out = $result['data'];
            break;
        case 'patient':
            $result = clinicApiGetPatients($keyword, '', 'active', $limit);
            $out = $result['data'];
            break;
        case 'disease':
            $result = clinicApiGetDiseases($keyword, 0, 'active', $limit);
            $out = $result['data'];
            break;
        case 'drug':
            $result = clinicApiGetDrugs($keyword, 0, 'active', $limit);
            $out = $result['data'];
            break;
        case 'specialty':
            include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
            $objects = (new ClinicSpecialtys())->getObjects(1, "`name` LIKE '%$safeKw%' AND `is_active` = 1", array('name' => 'ASC'), $limit);
            if ($objects) {
                foreach ($objects as $c) {
                    $out[] = array('id' => (int)$c->getId(), 'code' => $c->getCode(), 'name' => $c->getName(), 'icon' => $c->getIcon(), 'description' => $c->getDescription(), 'is_active' => (int)$c->getIsActive(), 'created_at' => $c->getCreatedAt(), 'slug' => $c->getSlug());
                }
            }
            break;
        case 'prescription':
            include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
            $objects = (new ClinicPrescriptions())->getObjects(1, "`id` LIKE '%$safeKw%' AND `is_active` = 1", array('id' => 'ASC'), $limit);
            if ($objects) {
                foreach ($objects as $p) {
                    $out[] = array('id' => (int)$p->getId(), 'medical_record_id' => (int)$p->getMedicalRecordId(), 'doctor_id' => (int)$p->getDoctorId(), 'status' => $p->getStatus(), 'notes' => $p->getNotes(), 'is_active' => (int)$p->getIsActive(), 'created_by' => (int)$p->getCreatedBy(), 'created_at' => $p->getCreatedAt());
                }
            }
            break;
    }

    return array('success' => true, 'message' => 'OK', 'results' => $out);
}

function clinicApiGetExaminationSuggest($diseaseId)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugingredients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_diseaseingredientmaps.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugingredientmaps.class.php');

    $diseaseId = (int)$diseaseId;
    if ($diseaseId <= 0) {
        return array('success' => false, 'field' => 'disease_id', 'message' => 'Mã bệnh không hợp lệ.', 'data' => array());
    }

    $diseaseObj = (new ClinicDiseases())->getObject($diseaseId);
    if (!$diseaseObj) {
        return array('success' => false, 'field' => 'disease_id', 'message' => 'Không tìm thấy bệnh.', 'data' => array());
    }

    $groups = array();
    $maps = (new ClinicDiseaseIngredientMaps())->getObjects(1, "`disease_id` = '$diseaseId'", array(), 500);
    $drugsDao = new ClinicDrugs();
    $catsDao = new ClinicDrugCategorys();
    $ingredientsDao = new ClinicDrugIngredients();
    $drugIngredientMapsDao = new ClinicDrugIngredientMaps();

    if ($maps) {
        foreach ($maps as $m) {
            $ingredientId = (int)$m->getIngredientId();
            if ($ingredientId <= 0) {
                continue;
            }

            $ingObj = $ingredientsDao->getObject($ingredientId);
            if (!$ingObj) {
                continue;
            }

            $catId = (int)$ingObj->getCategoryId();
            $catObj = $catsDao->getObject($catId);
            $catName = $catObj ? $catObj->getCategoryName() : 'Khac';

            if (!isset($groups[$catId])) {
                $groups[$catId] = array('cat_name' => $catName, 'drugs' => array());
            }

            $drugMaps = $drugIngredientMapsDao->getObjects(1, "`ingredient_id` = '$ingredientId'", array(), 500);
            if ($drugMaps) {
                foreach ($drugMaps as $dm) {
                    $drugObj = $drugsDao->getObject((int)$dm->getDrugId());
                    if ($drugObj && (int)$drugObj->getIsActive() === 1) {
                        $groups[$catId]['drugs'][] = array(
                            'id' => (int)$drugObj->getId(),
                            'name' => $drugObj->getDrugName(),
                            'unit' => $drugObj->getUnit(),
                            'price' => (float)$drugObj->getPrice()
                        );
                    }
                }
            }
        }
    }

    return array('success' => true, 'message' => 'OK', 'data' => array_values($groups));
}

function clinicApiGetInventory($q = '', $status = 'active', $limit = 200)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    $q = trim((string)$q);
    $status = strtolower(trim((string)$status));
    $limit = clinicApiLimit($limit, 500);

    $condition = '1=1';
    if ($status == 'active') {
        $condition .= ' AND `is_active` = 1';
    } elseif ($status == 'inactive') {
        $condition .= ' AND `is_active` = 0';
    }

    $objects = (new ClinicInventoryItems())->getObjects(1, $condition, array('expiry_date' => 'ASC'), $limit);
    $drugsDao = new ClinicDrugs();
    $data = array();
    $safeQ = addslashes($q);

    if ($objects) {
        foreach ($objects as $item) {
            $drug = $drugsDao->getObject((int)$item->getDrugId());
            $drugName = $drug ? (string)$drug->getDrugName() : '';
            if ($q != '' && stripos($drugName, $q) === false && stripos((string)$item->getBatchNumber(), $q) === false && strpos((string)$safeQ, "\0") === false) {
                continue;
            }

            $data[] = array(
                'id' => (int)$item->getId(),
                'drug_id' => (int)$item->getDrugId(),
                'drug_name' => $drugName,
                'batch_number' => (string)$item->getBatchNumber(),
                'expiry_date' => (string)$item->getExpiryDate(),
                'quantity' => (int)$item->getQuantity(),
                'import_date' => (string)$item->getImportDate(),
                'is_active' => (int)$item->getIsActive(),
                'created_by' => (int)$item->getCreatedBy(),
                'created_at' => (string)$item->getCreatedAt()
            );
        }
    }

    return array('success' => true, 'message' => 'OK', 'total' => count($data), 'data' => $data);
}

function clinicApiGetExpiringInventory($days = 30, $limit = 200)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    $days = (int)$days;
    if ($days <= 0) {
        $days = 30;
    }
    $limit = clinicApiLimit($limit, 500);

    $objects = (new ClinicInventoryItems())->getExpiringSoon($days);
    $drugsDao = new ClinicDrugs();
    $data = array();

    if ($objects) {
        foreach ($objects as $item) {
            if (count($data) >= $limit) {
                break;
            }
            $drug = $drugsDao->getObject((int)$item->getDrugId());
            $data[] = array(
                'id' => (int)$item->getId(),
                'drug_id' => (int)$item->getDrugId(),
                'drug_name' => $drug ? (string)$drug->getDrugName() : '',
                'batch_number' => (string)$item->getBatchNumber(),
                'expiry_date' => (string)$item->getExpiryDate(),
                'quantity' => (int)$item->getQuantity(),
                'import_date' => (string)$item->getImportDate()
            );
        }
    }

    return array('success' => true, 'message' => 'OK', 'total' => count($data), 'data' => $data);
}

function clinicApiCreateAdvance($input, $createdBy = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_advances.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    $createdBy = (int)$createdBy;
    $patientId = (int)($input['patient_id'] ?? 0);
    $name = trim((string)($input['patient_name'] ?? ''));
    $code = trim((string)($input['patient_code'] ?? ''));
    $amount = max(0, (float)preg_replace('/[^\d]/', '', (string)($input['amount'] ?? 0)));
    $method = strtolower(trim((string)($input['payment_method'] ?? 'cash')));
    $note = trim((string)($input['note'] ?? ''));

    if (!in_array($method, array('cash', 'transfer', 'qr'), true)) {
        $method = 'cash';
    }

    if ($patientId > 0) {
        $patient = (new ClinicPatients())->getObject($patientId);
        if ($patient) {
            $name = $patient->getFullName();
            $code = 'BN-' . str_pad((string)$patient->getId(), 4, '0', STR_PAD_LEFT);
        }
    }

    if ($name == '' || $amount <= 0) {
        return array('success' => false, 'field' => $name == '' ? 'patient_name' : 'amount', 'message' => 'Vui lòng nhập bệnh nhân và số tiền hợp lệ.');
    }

    $finalCode = $code != '' ? $code : ('TU-' . date('ymdHis'));
    $newId = (new ClinicAdvances())->addData(new ClinicAdvanceInfo($patientId, $name, $finalCode, $amount, $method, $note, $createdBy, 1, $createdBy, date('Y-m-d H:i:s')));

    if (!$newId) {
        return array('success' => false, 'message' => 'Không thể lưu tạm ứng.');
    }

    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog($createdBy, 'create', 'advance', (int)$newId, array('patient_name' => $name, 'amount' => $amount));
    }

    return array('success' => true, 'message' => 'Đã ghi nhận tạm ứng.', 'advance_id' => (int)$newId);
}

function clinicApiRefundAdvance($advanceId, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_advances.class.php');

    $advanceId = (int)$advanceId;
    if ($advanceId <= 0) {
        return array('success' => false, 'field' => 'advance_id', 'message' => 'Không tìm thấy tạm ứng để hoàn.');
    }

    (new ClinicAdvances())->update(array('is_active' => 0), "`id` = '$advanceId'");
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog((int)$userId, 'delete', 'advance', $advanceId, array('action' => 'refund'));
    }

    return array('success' => true, 'message' => 'Đã hoàn tạm ứng thành công.', 'advance_id' => $advanceId);
}

function clinicApiUpdateQueueStatus($queueId, $newStatus, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

    $queueId = (int)$queueId;
    $newStatus = trim((string)$newStatus);
    if ($queueId <= 0 || !in_array($newStatus, array('waiting', 'in_progress', 'done'), true)) {
        return array('success' => false, 'field' => 'queue_id', 'message' => 'Trạng thái hàng chờ không hợp lệ.');
    }

    $queueDao = new ClinicQueueEntrys();
    $queueDao->update(array('status' => $newStatus), "`id` = '$queueId'");
    $qe = $queueDao->getObject($queueId);

    if ($qe && $qe->getAppointmentId()) {
        $aptId = (int)$qe->getAppointmentId();
        $appointmentsDao = new ClinicAppointments();
        if ($newStatus === 'in_progress') {
            $appointmentsDao->setStatus($aptId, 'in_exam');
        } elseif ($newStatus === 'done') {
            $appointmentsDao->setStatus($aptId, 'pending_payment');
        }
    }

    return array('success' => true, 'message' => 'Cập nhật trạng thái hàng chờ thành công.', 'data' => array('queue_id' => $queueId, 'new_status' => $newStatus));
}

function clinicApiStockIn($input, $createdBy = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_inventoryiteminfo.class.php');

    $createdBy = (int)$createdBy;
    $importDate = trim((string)($input['import_date'] ?? ''));
    if ($importDate == '') {
        $importDate = date('Y-m-d');
    }

    $drugIds = isset($input['drug_id']) && is_array($input['drug_id']) ? $input['drug_id'] : array($input['drug_id'] ?? 0);
    $lotNumbers = isset($input['lot_number']) && is_array($input['lot_number']) ? $input['lot_number'] : array($input['lot_number'] ?? '');
    $expiryDates = isset($input['expiry_date']) && is_array($input['expiry_date']) ? $input['expiry_date'] : array($input['expiry_date'] ?? '');
    $quantities = isset($input['qty']) && is_array($input['qty']) ? $input['qty'] : array($input['qty'] ?? 0);

    $rows = array();
    foreach ($drugIds as $idx => $drugIdRaw) {
        $drugId = (int)$drugIdRaw;
        $qty = (int)($quantities[$idx] ?? 0);
        if ($drugId <= 0 || $qty <= 0) {
            continue;
        }
        $lot = trim((string)($lotNumbers[$idx] ?? ''));
        $expiry = trim((string)($expiryDates[$idx] ?? ''));
        if ($lot == '') {
            $lot = 'LOT-' . date('ymd') . '-' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
        }
        if ($expiry == '') {
            $expiry = date('Y-m-d', strtotime('+18 months'));
        }
        if (strtotime($expiry) <= strtotime($importDate)) {
            return array('success' => false, 'field' => 'expiry_date', 'message' => 'Hạn dùng phải lớn hơn ngày nhập kho.');
        }
        $rows[] = array('drug_id' => $drugId, 'lot_number' => $lot, 'expiry_date' => $expiry, 'qty' => $qty);
    }

    if (!$rows) {
        return array('success' => false, 'field' => 'rows', 'message' => 'Vui lòng thêm ít nhất 1 dòng thuốc hợp lệ.');
    }

    $dao = new ClinicInventoryItems();
    $saved = 0;
    $now = date('Y-m-d H:i:s');
    foreach ($rows as $row) {
        $ok = $dao->addData(new ClinicInventoryItemInfo($row['drug_id'], $row['lot_number'], $row['expiry_date'], $row['qty'], $importDate, 1, $createdBy, $now));
        if ($ok) {
            $saved++;
        }
    }

    if ($saved <= 0) {
        return array('success' => false, 'message' => 'Không thể lưu phiếu nhập kho.');
    }

    return array('success' => true, 'message' => 'Đã nhập kho thành công ' . $saved . ' dòng thuốc.', 'saved_count' => $saved);
}

function clinicApiMarkAppointmentPaid($appointmentId, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

    $appointmentId = (int)$appointmentId;

    if ($appointmentId <= 0) {
        return array(
            'success' => false,
            'field' => 'appointment_id',
            'message' => 'Lịch hẹn không hợp lệ.'
        );
    }

    $dao = new ClinicAppointments();
    $apt = $dao->getObject($appointmentId);

    if (!$apt) {
        return array(
            'success' => false,
            'field' => 'appointment_id',
            'message' => 'Không tìm thấy lịch hẹn.'
        );
    }

    if (method_exists($dao, 'markPaid')) {
        $dao->markPaid($appointmentId);
    }

    if (method_exists($dao, 'setStatus')) {
        $dao->setStatus($appointmentId, CLINIC_APT_STATUS_CONFIRMED);
    }

    $confirmResult = clinicApiSendAppointmentConfirmation($appointmentId, array(
        'status_text' => 'Đã thanh toán',
        'subject' => 'Xác nhận lịch khám MedicalCare'
    ));

    $patientNotify = array('sent' => 0);
    $doctorNotify = array('sent' => 0);
    $receptionistNotify = array('sent' => 0);

    $patientUser = clinicApiGetPatientUserFromAppointment($apt);

    if ($patientUser) {
        $patientNotify = clinicApiNotifyUser(
            (int)$patientUser->getId(),
            'Thanh toán lịch khám thành công',
            array(
                'type' => 'appointment_paid',
                'appointment_id' => (string)$appointmentId,
                'booking_code' => (string)$apt->getBookingCode(),
                'role_target' => 'patient'
            )
        );
    }

    $doctorUser = clinicApiGetDoctorUserFromAppointment($apt);

    if ($doctorUser) {
        $doctorNotify = clinicApiNotifyUser(
            (int)$doctorUser->getId(),
            'Có lịch khám đã thanh toán',
            array(
                'type' => 'appointment_paid',
                'appointment_id' => (string)$appointmentId,
                'booking_code' => (string)$apt->getBookingCode(),
                'role_target' => 'doctor'
            )
        );
    }

    $receptionistNotify = clinicApiNotifyRole(
        'receptionist',
        'Có lịch khám mới đã thanh toán',
        array(
            'type' => 'appointment_paid',
            'appointment_id' => (string)$appointmentId,
            'booking_code' => (string)$apt->getBookingCode(),
            'role_target' => 'receptionist'
        )
    );

    return array(
        'success' => true,
        'message' => 'Đã ghi nhận thanh toán lịch hẹn.',
        'appointment_id' => $appointmentId,
        'confirmation_sent' => !empty($confirmResult['success']) ? 1 : 0,
        'mail_sent' => isset($confirmResult['mail_sent']) ? (int)$confirmResult['mail_sent'] : 0,
        'patient_notification' => $patientNotify,
        'doctor_notification' => $doctorNotify,
        'receptionist_notification' => $receptionistNotify
    );
}
 
function clinicApiCreateInvoiceFromAppointment($input, $createdBy = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_invoiceinfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_invoiceitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');

    $aptId = (int)($input['apt_id'] ?? 0);
    $examFee = max(0, (float)str_replace(',', '', (string)($input['exam_fee'] ?? 150000)));
    $drugFee = max(0, (float)str_replace(',', '', (string)($input['drug_fee'] ?? 0)));
    $bhytDisc = max(0, (float)str_replace(',', '', (string)($input['bhyt_disc'] ?? 0)));

    if ($aptId <= 0) {
        return array('success' => false, 'field' => 'apt_id', 'message' => 'Không xác định được lịch hẹn.');
    }

    $appointmentsDao = new ClinicAppointments();
    $apt = $appointmentsDao->getObject($aptId);
    if (!$apt) {
        return array('success' => false, 'field' => 'apt_id', 'message' => 'Không tìm thấy lịch hẹn.');
    }

    $invoicesDao = new ClinicInvoices();
    if (method_exists($invoicesDao, 'getByAppointment') && $invoicesDao->getByAppointment($aptId)) {
        return array('success' => false, 'field' => 'apt_id', 'message' => 'Hóa đơn đã tồn tại.');
    }

    $record = (new ClinicMedicalRecords())->getObject($aptId, 'appointment_id');
    $recordId = $record ? (int)$record->getId() : 0;
    $total = max(0, $examFee + $drugFee - $bhytDisc);

    $newId = (int)$invoicesDao->addData(new ClinicInvoiceInfo($recordId, $aptId, (int)$apt->getPatientId(), $examFee, $drugFee, $bhytDisc, 0, $total, 'unpaid', 1, (int)$createdBy, date('Y-m-d H:i:s')));
    if ($newId <= 0) {
        return array('success' => false, 'message' => 'Không thể tạo hóa đơn.');
    }

    if ($examFee > 0) {
        (new ClinicInvoiceItems())->addBulk($newId, array(array('item_type' => 'service', 'item_name' => 'Phí khám bệnh', 'ref_id' => 0, 'quantity' => 1, 'unit_price' => $examFee)));
    }

    return array('success' => true, 'message' => 'Đã tạo hóa đơn thành công.', 'invoice_id' => $newId);
}

function clinicApiPayInvoice($input, $cashierId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_payments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_paymentinfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_advances.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_advanceinfo.class.php');

    $billId = (int)($input['bill_id'] ?? 0);
    $method = strtolower(trim((string)($input['payment_method'] ?? 'cash')));

    if (!in_array($method, array('cash', 'transfer', 'qr'), true)) {
        $method = 'cash';
    }

    $dao = new ClinicInvoices();
    $inv = $billId > 0 ? $dao->getObject($billId) : null;

    if (!$inv) {
        return array(
            'success' => false,
            'field' => 'bill_id',
            'message' => 'Hóa đơn không hợp lệ.'
        );
    }

    $subtotal = (float)$inv->getExamFee() + (float)$inv->getDrugFee();
    $bhytRate = max(0, min(100, (int)($input['bhyt_rate'] ?? 0)));
    $bhytDisc = $bhytRate > 0
        ? round($subtotal * $bhytRate / 100, 0)
        : (float)$inv->getBhytDiscount();

    $voucher = max(
        0,
        (float)str_replace(
            array('.', ','),
            array('', '.'),
            (string)($input['voucher_discount'] ?? 0)
        )
    );

    /*
     * Xử lý tạm ứng (advance) nếu mobile/API gửi lên.
     */
    $advanceApplied = 0.0;
    $advanceIds = array();

    if (isset($input['advance_ids'])) {
        if (is_array($input['advance_ids'])) {
            foreach ($input['advance_ids'] as $aid) {
                $aid = (int)$aid;
                if ($aid > 0) {
                    $advanceIds[] = $aid;
                }
            }
        } else {
            $raw = trim((string)$input['advance_ids']);
            if ($raw !== '') {
                $parts = preg_split('/[,\s]+/', $raw);
                foreach ($parts as $aid) {
                    $aid = (int)$aid;
                    if ($aid > 0) {
                        $advanceIds[] = $aid;
                    }
                }
            }
        }
    }

    $advanceIds = array_values(array_unique(array_map('intval', $advanceIds)));
    $patientId = (int)$inv->getPatientId();
    $now = date('Y-m-d H:i:s');

    if (!empty($advanceIds) && $patientId > 0) {
        $advancesDao = new ClinicAdvances();
        $remainingDue = max(0, $subtotal - $bhytDisc - $voucher);

        foreach ($advanceIds as $aid) {
            if ($remainingDue <= 0) {
                break;
            }

            $adv = $advancesDao->getObject($aid);
            if (!$adv) {
                continue;
            }

            $advPatientId = (int)$adv->getPatientId();
            $advInvoiceId = (int)$adv->getInvoiceId();
            $advUsedAt    = trim((string)$adv->getUsedAt());

            if ($advPatientId !== $patientId) {
                continue;
            }
            if ((int)$adv->getIsActive() !== 1) {
                continue;
            }
            if ($advInvoiceId !== 0 && $advInvoiceId !== $billId) {
                continue;
            }
            if ($advUsedAt !== '' && $advUsedAt !== '0000-00-00 00:00:00') {
                continue;
            }

            $advAmount = (float)$adv->getAmount();
            if ($advAmount <= 0) {
                continue;
            }

            $apply = ($advAmount <= $remainingDue) ? $advAmount : $remainingDue;
            $leftover = $advAmount - $apply;
            if ($apply <= 0) {
                continue;
            }

            $advanceApplied += $apply;
            $remainingDue   -= $apply;

            if ($leftover > 0) {
                $oldNote = trim((string)$adv->getNote());
                $append  = 'partial apply; applied ' . $apply . ', remain ' . $leftover;
                $newNote = $oldNote !== '' ? ($oldNote . ' | ' . $append) : $append;

                $advancesDao->update(array(
                    'amount'     => $apply,
                    'invoice_id' => $billId,
                    'used_at'    => $now,
                    'note'       => $newNote,
                ), "`id` = '$aid'");

                $newAdv = new ClinicAdvanceInfo(
                    $advPatientId,
                    (string)$adv->getPatientName(),
                    (string)$adv->getPatientCode(),
                    $leftover,
                    (string)$adv->getPaymentMethod(),
                    'du tam ung tu ma #' . $aid,
                    (int)$adv->getCashierId() > 0 ? (int)$adv->getCashierId() : (int)$cashierId,
                    1,
                    (int)$cashierId,
                    $now
                );
                $advancesDao->addData($newAdv);
            } else {
                $advancesDao->update(array(
                    'invoice_id' => $billId,
                    'used_at'    => $now,
                ), "`id` = '$aid'");
            }
        }
    }

    $total = max(0, $subtotal - $bhytDisc - $voucher - $advanceApplied);

    $dao->update(
        array(
            'bhyt_discount' => $bhytDisc,
            'voucher_discount' => $voucher,
            'total_amount' => $total,
            'status' => 'paid'
        ),
        "`id` = '$billId'"
    );

    $paymentId = (int)(new ClinicPayments())->addData(
        new ClinicPaymentInfo(
            $billId,
            $total,
            $method,
            (int)$cashierId,
            date('Y-m-d H:i:s'),
            json_encode(array(
                'bhyt_rate'       => $bhytRate,
                'advance_applied' => $advanceApplied,
                'advance_ids'     => $advanceIds,
            ), JSON_UNESCAPED_UNICODE),
            1,
            (int)$cashierId,
            date('Y-m-d H:i:s')
        )
    );

    if ($paymentId <= 0) {
        return array(
            'success' => false,
            'message' => 'Không thể lưu thanh toán.'
        );
    }

    $appointmentId = 0;

    if (method_exists($inv, 'getAppointmentId')) {
        $appointmentId = (int)$inv->getAppointmentId();
    } elseif (method_exists($inv, 'getAptId')) {
        $appointmentId = (int)$inv->getAptId();
    }

    if ($appointmentId > 0) {
        $appointmentsDao = new ClinicAppointments();

        if (method_exists($appointmentsDao, 'setStatus')) {
            $appointmentsDao->setStatus(
                $appointmentId,
                CLINIC_APT_STATUS_PENDING_DISPENSE
            );
        }
    }

    $pharmacyNotify = clinicApiNotifyRole(
        'pharmacist',
        'Có đơn thuốc chờ phát',
        array(
            'type' => 'pending_dispense',
            'invoice_id' => (string)$billId,
            'payment_id' => (string)$paymentId,
            'appointment_id' => (string)$appointmentId,
            'role_target' => 'pharmacist'
        )
    );

    return array(
        'success' => true,
        'message' => 'Đã ghi nhận thanh toán thành công.',
        'payment_id' => $paymentId,
        'invoice_id' => $billId,
        'appointment_id' => $appointmentId,
        'pharmacy_notification' => $pharmacyNotify
    );
}

function clinicApiCheckin($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH . 'modules/mobile/functions/send_notification.php');

    $appointmentId = (int)($input['appointment_id'] ?? 0);
    $patientId = (int)($input['patient_id'] ?? 0);
    $doctorId = (int)($input['doctor_id'] ?? 0);
    $clinicId = 1;

    $doctorNotify = array('sent' => 0);

    $appointmentsDao = new ClinicAppointments();

    $apt = $appointmentId > 0 ? $appointmentsDao->getObject($appointmentId) : null;

    if ($apt) {
        $patientId = (int)$apt->getPatientId();
        $doctorId = (int)$apt->getDoctorId();
        $clinicId = max(1, (int)$apt->getClinicId());

        $appointmentsDao->setStatus($appointmentId, CLINIC_APT_STATUS_WAITING_EXAM);

        $doctorUser = clinicApiGetDoctorUserFromAppointment($apt);

        if ($doctorUser) {
            $doctorNotify = clinicApiNotifyUser(
                (int)$doctorUser->getId(),
                'Bệnh nhân đã check-in',
                array(
                    'type' => 'patient_checkin',
                    'appointment_id' => (string)$appointmentId,
                    'patient_id' => (string)$patientId,
                    'role_target' => 'doctor'
                )
            );
        } else {
            $doctorNotify = array(
                'sent' => 0,
                'message' => 'Không tìm thấy doctor user',
                'doctor_id' => $doctorId
            );
        }
    }

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'field' => 'patient_id',
            'message' => 'Vui lòng chọn bệnh nhân hợp lệ.'
        );
    }

    $queueDao = new ClinicQueueEntrys();

    $existing = $appointmentId > 0
        ? $queueDao->getObject($appointmentId, 'appointment_id')
        : null;

    if ($existing) {
        $queueDao->update(
            array(
                'status' => CLINIC_QUEUE_STATUS_WAITING,
                'is_active' => 1
            ),
            "`id` = '" . (int)$existing->getId() . "'"
        );

        $queueNumber = method_exists($existing, 'getQueueNumber')
            ? (int)$existing->getQueueNumber()
            : 0;
    } else {
        $queueNumber = $queueDao->getNextNumber($clinicId);

        $queueDao->addData(
            new ClinicQueueEntryInfo(
                $appointmentId,
                $patientId,
                $clinicId,
                $queueNumber,
                0,
                CLINIC_QUEUE_STATUS_WAITING,
                1,
                (int)$userId,
                date('Y-m-d H:i:s')
            )
        );
    }

    return array(
        'success' => true,
        'message' => 'Check-in thành công.',
        'data' => array(
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'queue_number' => $queueNumber
        ),
        'doctor_notification' => $doctorNotify
    );
}

function clinicApiDispensePrescription($prescriptionId, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_dispensinglogs.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_dispensingloginfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

    $prescriptionId = (int)$prescriptionId;

    if ($prescriptionId <= 0) {
        return array(
            'success' => false,
            'field' => 'prescription_id',
            'message' => 'Đơn thuốc không hợp lệ.'
        );
    }

    $prescriptionsDao = new ClinicPrescriptions();
    $rx = $prescriptionsDao->getObject($prescriptionId);

    if (!$rx || (int)$rx->getIsActive() !== 1) {
        return array(
            'success' => false,
            'field' => 'prescription_id',
            'message' => 'Đơn thuốc không hợp lệ.'
        );
    }

    $items = (new ClinicPrescriptionItems())->getObjects(
        1,
        "`prescription_id` = '$prescriptionId' AND `is_active` = 1",
        array('id' => 'ASC'),
        200
    );

    if (!$items) {
        return array(
            'success' => false,
            'message' => 'Đơn thuốc không có thuốc để cấp phát.'
        );
    }

    $prescriptionsDao->update(
        array(
            'status' => defined('CLINIC_RX_STATUS_DONE') ? CLINIC_RX_STATUS_DONE : 'done'
        ),
        "`id` = '$prescriptionId'"
    );

    $appointmentId = 0;
    $patientNotify = array('sent' => 0);

    $recordId = method_exists($rx, 'getMedicalRecordId')
        ? (int)$rx->getMedicalRecordId()
        : 0;

    if ($recordId > 0) {
        $recordsDao = new ClinicMedicalRecords();
        $record = $recordsDao->getObject($recordId);

        if ($record && method_exists($record, 'getAppointmentId')) {
            $appointmentId = (int)$record->getAppointmentId();
        }
    }

    if ($appointmentId > 0) {
        $appointmentsDao = new ClinicAppointments();

        if (method_exists($appointmentsDao, 'setStatus')) {
            $appointmentsDao->setStatus(
                $appointmentId,
                defined('CLINIC_APT_STATUS_COMPLETED')
                    ? CLINIC_APT_STATUS_COMPLETED
                    : 'completed'
            );
        }

        $apt = $appointmentsDao->getObject($appointmentId);

        if ($apt) {
            $patientUser = clinicApiGetPatientUserFromAppointment($apt);

            if ($patientUser) {
                $patientNotify = clinicApiNotifyUser(
                    (int)$patientUser->getId(),
                    'Đơn thuốc đã được phát',
                    array(
                        'type' => 'dispense_completed',
                        'prescription_id' => (string)$prescriptionId,
                        'appointment_id' => (string)$appointmentId,
                        'role_target' => 'patient'
                    )
                );
            }
        }
    }

    return array(
        'success' => true,
        'message' => 'Đã cấp phát thuốc thành công.',
        'prescription_id' => $prescriptionId,
        'appointment_id' => $appointmentId,
        'patient_notification' => $patientNotify
    );
}

function clinicApiSpecialBookingApproval($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

    $aptId = (int)($input['apt_id'] ?? 0);
    $action = strtolower(trim((string)($input['action'] ?? '')));
    if ($aptId <= 0 || !in_array($action, array('approve', 'approve_special', 'reject', 'reject_special'), true)) {
        return array('success' => false, 'field' => 'apt_id', 'message' => 'Yêu cầu không hợp lệ.');
    }

    $dao = new ClinicAppointments();
    $apt = $dao->getObject($aptId);
    if (!$apt) {
        return array('success' => false, 'field' => 'apt_id', 'message' => 'Không tìm thấy lịch hẹn.');
    }

    if ($action === 'approve' || $action === 'approve_special') {
        $dao->setStatus($aptId, CLINIC_APT_STATUS_PENDING_CONFIRMATION);
        return array('success' => true, 'message' => 'Đã duyệt lịch đặc biệt.', 'appointment_id' => $aptId);
    }

    $reason = trim((string)($input['reject_reason'] ?? ''));
    if ($reason == '') {
        $reason = 'Không thể bố trí khám trong khung giờ này.';
    }
    $dao->setStatus($aptId, CLINIC_APT_STATUS_CANCELLED, $reason);
    return array('success' => true, 'message' => 'Đã từ chối lịch đặc biệt.', 'appointment_id' => $aptId);
}

function clinicApiCreateWalkin($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');

    $patientId = (int)($input['patient_id'] ?? 0);
    $doctorId = (int)($input['doctor_id'] ?? 0);
    if ($doctorId <= 0) {
        return array('success' => false, 'field' => 'doctor_id', 'message' => 'Vui lòng chọn bác sĩ.');
    }

    $patientsDao = new ClinicPatients();
    if ($patientId <= 0) {
        $fullName = trim((string)($input['full_name'] ?? ''));
        if ($fullName == '') {
            return array('success' => false, 'field' => 'full_name', 'message' => 'Vui lòng nhập tên bệnh nhân.');
        }
        $patientId = (int)$patientsDao->addData(new ClinicPatientInfo(0, trim((string)($input['cccd'] ?? '')), $fullName, trim((string)($input['birth_date'] ?? '')), trim((string)($input['gender'] ?? 'other')), trim((string)($input['bhyt_code'] ?? '')), trim((string)($input['phone'] ?? '')), '', '', '', '', 1, (int)$userId, date('Y-m-d H:i:s')));
    }

    if ($patientId <= 0) {
        return array('success' => false, 'message' => 'Không thể tạo hồ sơ bệnh nhân.');
    }

    $doc = (new ClinicDoctors())->getObject($doctorId);
    $clinicId = $doc && (int)$doc->getClinicId() > 0 ? (int)$doc->getClinicId() : 1;
    $now = date('Y-m-d H:i:s');
    $code = 'WI-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
    $aptId = (int)(new ClinicAppointments())->addData(new ClinicAppointmentInfo($code, $patientId, $doctorId, 0, $clinicId, $now, $now, trim((string)($input['symptoms'] ?? '')), CLINIC_APT_TYPE_OFFLINE, CLINIC_APT_STATUS_WAITING_EXAM, 0, null, '', 1, (int)$userId, $now));
    if ($aptId <= 0) {
        return array('success' => false, 'message' => 'Không thể tạo lịch khám.');
    }

    $queueDao = new ClinicQueueEntrys();
    $queueNo = $queueDao->getNextNumber($clinicId);
    $queueDao->addData(new ClinicQueueEntryInfo($aptId, $patientId, $clinicId, $queueNo, 0, CLINIC_QUEUE_STATUS_WAITING, 1, (int)$userId, $now));

    return array('success' => true, 'message' => 'Đã đăng ký walk-in thành công.', 'appointment_id' => $aptId, 'patient_id' => $patientId, 'booking_code' => $code, 'queue_number' => $queueNo);
}

function clinicApiSaveDegreePrices($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');

    $dao = new ClinicDoctorDegrees();
    $pct = max(0, min(500, (int)preg_replace('/\D/', '', (string)($input['surcharge_percent'] ?? 0))));
    $pctSaved = function_exists('clinicConsultFeeSurchargePercentSave') ? (bool)clinicConsultFeeSurchargePercentSave($pct) : true;

    $ids = isset($input['id']) && is_array($input['id']) ? $input['id'] : array($input['id'] ?? 0);
    $regs = isset($input['price_regular']) && is_array($input['price_regular']) ? $input['price_regular'] : array($input['price_regular'] ?? 0);
    $saved = 0;

    foreach ($ids as $idx => $rid) {
        $id = (int)$rid;
        if ($id <= 0) {
            continue;
        }
        $obj = $dao->getObject($id);
        if (!$obj) {
            continue;
        }
        $regular = isset($regs[$idx]) ? (int)preg_replace('/\D/', '', (string)$regs[$idx]) : 0;
        $holiday = ($regular > 0 && $pct > 0 && function_exists('clinicConsultFeeWithSurchargeVnd')) ? clinicConsultFeeWithSurchargeVnd($regular, $pct) : $regular;
        $obj->setPriceRegularVnd($regular);
        $obj->setPriceHolidayVnd($holiday);
        $obj->setPriceMinVnd($regular);
        $obj->setPriceMaxVnd($holiday);
        $obj->setUpdatedAt(date('Y-m-d H:i:s'));
        if ($dao->updateData($obj, $id)) {
            $saved++;
        }
    }

    return array(
        'success' => $pctSaved,
        'message' => $pctSaved ? ('Đã lưu giá học vị, cập nhật ' . $saved . ' dòng.') : 'Không lưu được % tăng giá.',
        'saved_count' => $saved,
        'surcharge_percent' => $pct
    );
}

function clinicApiSaveDoctorSlotBlocks($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_timeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php');

    $blocksDao = new ClinicDoctorSlotBlocks();
    $action = trim((string)($input['action'] ?? ''));
    if ($action === 'delete') {
        $deleteId = (int)($input['delete_id'] ?? 0);
        if ($deleteId <= 0) {
            return array('success' => false, 'field' => 'delete_id', 'message' => 'ID không hợp lệ.');
        }
        $blocksDao->delete("`id` = '$deleteId'");
        return array('success' => true, 'message' => 'Đã gỡ chặn ca.', 'delete_id' => $deleteId);
    }

    $doctorId = (int)($input['doctor_id'] ?? 0);
    $date = trim((string)($input['block_date'] ?? ''));
    $comment = trim((string)($input['comment'] ?? ''));
    $picked = isset($input['timeslot_ids']) && is_array($input['timeslot_ids']) ? $input['timeslot_ids'] : array($input['timeslot_ids'] ?? 0);

    if ($doctorId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return array('success' => false, 'field' => $doctorId <= 0 ? 'doctor_id' : 'block_date', 'message' => 'Chọn bác sĩ và ngày chặn hợp lệ.');
    }
    if (!$picked) {
        return array('success' => false, 'field' => 'timeslot_ids', 'message' => 'Chọn ít nhất một khung giờ cần chặn.');
    }

    $timeslotsDao = new ClinicTimeslots();
    $mapSlotDao = new ClinicDoctorWeekdayTimeslots();
    $weekday = function_exists('clinicBookingPhpWeekdayFromDate') ? (int)clinicBookingPhpWeekdayFromDate($date) : (int)date('N', strtotime($date . ' 12:00:00'));
    $allowedRows = $mapSlotDao->listActiveJoinedForDoctorWeekday($doctorId, $weekday);
    $allowed = array();
    if ($allowedRows) {
        foreach ($allowedRows as $row) {
            $allowed[(int)($row['timeslot_id'] ?? 0)] = 1;
        }
    }

    $saved = 0;
    foreach ($picked as $rawTid) {
        $tid = (int)$rawTid;
        if ($tid <= 0 || empty($allowed[$tid])) {
            continue;
        }
        $slot = $timeslotsDao->getRowById($tid);
        if (!$slot || (int)($slot['is_active'] ?? 0) !== 1) {
            continue;
        }
        $blocksDao->delete("`doctor_id` = '$doctorId' AND `block_date` = '" . addslashes($date) . "' AND `timeslot_id` = '$tid'");
        $blocksDao->add(array('doctor_id' => $doctorId, 'block_date' => $date, 'timeslot_id' => $tid, 'comment' => $comment !== '' ? $comment : null, 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s')), 'id', 'NULL');
        $saved++;
    }

    if ($saved <= 0) {
        return array('success' => false, 'field' => 'timeslot_ids', 'message' => 'Không có ca hợp lệ được ghi.');
    }

    return array('success' => true, 'message' => 'Đã chặn ' . $saved . ' ca.', 'saved_count' => $saved);
}

function clinicApiSaveDoctorWeekdays($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php');

    $doctorId = (int)($input['doctor_id'] ?? 0);
    if ($doctorId <= 0 && $userId > 0) {
        $doctor = (new ClinicDoctors())->getByUserId((int)$userId);
        $doctorId = $doctor ? (int)$doctor->getId() : 0;
    }
    if ($doctorId <= 0) {
        return array('success' => false, 'field' => 'doctor_id', 'message' => 'Không tìm thấy bác sĩ.');
    }

    $selected = isset($input['weekdays']) && is_array($input['weekdays']) ? $input['weekdays'] : array();
    $slotPost = isset($input['slot_wd']) && is_array($input['slot_wd']) ? $input['slot_wd'] : array();
    $weekDao = new ClinicDoctorWeekdays();
    $mapDao = new ClinicDoctorWeekdayTimeslots();
    $weekDao->deleteForDoctor($doctorId);
    $mapDao->deleteForDoctor($doctorId);
    $now = date('Y-m-d H:i:s');
    $saved = 0;

    foreach (array(1, 2, 3, 4, 5, 6, 7) as $dow) {
        if (!in_array((string)$dow, array_map('strval', $selected), true)) {
            continue;
        }
        $weekDao->add(array('doctor_id' => $doctorId, 'weekday' => $dow, 'is_active' => 1, 'created_at' => $now), 'id', 'NULL');
        $picked = array();
        if (isset($slotPost[$dow]) && is_array($slotPost[$dow])) {
            $picked = $slotPost[$dow];
        } elseif (isset($slotPost[(string)$dow]) && is_array($slotPost[(string)$dow])) {
            $picked = $slotPost[(string)$dow];
        }
        $ids = array();
        foreach ($picked as $tid) {
            $ids[] = (int)$tid;
        }
        $mapDao->replaceDoctorWeekdaySlots($doctorId, $dow, $ids);
        $saved++;
    }

    return array('success' => true, 'message' => 'Đã lưu ngày làm việc và khung giờ áp dụng.', 'doctor_id' => $doctorId, 'saved_count' => $saved);
}

function clinicApiSaveDrugDiseaseMap($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer1s.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer2s.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3s.class.php');

    $action = trim((string)($input['action'] ?? ''));
    $layer = trim((string)($input['layer'] ?? ''));
    $priority = max(0, min(9, (int)($input['priority'] ?? 0)));

    $daoMap = array('layer1' => new ClinicMapLayer1s(), 'layer2' => new ClinicMapLayer2s(), 'layer3' => new ClinicMapLayer3s());
    if (!isset($daoMap[$layer])) {
        return array('success' => false, 'field' => 'layer', 'message' => 'Layer không hợp lệ.');
    }

    if ($action === 'delete') {
        $deleteId = (int)($input['delete_id'] ?? 0);
        if ($deleteId <= 0) {
            return array('success' => false, 'field' => 'delete_id', 'message' => 'Dữ liệu không hợp lệ.');
        }
        $daoMap[$layer]->update(array('is_active' => 0), "`id` = '$deleteId'");
        return array('success' => true, 'message' => 'Đã xóa mapping.', 'delete_id' => $deleteId);
    }

    if ($layer === 'layer1') {
        include_once(ROOT_PATH . 'classes/dao/clinic_maplayer1info.class.php');
        $diseaseCategoryId = (int)($input['disease_category_id'] ?? 0);
        $drugCategoryId = (int)($input['drug_category_id'] ?? 0);
        if ($diseaseCategoryId <= 0 || $drugCategoryId <= 0) {
            return array('success' => false, 'message' => 'Vui lòng chọn đủ nhóm bệnh và nhóm thuốc.');
        }
        $newId = $daoMap[$layer]->addData(new ClinicMapLayer1Info($diseaseCategoryId, $drugCategoryId, $priority, 1, (int)$userId, date('Y-m-d H:i:s')));
        return array('success' => true, 'message' => 'Đã thêm mapping Nhóm bệnh → Nhóm thuốc.', 'map_id' => (int)$newId);
    }

    if ($layer === 'layer2') {
        include_once(ROOT_PATH . 'classes/dao/clinic_maplayer2info.class.php');
        $diseaseId = (int)($input['disease_id'] ?? 0);
        $drugCategoryId = (int)($input['drug_category_id'] ?? 0);
        if ($diseaseId <= 0 || $drugCategoryId <= 0) {
            return array('success' => false, 'message' => 'Vui lòng chọn đủ bệnh và nhóm thuốc.');
        }
        $newId = $daoMap[$layer]->addData(new ClinicMapLayer2Info($diseaseId, $drugCategoryId, $priority, 1, (int)$userId, date('Y-m-d H:i:s')));
        return array('success' => true, 'message' => 'Đã thêm mapping Bệnh → Nhóm thuốc.', 'map_id' => (int)$newId);
    }

    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3info.class.php');
    $diseaseId = (int)($input['disease_id'] ?? 0);
    $drugId = (int)($input['drug_id'] ?? 0);
    if ($diseaseId <= 0 || $drugId <= 0) {
        return array('success' => false, 'message' => 'Vui lòng chọn đủ bệnh và thuốc.');
    }
    $newId = $daoMap[$layer]->addData(new ClinicMapLayer3Info($diseaseId, $drugId, $priority, 1, (int)$userId, date('Y-m-d H:i:s')));
    return array('success' => true, 'message' => 'Đã thêm mapping Bệnh → Thuốc.', 'map_id' => (int)$newId);
}

function clinicApiExamConst($name, $fallback)
{
    return defined($name) ? constant($name) : $fallback;
}

function clinicApiExamSafeText($value)
{
    return trim((string)$value);
}

function clinicApiExamArr($input, $key)
{
    if (!isset($input[$key])) {
        return array();
    }

    if (is_array($input[$key])) {
        return $input[$key];
    }

    return array($input[$key]);
}

function clinicApiExamBuildDiagnosisNotes($input)
{
    $parts = array();

    $diagnosisPrimary = clinicApiExamSafeText($input['diagnosis_primary'] ?? ($input['diagnosis_notes'] ?? ''));
    $icdCode = clinicApiExamSafeText($input['icd_code'] ?? '');
    $diagnosisSecondary = clinicApiExamSafeText($input['diagnosis_secondary'] ?? '');
    $clinicalExam = clinicApiExamSafeText($input['clinical_exam'] ?? '');
    $doctorNote = clinicApiExamSafeText($input['doctor_note'] ?? '');

    if ($diagnosisPrimary !== '') {
        if ($icdCode !== '') {
            $parts[] = '[Chẩn đoán chính] ' . $diagnosisPrimary . ' - ICD: ' . $icdCode;
        } else {
            $parts[] = '[Chẩn đoán chính] ' . $diagnosisPrimary;
        }
    }

    if ($diagnosisSecondary !== '') {
        $parts[] = '[Chẩn đoán phụ] ' . $diagnosisSecondary;
    }

    if ($clinicalExam !== '') {
        $parts[] = '[Khám lâm sàng] ' . $clinicalExam;
    }

    $vitals = array();

    $bloodPressure = clinicApiExamSafeText($input['blood_pressure'] ?? '');
    $pulse = clinicApiExamSafeText($input['pulse'] ?? '');
    $temperature = clinicApiExamSafeText($input['temperature'] ?? '');
    $spo2 = clinicApiExamSafeText($input['spo2'] ?? '');
    $weight = clinicApiExamSafeText($input['weight'] ?? '');
    $respiration = clinicApiExamSafeText($input['respiration'] ?? '');

    if ($bloodPressure !== '') {
        $vitals[] = 'HA: ' . $bloodPressure;
    }

    if ($pulse !== '') {
        $vitals[] = 'Mạch: ' . $pulse;
    }

    if ($temperature !== '') {
        $vitals[] = 'Nhiệt độ: ' . $temperature;
    }

    if ($spo2 !== '') {
        $vitals[] = 'SpO2: ' . $spo2;
    }

    if ($weight !== '') {
        $vitals[] = 'Cân nặng: ' . $weight;
    }

    if ($respiration !== '') {
        $vitals[] = 'Nhịp thở: ' . $respiration;
    }

    if (!empty($vitals)) {
        $parts[] = '[Sinh hiệu] ' . implode(' | ', $vitals);
    }

    if ($doctorNote !== '') {
        $parts[] = '[Lời dặn bác sĩ] ' . $doctorNote;
    }

    return implode("\n", $parts);
}

function clinicApiSaveExamination($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    $userId = (int)$userId;
    $cashierNotify = array('sent' => 0);

    $doctorsDao = new ClinicDoctors();
    $doctor = $doctorsDao->getByUserId($userId);

    $doctorId = $doctor ? (int)$doctor->getId() : (int)($input['doctor_id'] ?? 0);

    if ($doctorId <= 0) {
        return array(
            'success' => false,
            'field' => 'doctor_id',
            'message' => 'Không tìm thấy thông tin bác sĩ.'
        );
    }

    $action = trim((string)($input['action'] ?? 'save'));

    $appointmentsDao = new ClinicAppointments();
    $queueDao = new ClinicQueueEntrys();

    $queueId = (int)($input['queue_id'] ?? 0);
    $appointmentId = (int)($input['appointment_id'] ?? 0);

    if ($action === 'start_exam') {
        if ($appointmentId <= 0 && $queueId > 0) {
            $qe = $queueDao->getObject($queueId);
            $appointmentId = $qe ? (int)$qe->getAppointmentId() : 0;
        }

        if ($appointmentId <= 0) {
            return array(
                'success' => false,
                'field' => 'appointment_id',
                'message' => 'Không tìm thấy lịch hẹn để bắt đầu khám.'
            );
        }

        $appointmentsDao->setStatus(
            $appointmentId,
            clinicApiExamConst('CLINIC_APT_STATUS_IN_EXAM', 'in_exam')
        );

        if ($queueId > 0) {
            $queueDao->update(
                array('status' => clinicApiExamConst('CLINIC_QUEUE_STATUS_IN_PROGRESS', 'in_progress')),
                "`id` = '$queueId'"
            );
        }

        return array(
            'success' => true,
            'message' => 'Đã bắt đầu khám.',
            'appointment_id' => $appointmentId,
            'queue_id' => $queueId,
            'record_id' => 0,
            'prescription_id' => 0,
            'drug_item_count' => 0
        );
    }

    $patientId = (int)($input['patient_id'] ?? 0);

    if ($patientId <= 0) {
        return array(
            'success' => false,
            'field' => 'patient_id',
            'message' => 'Mã bệnh nhân không hợp lệ.'
        );
    }

    if ($appointmentId <= 0 && $queueId > 0) {
        $qe = $queueDao->getObject($queueId);
        $appointmentId = $qe ? (int)$qe->getAppointmentId() : 0;
    }

    $symptoms = clinicApiExamSafeText($input['symptoms'] ?? '');
    $diagnosisNotes = clinicApiExamBuildDiagnosisNotes($input);

    if ($diagnosisNotes === '') {
        $diagnosisNotes = clinicApiExamSafeText($input['diagnosis_primary'] ?? ($input['diagnosis_notes'] ?? ''));
    }

    $recordsDao = new ClinicMedicalRecords();

    $existing = null;

    if ($appointmentId > 0 && method_exists($recordsDao, 'getByAppointment')) {
        $existing = $recordsDao->getByAppointment($appointmentId);
    }

    if ($existing) {
        $existing->setSymptoms(addslashes($symptoms));
        $existing->setDiagnosisNotes(addslashes($diagnosisNotes));

        $ok = $recordsDao->updateData($existing, $existing->getId());
        $recordId = $ok ? (int)$existing->getId() : 0;
    } else {
        include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecordinfo.class.php');

        $recordId = (int)$recordsDao->addData(new ClinicMedicalRecordInfo(
            $patientId,
            $appointmentId,
            $doctorId,
            0,
            addslashes($symptoms),
            addslashes($diagnosisNotes),
            1,
            $userId,
            date('Y-m-d H:i:s')
        ));
    }

    if ($recordId <= 0) {
        return array(
            'success' => false,
            'field' => 'record',
            'message' => 'Không thể lưu bệnh án.'
        );
    }

    $examStatus = strtolower(trim((string)($input['exam_status'] ?? 'draft')));
    $completedValue = strtolower((string)clinicApiExamConst('CLINIC_APT_STEP_COMPLETED', 'completed'));

    $isCompleted = in_array($examStatus, array(
        'completed',
        'complete',
        'done',
        $completedValue
    ), true);

    $rxId = 0;
    $drugItemCount = 0;
    $warnings = array();

    if ($isCompleted) {
        $drugIds = clinicApiExamArr($input, 'drug_id');
        $drugNames = clinicApiExamArr($input, 'drug_name');
        $drugQtys = clinicApiExamArr($input, 'drug_qty');
        $drugDosages = clinicApiExamArr($input, 'drug_dosage');
        $drugInstructions = clinicApiExamArr($input, 'drug_instruction');
        $drugConcentrations = clinicApiExamArr($input, 'drug_concentration');
        $drugDays = clinicApiExamArr($input, 'drug_days');
        $drugUnits = clinicApiExamArr($input, 'drug_unit');

        if (!empty($drugNames)) {
            include_once(ROOT_PATH . 'classes/dao/clinic_prescriptioninfo.class.php');
            include_once(ROOT_PATH . 'classes/dao/clinic_prescriptioniteminfo.class.php');

            $rxDao = new ClinicPrescriptions();
            $itemDao = new ClinicPrescriptionItems();
            $drugsDao = new ClinicDrugs();

            $prescriptionNote = clinicApiExamSafeText($input['prescription_note'] ?? '');

            $rx = method_exists($rxDao, 'getByMedicalRecord') ? $rxDao->getByMedicalRecord($recordId) : null;

            if ($rx) {
                $rxId = (int)$rx->getId();

                $rxDao->update(
                    array('notes' => addslashes($prescriptionNote)),
                    "`id` = '$rxId'"
                );

                $itemDao->update(
                    array('is_active' => 0),
                    "`prescription_id` = '$rxId'"
                );
            } else {
                $rxStatus = clinicApiExamConst('CLINIC_RX_STATUS_PENDING', 'pending');

                $rxId = (int)$rxDao->addData(new ClinicPrescriptionInfo(
                    $recordId,
                    $doctorId,
                    $rxStatus,
                    addslashes($prescriptionNote),
                    1,
                    $userId,
                    date('Y-m-d H:i:s')
                ));
            }

            if ($rxId > 0) {
                foreach ($drugNames as $idx => $name) {
                    $name = trim((string)$name);

                    if ($name === '') {
                        continue;
                    }

                    $drugId = isset($drugIds[$idx]) ? (int)$drugIds[$idx] : 0;

                    if ($drugId <= 0) {
                        $drugRows = $drugsDao->getObjects(
                            1,
                            "`drug_name` = '" . addslashes($name) . "' AND `is_active` = 1",
                            array(),
                            1
                        );

                        $drugId = $drugRows ? (int)$drugRows[0]->getId() : 0;
                    }

                    if ($drugId <= 0) {
                        $warnings[] = 'Không tìm thấy thuốc: ' . $name;
                        continue;
                    }

                    $qty = isset($drugQtys[$idx]) ? (int)$drugQtys[$idx] : 1;

                    if ($qty <= 0) {
                        $qty = 1;
                    }

                    $dosage = isset($drugDosages[$idx]) ? trim((string)$drugDosages[$idx]) : '';
                    $instruction = isset($drugInstructions[$idx]) ? trim((string)$drugInstructions[$idx]) : '';
                    $concentration = isset($drugConcentrations[$idx]) ? trim((string)$drugConcentrations[$idx]) : '';
                    $days = isset($drugDays[$idx]) ? (int)$drugDays[$idx] : 0;
                    $unit = isset($drugUnits[$idx]) ? trim((string)$drugUnits[$idx]) : '';

                    $dosageParts = array();

                    if ($dosage !== '') {
                        $dosageParts[] = $dosage;
                    }

                    if ($days > 0) {
                        $dosageParts[] = $days . ' ngày';
                    }

                    if ($unit !== '') {
                        $dosageParts[] = 'Đơn vị: ' . $unit;
                    }

                    if ($instruction !== '') {
                        $dosageParts[] = $instruction;
                    }

                    if ($concentration !== '') {
                        $dosageParts[] = 'Hàm lượng: ' . $concentration;
                    }

                    $dosageText = implode(' | ', $dosageParts);

                    $itemId = (int)$itemDao->addData(new ClinicPrescriptionItemInfo(
                        $rxId,
                        $drugId,
                        $qty,
                        addslashes($dosageText),
                        0,
                        1,
                        $userId,
                        date('Y-m-d H:i:s')
                    ));

                    if ($itemId > 0) {
                        $drugItemCount++;
                    }
                }
            }
        }

        if ($appointmentId > 0) {
            $appointmentsDao->setStatus(
                $appointmentId,
                clinicApiExamConst('CLINIC_APT_STATUS_PENDING_PAYMENT', 'pending_payment')
            );

            $cashierNotify = clinicApiNotifyRole(
                'cashier',
                'Có bệnh nhân chờ thanh toán',
                array(
                    'type' => 'pending_payment',
                    'appointment_id' => (string)$appointmentId,
                    'patient_id' => (string)$patientId,
                    'prescription_id' => (string)$rxId,
                    'role_target' => 'cashier'
                )
            );
        }

        if ($queueId > 0) {
            $queueDao->update(
                array('status' => clinicApiExamConst('CLINIC_QUEUE_STATUS_DONE', 'done')),
                "`id` = '$queueId'"
            );
        }
    }

    return array(
        'success' => true,
        'message' => $isCompleted ? 'Đã hoàn tất khám bệnh.' : 'Đã lưu bệnh án nháp.',
        'record_id' => $recordId,
        'prescription_id' => $rxId,
        'appointment_id' => $appointmentId,
        'queue_id' => $queueId,
        'patient_id' => $patientId,
        'drug_item_count' => $drugItemCount,
        'warnings' => $warnings,
        'cashier_notification' => $cashierNotify,
        'data' => array(
            'record_id' => $recordId,
            'prescription_id' => $rxId,
            'appointment_id' => $appointmentId,
            'queue_id' => $queueId,
            'patient_id' => $patientId,
            'drug_item_count' => $drugItemCount,
            'warnings' => $warnings,
            'cashier_notification' => $cashierNotify
        )
    );
}

function clinicApiSavePublicHoliday($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_publicholidayinfo.class.php');
    include_once(ROOT_PATH . 'classes/data/textfilter.class.php');

    $dao = new ClinicPublicHolidays();
    if (trim((string)($input['action'] ?? '')) === 'delete') {
        $deleteId = (int)($input['delete_id'] ?? 0);
        if ($deleteId <= 0) {
            return array('success' => false, 'field' => 'delete_id', 'message' => 'ID không hợp lệ.');
        }
        $dao->delete("`id` = '$deleteId'");
        return array('success' => true, 'message' => 'Đã xoá ngày lễ.', 'delete_id' => $deleteId);
    }

    $month = (int)($input['holiday_month'] ?? 0);
    $day = (int)($input['holiday_day'] ?? 0);
    $title = trim((string)($input['title'] ?? ''));
    if ($month < 1 || $month > 12 || $day < 1 || $day > 31 || !checkdate($month, min($day, 28), 2020)) {
        return array('success' => false, 'field' => 'holiday_month', 'message' => 'Tháng/ngày không hợp lệ.');
    }
    if ($title === '') {
        $title = 'Ngày lễ';
    }
    if (method_exists($dao, 'getByMonthDay') && $dao->getByMonthDay($month, $day)) {
        return array('success' => false, 'message' => 'Mốc tháng/ngày này đã có trong danh sách.');
    }

    $slug = (new TextFilter())->urlize($title, false, '-');
    if ($slug === '') {
        $slug = 'holiday-' . $month . '-' . $day;
    }
    $newId = (int)$dao->addData(new ClinicPublicHolidayInfo($month, $day, $title, 1, date('Y-m-d H:i:s'), 0, $slug));
    return array('success' => $newId > 0, 'message' => $newId > 0 ? 'Đã thêm ngày lễ.' : 'Không thể thêm ngày lễ.', 'holiday_id' => $newId);
}

function clinicApiSaveSchedule($input, $userId = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    $doctor = (new ClinicDoctors())->getByUserId((int)$userId);
    if (!$doctor) {
        return array('success' => false, 'field' => 'doctor_id', 'message' => 'Không tìm thấy thông tin bác sĩ.');
    }
    return array('success' => false, 'field' => 'schedule', 'message' => 'Chức năng đăng ký lịch làm việc hiện không khả dụng.', 'doctor_id' => (int)$doctor->getId());
}

function clinicApiSaveSettings($input, $userId = 0)
{
    global $db;

    $probe = $db->query("SHOW TABLES LIKE 'clinic_system_settings'");
    $ready = $probe && $db->numRows($probe) > 0;
    if ($probe) {
        $db->freeResult($probe);
    }
    if (!$ready) {
        return array('success' => false, 'field' => 'db', 'message' => 'Bảng clinic_system_settings chưa sẵn sàng.');
    }

    $tab = strtolower(trim((string)($input['tab'] ?? 'general')));
    $keysByTab = array(
        'general' => array('clinic_name', 'hotline', 'address', 'email', 'website', 'description'),
        'appointment' => array('default_duration', 'max_patients_per_day', 'advance_booking_days', 'cancel_before_hours', 'auto_confirm'),
        'notification' => array('notify_sms', 'notify_email', 'reminder_1h', 'reminder_24h', 'sms_api_key'),
        'security' => array('mfa_admin', 'mfa_doctor', 'session_timeout', 'max_login_attempts')
    );
    if ($tab === 'schedule') {
        $days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
        $keysByTab[$tab] = array();
        foreach ($days as $day) {
            $keysByTab[$tab][] = 'open_' . $day;
            $keysByTab[$tab][] = 'open_from_' . $day;
            $keysByTab[$tab][] = 'open_to_' . $day;
        }
    }
    if (!isset($keysByTab[$tab])) {
        return array('success' => false, 'field' => 'tab', 'message' => 'Tab không hợp lệ.');
    }

    $saved = 0;
    foreach ($keysByTab[$tab] as $key) {
        $value = isset($input[$key]) ? $input[$key] : '';
        $k = addslashes($key);
        $v = addslashes((string)$value);
        $db->query("INSERT INTO `clinic_system_settings` (`config_key`, `config_value`) VALUES ('$k', '$v') ON DUPLICATE KEY UPDATE `config_value` = '$v'");
        $saved++;
    }

    return array('success' => true, 'message' => 'Đã lưu cấu hình.', 'tab' => $tab, 'saved_count' => $saved);
}

function clinicApiGetAdminSlots($doctorId, $date)
{
    include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_bookingslotholds.class.php');

    $doctorId = (int)$doctorId;
    $date = trim((string)$date);
    if ($doctorId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return array('success' => false, 'message' => '', 'slots' => array());
    }

    $slots = clinicBookingBuildSlotsPayload(
        $doctorId,
        $date,
        new ClinicDoctorWeekdays(),
        new ClinicPublicHolidays(),
        new ClinicAppointments(),
        new ClinicBookingSlotHolds(),
        0,
        false
    );

    return array('success' => true, 'message' => '', 'slots' => is_array($slots) ? $slots : array());
}

function clinicApiCreatePatientProfile($input, $createdBy = 0)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');

    global $amessages;

    $fullName = trim((string)($input['full_name'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $birthDate = trim((string)($input['birth_date'] ?? ''));
    $gender = trim((string)($input['gender'] ?? 'other'));
    $cccd = trim((string)($input['cccd'] ?? ''));
    $bhytCode = trim((string)($input['bhyt_code'] ?? ''));
    $address = trim((string)($input['address'] ?? ''));
    $medicalHistory = trim((string)($input['medical_history'] ?? ''));
    $drugAllergies = trim((string)($input['drug_allergies'] ?? ''));
    $validator = new Validate();

    $check = $validator->validClinicRequired($fullName, 'Họ tên');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'full_name', 'message' => $amessages['ajax_empty_name'] ?? $check['message']);
    }

    $check = $validator->validClinicRequired($phone, 'Số điện thoại');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'phone', 'message' => $amessages['ajax_empty_phone'] ?? $check['message']);
    }

    $check = $validator->validClinicPhone($phone, 'Số điện thoại');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'phone', 'message' => $check['message']);
    }

    $check = $validator->validClinicOptionalEmail($email, 'Email');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'email', 'message' => $check['message']);
    }

    $check = $validator->validClinicOptionalDate($birthDate, 'Ngày sinh');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'birth_date', 'message' => $check['message']);
    }

    $check = $validator->validClinicGender($gender, 'Giới tính');
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'gender', 'message' => 'Vui lòng chọn giới tính.');
    }

    $check = $validator->validClinicCccd($cccd, 'CCCD/CMND', false);
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'cccd', 'message' => $check['message']);
    }

    $check = $validator->validClinicBhytCode($bhytCode, 'BHYT', false);
    if (!empty($check['error'])) {
        return array('success' => false, 'field' => 'bhyt_code', 'message' => $check['message']);
    }

    $newId = (int)(new ClinicPatients())->addData(new ClinicPatientInfo(
        0,
        $cccd,
        $fullName,
        $birthDate,
        $gender,
        $bhytCode,
        $phone,
        $email,
        $address,
        $medicalHistory,
        $drugAllergies,
        1,
        (int)$createdBy,
        date('Y-m-d H:i:s')
    ));

    if ($newId <= 0) {
        return array('success' => false, 'field' => 'form', 'message' => 'Không thể lưu bệnh nhân. Vui lòng thử lại.');
    }

    return array('success' => true, 'message' => ($amessages['ajax_create_success'] ?? 'Tạo mới thành công.') . ' - ' . $fullName . ' thành công.', 'patient_id' => $newId);
}

function clinicApiMarkNotificationRead($userId, $notificationId = 0, $all = false)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

    $userId = (int)$userId;
    if ($userId <= 0) {
        return array('success' => false, 'message' => 'Vui lòng đăng nhập');
    }

    $dao = new ClinicNotifications();

    if ($all) {
        $dao->markAllReadByUser($userId);
        return array('success' => true);
    }

    $notificationId = (int)$notificationId;
    if ($notificationId <= 0) {
        return array('success' => false, 'message' => 'Thiếu notification id');
    }

    $notification = $dao->getObject($notificationId);
    if (!$notification || (int)$notification->getUserId() !== $userId) {
        return array('success' => false, 'message' => 'Không tìm thấy thông báo');
    }

    $dao->markAsRead($notificationId);

    return array(
        'success' => true,
        'notification_id' => $notificationId
    );
}

function clinicApiUploadDoctorAvatar($userId, $file)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

    $userId = (int)$userId;
    if ($userId <= 0) {
        return array('success' => false, 'field' => 'auth', 'message' => 'Vui lòng đăng nhập.');
    }

    $doctorsDao = new ClinicDoctors();
    $doctor = $doctorsDao->getByUserId($userId);
    if (!$doctor) {
        return array('success' => false, 'field' => 'form', 'message' => 'Không tìm thấy hồ sơ bác sĩ.');
    }

    $validator = new Validate();

    $check = $validator->validClinicImageFile($file, 'Ảnh đại diện', 2 * 1024 * 1024);
    if (!empty($check['error'])) {
        return array(
            'success' => false,
            'field' => 'avatar',
            'message' => $check['message']
        );
    }

    $tmpPath = $file['tmp_name'];

    $uploadDir = ROOT_PATH . 'upload/doctors/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'doctor_' . $userId . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
        return array('success' => false, 'field' => 'avatar', 'message' => 'Không thể lưu ảnh. Vui lòng thử lại.');
    }

    $oldAvatar = (string)$doctor->getAvatar();
    if ($oldAvatar !== '') {
        $oldFile = ROOT_PATH . ltrim($oldAvatar, '/');
        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }

    $avatarUrl = '/upload/doctors/' . $filename;
    $doctorsDao->update(array('avatar' => $avatarUrl), "`id` = '" . (int)$doctor->getId() . "'");

    return array('success' => true, 'message' => 'Cập nhật ảnh đại diện thành công.', 'avatar' => $avatarUrl);
}

function clinicApiGetDoctorSchedule($doctorId, $date = '', $page = 1, $limit = 20)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');

    global $amessages;
    $doctorId = (int)$doctorId;
    $page = max(1, (int)$page);
    $limit = max(1, min(100, (int)$limit));

    if ($doctorId <= 0) {
        return array('success' => false, 'message' => 'Không tìm thấy bác sĩ.', 'data' => array(), 'total' => 0);
    }

    $appointmentsDao = new ClinicAppointments();
    $condition = "`doctor_id` = '$doctorId' AND `is_active` = 1";

    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $dateSafe = addslashes($date);
        $condition .= " AND DATE(`appointment_time`) = '$dateSafe'";
    } else {
        $condition .= " AND DATE(`appointment_time`) >= CURDATE()";
    }

    $appointmentObjects = $appointmentsDao->getObjects(
        $page,
        $condition,
        array('appointment_time' => 'ASC'),
        $limit
    );

    $totalObjects = $appointmentsDao->getObjects(1, $condition, array(), 10000);
    $total = is_array($totalObjects) ? count($totalObjects) : 0;

    $patientsDao = new ClinicPatients();
    $recordsDao = new ClinicMedicalRecords();

    $statusLabels = array(
        'pending_confirmation' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'waiting_exam' => 'Chờ khám',
        'in_exam' => 'Đang khám',
        'pending_payment' => 'Chờ thanh toán',
        'pending_dispense' => 'Chờ phát thuốc',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    );

    $data = array();
    if ($appointmentObjects) {
        foreach ($appointmentObjects as $apt) {
            $patientId = (int)$apt->getPatientId();
            $patientObj = $patientsDao->getObject($patientId);
            $recordObj = $recordsDao->getObject((int)$apt->getId(), 'appointment_id');

            $data[] = array(
                'appointment_id' => (int)$apt->getId(),
                'appointment_time' => (string)$apt->getAppointmentTime(),
                'status' => (string)$apt->getStatus(),
                'status_label' => $statusLabels[(string)$apt->getStatus()] ?? (string)$apt->getStatus(),
                'patient_id' => $patientId,
                'patient_name' => $patientObj ? (string)$patientObj->getFullName() : '',
                'patient_code' => $patientObj ? 'BN-' . str_pad((string)$patientObj->getId(), 4, '0', STR_PAD_LEFT) : '',
                'patient_phone' => $patientObj ? (string)$patientObj->getPhone() : '',
                'symptoms' => (string)$apt->getSymptomsInitial(),
                'has_record' => $recordObj ? 1 : 0,
            );
        }
    }

    return array('success' => true, 'message' => 'OK', 'data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit);
}

function clinicApiGetBillingList($status = '', $page = 1, $limit = 20)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

    $page = max(1, (int)$page);
    $limit = max(1, min(100, (int)$limit));

    $invoicesDao = new ClinicInvoices();
    $appointmentsDao = new ClinicAppointments();
    $patientsDao = new ClinicPatients();
    $doctorsDao = new ClinicDoctors();

    $condition = "`is_active` = 1";

    if ($status === 'pending') {
        $condition .= " AND LOWER(`status`) IN ('unpaid','pending','draft')";
    } elseif ($status === 'paid') {
        $condition .= " AND LOWER(`status`) = 'paid'";
    }

    $invObjects = $invoicesDao->getObjects($page, $condition, array('created_at' => 'DESC', 'id' => 'DESC'), $limit);
    $totalObjs = $invoicesDao->getObjects(1, $condition, array(), 10000);
    $total = is_array($totalObjs) ? count($totalObjs) : 0;

    $data = array();
    if ($invObjects) {
        foreach ($invObjects as $inv) {
            $aptId = (int)$inv->getAppointmentId();
            $aptObj = $aptId > 0 ? $appointmentsDao->getObject($aptId) : null;
            $patientId = (int)$inv->getPatientId();
            $patientObj = $patientsDao->getObject($patientId);
            $doctorObj = $aptObj ? $doctorsDao->getObject((int)$aptObj->getDoctorId()) : null;

            $data[] = array(
                'invoice_id' => (int)$inv->getId(),
                'apt_id' => $aptId,
                'patient_id' => $patientId,
                'patient_name' => $patientObj ? (string)$patientObj->getFullName() : '',
                'patient_code' => $patientObj ? 'BN-' . str_pad((string)$patientObj->getId(), 4, '0', STR_PAD_LEFT) : '',
                'doctor_name' => $doctorObj ? (string)$doctorObj->getFullName() : '',
                'exam_fee' => (float)$inv->getExamFee(),
                'drug_fee' => (float)$inv->getDrugFee(),
                'bhyt_discount' => (float)$inv->getBhytDiscount(),
                'total_amount' => (float)$inv->getTotalAmount(),
                'status' => (string)$inv->getStatus(),
                'created_at' => (string)$inv->getCreatedAt(),
            );
        }
    }

    return array('success' => true, 'message' => 'OK', 'data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit);
}

function clinicApiGetAdvances($patientId = 0, $page = 1, $limit = 20)
{
    include_once(ROOT_PATH . 'classes/dao/clinic_advances.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

    $patientId = (int)$patientId;
    $page = max(1, (int)$page);
    $limit = max(1, min(100, (int)$limit));

    $advancesDao = new ClinicAdvances();
    $patientsDao = new ClinicPatients();

    $condition = "`is_active` = 1";
    if ($patientId > 0) {
        $condition .= " AND `patient_id` = '$patientId'";
    }

    $advObjects = $advancesDao->getObjects($page, $condition, array('created_at' => 'DESC', 'id' => 'DESC'), $limit);
    $totalObjs = $advancesDao->getObjects(1, $condition, array(), 10000);
    $total = is_array($totalObjs) ? count($totalObjs) : 0;

    $data = array();
    if ($advObjects) {
        foreach ($advObjects as $adv) {
            $pid = (int)$adv->getPatientId();
            $patientObj = $patientsDao->getObject($pid);

            $data[] = array(
                'advance_id' => (int)$adv->getId(),
                'patient_id' => $pid,
                'patient_name' => $patientObj ? (string)$patientObj->getFullName() : (string)$adv->getPatientName(),
                'patient_code' => $patientObj ? 'BN-' . str_pad((string)$patientObj->getId(), 4, '0', STR_PAD_LEFT) : (string)$adv->getPatientCode(),
                'amount' => (float)$adv->getAmount(),
                'payment_method' => (string)$adv->getPaymentMethod(),
                'note' => (string)$adv->getNote(),
                'invoice_id' => (int)$adv->getInvoiceId(),
                'used_at' => (string)$adv->getUsedAt(),
                'created_at' => (string)$adv->getCreatedAt(),
            );
        }
    }

    return array('success' => true, 'message' => 'OK', 'data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit);
}
