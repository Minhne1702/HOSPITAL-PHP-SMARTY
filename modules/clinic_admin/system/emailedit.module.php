<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('settings', 'edit');

if ($_POST && $request->element('doo') == 'submit') {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        global $db;
        $itemId  = (int)$request->element('id');
        $name    = trim((string)$request->element('email_name'));
        $subject = trim((string)$request->element('email_subject'));
        $content = $request->element('email_content');

        if (!clinicEmailSystemTableReady()) {
            clinicEmailSystemEnsureTable();
        }
        $k = addslashes($name);
        $v = addslashes(serialize(array('subject' => $subject, 'content' => $content)));
        $db->query("UPDATE `clinic_email_templates` SET `name` = '$k', `data` = '$v' WHERE `id` = '$itemId' LIMIT 1");
        clinicAdminRedirect('system', 'act=email&notice=edit-success');
    }
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['email_name'] = $validate->validString($request->element('email_name'), $amessages['email_template_name']);
    $error['INPUT']['email_subject'] = $validate->validString($request->element('email_subject'), $amessages['email_subject']);
    $error['INPUT']['email_content'] = $validate->validString($request->element('email_content'), $amessages['email_content']);
    if ($error['INPUT']['email_name']['error'] || $error['INPUT']['email_subject']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

if (!function_exists('clinicEmailSystemTableReady')) {
    function clinicEmailSystemTableReady() {
        global $db;
        $r = $db->query("SHOW TABLES LIKE 'clinic_email_templates'");
        $ok = $r && $db->numRows($r) > 0;
        if ($r) $db->freeResult($r);
        return $ok;
    }
}
if (!function_exists('clinicEmailSystemEnsureTable')) {
    function clinicEmailSystemEnsureTable() {
        global $db;
        $db->query("CREATE TABLE IF NOT EXISTS `clinic_email_templates` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `data` TEXT,
            `created_at` DATETIME,
            INDEX `idx_name` (`name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

$templateFile = 'settings.tpl.html';
