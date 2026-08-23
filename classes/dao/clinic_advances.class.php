<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * Module Name / Class Name
 * -------------------------------------------------------------
 *************************************************************************/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_advanceinfo.class.php');

class ClinicAdvances extends Model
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
        $this->table = 'clinic_advances';
        $this->_ensureTable();
    }

    private function _ensureTable()
    {
        if (getenv('CLINIC_ALLOW_RUNTIME_SCHEMA') !== '1') {
            return;
        }

        try {
            global $db;
            $db->query(
                "CREATE TABLE IF NOT EXISTS `clinic_advances` (
                    `id`             INT            NOT NULL AUTO_INCREMENT,
                    `patient_id`     INT            NOT NULL DEFAULT 0,
                    `patient_name`   VARCHAR(200)   NOT NULL DEFAULT '',
                    `patient_code`   VARCHAR(50)    NOT NULL DEFAULT '',
                    `amount`         DECIMAL(12,2)  NOT NULL DEFAULT 0,
                    `payment_method` VARCHAR(20)    NOT NULL DEFAULT 'cash',
                    `note`           TEXT,
                    `cashier_id`     INT            NOT NULL DEFAULT 0,
                    `invoice_id`     INT            NOT NULL DEFAULT 0,
                    `used_at`        DATETIME       DEFAULT NULL,
                    `is_active`      TINYINT        NOT NULL DEFAULT 1,
                    `created_by`     INT            NOT NULL DEFAULT 0,
                    `created_at`     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `patient_id` (`patient_id`),
                    KEY `invoice_id` (`invoice_id`),
                    KEY `created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
            // Thêm cột mới nếu bảng đã tồn tại từ phiên bản cũ
            $db->query("ALTER TABLE `clinic_advances` ADD COLUMN IF NOT EXISTS `invoice_id` INT NOT NULL DEFAULT 0");
            $db->query("ALTER TABLE `clinic_advances` ADD COLUMN IF NOT EXISTS `used_at` DATETIME DEFAULT NULL");
        } catch (Exception $e) {
            error_log('[clinic_advances] ensureTable: ' . $e->getMessage());
        } catch (Error $e) {
            error_log('[clinic_advances] ensureTable: ' . $e->getMessage());
        }
    }

    // ── Build object từ row ────────────────────────────────────────────────────
    private function _fromRow($row)
    {
        return new ClinicAdvanceInfo(
            $row['patient_id'],
            $row['patient_name'],
            $row['patient_code'],
            $row['amount'],
            $row['payment_method'],
            isset($row['note']) ? $row['note'] : '',
            $row['cashier_id'],
            $row['is_active'],
            $row['created_by'],
            $row['created_at'],
            $row['id'],
            isset($row['invoice_id']) ? $row['invoice_id'] : 0,
            isset($row['used_at'])    ? $row['used_at']    : ''
        );
    }

    // Lấy tạm ứng chưa dùng của bệnh nhân
    function getUnusedByPatient($patientId)
    {
        $pid = (int)$patientId;
        if ($pid <= 0) return array();
        $rows = $this->select('*',
            "`patient_id` = '$pid' AND `is_active` = 1"
            . " AND (`invoice_id` = 0 OR `invoice_id` IS NULL)"
            . " AND (`used_at` IS NULL OR `used_at` = '' OR `used_at` = '0000-00-00 00:00:00')",
            array('created_at' => 'ASC'), 0, 50);
        if (!$rows) return array();
        $out = array();
        foreach ($rows as $row) { $out[] = $this->_fromRow($row); }
        return $out;
    }

    /*-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return $this->_fromRow($result[0]);
        }
        return 0;
    }

    /*-----------------------------------------------------------------------*/
    function getObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        if (!$page) $page = 1;
        $start   = ($page - 1) * $items_per_page;
        $results = $this->select('*', $condition, $sort, $start, $items_per_page);
        if ($results) {
            $objects = array();
            foreach ($results as $row) {
                $objects[] = $this->_fromRow($row);
            }
            return $objects;
        }
        return 0;
    }

    /*-----------------------------------------------------------------------*/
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

    /*-----------------------------------------------------------------------*/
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

    /*-----------------------------------------------------------------------*/
    function changeStatus($id = 0, $status = '', $condition = '')
    {
        if (!$id) return 0;
        if ($this->update(
            array('is_active' => $status),
            "`id` = '$id'" . ($condition ? " AND $condition" : "")
        )) {
            return 1;
        }
        return 0;
    }

    /*-----------------------------------------------------------------------*/
    function getTodayTotal()
    {
        $today   = date('Y-m-d');
        $results = $this->select(
            'IFNULL(SUM(amount),0) AS v',
            "`is_active` = 1 AND DATE(`created_at`) = '$today'"
        );
        return ($results && isset($results[0]['v'])) ? (float)$results[0]['v'] : 0.0;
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
