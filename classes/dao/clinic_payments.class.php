<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicPayments
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_payments
 ***/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_paymentinfo.class.php');

class ClinicPayments extends Model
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

        $this->table = "clinic_payments";
        $this->_ensureTable();
    }

    function _ensureTable()
    {
        if (getenv('CLINIC_ALLOW_RUNTIME_SCHEMA') !== '1') {
            return;
        }

        try {
            $sql = "CREATE TABLE IF NOT EXISTS `clinic_payments` (
                `id`             INT(11)      NOT NULL AUTO_INCREMENT,
                `invoice_id`     INT(11)      NOT NULL DEFAULT '0',
                `amount`         DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `payment_method` VARCHAR(30)  NOT NULL DEFAULT 'cash',
                `cashier_id`     INT(11)      NOT NULL DEFAULT '0',
                `paid_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `note`           TEXT,
                `is_active`      TINYINT(1)   NOT NULL DEFAULT '1',
                `created_by`     INT(11)      NOT NULL DEFAULT '0',
                `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_invoice` (`invoice_id`),
                KEY `idx_paid_at` (`paid_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->_db->query($sql);
        } catch (Exception $e) {
            error_log('[ClinicPayments] _ensureTable failed: ' . $e->getMessage());
        }
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicPaymentInfo(
                $result[0]['invoice_id'],
                $result[0]['amount'],
                $result[0]['payment_method'],
                $result[0]['cashier_id'],
                $result[0]['paid_at'],
                $result[0]['note'],
                $result[0]['is_active'],
                $result[0]['created_by'],
                $result[0]['created_at'],
                $result[0]['id']
            );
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
                $objects[] = new ClinicPaymentInfo(
                    $result['invoice_id'],
                    $result['amount'],
                    $result['payment_method'],
                    $result['cashier_id'],
                    $result['paid_at'],
                    $result['note'],
                    $result['is_active'],
                    $result['created_by'],
                    $result['created_at'],
                    $result['id']
                );
            }
            return $objects;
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

        // Map Info class property names to DB column names
        if (isset($fields['method'])) {
            $fields['payment_method'] = $fields['method'];
            unset($fields['method']);
        }
        if (isset($fields['notes'])) {
            $fields['note'] = $fields['notes'];
            unset($fields['notes']);
        }

        if (array_key_exists($key, $fields) && ($fields[$key] === '' || $fields[$key] === '0' || $fields[$key] === 0 || $fields[$key] === null)) {
            unset($fields[$key]);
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

        // Map Info class property names to DB column names
        if (isset($fields['method'])) {
            $fields['payment_method'] = $fields['method'];
            unset($fields['method']);
        }
        if (isset($fields['notes'])) {
            $fields['note'] = $fields['notes'];
            unset($fields['notes']);
        }

        if (array_key_exists($key, $fields)) {
            unset($fields[$key]);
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

    function getByInvoice($invoice_id) {
        return $this->getObjects(1, "`invoice_id` = '$invoice_id' AND `is_active` = 1",
                                 array('paid_at' => 'DESC'), 9999);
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
            $pages = ceil($rows / DEFAULT_ADMIN_ROWS_PER_PAGE);
            return array('rows' => $rows, 'pages' => $pages);
        }
        return 0;
    }
}
