<?php

/*************************************************************************
 * Class ClinicPatients
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: patients
 *************************************************************************/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');

class ClinicPatients extends Model
{
    var $store_id;
    var $table;
    var $_db;

    function __construct($store_id = 0, $database = '')
    {
        $this->store_id = $store_id;

        if (!$database) {
            global $db;
            $this->_db = $db;
        } else $this->_db = $database;

        $this->table =  "clinic_patients";
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicPatientInfo(
                $result[0]['user_id'],
                $result[0]['cccd'],
                $result[0]['full_name'],
                $result[0]['birth_date'],
                $result[0]['gender'],
                $result[0]['bhyt_code'],
                $result[0]['phone'],
                $result[0]['email'],
                $result[0]['address'],
                $result[0]['medical_history'],
                $result[0]['drug_allergies'],
                $result[0]['is_active'],
                $result[0]['created_by'],
                $result[0]['created_at'],
                $result[0]['slug'],
                $result[0]['id']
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
                $objects[] = new ClinicPatientInfo(
                    $result['user_id'],
                    $result['cccd'],
                    $result['full_name'],
                    $result['birth_date'],
                    $result['gender'],
                    $result['bhyt_code'],
                    $result['phone'],
                    $result['email'],
                    $result['address'],
                    $result['medical_history'],
                    $result['drug_allergies'],
                    $result['is_active'],
                    $result['created_by'],
                    $result['created_at'],
                    $result['slug'],
                    $result['id']
                );
            }
                return $objects;
        }
        return 0;
    }
    /**
     * Cột UNIQUE trên DB: giá trị '' bị MySQL coi là trùng nhau giữa nhiều dòng → dùng NULL khi không nhập CCCD.
     */
    protected function normalizedCccdForDb($raw)
    {
        $t = trim((string)$raw);

        return $t !== '' ? $t : null;
    }

    /*-----------------------------------------------------------------------*
     * addData
     *-----------------------------------------------------------------------*/
    function addData($fields, $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }
        if (!is_array($fields) || !$fields) return 0;

        if (array_key_exists($key, $fields) && ($fields[$key] === '' || $fields[$key] === '0' || $fields[$key] === 0 || $fields[$key] === null)) {
            unset($fields[$key]);
        }
        if (array_key_exists('cccd', $fields)) {
            $fields['cccd'] = $this->normalizedCccdForDb($fields['cccd']);
        }

        $result = $this->add($fields, $key, 'NULL');
        if ($result) return $result;
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * updateData
     *-----------------------------------------------------------------------*/
    function updateData($fields, $value = '', $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }
        if (!is_array($fields) || !$fields) return 0;

        if (array_key_exists($key, $fields)) {
            unset($fields[$key]);
        }
        if (array_key_exists('cccd', $fields)) {
            $fields['cccd'] = $this->normalizedCccdForDb($fields['cccd']);
        }

        $result = $this->update($fields, "`$key` = '$value'");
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

    function getByCCCD($cccd) {
        if (!$cccd) return '';
        return $this->getObject($cccd, 'cccd');
    }
    function getByPhone($phone) { return $this->getObject($phone, 'phone'); }

    function getIdFromSlug($slug = '')
    {
        if (!$slug) return 0;
        $result = $this->select('id', "`slug` = '$slug'");
        if ($result) return $result[0]['id'];
        return 0;
    }

    function checkDuplicate($value = '', $key = 'slug', $condition = '')
    {
        $result = $this->select("`$key`", "`$key` = '$value'" . ($condition ? " AND $condition" : ''));
        if ($result) return 1;
        return 0;
    }

    function ensureProfileForUser($clinicUserId, $birthDate = '', $gender = '')
    {
        $clinicUserId = (int)$clinicUserId;
        if ($clinicUserId <= 0 || !defined('ROOT_PATH')) return 0;

        $existing = $this->getObject($clinicUserId, 'user_id');
        if ($existing && is_object($existing) && (int)$existing->getId() > 0) {
            return (int)$existing->getId();
        }

        include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
        $usersDao = new ClinicUsers();
        $user = $usersDao->getObject($clinicUserId);
        if (!$user || !is_object($user)) return 0;

        $role = strtolower(trim((string)$user->getRole()));
        if (defined('CLINIC_ROLE_PHARMACY_ALIAS') && $role === CLINIC_ROLE_PHARMACY_ALIAS) {
            $role = CLINIC_ROLE_PHARMACIST;
        }
        if (!defined('CLINIC_ROLE_PATIENT') || $role !== CLINIC_ROLE_PATIENT) return 0;

        $fullName = trim((string)$user->getFullName());
        if ($fullName === '') $fullName = 'Patient #' . $clinicUserId;

        $gender = in_array($gender, array(CLINIC_GENDER_MALE, CLINIC_GENDER_FEMALE, CLINIC_GENDER_OTHER), true)
            ? $gender
            : '';

        $birthDate = trim((string)$birthDate);

        if ($birthDate === '' || strtotime($birthDate) === false) {
            $birthDate = null;
        } else {
            $birthDate = date('Y-m-d', strtotime($birthDate));
        }

        $info = new ClinicPatientInfo(
            $clinicUserId,
            '',
            $fullName,
            $birthDate,
            $gender,
            '',
            trim((string)$user->getPhone()),
            trim((string)$user->getEmail()),
            '',
            '',
            '',
            (int)$user->getIsActive() === 1 ? 1 : 0,
            0,
            date('Y-m-d H:i:s'),
            ''
        );

        $newId = $this->addData($info);
        return $newId ? (int)$newId : 0;
    }

    function search($keyword, $page = 1) {
        $kw = addslashes($keyword);
        $cond = "(`full_name` LIKE '%$kw%' OR `cccd` LIKE '%$kw%' OR `phone` LIKE '%$kw%') AND `is_active` = 1";
        return $this->getObjects($page, $cond);
    }

    function cleanTrash() {
        $result = $this->delete("`is_active` = 0");
        if($result) return 1;
        return 0;
    }

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE) {
        $rows = $this->countItems('id', $condition);
        if($rows) {
            $pages = ceil($rows / $items_per_page);
            return array('rows'=>$rows,'pages'=>$pages);
        }
        return 0;
    }

}
