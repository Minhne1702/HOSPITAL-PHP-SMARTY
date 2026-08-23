<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicSpecialtys
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_specialties
 ***/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_specialtyinfo.class.php');

class ClinicSpecialtys extends Model
{
    var $store_id;
    var $table;
    var $_db;
    /** @var bool|null null = not probed */
    var $_codeColumnExists;
    /** @var bool|null null = not probed */
    var $_nameEnColumnExists;
    /** @var bool|null null = id không AUTO_INCREMENT → cần gán id thủ công */
    var $_idColumnAutoIncrement;

    function __construct($store_id = 0, $database = '')
    {
        $this->store_id = $store_id;

        if (!$database) {
            global $db;
            $this->_db = $db;
        } else $this->_db = $database;

        $this->table = $this->resolveSpecialtiesTableName();
        $this->_codeColumnExists = null;
        $this->_nameEnColumnExists = null;
        $this->_idColumnAutoIncrement = null;
        try {
            $this->ensureNameEnColumn();
        } catch (Exception $e) {
            error_log('[ClinicSpecialtys] schema: ' . $e->getMessage());
        }
    }

    /** Bổ sung cột name_en — an toàn gọi nhiều lần. */
    function ensureNameEnColumn()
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
            $this->_db->query("ALTER TABLE {$t} ADD COLUMN `name_en` VARCHAR(255) NOT NULL DEFAULT '' AFTER `name`");
        } catch (Exception $e) {
            // Column already exists or not allowed
        }
    }

    /** Kiểm tra cột name_en có tồn tại không. */
    function hasNameEnColumn()
    {
        if ($this->_nameEnColumnExists !== null) {
            return $this->_nameEnColumnExists;
        }
        $this->_nameEnColumnExists = false;
        try {
            $qr = @$this->_db->query("SHOW COLUMNS FROM `{$this->table}` LIKE 'name_en'");
            if ($qr && $this->_db->numRows($qr) > 0) {
                $this->_nameEnColumnExists = true;
            }
            if ($qr) {
                $this->_db->freeResult($qr);
            }
        } catch (Throwable $e) {
            error_log('[ClinicSpecialtys] hasNameEnColumn: ' . $e->getMessage());
        }
        return $this->_nameEnColumnExists;
    }

    /**
     * Lấy tên chuyên khoa theo ngôn ngữ.
     * @param string $nameVN Tên tiếng Việt
     * @param string $nameEN Tên tiếng Anh (từ DB)
     * @param string $lang Ngôn ngữ ('vn' hoặc 'en')
     * @return string
     */
    function getTranslatedName($nameVN, $nameEN, $lang = 'vn')
    {
        if ($lang === 'en' && trim((string)$nameEN) !== '') {
            return trim((string)$nameEN);
        }
        return trim((string)$nameVN);
    }

    /**
     * Chuẩn dự án: clinic_specialties. Fallback: specialties.
     * Dùng INFORMATION_SCHEMA (tránh SHOW TABLES + num_rows / phân biệt hoa thương sai),
     */
    function resolveSpecialtiesTableName()
    {
        static $cachedName = null;
        if ($cachedName !== null) {
            return $cachedName;
        }
        $cachedName = 'clinic_specialties';
        try {
            $sql = "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() "
                . "AND LOWER(TABLE_NAME) IN ('clinic_specialties','specialties')";
            $qr = @$this->_db->query($sql);
            $byLower = array();
            if ($qr) {
                while (($row = $this->_db->fetchRow($qr))) {
                    if (!empty($row[0])) {
                        $byLower[strtolower((string)$row[0])] = (string)$row[0];
                    }
                }
                @$this->_db->freeResult($qr);
            }
            if (!empty($byLower['clinic_specialties'])) {
                $cachedName = $byLower['clinic_specialties'];
                return $cachedName;
            }
            if (!empty($byLower['specialties'])) {
                $cachedName = $byLower['specialties'];
                return $cachedName;
            }
        } catch (Throwable $e) {
            error_log('[ClinicSpecialtys] resolve (schema): ' . $e->getMessage());
        }
        try {
            foreach (array('clinic_specialties', 'specialties') as $candidate) {
                $safe = preg_replace('/[^A-Za-z0-9_]/', '', $candidate);
                $qr = @$this->_db->query('SHOW TABLES LIKE \'' . addslashes($safe) . '\'');
                if ($qr) {
                    $row = $this->_db->fetchRow($qr);
                    @$this->_db->freeResult($qr);
                    if ($row) {
                        $cachedName = $safe;

                        return $cachedName;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[ClinicSpecialtys] resolve (show): ' . $e->getMessage());
        }

        return $cachedName;
    }

    /**
     * Một số bản triển khai DB không có cột `code` — tránh INSERT/UPDATE/WHERE lỗi.
     */
    function hasCodeColumn()
    {
        if ($this->_codeColumnExists !== null) {
            return $this->_codeColumnExists;
        }
        $this->_codeColumnExists = false;
        try {
            $qr = @$this->_db->query("SHOW COLUMNS FROM `{$this->table}` LIKE 'code'");
            if ($qr && $this->_db->numRows($qr) > 0) {
                $this->_codeColumnExists = true;
            }
            if ($qr) {
                $this->_db->freeResult($qr);
            }
        } catch (Throwable $e) {
            error_log('[ClinicSpecialtys] hasCodeColumn: ' . $e->getMessage());
        }

        return $this->_codeColumnExists;
    }

    /**
     * Một số DB tạo cột id NOT NULL nhưng quên AUTO_INCREMENT → INSERT không gửi id sẽ lỗi.
     */
    function idColumnUsesAutoIncrement()
    {
        if ($this->_idColumnAutoIncrement !== null) {
            return $this->_idColumnAutoIncrement;
        }
        $this->_idColumnAutoIncrement = true;
        try {
            $qr = @$this->_db->query("SHOW COLUMNS FROM `{$this->table}` WHERE Field = 'id'");
            if ($qr && ($row = $this->_db->fetchArray($qr, 1))) {
                $extra = strtolower(trim((string)($row['Extra'] ?? '')));
                $this->_idColumnAutoIncrement = (strpos($extra, 'auto_increment') !== false);
            }
            if ($qr) {
                $this->_db->freeResult($qr);
            }
        } catch (Throwable $e) {
            error_log('[ClinicSpecialtys] idColumnUsesAutoIncrement: ' . $e->getMessage());
        }

        return $this->_idColumnAutoIncrement;
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            $nameEn = $this->hasNameEnColumn() ? ($result[0]['name_en'] ?? '') : '';
            return new ClinicSpecialtyInfo(
                $result[0]['code'] ?? '',
                $result[0]['name'],
                $result[0]['description'],
                '',
                '',
                0,
                $result[0]['is_active'],
                $result[0]['created_at'],
                $result[0]['updated_at'],
                $result[0]['slug'] ?? '',
                $result[0]['id'],
                $nameEn
            );
        }
        return '';
    }

    /**
     * getObject kèm name_en — trả về mảng có thêm 'name_en'.
     */
    function getObjectWithTranslation($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            $row = $result[0];
            $row['name_en'] = $this->hasNameEnColumn() ? ($row['name_en'] ?? '') : '';
            return $row;
        }
        return '';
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
                $nameEn = $this->hasNameEnColumn() ? ($result['name_en'] ?? '') : '';
                $obj = new ClinicSpecialtyInfo(
                    $result['code'] ?? '',
                    $result['name'],
                    $result['description'],
                    '',
                    '',
                    0,
                    $result['is_active'],
                    $result['created_at'],
                    $result['updated_at'],
                    $result['slug'] ?? '',
                    $result['id'],
                    $nameEn
                );
                $objects[] = $obj;
            }
            return $objects;
        }
        return '';
    }

    function getLocalizedNameByName($name, $lang = 'vn')
    {
        $name = trim((string)$name);
        if ($name === '') {
            return $name;
        }
        if ($lang !== 'en') return $name;

        try {
            $rows = $this->select('*', "`name` = '" . addslashes($name) . "' AND `is_active` = 1", array(), 0, 1);
            if ($rows && isset($rows[0])) {
                $nameEn = $this->hasNameEnColumn() ? trim((string)($rows[0]['name_en'] ?? '')) : '';
                if ($nameEn !== '') {
                    return $nameEn;
                }
            }
        } catch (Throwable $e) {
            error_log('[ClinicSpecialtys] getLocalizedNameByName: ' . $e->getMessage());
        }

        return $name;
    }

    /**
     * Lấy danh sách chuyên khoa kèm name_en dưới dạng mảng raw.
     * Tiện cho việc dịch thuật mà không cần tạo object.
     */
    function getRawObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        if (!$page) $page = 1;
        $start = ($page - 1) * $items_per_page;
        $results = $this->select('*', "$condition", $sort, $start, $items_per_page);
        if ($results) {
            $hasNameEn = $this->hasNameEnColumn();
            foreach ($results as &$result) {
                $result['name_en'] = $hasNameEn ? ($result['name_en'] ?? '') : '';
            }
            return $results;
        }
        return '';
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
        $data = $fields;

        if (array_key_exists($key, $data) && ($data[$key] === '' || $data[$key] === '0' || $data[$key] === 0 || $data[$key] === null)) {
            unset($data[$key]);
        }

        if (!$this->hasCodeColumn() && array_key_exists('code', $data)) {
            unset($data['code']);
        }
        if (!$this->hasNameEnColumn() && array_key_exists('name_en', $data)) {
            unset($data['name_en']);
        }

        if (!$this->idColumnUsesAutoIncrement()) {
            $maxRow = $this->select('COALESCE(MAX(`id`),0) AS next_base', '1=1');
            $nb = 0;
            if ($maxRow && is_array($maxRow[0])) {
                $r0 = $maxRow[0];
                if (array_key_exists('next_base', $r0)) {
                    $nb = (int)$r0['next_base'];
                } elseif (isset($r0[0])) {
                    $nb = (int)$r0[0];
                }
            }
            $data['id'] = $nb + 1;
            return $this->add($data, 'id', -1);
        }

        $result = $this->add($data, $key, 'NULL');
        if ($result) return $result;
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * update
     *-----------------------------------------------------------------------*/
    function update($data = array(), $condition = '')
    {
        if (!$this->hasCodeColumn() && is_array($data) && array_key_exists('code', $data)) {
            unset($data['code']);
        }
        if (!$this->hasNameEnColumn() && is_array($data) && array_key_exists('name_en', $data)) {
            unset($data['name_en']);
        }
        return parent::update($data, $condition);
    }

    /*-----------------------------------------------------------------------*
     * delete
     *-----------------------------------------------------------------------*/
    function delete($value = '0', $key = 'id')
    {
        return parent::delete("`$key` = '$value'");
    }

    function getSpecialtyIdBySlug($slug) {
        $result = $this->select('id', "`slug` = '" . addslashes($slug) . "'");
        if ($result) return (int)$result[0]['id'];
        return 0;
    }

    function checkDuplicate($value = '', $key = 'slug', $condition = '1>0') {
        $result = $this->select("`$key`", "($condition) AND `$key` = '" . addslashes($value) . "'");
        if ($result) return 1;
        return 0;
    }

    function getIdFromSlug($slug) {
        $result = $this->select('id', "`slug` = '" . addslashes($slug) . "'");
        if ($result) return (int)$result[0]['id'];
        return 0;
    }

    function cleanTrash()
    {
        $result = $this->delete("is_active = 0");
        if ($result) return 1;
        return 0;
    }

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        $rows = $this->countItems('id', $condition);
        if ($rows) {
            $pages = ceil($rows / $items_per_page);
            return array('rows' => $rows, 'pages' => $pages);
        }
        return 0;
    }
}
