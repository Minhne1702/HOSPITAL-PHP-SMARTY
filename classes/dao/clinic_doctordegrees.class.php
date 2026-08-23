<?php

/*************************************************************************
 * Class ClinicDoctorDegrees
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: clinic_doctor_degrees
 *************************************************************************/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegreeinfo.class.php');

class ClinicDoctorDegrees extends Model
{
    var $store_id;
    var $table;
    var $_db;
    /** @var bool|null null = not probed */
    var $_nameEnColumnExists;

    function __construct($store_id = 0, $database = '')
    {
        $this->store_id = $store_id;

        if (!$database) {
            global $db;
            $this->_db = $db;
        } else {
            $this->_db = $database;
        }

        $this->table = $this->resolveTableName('doctor_degrees');
        $this->_nameEnColumnExists = null;
        try {
            $this->ensureConsultPriceColumnsExtended();
            $this->ensureNameEnColumn();
            $this->ensureSlugColumn();
            $this->ensureDoctorDegreesDedupedByName();
            $this->ensureDoctorDegreesUniqueNameIndex();
        } catch (Exception $e) {
            error_log('[ClinicDoctorDegrees] schema: ' . $e->getMessage());
        }
    }

    /** Bổ sung cột slug — an toàn gọi nhiều lần. */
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
            $this->_db->query("ALTER TABLE {$t} ADD COLUMN `slug` VARCHAR(255) NOT NULL DEFAULT '' AFTER `name_en`");
        } catch (Exception $e) {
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
            error_log('[ClinicDoctorDegrees] hasNameEnColumn: ' . $e->getMessage());
        }
        return $this->_nameEnColumnExists;
    }

    /**
     * Lấy tên học vị theo ngôn ngữ.
     */
    function getTranslatedName($nameVN, $nameEN, $lang = 'vn')
    {
        if ($lang === 'en' && trim((string)$nameEN) !== '') {
            return trim((string)$nameEN);
        }
        return trim((string)$nameVN);
    }

    /** Bổ sung cột Giá nề / Giá lễ — an toàn gọi nhiều lần (bỏ qua lỗi cột đã có). */
    function ensureConsultPriceColumnsExtended()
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
            $this->_db->query("ALTER TABLE {$t} ADD COLUMN `price_regular_vnd` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `price_max_vnd`");
        } catch (Exception $e) {
        }
        try {
            $t = '`' . str_replace('`', '', $this->table) . '`';
            $this->_db->query("ALTER TABLE {$t} ADD COLUMN `price_holiday_vnd` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `price_regular_vnd`");
        } catch (Exception $e) {
        }
    }

    /** Chuẩn hóa tên học vị để gộp bản ghi trùng (khoảng trắng đầu/cuối, nhiều space). */
    function normalizeDegreeNameKey($name)
    {
        $name = trim((string)$name);
        if ($name === '') {
            return '';
        }
        $name = (string)preg_replace('/[\x{200B}\x{200C}\x{200D}\x{FEFF}]/u', '', $name);
        return (string)preg_replace('/\s+/u', ' ', trim($name));
    }

    /**
     * Trong nội dung ngoặc: «GS.BS» → «GS, BS» (đồng bộ ghi dấu chấm / dấu phẩy).
     * Không đổi dạng «*.HS» (vd. GS.HS) để không lẫn hạng Viện sĩ.
     */
    public static function feeTableNormalizeParenInnerDots($subject)
    {
        return (string)preg_replace_callback('/\(([^)]+)\)/u', array(__CLASS__, 'feeTableParenInnerDotCallback'), $subject);
    }

    /**
     * @param array<int, string> $m
     * @return string
     */
    public static function feeTableParenInnerDotCallback($m)
    {
        $inner = isset($m[1]) ? trim((string)$m[1]) : '';
        if ($inner === '') {
            return '()';
        }
        $inner = (string)preg_replace('/\x{FF0E}/u', '.', $inner);

        // Viện sĩ: *.HS — giữ nội dung ngoặc (vd. GS.HS)
        if (preg_match('/\.HS\s*$/iu', $inner)) {
            return '(' . trim((string)preg_replace('/\s+/u', ' ', $inner)) . ')';
        }
        $out = preg_replace('/\s*\.\s*/u', ', ', $inner);
        $out = preg_replace('/\s*,\s*/u', ', ', $out);
        $out = trim((string)preg_replace('/\s+/u', ' ', $out));
        return '(' . $out . ')';
    }

    /**
     * Chuẩn một «mức» phí trong bảng — gộp DB + khớp picker (BS/CKI…) với tên đầy đủ,
     * và các cách ghi tương đương (vd. «Bác sĩ CKI», «Dược sĩ (DS)»).
     *
     * @return string Chuỗi `name` mong muốn trong `clinic_doctor_degrees`
     */
    public static function feeTableCanonicalName($name)
    {
        $k = trim((string)$name);
        if ($k === '') {
            return '';
        }
        if (class_exists('Normalizer', false)) {
            $n = Normalizer::normalize($k, Normalizer::FORM_C);
            if (is_string($n) && $n !== '') {
                $k = $n;
            }
        }
        $k = (string)preg_replace('/\s+/u', ' ', $k);
        // «(GS.BS)» vs «(GS, BS)» — chuẩn dấu trong ngoặc (giữ *.HS).
        $k = self::feeTableNormalizeParenInnerDots($k);

        static $byLowerNorm = null;
        if ($byLowerNorm === null) {
            $byLowerNorm = array(
                'bác sĩ cki' => 'Bác sĩ (CKI)',
                'bác sĩ ckii' => 'Bác sĩ (CKII)',
                'bac si cki' => 'Bác sĩ (CKI)',
                'bac si ckii' => 'Bác sĩ (CKII)',
                'dược sĩ cki' => 'Dược sĩ (CKI)',
                'dược sĩ ckii' => 'Dược sĩ (CKII)',
                'duoc si cki' => 'Dược sĩ (CKI)',
                'duoc si ckii' => 'Dược sĩ (CKII)',
            );
        }
        $lk = function_exists('mb_strtolower') ? mb_strtolower($k, 'UTF-8') : strtolower($k);
        if (isset($byLowerNorm[$lk])) {
            return $byLowerNorm[$lk];
        }
        $lk1 = (string)preg_replace('/\s+/u', ' ', $lk);
        if (isset($byLowerNorm[$lk1])) {
            return $byLowerNorm[$lk1];
        }

        static $shortToLong = null;
        if ($shortToLong === null) {
            $shortToLong = array(
                'BS' => 'Bác sĩ (BS)',
                'CKI' => 'Bác sĩ (CKI)',
                'CKII' => 'Bác sĩ (CKII)',
                'ThS' => 'Thạc sĩ (ThS)',
                'TS' => 'Tiến sĩ (TS)',
                'GS' => 'Giáo sư (GS, BS)',
                'PGS' => 'Phó Giáo sư (PGS, BS)',
            );
        }

        if (isset($shortToLong[$k])) {
            return $shortToLong[$k];
        }

        // Không ngoặc: «Bác sĩ CKII» phải khớp trước «Bác sĩ CKI»
        if (preg_match('/^(?:bác|bac)\s+(?:s[iĩ]|si)\s+ckii$/iu', $k)) {
            return 'Bác sĩ (CKII)';
        }
        if (preg_match('/^(?:bác|bac)\s+(?:s[iĩ]|si)\s+cki$/iu', $k)) {
            return 'Bác sĩ (CKI)';
        }

        if (preg_match('/^Bác\s+sĩ\s+CKII$/iu', $k)) {
            return 'Bác sĩ (CKII)';
        }
        if (preg_match('/^Bác\s+sĩ\s+CKI$/iu', $k)) {
            return 'Bác sĩ (CKI)';
        }

        // Dược sĩ CKI không ngoặc (khớp CKII trước)
        if (preg_match('/^(?:dược|duoc)\s+(?:s[iĩ]|si)\s+ckii$/iu', $k)) {
            return 'Dược sĩ (CKII)';
        }
        if (preg_match('/^(?:dược|duoc)\s+(?:s[iĩ]|si)\s+cki$/iu', $k)) {
            return 'Dược sĩ (CKI)';
        }

        // Dược sĩ cử nhân — DS / BS thường dùng lẫn trong hồ sơ
        if (preg_match('/^Dược\s+sĩ\s*\(\s*DS\s*\)$/iu', $k)) {
            return 'Dược sĩ (BS)';
        }

        return $k;
    }

    /** Điểm ưu tiên khi chọn bản ghi giữ lại: có nề/lễ > chỉ min–max > id nhỏ hơn ổn định hơn. */
    /** @param array $row */
    function doctorDegreeRowKeeperScore($row)
    {
        if (!is_array($row)) {
            return array(-1, 0);
        }
        $pr = isset($row['price_regular_vnd']) ? (int)$row['price_regular_vnd'] : 0;
        $ph = isset($row['price_holiday_vnd']) ? (int)$row['price_holiday_vnd'] : 0;
        $mn = isset($row['price_min_vnd']) ? (int)$row['price_min_vnd'] : 0;
        $mx = isset($row['price_max_vnd']) ? (int)$row['price_max_vnd'] : 0;
        $id = isset($row['id']) ? (int)$row['id'] : 0;
        if ($pr > 0 || $ph > 0) {
            return array(3000000000 + $pr + $ph, -$id);
        }
        if ($mn > 0 || $mx > 0) {
            return array(2000000000 + $mn + $mx, -$id);
        }
        return array(1000000000, -$id);
    }

    /** So khớp dòng khi `usort` — không dùng closure chứa $this (tránh fatal trên PHP < 5.4). */
    /** @param mixed $a
     * @param mixed $b
     */
    function compareDegreeDedupeKeeper($a, $b)
    {
        if (!is_array($a) || !is_array($b)) {
            return 0;
        }
        $sa = $this->doctorDegreeRowKeeperScore($a);
        $sb = $this->doctorDegreeRowKeeperScore($b);
        if ($sa[0] != $sb[0]) {
            return $sb[0] > $sa[0] ? 1 : -1;
        }
        if ($sa[1] != $sb[1]) {
            return $sb[1] > $sa[1] ? 1 : -1;
        }

        return (int)$a['id'] - (int)$b['id'];
    }

    /**
     * Gộp các dòng trùng (cùng mức sau khi chuẩn hóa tên): giữ một id, xóa dư.
     * Gọi mỗi lần tạo DAO — bảng học vị nhỏ, đảm bảo mở trang là gộp lại đúng với synonym mới nhất.
     */
    function ensureDoctorDegreesDedupedByName()
    {
        if (!$this->_db) {
            return;
        }
        $all = $this->select('*', '1>0', array('id' => 'ASC'), 0, 0);
        if (!$all || !is_array($all) || count($all) < 2) {
            return;
        }
        $buckets = array();
        foreach ($all as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $key = self::feeTableCanonicalName($this->normalizeDegreeNameKey(isset($row['name']) ? $row['name'] : ''));
            if ($key === '') {
                continue;
            }
            if (!isset($buckets[$key])) {
                $buckets[$key] = array();
            }
            $buckets[$key][] = $row;
        }
        foreach ($buckets as $key => $rows) {
            if (count($rows) < 2) {
                continue;
            }
            usort($rows, array($this, 'compareDegreeDedupeKeeper'));
            $keeper = $rows[0];
            $kid = (int)$keeper['id'];
            $pr = isset($keeper['price_regular_vnd']) ? (int)$keeper['price_regular_vnd'] : 0;
            $ph = isset($keeper['price_holiday_vnd']) ? (int)$keeper['price_holiday_vnd'] : 0;
            $mn = isset($keeper['price_min_vnd']) ? (int)$keeper['price_min_vnd'] : 0;
            $mx = isset($keeper['price_max_vnd']) ? (int)$keeper['price_max_vnd'] : 0;
            $isActive = isset($keeper['is_active']) ? (int)$keeper['is_active'] : 1;
            $groupKey = isset($keeper['group_key']) ? $keeper['group_key'] : 'info';
            $createdAt = isset($keeper['created_at']) ? $keeper['created_at'] : date('Y-m-d H:i:s');
            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                if ($pr <= 0 && isset($r['price_regular_vnd']) && (int)$r['price_regular_vnd'] > 0) {
                    $pr = (int)$r['price_regular_vnd'];
                }
                if ($ph <= 0 && isset($r['price_holiday_vnd']) && (int)$r['price_holiday_vnd'] > 0) {
                    $ph = (int)$r['price_holiday_vnd'];
                }
                if ($mn <= 0 && isset($r['price_min_vnd']) && (int)$r['price_min_vnd'] > 0) {
                    $mn = (int)$r['price_min_vnd'];
                }
                if ($mx <= 0 && isset($r['price_max_vnd']) && (int)$r['price_max_vnd'] > 0) {
                    $mx = (int)$r['price_max_vnd'];
                }
                if (isset($r['is_active']) && (int)$r['is_active'] && !$isActive) {
                    $isActive = 1;
                }
            }
            if ($pr <= 0 && $ph <= 0 && ($mn > 0 || $mx > 0)) {
                $pr = $mn;
                $ph = $mx;
            }
            if ($mn <= 0 && $pr > 0) {
                $mn = $pr;
            }
            if ($mx <= 0 && $ph > 0) {
                $mx = $ph;
            }
            $delIds = array();
            for ($i = 1; $i < count($rows); $i++) {
                $delIds[] = (int)$rows[$i]['id'];
            }
            // Xóa bản ghi phụ TRƯỚC khi đổi tên keeper — nếu không, UNIQUE(name) lỗi khi keeper là
            // «Bác sĩ CKI» mà bản kia đã là «Bác sĩ (CKI)» (cùng chuẩn hóa một tên).
            foreach ($delIds as $did) {
                if ($did > 0 && $did !== $kid) {
                    $this->delete("`id` = '" . $did . "'");
                }
            }
            $this->update(
                array(
                    'name' => $key,
                    'group_key' => $groupKey,
                    'price_min_vnd' => $mn,
                    'price_max_vnd' => $mx,
                    'price_regular_vnd' => $pr,
                    'price_holiday_vnd' => $ph,
                    'is_active' => $isActive,
                    'created_at' => $createdAt,
                    'updated_at' => date('Y-m-d H:i:s'),
                ),
                "`id` = '" . $kid . "'"
            );
        }
    }

    /** Thêm UNIQUE(name) nếu chưa có — chặn trùng mới sau khi đã dedupe. */
    function ensureDoctorDegreesUniqueNameIndex()
    {
        static $idx = false;
        if ($idx || !$this->_db) {
            return;
        }
        if (!function_exists('clinicAllowRuntimeSchemaChanges') || !clinicAllowRuntimeSchemaChanges()) {
            return;
        }
        $idx = true;
        $t = str_replace('`', '', $this->table);
        $safe = '`' . $t . '`';
        // SHOW KEYS ít khi bị khóa hơn information_schema trên hosting dùng chung
        if ($this->_db->query('SHOW KEYS FROM ' . $safe)) {
            while (($r = $this->_db->fetchArray(-1, 1)) && is_array($r)) {
                $kn = isset($r['Key_name']) ? $r['Key_name'] : (isset($r['key_name']) ? $r['key_name'] : '');
                if ($kn !== '' && strcasecmp((string)$kn, 'uq_deg_name') === 0) {
                    $this->_db->freeResult();
                    return;
                }
            }
            $this->_db->freeResult();
        }
        $this->_db->query("ALTER TABLE {$safe} ADD UNIQUE KEY `uq_deg_name` (`name`)");
    }

    function resolveTableName($baseName)
    {
        return 'clinic_' . $baseName;
    }

    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicDoctorDegreeInfo(
                isset($result[0]['name']) ? $result[0]['name'] : '',
                isset($result[0]['group_key']) ? $result[0]['group_key'] : 'info',
                isset($result[0]['is_active']) ? (int)$result[0]['is_active'] : 1,
                isset($result[0]['created_at']) ? $result[0]['created_at'] : '',
                isset($result[0]['updated_at']) ? $result[0]['updated_at'] : '',
                isset($result[0]['id']) ? (int)$result[0]['id'] : 0,
                isset($result[0]['price_min_vnd']) ? (int)$result[0]['price_min_vnd'] : 0,
                isset($result[0]['price_max_vnd']) ? (int)$result[0]['price_max_vnd'] : 0,
                isset($result[0]['price_regular_vnd']) ? (int)$result[0]['price_regular_vnd'] : 0,
                isset($result[0]['price_holiday_vnd']) ? (int)$result[0]['price_holiday_vnd'] : 0,
                isset($result[0]['surcharge_percent']) ? (float)$result[0]['surcharge_percent'] : 0,
                $this->hasNameEnColumn() ? ($result[0]['name_en'] ?? '') : '',
                isset($result[0]['slug']) ? $result[0]['slug'] : ''
            );
        }
        return 0;
    }

    function getObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        if (!$page) {
            $page = 1;
        }
        $start = ($page - 1) * $items_per_page;
        $results = $this->select('*', "$condition", $sort, $start, $items_per_page);
        if ($results) {
            $objects = array();
            foreach ($results as $result) {
                $nameEn = $this->hasNameEnColumn() ? ($result['name_en'] ?? '') : '';
                $obj = new ClinicDoctorDegreeInfo(
                    isset($result['name']) ? $result['name'] : '',
                    isset($result['group_key']) ? $result['group_key'] : 'info',
                    isset($result['is_active']) ? (int)$result['is_active'] : 1,
                    isset($result['created_at']) ? $result['created_at'] : '',
                    isset($result['updated_at']) ? $result['updated_at'] : '',
                    isset($result['id']) ? (int)$result['id'] : 0,
                    isset($result['price_min_vnd']) ? (int)$result['price_min_vnd'] : 0,
                    isset($result['price_max_vnd']) ? (int)$result['price_max_vnd'] : 0,
                    isset($result['price_regular_vnd']) ? (int)$result['price_regular_vnd'] : 0,
                    isset($result['price_holiday_vnd']) ? (int)$result['price_holiday_vnd'] : 0,
                    isset($result[0]['surcharge_percent']) ? (float)$result[0]['surcharge_percent'] : 0,
                    $nameEn,
                    isset($result['slug']) ? $result['slug'] : ''
                );
                $objects[] = $obj;
            }
            return $objects;
        }
        return 0;
    }

    /**
     * Lấy danh sách học vị kèm name_en dưới dạng mảng raw.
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
        return 0;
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
        if (!$this->hasNameEnColumn() && array_key_exists('name_en', $fields)) {
            unset($fields['name_en']);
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
        if (!$this->hasNameEnColumn() && array_key_exists('name_en', $fields)) {
            unset($fields['name_en']);
        }

        $result = $this->update($fields, "`$key` = '$value'");
        if ($result) return $result;
        return 0;
    }

    function getByName($name)
    {
        $name = addslashes(trim((string)$name));
        if ($name === '') {
            return '';
        }
        return $this->getObject($name, 'name');
    }

    function getLocalizedNameByName($name, $lang = 'vn')
    {
        $name = trim((string)$name);
        if ($name === '') {
            return $name;
        }
        if ($lang !== 'en') return $name;

        try {
            $obj = $this->getByName($name);
            if ($obj && is_object($obj) && method_exists($obj, 'getName')) {
                $localized = trim((string)$obj->getName($lang));
                if ($localized !== '') return $localized;
            }
        } catch (Throwable $e) {
            error_log('[ClinicDoctorDegrees] getLocalizedNameByName: ' . $e->getMessage());
        }

        return $name;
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

    function getRegularPriceByDegreeId($degreeId)
    {
        $degreeId = (int)$degreeId;

        if ($degreeId <= 0) {
            return 0;
        }

        $rows = $this->select(
            'price_regular_vnd',
            "`id` = '$degreeId' AND `is_active` = 1",
            array(),
            0,
            1
        );

        if ($rows && isset($rows[0]['price_regular_vnd'])) {
            return (int)$rows[0]['price_regular_vnd'];
        }

        return 0;
    }

}