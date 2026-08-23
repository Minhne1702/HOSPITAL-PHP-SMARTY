<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicUserSessions
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_user_sessions
 ***/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_usersessioninfo.class.php');

class ClinicUserSessions extends Model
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

        $this->table = "clinic_user_sessions";
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicUserSessionInfo(
                $result[0]['user_id'],
                $result[0]['token_hash'],
                $result[0]['ip_address'],
                $result[0]['device_info'],
                $result[0]['expires_at'],
                $result[0]['is_active'],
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
                $objects[] = new ClinicUserSessionInfo(
                    $result['user_id'],
                    $result['token_hash'],
                    $result['ip_address'],
                    $result['device_info'],
                    $result['expires_at'],
                    $result['is_active'],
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

    function createSession($user_id, $token_hash, $ip = '', $device = '', $days_valid = 7) {
        $expires = date('Y-m-d H:i:s', time() + 86400 * $days_valid);
        $info = new ClinicUserSessionInfo($user_id, $token_hash, $ip, $device, $expires, 1);
        return $this->addData($info);
    }
    function validateSession($token_hash) {
        $now = date('Y-m-d H:i:s');
        $th = addslashes($token_hash);
        $result = $this->select('user_id, id', "`token_hash` = '$th' AND `is_active` = 1 AND `expires_at` > '$now'",
                                array(), 0, 1);
        if ($result && isset($result[0]['user_id'])) return $result[0];
        return false;
    }
    function deleteSession($token_hash) {
        $th = addslashes($token_hash);
        return $this->update(array('is_active' => 0), "`token_hash` = '$th'");
    }
    function deleteAllByUser($user_id) {
        return $this->update(array('is_active' => 0), "`user_id` = '$user_id'");
    }
    function cleanupExpired() {
        $now = date('Y-m-d H:i:s');
        $sql = "DELETE FROM `{$this->table}` WHERE `expires_at` < '$now' OR `is_active` = 0";
        return $this->_db->query($sql);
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
