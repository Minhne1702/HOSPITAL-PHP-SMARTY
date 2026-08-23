<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicPublicHolidays
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_public_holidays
 ***/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_publicholidayinfo.class.php');

class ClinicPublicHolidays extends Model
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
        } else {
            $this->_db = $database;
        }
        $this->table = 'clinic_public_holidays';
        try {
            $this->ensureSlugColumn();
        } catch (Exception $e) {
            error_log('[ClinicPublicHolidays] schema: ' . $e->getMessage());
        }
    }

    function ensureSlugColumn()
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
            $this->_db->query("ALTER TABLE {$t} ADD COLUMN `slug` VARCHAR(255) NOT NULL DEFAULT '' AFTER `title`");
        } catch (Exception $e) {
        }
    }

    /** @return ClinicPublicHolidayInfo|string Empty string nếu không có. */
    function getByMonthDay($month, $day)
    {
        $month = (int)$month;
        $day   = (int)$day;
        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return '';
        }
        $res = $this->select(
            '*',
            "`holiday_month` = '" . $month . "' AND `holiday_day` = '" . $day . "'",
            array(),
            0,
            1
        );
        if (!$res || !isset($res[0])) {
            return '';
        }

        return $this->rowToInfo($res[0]);
    }

    /**
     * So khớp lịch cụ thể (Y-m-d) với ngày-tháng lưu trong DB — không phụ thuộc năm.
     *
     * @return ClinicPublicHolidayInfo|string Empty string nếu không có.
     */
    function getByDate($dateYmd)
    {
        $dateYmd = trim((string)$dateYmd);
        if ($dateYmd === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateYmd, $parts)) {
            return '';
        }
        $mon = (int)$parts[2];
        $day = (int)$parts[3];

        return $this->getByMonthDay($mon, $day);
    }

    /** @return ClinicPublicHolidayInfo */
    function rowToInfo(array $r)
    {
        return new ClinicPublicHolidayInfo(
            isset($r['holiday_month']) ? (int)$r['holiday_month'] : 1,
            isset($r['holiday_day']) ? (int)$r['holiday_day'] : 1,
            isset($r['title']) ? $r['title'] : '',
            isset($r['is_active']) ? $r['is_active'] : 1,
            isset($r['created_at']) ? $r['created_at'] : '',
            isset($r['id']) ? (int)$r['id'] : 0,
            isset($r['slug']) ? $r['slug'] : ''
        );
    }

    /** @return ClinicPublicHolidayInfo[]|string */
    function listAllDesc($limit = 500)
    {
        $results = $this->select(
            '*',
            '1>0',
            array('holiday_month' => 'ASC', 'holiday_day' => 'ASC', 'id' => 'ASC'),
            0,
            $limit
        );
        if (!$results) {
            return '';
        }
        $objects = array();
        foreach ($results as $r) {
            $objects[] = $this->rowToInfo($r);
        }

        return $objects;
    }

    function addData($fields, $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }
        if (!is_array($fields) || !$fields) return 0;

        if (array_key_exists($key, $fields) && ($fields[$key] === '' || $fields[$key] === '0' || $fields[$key] === 0 || $fields[$key] === null)) {
            unset($fields[$key]);
        }

        $result = $this->add($fields, $key, 'NULL');
        if ($result) return $result;
        return 0;
    }

    function updateData($fields, $value = '', $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }
        if (!is_array($fields) || !$fields) return 0;

        if (array_key_exists($key, $fields)) {
            unset($fields[$key]);
        }

        $result = $this->update($fields, "`$key` = '$value'");
        if ($result) return $result;
        return 0;
    }

    function getIdFromSlug($slug = '')
    {
        if (!$slug) return 0;
        $result = $this->select('id', "`slug` = '$slug'");
        if ($result) return (int)$result[0]['id'];
        return 0;
    }

    function checkDuplicate($value = '', $key = 'slug', $condition = '')
    {
        $result = $this->select("`$key`", "`$key` = '$value'" . ($condition ? " AND $condition" : ''));
        if ($result) return 1;
        return 0;
    }

    function cleanTrash()
{
    $result = $this->delete("is_active = -1");
    if ($result) return 1;
    return 0;
}

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        $rows = $this->countItems('id', $condition);
        if ($rows) {
            $pages = ceil($rows / DEFAULT_ADMIN_ROWS_PER_PAGE);
            return array('rows' => $rows, 'pages' => $pages);
        }
        return 0;
    }
}
