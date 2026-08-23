<?php

/*************************************************************************
 * Class ClinicUsers
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: clinic_users
 *************************************************************************/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_userinfo.class.php');

class ClinicUsers extends Model
{
    var $store_id;
    var $table;
    var $_db;
    var $_propertiesColumnProbeDone;
    var $_propertiesColumnReady;

    function __construct($store_id = 0, $database = '')
    {
        $this->store_id = $store_id;

        if (!$database) {
            global $db;
            $this->_db = $db;
        } else $this->_db = $database;

        $this->table = "clinic_users";
        $this->_propertiesColumnProbeDone = false;
        $this->_propertiesColumnReady = false;
    }

    /**
     * Lazy: SHOW COLUMNS + ALTER ADD nếu thiếu — giống pattern mở rộng clinic_advances.
     */
    function clinicUsersHasPropertiesColumn()
    {
        if ($this->_propertiesColumnProbeDone) {
            return $this->_propertiesColumnReady;
        }
        $this->_propertiesColumnProbeDone = true;

        try {
            $qr = @$this->_db->query("SHOW COLUMNS FROM `{$this->table}` LIKE 'properties'");
            if ($qr && $this->_db->numRows($qr) > 0) {
                if ($qr) $this->_db->freeResult($qr);
                $this->_propertiesColumnReady = true;
                return true;
            }
            if ($qr) $this->_db->freeResult($qr);

            $allowRuntimeSchema = getenv('CLINIC_ALLOW_RUNTIME_SCHEMA');
            if ($allowRuntimeSchema === false || $allowRuntimeSchema !== '1') {
                $this->_propertiesColumnReady = false;
                return false;
            }

            @$this->_db->query("ALTER TABLE `{$this->table}` ADD COLUMN `properties` TEXT NULL DEFAULT NULL COMMENT 'Serialized blob — clinic permissions key permissions (admin-style)'");

            $qr2 = @$this->_db->query("SHOW COLUMNS FROM `{$this->table}` LIKE 'properties'");
            if ($qr2 && $this->_db->numRows($qr2) > 0) {
                $this->_propertiesColumnReady = true;
            }
            if ($qr2) $this->_db->freeResult($qr2);
        } catch (Throwable $e) {
            error_log('[ClinicUsers] properties column: ' . $e->getMessage());
            $this->_propertiesColumnReady = false;
        }

        return $this->_propertiesColumnReady;
    }

    /** @return array */
    function getUserPropertiesDecoded($userId)
    {
        if (!$this->clinicUsersHasPropertiesColumn()) {
            return array();
        }
        $userId = (int)$userId;
        if ($userId <= 0) {
            return array();
        }
        $row = $this->select('properties', "`id` = '$userId'");
        if (!$row) {
            return array();
        }
        $blob = isset($row[0]['properties']) ? $row[0]['properties'] : '';
        if ($blob === '' || $blob === null) {
            return array();
        }
        $decoded = @unserialize((string)$blob);
        return is_array($decoded) ? $decoded : array();
    }

    /**
     * Gộp các key vào serialized properties user (preserve các key khác).
     *
     * @param array<string,mixed> $patchTopLevel
     */
    function mergeIntoUserSerializedProperties($userId, $patchTopLevel)
    {
        if (!$this->clinicUsersHasPropertiesColumn()) {
            return false;
        }
        if (!$patchTopLevel || !is_array($patchTopLevel)) {
            return false;
        }

        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }

        $exists = $this->select('id', "`id` = '$userId'");
        if (!$exists) {
            return false;
        }

        $props = $this->getUserPropertiesDecoded($userId);
        foreach ($patchTopLevel as $k => $v) {
            $props[(string)$k] = $v;
        }

