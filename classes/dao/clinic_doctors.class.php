<?php

/*************************************************************************
 * Class ClinicDoctors
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: clinic_doctors
 *************************************************************************/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctorinfo.class.php');

class ClinicDoctors extends Model
{
    var $store_id;
    var $table;
    var $_db;
    var $_bioEnColumnExists;

    function __construct($store_id = 0, $database = '')
    {
        $this->store_id = $store_id;

        if (!$database) {
            global $db;
            $this->_db = $db;
        } else {
            $this->_db = $database;
        }

        $this->table = $this->resolveTableName('doctors');
        $this->_bioEnColumnExists = null;

        try {
            $this->ensureBioEnColumn();
        } catch (Exception $e) {
            error_log('[ClinicDoctors] schema: ' . $e->getMessage());
        }
    }

    function resolveTableName($baseName)
    {
        return 'clinic_' . $baseName;
    }

    function ensureBioEnColumn()
    {
        static $ensured = false;

        if ($ensured || !$this->_db) {
            return;
        }

        $ensured = true;

        try {
            if (!function_exists('clinicAllowRuntimeSchemaChanges') || !clinicAllowRuntimeSchemaChanges()) {
                return;
            }

            $t = '`' . str_replace('`', '', $this->table) . '`';
            $this->_db->query("ALTER TABLE {$t} ADD COLUMN `bio_en` TEXT NULL AFTER `bio`");
        } catch (Exception $e) {
           
        }
    }

    function hasBioEnColumn()
    {
        if ($this->_bioEnColumnExists !== null) {
            return $this->_bioEnColumnExists;
        }

        $this->_bioEnColumnExists = false;

        try {
            $qr = @$this->_db->query("SHOW COLUMNS FROM `{$this->table}` LIKE 'bio_en'");

            if ($qr && $this->_db->numRows($qr) > 0) {
                $this->_bioEnColumnExists = true;
            }

            if ($qr) {
                $this->_db->freeResult($qr);
            }
        } catch (Throwable $e) {
            error_log('[ClinicDoctors] hasBioEnColumn: ' . $e->getMessage());
        }

        return $this->_bioEnColumnExists;
    }

    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $value = addslashes((string)$value);
        $key = preg_match('/^[a-zA-Z0-9_]+$/', (string)$key) ? $key : 'id';

        $result = $this->select('*', "`$key` = '$value' AND ($condition)");

        if ($result) {
            return new ClinicDoctorInfo(
                isset($result[0]['user_id']) ? $result[0]['user_id'] : 0,
                isset($result[0]['clinic_id']) ? $result[0]['clinic_id'] : 0,
                isset($result[0]['doctor_code']) ? $result[0]['doctor_code'] : '',
                isset($result[0]['full_name']) ? $result[0]['full_name'] : '',
                isset($result[0]['specialty']) ? $result[0]['specialty'] : '',
                isset($result[0]['license_number']) ? $result[0]['license_number'] : '',
                isset($result[0]['is_active']) ? $result[0]['is_active'] : 1,
                isset($result[0]['created_by']) ? $result[0]['created_by'] : 0,
                isset($result[0]['created_at']) ? $result[0]['created_at'] : '',
                isset($result[0]['slug']) ? $result[0]['slug'] : '',
                isset($result[0]['id']) ? $result[0]['id'] : 0,
                isset($result[0]['degree']) ? $result[0]['degree'] : '',
                isset($result[0]['avatar']) ? $result[0]['avatar'] : '',
                isset($result[0]['bio']) ? $result[0]['bio'] : '',
                $this->hasBioEnColumn() ? (isset($result[0]['bio_en']) ? $result[0]['bio_en'] : '') : ''
            );
        }

