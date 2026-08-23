<?php
/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicSlugs
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_slugs
 ***/

include_once(ROOT_PATH.'classes/database/model.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_sluginfo.class.php');

class ClinicSlugs extends Model {
    var $store_id;
    var $table;
    var $_db;

    function __construct($store_id = 0, $database = '') {
        $this->store_id = $store_id;

        if(!$database) {
            global $db;
            $this->_db = $db;
        } else $this->_db = $database;
        $this->table = "clinic_slugs";
    }

    function getObject($value = '0', $key = 'id', $condition = '1>0') {
        $sql = "SELECT id, entity_type, entity_id, slug, date_created
                FROM {$this->table}
                WHERE `$key` = '$value' AND ($condition)";
        $result = $this->query($sql);
        if($result) {
            $r = $result[0];
            return new ClinicSlugInfo($r['entity_type'], $r['entity_id'], $r['slug'], $r['date_created'], $r['id']);
        }
        return '';
    }

    function getObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE) {
        if(!$page) $page = 1;
        $start = ($page -1) * $items_per_page;
        $sql = "SELECT id, entity_type, entity_id, slug, date_created
                FROM {$this->table}
                WHERE ($condition)";
        $order_sql = '';
        if($sort) {
            $order_sql = ' ORDER BY ';
            $i = 0;
            foreach($sort as $field => $order) {
                $order_sql .= "$field $order".($i < count($sort) - 1?',':'');
                $i++;
            }
        }
        $sql .= $order_sql;
        if ($items_per_page != 0) {
            $sql .= " LIMIT $start,$items_per_page";
        }
        $results = $this->query($sql);
        if($results) {
            $objects = array();
            foreach($results as $r) {
                $objects[] = new ClinicSlugInfo($r['entity_type'], $r['entity_id'], $r['slug'], $r['date_created'], $r['id']);
            }
            return $objects;
        }
        return '';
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

    function updateData($fields, $id) {
        $result = $this->update($fields, "`id` = '$id'");
        if($result) return $result;
        return '';
    }

    function deleteByEntity($entityType, $entityId) {
        $t = addslashes($entityType);
        $id = (int)$entityId;
        return $this->delete("`entity_type` = '$t' AND `entity_id` = '$id'");
    }

    function getSlugByEntity($entityType, $entityId) {
        $t = addslashes($entityType);
        $id = (int)$entityId;
        $result = $this->select('slug', "`entity_type` = '$t' AND `entity_id` = '$id'");
        if($result) return $result[0]['slug'];
        return '';
    }

    function checkDuplicate($value = '', $key = 'slug', $condition = '') {
        $result = $this->select("`$key`", "$condition AND `$key` = '".addslashes($value)."'");
        if($result) return 1;
        return 0;
    }

    function upsertSlug($entityType, $entityId, $slug) {
        global $db;
        $t = addslashes($entityType);
        $id = (int)$entityId;
        $s = addslashes($slug);
        $db->query(
            "INSERT INTO {$this->table} (`entity_type`, `entity_id`, `slug`, `date_created`)
             VALUES ('$t', '$id', '$s', NOW())
             ON DUPLICATE KEY UPDATE `slug` = '$s'"
        );
    }

    function getEntityIdBySlug($slug, $entityType = '') {
        $s = addslashes($slug);
        $cond = "`slug` = '$s'";
        if ($entityType !== '') {
            $cond .= " AND `entity_type` = '" . addslashes($entityType) . "'";
        }
        $result = $this->select('entity_id', $cond);
        if ($result) return (int)$result[0]['entity_id'];
        return 0;
    }

    function getSlugInfo($slug) {
        $s = addslashes($slug);
        $result = $this->select('*', "`slug` = '$s'");
        if ($result) {
            $r = $result[0];
            return new ClinicSlugInfo($r['entity_type'], $r['entity_id'], $r['slug'], $r['date_created'], $r['id']);
        }
        return null;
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
?>
