<?php

/*************************************************************************
 * Class ClinicInvoiceItems
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: invoice_items
 *************************************************************************/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_invoiceiteminfo.class.php');

class ClinicInvoiceItems extends Model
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

        $this->table = "clinic_invoice_items";
        $this->_ensureTable();
    }

    function _ensureTable()
    {
        if (getenv('CLINIC_ALLOW_RUNTIME_SCHEMA') !== '1') {
            return;
        }

        try {
            $sql = "CREATE TABLE IF NOT EXISTS `clinic_invoice_items` (
                `id`          INT(11)      NOT NULL AUTO_INCREMENT,
                `invoice_id`  INT(11)      NOT NULL DEFAULT '0',
                `item_type`   VARCHAR(30)  NOT NULL DEFAULT 'service',
                `item_name`   VARCHAR(255) NOT NULL DEFAULT '',
                `ref_id`      INT(11)      NOT NULL DEFAULT '0',
                `quantity`    INT(11)      NOT NULL DEFAULT '1',
                `unit_price`  DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `total_price` DECIMAL(12,2) NOT NULL DEFAULT '0.00',
                `is_active`   TINYINT(1)   NOT NULL DEFAULT '1',
                `created_by`  INT(11)      NOT NULL DEFAULT '0',
                `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_invoice` (`invoice_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->_db->query($sql);
        } catch (Exception $e) {
            error_log('[ClinicInvoiceItems] _ensureTable failed: ' . $e->getMessage());
        }
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicInvoiceItemInfo(
                $result[0]['invoice_id'],
                $result[0]['item_type'],
                $result[0]['item_name'],
                $result[0]['ref_id'],
                $result[0]['quantity'],
                $result[0]['unit_price'],
                $result[0]['total_price'],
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
                $objects[] = new ClinicInvoiceItemInfo(
                    $result['invoice_id'],
                    $result['item_type'],
                    $result['item_name'],
                    $result['ref_id'],
                    $result['quantity'],
                    $result['unit_price'],
                    $result['total_price'],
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

    /* ItemType: exam / drug / service / other */
    function getByInvoice($invoice_id) {
        return $this->getObjects(1, "`invoice_id` = '$invoice_id' AND `is_active` = 1",
                                 array('id' => 'ASC'), 9999);
    }
    function getInvoiceTotal($invoice_id) {
        $results = $this->select('SUM(total_price) AS total',
                                 "`invoice_id` = '$invoice_id' AND `is_active` = 1");
        if ($results && isset($results[0]['total'])) return floatval($results[0]['total']);
        return 0;
    }
    function addBulk($invoice_id, $items) {
        $count = 0;
        foreach ($items as $item) {
            $qty = isset($item['quantity']) ? $item['quantity'] : 1;
            $price = isset($item['unit_price']) ? $item['unit_price'] : 0;
            $info = new ClinicInvoiceItemInfo(
                $invoice_id,
                isset($item['item_type']) ? $item['item_type'] : 'other',
                isset($item['item_name']) ? $item['item_name'] : 'Không rõ',
                isset($item['ref_id'])    ? $item['ref_id']    : 0,
                $qty,
                $price,
                $qty * $price
            );
            if ($this->addData($info)) $count++;
        }
        return $count;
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
