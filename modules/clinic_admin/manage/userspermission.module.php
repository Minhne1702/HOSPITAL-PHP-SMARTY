<?php
/*************************************************************************
Users Permission — hardcode per module matching COMPANY staffpermission pattern.
Stored as `properties.permissions[module][action] = 1` per user.
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $clinicUserInfo;
$clinicUserInfo->checkPermission('users', 'edit');

$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/admin/users',
                $amessages['manage_users'] => '/admin/users/list',
                'Permissions' => '');
$template->assign('topNav', $topNav);

$listTabs = array($amessages['list_item'] => '/admin/users/list',
                'Permissions' => '');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

$clinicUsers = new ClinicUsers();

$resultCode = (int)$request->element('rcode');
if ($resultCode) {
    $template->assign('result_code', $resultCode);
}

$itemId = (int)$request->element('id');
$userInfo = $itemId > 0 ? $clinicUsers->getObject($itemId) : null;
if (!$userInfo) {
    $template->assign('validItem', 0);
} else {
    $template->assign('validItem', 1);

    if ($_POST && $request->element('doo') == 'submit') {
        if (function_exists('clinicRequireCsrf')) {
            clinicRequireCsrf();
        }
        $properties = $userInfo->getProperties();
        $permissions = array();
        $permissions['appointments']              = $request->element('appointments');
        $permissions['patients']                  = $request->element('patients');
        $permissions['doctors']                   = $request->element('doctors');
        $permissions['diseases']                  = $request->element('diseases');
        $permissions['drugs']                     = $request->element('drugs');
        $permissions['drug-categories']           = $request->element('drug-categories');
        $permissions['specialties']               = $request->element('specialties');
        $permissions['timeslots']                 = $request->element('timeslots');
        $permissions['doctor-weekdays']           = $request->element('doctor-weekdays');
        $permissions['doctor-slot-blocks']        = $request->element('doctor-slot-blocks');
        $permissions['degree-prices']             = $request->element('degree-prices');
        $permissions['public-holidays']           = $request->element('public-holidays');
        $permissions['settings']                  = $request->element('settings');
        $permissions['reports']                   = $request->element('reports');
        $permissions['audit-log']                 = $request->element('audit-log');
        $permissions['drug-disease-map']          = $request->element('drug-disease-map');
        $permissions['special-booking-approval']  = $request->element('special-booking-approval');
        $permissions['advance']                   = $request->element('advance');
        $permissions['billing']                   = $request->element('billing');
        $permissions['checkin']                   = $request->element('checkin');
        $permissions['dispensing']                = $request->element('dispensing');
        $permissions['examination']               = $request->element('examination');
        $permissions['expiring']                  = $request->element('expiring');
        $permissions['insurance']                 = $request->element('insurance');
        $permissions['history']                   = $request->element('history');
        $permissions['inventory']                 = $request->element('inventory');
        $permissions['low-stock']                 = $request->element('low-stock');
        $permissions['patient-new']               = $request->element('patient-new');
        $permissions['pending']                   = $request->element('pending');
        $permissions['prescriptions']             = $request->element('prescriptions');
        $permissions['queue']                     = $request->element('queue');
        $permissions['stock-in']                  = $request->element('stock-in');
        $permissions['walk-in']                   = $request->element('walk-in');

        $actionsList = clinicPermissionGetActions();
        foreach ($permissions as $k => $v) {
            if (!is_array($v)) {
                if ($request->element($k . '_all') == '1') {
                    $entry = array();
                    foreach ($actionsList as $act) {
                        $entry[$act] = 1;
                    }
                    $permissions[$k] = $entry;
                } else {
                    $permissions[$k] = array();
                }
            }
        }

        $properties['permissions'] = $permissions;
        $data = array('properties' => serialize($properties));
        $saved = $clinicUsers->updateData($data, $itemId);
        if ($saved) {
            clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'update', 'user_permission', $itemId, json_encode(array(
                'module_count' => count($permissions),
                'success' => true
            ), JSON_UNESCAPED_UNICODE));
            header('Location: /admin/users/permission?id=' . $itemId . '&rcode=7');
            exit;
        } else {
            clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'update', 'user_permission', $itemId, json_encode(array(
                'error' => 'save_failed',
                'success' => false
            ), JSON_UNESCAPED_UNICODE));
            $template->assign('error_message', 'Không lưu được phân quyền.');
        }
    }

    $userPermissions = $userInfo->getPermissions();
    if (empty($userPermissions)) {
        $role = $userInfo->getNormalizedRole();
        $roleDefaults = clinicPermissionGetRoleBaseDefinition();
        $rolePerms = isset($roleDefaults[$role]) ? $roleDefaults[$role] : array();
        if (!empty($rolePerms)) {
            $actionsList = clinicPermissionGetActions();
            $userPermissions = array();
            foreach ($rolePerms as $featureKey => $def) {
                if ($def === 1 || $def === '1') {
                    $entry = array();
                    foreach ($actionsList as $act) {
                        $entry[$act] = 1;
                    }
                    $userPermissions[$featureKey] = $entry;
                } elseif (is_array($def)) {
                    $userPermissions[$featureKey] = $def;
                }
            }
            $userInfo->setProperty('permissions', $userPermissions);
        }
    }

    $template->assign('item', $userInfo);
}

$template->assign('admin_clinic_action', 'permission');
$templateFile = 'users.tpl.html';
