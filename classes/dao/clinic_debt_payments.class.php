<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * ClinicDebtPayments
 * -------------------------------------------------------------
 *************************************************************************/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_debtpaymentinfo.class.php');

class ClinicDebtPayments extends Model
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
        $this->table = 'clinic_debt_payments';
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
                "CREATE TABLE IF NOT EXISTS `clinic_debt_payments` (
                    `id`             INT            NOT NULL AUTO_INCREMENT,
                    `debt_id`        INT            NOT NULL DEFAULT 0,
                    `amount`         DECIMAL(12,2)  NOT NULL DEFAULT 0,
                    `payment_method` VARCHAR(20)    NOT NULL DEFAULT 'cash',
                    `note`           TEXT,
                    `cashier_id`     INT            NOT NULL DEFAULT 0,
                    `is_active`      TINYINT        NOT NULL DEFAULT 1,
                    `created_by`     INT            NOT NULL DEFAULT 0,
                    `created_at`     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `debt_id`    (`debt_id`),
                    KEY `created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        } catch (Exception $e) {
            error_log('[clinic_debt_payments] ensureTable: ' . $e->getMessage());
        } catch (Error $e) {
            error_log('[clinic_debt_payments] ensureTable: ' . $e->getMessage());
        }
    }

    private function _fromRow($row)
    {
        return new ClinicDebtPaymentInfo(
            $row['debt_id'],
            $row['amount'],
            $row['payment_method'],
            isset($row['note']) ? $row['note'] : '',
            $row['cashier_id'],
            $row['is_active'],
            $row['created_by'],
            $row['created_at'],
            $row['id']
        );
    }

    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return $this->_fromRow($result[0]);
        }
        return 0;
    }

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

    function getByDebt($debtId)
    {
        $did = (int)$debtId;
        if ($did <= 0) return array();
        $results = $this->select('*',
            "`debt_id` = '$did' AND `is_active` = 1",
            array('created_at' => 'DESC'), 0, 200);
        if (!$results) return array();
        $out = array();
        foreach ($results as $row) { $out[] = $this->_fromRow($row); }
        return $out;
    }

    function getTotalByDebt($debtId)
    {
        $did = (int)$debtId;
        if ($did <= 0) return 0.0;
        $results = $this->select(
            'IFNULL(SUM(amount),0) AS v',
            "`debt_id` = '$did' AND `is_active` = 1"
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
