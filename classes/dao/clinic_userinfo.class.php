<?php

/*************************************************************************
 * Class ClinicUserInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicUserInfo
{
    var $id;
    var $role;
    var $type;
    var $phone;
    var $email;
    var $password_hash;
    var $device_token;
    var $device_token_updated;
    var $full_name;
    var $birth_date;
    var $slug;
    var $is_active;
    var $created_by;
    var $created_at;
    var $properties;
    var $verify_token;
    var $verify_expired_at;

    function __construct(
        $role = 'patient',
        $phone = '',
        $email = '',
        $password_hash = '',
        $full_name = '',
        $birth_date = '',
        $is_active = 1,
        $created_by = 0,
        $created_at = '',
        $slug = '',
        $id = 0,
        $propertiesSerialized = '',
        $device_token = '',
        $device_token_updated = '',
        $verify_token = '',
        $verify_expired_at = ''
    ) {
        $this->id = $id;
        $this->role = $role;
        $this->phone = $phone;
        $this->email = $email;
        $this->password_hash = $password_hash;
        $this->full_name = $full_name;
        $this->birth_date = $birth_date;
        $this->slug = $slug;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
        $this->device_token = $device_token;
        $this->device_token_updated = $device_token_updated;
        $this->verify_token = $verify_token;
        $this->verify_expired_at = $verify_expired_at;

        $this->properties = array();

        if ($propertiesSerialized !== '' && $propertiesSerialized !== null) {
            $_decoded = @unserialize((string)$propertiesSerialized);
            if (is_array($_decoded)) {
                $this->properties = $_decoded;
            }
        }

        $this->syncTypeFromRole();
    }

    function syncTypeFromRole()
    {
        $role = $this->getNormalizedRole();

        if (defined('CLINIC_ROLE_ADMIN') && $role === CLINIC_ROLE_ADMIN) {
            $this->type = 3;
            return;
        }

        $staffRoles = array('doctor', 'receptionist', 'cashier', 'pharmacist');

        if (defined('CLINIC_ROLE_DOCTOR')) {
            $staffRoles = array(
                CLINIC_ROLE_DOCTOR,
                CLINIC_ROLE_RECEPTIONIST,
                CLINIC_ROLE_CASHIER,
                CLINIC_ROLE_PHARMACIST
            );
        }

        if (in_array($role, $staffRoles, true)) {
            $this->type = 1;
            return;
        }

        $this->type = 0;
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getRole() { return $this->role; }
    function setRole($nValue)
    {
        $this->role = $nValue;
        $this->syncTypeFromRole();
    }

    function getType() { return $this->type; }
    function setType($nValue) { $this->type = $nValue; }

    function getTypeTextBackend()
    {
        $labels = array(
            0 => 'Khách / Bệnh nhân',
            1 => 'Nhân viên',
            3 => 'Quản trị'
        );

        $type = (int)$this->type;

        return isset($labels[$type]) ? $labels[$type] : (string)$type;
    }

    function getPhone() { return $this->phone; }
    function setPhone($nValue) { $this->phone = $nValue; }

    function getEmail() { return $this->email; }
    function setEmail($nValue) { $this->email = $nValue; }

    function getPasswordHash() { return $this->password_hash; }
    function setPasswordHash($nValue) { $this->password_hash = $nValue; }

    function getDeviceToken() { return $this->device_token; }
    function setDeviceToken($nValue) { $this->device_token = $nValue; }

    function getDeviceTokenUpdated() { return $this->device_token_updated; }
    function setDeviceTokenUpdated($nValue) { $this->device_token_updated = $nValue; }

    function getVerifyToken() { return $this->verify_token; }
    function setVerifyToken($nValue) { $this->verify_token = $nValue; }

    function getVerifyExpiredAt() { return $this->verify_expired_at; }
    function setVerifyExpiredAt($nValue) { $this->verify_expired_at = $nValue; }

    function getFullName() { return $this->full_name; }
    function setFullName($nValue) { $this->full_name = $nValue; }

    function getBirthDate() { return $this->birth_date; }
    function setBirthDate($nValue) { $this->birth_date = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }

    function getProperties() { return $this->properties; }

    function setProperties($nValue)
    {
        $this->properties = is_array($nValue) ? $nValue : array();
    }

    function getProperty($key)
    {
        $key = (string)$key;

        if ($key !== '' && isset($this->properties[$key])) {
            return $this->properties[$key];
        }

        return '';
    }

    function setProperty($key, $nValue)
    {
        $key = (string)$key;

        if ($key === '') {
            return;
        }

        if (!is_array($this->properties)) {
            $this->properties = array();
        }

        $this->properties[$key] = $nValue;
    }

    function getNormalizedRole()
    {
        $role = strtolower(trim((string)$this->role));

        if ($role === '' && defined('CLINIC_ROLE_GUEST')) {
            return CLINIC_ROLE_GUEST;
        }

        if (defined('CLINIC_ROLE_PHARMACY_ALIAS') && $role === CLINIC_ROLE_PHARMACY_ALIAS) {
            return defined('CLINIC_ROLE_PHARMACIST') ? CLINIC_ROLE_PHARMACIST : 'pharmacist';
        }

        return $role;
    }

    function isAdmin()
    {
        return (
            $this->type === 3 &&
            defined('CLINIC_ROLE_ADMIN') &&
            $this->getNormalizedRole() === CLINIC_ROLE_ADMIN
        );
    }

    function isActive()
    {
        return (int)$this->is_active === 1;
    }

    function isClinicAdmin()
    {
        return defined('CLINIC_ROLE_ADMIN') && $this->getNormalizedRole() === CLINIC_ROLE_ADMIN;
    }

    function isClinicStaffRole()
    {
        return (int)$this->type === 1;
    }

    function getPortalLevel()
    {
        $staffLevel = defined('CLINIC_PORTAL_LEVEL_STAFF') ? (int)CLINIC_PORTAL_LEVEL_STAFF : 2;
        $adminLevel = defined('CLINIC_PORTAL_LEVEL_ADMIN') ? (int)CLINIC_PORTAL_LEVEL_ADMIN : 1;
        $role = $this->getNormalizedRole();

        if (!defined('CLINIC_ROLE_ADMIN') || $role !== CLINIC_ROLE_ADMIN) {
            return $staffLevel;
        }

        if (!isset($this->properties['portal_level']) || $this->properties['portal_level'] === '') {
            return $adminLevel;
        }

        $portalLevel = (int)$this->properties['portal_level'];

        if ($portalLevel === $staffLevel) {
            return $staffLevel;
        }

        return $adminLevel;
    }

    function setPortalLevel($level)
    {
        $this->setProperty('portal_level', (int)$level);
    }

    function isPortalAdminLevel()
    {
        $adminLevel = defined('CLINIC_PORTAL_LEVEL_ADMIN') ? (int)CLINIC_PORTAL_LEVEL_ADMIN : 1;

        return $this->getPortalLevel() === $adminLevel;
    }

    function getPermissions()
    {
        $permissions = $this->getProperty('permissions');

        return is_array($permissions) ? $permissions : array();
    }

    function getPermission($act = '', $mod = '')
    {
        if ($act === '' || $mod === '') {
            return 0;
        }

        $permissions = $this->getPermissions();

        if (isset($permissions[$act][$mod])) {
            return $permissions[$act][$mod];
        }

        return 0;
    }

    function checkPermission($act = '', $mod = '', $allow_admin = 1)
{
    if ($allow_admin && $this->isClinicAdmin()) {
        return 1;
    }

    $permissions = $this->getPermissions();

    

    if ($act !== '' && $mod !== '' && isset($permissions[$act][$mod]) && $permissions[$act][$mod] == 1) {
        return 1;
    }

    if (function_exists('clinicPermissionDeniedRedirect')) {
        clinicPermissionDeniedRedirect();
    }

    header('Location: /index.php?op=clinic&act=accessdenied');
    exit;
}

    function getPropertiesSerializedForDb()
    {
        return serialize(is_array($this->properties) ? $this->properties : array());
    }
}
?>