        return 0;
    }

    function getObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        if (!$page) {
            $page = 1;
        }

        $page = (int)$page;
        $items_per_page = (int)$items_per_page;

        if ($page <= 0) {
            $page = 1;
        }

        if ($items_per_page <= 0) {
            $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
        }

        $start = ($page - 1) * $items_per_page;

        $results = $this->select('*', $condition, $sort, $start, $items_per_page);

        if ($results) {
            $objects = array();

            foreach ($results as $result) {
                $objects[] = new ClinicDoctorInfo(
                    isset($result['user_id']) ? $result['user_id'] : 0,
                    isset($result['clinic_id']) ? $result['clinic_id'] : 0,
                    isset($result['doctor_code']) ? $result['doctor_code'] : '',
                    isset($result['full_name']) ? $result['full_name'] : '',
                    isset($result['specialty']) ? $result['specialty'] : '',
                    isset($result['license_number']) ? $result['license_number'] : '',
                    isset($result['is_active']) ? $result['is_active'] : 1,
                    isset($result['created_by']) ? $result['created_by'] : 0,
                    isset($result['created_at']) ? $result['created_at'] : '',
                    isset($result['slug']) ? $result['slug'] : '',
                    isset($result['id']) ? $result['id'] : 0,
                    isset($result['degree']) ? $result['degree'] : '',
                    isset($result['avatar']) ? $result['avatar'] : '',
                    isset($result['bio']) ? $result['bio'] : '',
                    $this->hasBioEnColumn() ? (isset($result['bio_en']) ? $result['bio_en'] : '') : ''
                );
            }

            return $objects;
        }

        return 0;
    }

    function normalizeFields($fields, $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }

        if (!is_array($fields) || !$fields) {
            return array();
        }

        if (array_key_exists($key, $fields) && (
            $fields[$key] === '' ||
            $fields[$key] === '0' ||
            $fields[$key] === 0 ||
            $fields[$key] === null
        )) {
            unset($fields[$key]);
        }

       
        if (array_key_exists('license_number', $fields)) {
            unset($fields['license_number']);
        }

        
        if (!$this->hasBioEnColumn() && array_key_exists('bio_en', $fields)) {
            unset($fields['bio_en']);
        }

        return $fields;
    }

    function addData($fields, $key = 'id')
    {
        $fields = $this->normalizeFields($fields, $key);

        if (!$fields) {
            return 0;
        }

        $result = $this->add($fields, $key, 'NULL');

        if ($result) {
            return $result;
        }

        return 0;
    }

    function updateData($fields, $value = '', $key = 'id')
    {
        $fields = $this->normalizeFields($fields, $key);

        if (!$fields) {
            return 0;
        }

        if (array_key_exists($key, $fields)) {
            unset($fields[$key]);
        }

        $value = addslashes((string)$value);
        $key = preg_match('/^[a-zA-Z0-9_]+$/', (string)$key) ? $key : 'id';

        $result = $this->update($fields, "`$key` = '$value'");

        if ($result) {
            return $result;
        }

        return 0;
    }

    function changeStatus($id = 0, $status = '', $condition = '')
    {
        $id = (int)$id;

        if (!$id) {
            return 0;
        }

        $status = (int)$status;

        if ($this->update(array('is_active' => $status), "`id` = '$id'" . ($condition ? " AND $condition" : ""))) {
            return 1;
        }

        return 0;
    }

    function getByUserId($user_id)
    {
        return $this->getObject((int)$user_id, 'user_id');
    }

    function getByClinic($clinic_id, $page = 1)
    {
        $clinic_id = (int)$clinic_id;
        return $this->getObjects($page, "`clinic_id` = '$clinic_id' AND `is_active` = 1");
    }

    function getIdFromSlug($slug = '')
    {
        $slug = trim((string)$slug);

        if ($slug === '') {
            return 0;
        }

        $slug = addslashes($slug);

        $result = $this->select('id', "`slug` = '$slug'");

        if ($result) {
            return (int)$result[0]['id'];
        }

        return 0;
    }

    function checkDuplicate($value = '', $key = 'slug', $condition = '')
    {
        $value = addslashes((string)$value);
        $key = preg_match('/^[a-zA-Z0-9_]+$/', (string)$key) ? $key : 'slug';

        $result = $this->select("`$key`", "`$key` = '$value'" . ($condition ? " AND $condition" : ''));

        if ($result) {
            return 1;
        }

        return 0;
    }

    
    function ensureProfileForUser($clinicUserId)
    {
        $clinicUserId = (int)$clinicUserId;

        if ($clinicUserId <= 0 || !defined('ROOT_PATH')) {
            return 0;
        }

        $existing = $this->getByUserId($clinicUserId);

        if ($existing && is_object($existing) && (int)$existing->getId() > 0) {
            return (int)$existing->getId();
        }

        include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

        $usersDao = new ClinicUsers();
        $user = $usersDao->getObject($clinicUserId);

        if (!$user || !is_object($user)) {
            return 0;
        }

        $role = strtolower(trim((string)$user->getRole()));

        if ($role !== 'doctor') {
            return 0;
        }

        $fullName = trim((string)$user->getFullName());

        if ($fullName === '') {
            $fullName = 'Bac si #' . $clinicUserId;
        }

        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');

        $textFilter = new TextFilter();
        $slug = $textFilter->urlize($fullName, false, '-');

        if ($slug === '') {
            $slug = 'bac-si-' . $clinicUserId;
        }

        $baseSlug = $slug;
        $i = 0;

        while ($this->checkDuplicate($slug, 'slug', '')) {
            $i++;
            $slug = $baseSlug . '-' . $i;
        }

        $code = 'BS-' . str_pad((string)$clinicUserId, 6, '0', STR_PAD_LEFT);

        $doctorFields = array(
            'user_id' => $clinicUserId,
            'clinic_id' => 0,
            'doctor_code' => $code,
            'full_name' => $fullName,
            'specialty' => '',
            'degree' => '',
            'avatar' => '',
            'bio' => '',
            'slug' => $slug,
            'is_active' => ((int)$user->getIsActive() === 1 ? 1 : 0),
            'created_by' => 0,
            'created_at' => date('Y-m-d H:i:s')
        );

        $newDoctorId = $this->addData($doctorFields);

        return $newDoctorId ? (int)$newDoctorId : 0;
    }

    function cleanTrash()
    {
        $result = $this->delete("`is_active` = 0");

        if ($result) {
            return 1;
        }

        return 0;
    }

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        $items_per_page = (int)$items_per_page;

        if ($items_per_page <= 0) {
            $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
        }

        $rows = (int)$this->countItems('id', $condition);

        if ($rows > 0) {
            $pages = ceil($rows / $items_per_page);
            return array('rows' => $rows, 'pages' => $pages);
        }

        return array('rows' => 0, 'pages' => 1);
    }

    function getDegreeIdByDoctorId($doctorId)
{
    $doctorId = (int)$doctorId;

    if ($doctorId <= 0) {
        return 0;
    }

    $rows = $this->select(
        'degree_id',
        "`id` = '$doctorId'",
        array(),
        0,
        1
    );

    if ($rows && isset($rows[0]['degree_id'])) {
        return (int)$rows[0]['degree_id'];
    }

    return 0;
}
}