        return (bool)$this->update(
            array('properties' => serialize($props)),
            "`id` = '$userId'"
        );
    }

    function resolveUsersTable()
    {
        $candidates = array_values(array_unique(array(
            'clinic_users',
        )));

        foreach ($candidates as $candidateTable) {
            $safeTable = addslashes($candidateTable);
            $query = "SHOW TABLES LIKE '$safeTable'";
            $result = $this->_db->query($query);

            if ($result && $this->_db->numRows($result) > 0) {
                $this->_db->freeResult($result);
                return $candidateTable;
            }

            if ($result) {
                $this->_db->freeResult($result);
            }
        }

        return 'clinic_users';
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function resolvePasswordHash($row)
    {
        if (!empty($row['password_hash'])) return $row['password_hash'];
        if (!empty($row['password']))      return $row['password'];
        return '';
    }

    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $allowedKeys = array('id', 'email', 'phone', 'full_name', 'role', 'is_active');
        if (!in_array($key, $allowedKeys, true)) {
            $key = 'id';
        }
        $safeValue = ($key === 'id' || $key === 'is_active') ? (int)$value : addslashes((string)$value);
        $result = $this->select('*', "`$key` = '$safeValue' AND ($condition)");
        if ($result && is_array($result) && isset($result[0]) && is_array($result[0])) {
            return new ClinicUserInfo(
                $result[0]['role'],
                $result[0]['phone'] ?? ($result[0]['phone_number'] ?? ''),
                $result[0]['email'],
                $this->resolvePasswordHash($result[0]),
                $result[0]['full_name'] ?? ($result[0]['name'] ?? ''),
                $result[0]['birth_date'] ?? '',
                $result[0]['is_active'] ?? ($result[0]['status'] ?? 1),
                $result[0]['created_by'] ?? 0,
                $result[0]['created_at'] ?? '',
                $result[0]['slug'] ?? '',
                $result[0]['id'],
                isset($result[0]['properties']) ? $result[0]['properties'] : '',
                $result[0]['device_token'] ?? '',
                $result[0]['device_token_updated'] ?? '',
                $result[0]['verify_token'] ?? '',
                $result[0]['verify_expired_at'] ?? ''
            );
        }
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * getObjects
     *-----------------------------------------------------------------------*/
    function getObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        if (!$page) $page = 1;
        $start = ($page - 1) * $items_per_page;
        $results = $this->select('*', "$condition", $sort, $start, $items_per_page);
        if ($results) {
            $objects = array();
            foreach ($results as $key => $result) {
                $objects[] = new ClinicUserInfo(
                $result['role'],
                $result['phone'] ?? ($result['phone_number'] ?? ''),
                $result['email'],
                $this->resolvePasswordHash($result),
                $result['full_name'] ?? ($result['name'] ?? ''),
                $result['birth_date'] ?? '',
                $result['is_active'] ?? ($result['status'] ?? 1),
                $result['created_by'] ?? 0,
                $result['created_at'] ?? '',
                $result['slug'] ?? '',
                $result['id'],
                isset($result['properties']) ? $result['properties'] : '',
                $result['device_token'] ?? '',
                $result['device_token_updated'] ?? '',
                $result['verify_token'] ?? '',
                $result['verify_expired_at'] ?? ''
            );
            }
            return $objects;
        }
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * addData
     *-----------------------------------------------------------------------*/
    function normalizeWriteFields($fieldsOrObject)
{
    if (is_array($fieldsOrObject)) {
        foreach ($fieldsOrObject as $k => $v) {
            if (
                in_array($k, array(
                    'verify_expired_at',
                    'verified_at',
                    'last_login_at',
                    'device_token_updated'
                ), true)
                && ($v === '' || $v === '0000-00-00 00:00:00')
            ) {
                $fieldsOrObject[$k] = null;
            }
        }

        return $fieldsOrObject;
    }

    if (is_object($fieldsOrObject) && method_exists($fieldsOrObject, 'getRole')) {
        $verifyToken = method_exists($fieldsOrObject, 'getVerifyToken')
            ? trim((string)$fieldsOrObject->getVerifyToken())
            : '';

        $verifyExpiredAt = method_exists($fieldsOrObject, 'getVerifyExpiredAt')
            ? trim((string)$fieldsOrObject->getVerifyExpiredAt())
            : '';

        $data = array(
            'role' => $fieldsOrObject->getRole(),
            'phone' => $fieldsOrObject->getPhone(),
            'email' => $fieldsOrObject->getEmail(),
            'password_hash' => $fieldsOrObject->getPasswordHash(),
            'full_name' => $fieldsOrObject->getFullName(),
            'birth_date' => $fieldsOrObject->getBirthDate(),
            'slug' => $fieldsOrObject->getSlug(),
            'is_active' => $fieldsOrObject->getIsActive(),
            'created_by' => $fieldsOrObject->getCreatedBy(),
            'created_at' => $fieldsOrObject->getCreatedAt(),
            'verify_token' => $verifyToken !== '' ? $verifyToken : null,
            'verify_expired_at' => $verifyExpiredAt !== '' ? $verifyExpiredAt : null,
        );

        foreach ($data as $k => $v) {
            if (
                in_array($k, array(
                    'verify_expired_at',
                    'verified_at',
                    'last_login_at',
                    'device_token_updated'
                ), true)
                && ($v === '' || $v === '0000-00-00 00:00:00')
            ) {
                $data[$k] = null;
            }
        }

        if ($this->clinicUsersHasPropertiesColumn() && method_exists($fieldsOrObject, 'getPropertiesSerializedForDb')) {
            $data['properties'] = $fieldsOrObject->getPropertiesSerializedForDb();
        }

        return $data;
    }

    return array();
}

    function addData($fields, $key = 'id')
    {
        $data = $this->normalizeWriteFields($fields);
        if (!$data) return 0;

        $result = $this->add($data, $key, 'NULL');
        if ($result) return $result;
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * updateData
     *-----------------------------------------------------------------------*/
    function updateData($fields, $value = '', $key = 'id')
    {
        $data = $this->normalizeWriteFields($fields);
        if (!$data) return 0;

        $result = $this->update($data, "`$key` = '$value'");
        if ($result) return $result;
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * changeStatus
     *-----------------------------------------------------------------------*/
    function changeStatus($id = 0, $status = '', $condition = '')
    {
        if (!$id) return 0;
        if ($this->update(array('is_active' => $status), "`id` = '$id'" . ($condition ? " AND $condition" : ""))) return 1;
        return 0;
    }

    function getByEmail($email)
    {
        $email = strtolower(trim((string)$email));
        if ($email === '') {
            return '';
        }

        $user = $this->getObject($email, 'email');
        if ($user) {
            return $user;
        }

        $safeEmail = addslashes($email);
        $rows = $this->getObjects(1, "LOWER(`email`) = '$safeEmail'", array('id' => 'ASC'), 1);
        if ($rows && is_array($rows) && !empty($rows[0])) {
            return $rows[0];
        }

        return '';
    }
    function getByPhone($phone) { return $this->getObject($phone, 'phone'); }

    function getByVerifyToken($token)
    {
        $token = trim((string)$token);
        if ($token === '') {
            return '';
        }
        $safeToken = addslashes($token);
        $rows = $this->getObjects(1, "`verify_token` = '$safeToken'", array('id' => 'ASC'), 1);
        if ($rows && is_array($rows) && !empty($rows[0])) {
            return $rows[0];
        }
        return '';
    }

    function getByRole($role, $page = 1) {
        $safeRole = addslashes((string)$role);
        return $this->getObjects($page, "`role` = '$safeRole' AND `is_active` = 1");
    }

    function getIdFromSlug($slug = '')
    {
        $slug = addslashes((string)$slug);
        if ($slug === '') return 0;
        $result = $this->select('id', "`slug` = '$slug'");
        if ($result && isset($result[0]['id'])) return (int)$result[0]['id'];
        return 0;
    }

    function checkDuplicate($value = '', $key = 'slug', $condition = '')
    {
        $value = addslashes((string)$value);
        if ($value === '') return 0;
        $result = $this->select("`$key`", "`$key` = '$value'" . ($condition ? " AND $condition" : ''));
        if ($result) return 1;
        return 0;
    }

    function cleanTrash() {
        $result = $this->delete("`is_active` = 0");
        if($result) return 1;
        return 0;
    }

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE) {
        $rows = $this->countItems('id', $condition);
        if($rows) {
            $pages = ceil($rows/DEFAULT_ADMIN_ROWS_PER_PAGE);
            return array('rows'=>$rows,'pages'=>$pages);
        }
        return 0;
    }

}
