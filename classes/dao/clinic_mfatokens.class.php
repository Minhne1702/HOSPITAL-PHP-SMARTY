<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicMfaTokens
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_mfa_tokens
 ***/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_mfatokeninfo.class.php');

class ClinicMfaTokens extends Model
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

        $this->table ="clinic_mfa_tokens";
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicMfaTokenInfo(
                $result[0]['user_id'],
                $result[0]['token'],
                $result[0]['type'],
                $result[0]['expires_at'],
                $result[0]['is_used'],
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
                $objects[] = new ClinicMfaTokenInfo(
                    $result['user_id'],
                    $result['token'],
                    $result['type'],
                    $result['expires_at'],
                    $result['is_used'],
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

    /* Type: email / sms / totp */
    function createToken($user_id, $type = 'email', $expire_minutes = 5)
    {
        $user_id = (int)$user_id;
        if ($user_id <= 0) return '';

        $token = (string)rand(100000, 999999);
        $expires = date('Y-m-d H:i:s', time() + ((int)$expire_minutes * 60));

        $this->update(
            array('is_used' => 1),
            "`user_id` = '$user_id' AND `is_used` = 0"
        );

        $info = new ClinicMfaTokenInfo(
            $user_id,
            $token,
            $type,
            $expires,
            0
        );

        $id = $this->addData($info);

        if ($id) {
            return $token;
        }

        return '';
    }

    function verifyToken($user_id, $token)
    {
        $user_id = (int)$user_id;
        $token = addslashes(trim((string)$token));
        $now = date('Y-m-d H:i:s');

        if ($user_id <= 0 || $token === '') {
            return false;
        }

        $cond = "`user_id` = '$user_id'
        AND `token` = '$token'
        AND `is_used` = 0
        AND `expires_at` >= '$now'";

        $result = $this->select('id', $cond, array('id' => 'DESC'), 0, 1);

        if ($result && isset($result[0]['id'])) {
            $id = (int)$result[0]['id'];

            $this->update(
                array('is_used' => 1),
                "`id` = '$id'"
            );

            return true;
        }

        return false;
    }

    function cleanupExpired() {
        $now = date('Y-m-d H:i:s');
        $sql = "DELETE FROM `{$this->table}` WHERE `expires_at` < '$now' OR `is_used` = 1";
        return $this->_db->query($sql);
    }

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        $rows = $this->countItems($pk, $condition);

        if ($rows) {
            $pages = ceil($rows / $items_per_page);
            return array('rows' => $rows, 'pages' => $pages);
        }

        return array('rows' => 0, 'pages' => 0);
    }
}
