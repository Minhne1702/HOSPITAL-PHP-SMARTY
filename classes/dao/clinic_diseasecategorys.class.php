<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder:
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicDiseaseCategorys
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_disease_categories
 ***/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseasecategoryinfo.class.php');

class ClinicDiseaseCategorys extends Model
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

        $this->table = "clinic_disease_categories";
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '" . addslashes((string)$value) . "' AND ($condition)");
        if ($result) {
            return new ClinicDiseaseCategoryInfo(
                $result[0]['parent_id'],
                $result[0]['category_code'],
                $result[0]['category_name'],
                $result[0]['description'],
                $result[0]['is_active'],
                $result[0]['created_by'],
                $result[0]['created_at'],
                $result[0]['slug'] ?? '',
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
                $objects[] = new ClinicDiseaseCategoryInfo(
                    $result['parent_id'],
                    $result['category_code'],
                    $result['category_name'],
                    $result['description'],
                    $result['is_active'],
                    $result['created_by'],
                    $result['created_at'],
                    $result['slug'] ?? '',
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

    function getChildren($parent_id, $page = 1) {
        return $this->getObjects($page, "`parent_id` = '$parent_id' AND `is_active` = 1");
    }
    function getRoots() {
        return $this->getObjects(1, "(`parent_id` IS NULL OR `parent_id` = 0) AND `is_active` = 1",
                                 array('category_name' => 'ASC'), 9999);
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

    function cleanTrash() {
        $result = $this->delete("`is_active` = 0");
        if ($result) return 1;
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
