<?php

/*************************************************************************
 * Class ClinicInvoices
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: invoices
 *************************************************************************/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_invoiceinfo.class.php');

class ClinicInvoices extends Model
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

        $this->table = "clinic_invoices";
        $this->_ensureTable();
    }

    function _ensureTable()
    {
        if (getenv('CLINIC_ALLOW_RUNTIME_SCHEMA') !== '1') {
            return;
        }

        try {
            $sql = "CREATE TABLE IF NOT EXISTS `clinic_invoices` (
                `id`                INT(11) NOT NULL AUTO_INCREMENT,
                `medical_record_id` INT(11) NOT NULL DEFAULT '0',
                `appointment_id`    INT(11) NOT NULL DEFAULT '0',
                `patient_id`        INT(11) NOT NULL DEFAULT '0',
                `exam_fee`          DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `drug_fee`          DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `bhyt_discount`     DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `voucher_discount`  DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `total_amount`      DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `status`            VARCHAR(30)  NOT NULL DEFAULT 'unpaid',
                `is_active`         TINYINT(1)   NOT NULL DEFAULT '1',
                `created_by`        INT(11)      NOT NULL DEFAULT '0',
                `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_appointment` (`appointment_id`),
                KEY `idx_patient`     (`patient_id`),
                KEY `idx_status`      (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->_db->query($sql);
        } catch (Exception $e) {
            error_log('[ClinicInvoices] _ensureTable failed: ' . $e->getMessage());
        }
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicInvoiceInfo(
                $result[0]['medical_record_id'],
                $result[0]['appointment_id'],
                $result[0]['patient_id'],
                $result[0]['exam_fee'],
                $result[0]['drug_fee'],
                $result[0]['bhyt_discount'],
                $result[0]['voucher_discount'],
                $result[0]['total_amount'],
                $result[0]['status'],
                $result[0]['is_active'],
                $result[0]['created_by'],
                $result[0]['created_at'],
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
                $objects[] = new ClinicInvoiceInfo(
                    $result['medical_record_id'],
                    $result['appointment_id'],
                    $result['patient_id'],
                    $result['exam_fee'],
                    $result['drug_fee'],
                    $result['bhyt_discount'],
                    $result['voucher_discount'],
                    $result['total_amount'],
                    $result['status'],
                    $result['is_active'],
                    $result['created_by'],
                    $result['created_at'],
                    $result['id']
                );
            }
            return $objects;
        }
        return 0;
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

    function getByAppointment($appointment_id) { return $this->getObject($appointment_id, 'appointment_id'); }
    function markPaid($invoice_id) { return $this->update(array('status' => 'paid'), "`id` = '$invoice_id'"); }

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
