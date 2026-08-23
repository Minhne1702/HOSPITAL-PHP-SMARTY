<?php

/***
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * -------------------------------------------------------------
 * Class ClinicNotifications
 * -------------------------------------------------------------
 * HMS - Hospital Management System
 * Table: clinic_notifications
 ***/

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_notificationinfo.class.php');

class ClinicNotifications extends Model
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

        $this->table =  "clinic_notifications";
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        if ($result) {
            return new ClinicNotificationInfo(
                $result[0]['user_id'],
                $result[0]['title'],
                $result[0]['content'],
                $result[0]['type'],
                $result[0]['status'],
                $result[0]['ref_type'],
                $result[0]['ref_id'],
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
                $objects[] = new ClinicNotificationInfo(
                    $result['user_id'],
                    $result['title'],
                    $result['content'],
                    $result['type'],
                    $result['status'],
                    $result['ref_type'],
                    $result['ref_id'],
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

    /* Type: system / appointment / payment / dispense / reminder
       Status: unread / read */
    function push($user_id, $title, $content, $type = 'system', $ref_type = '', $ref_id = 0) {
        $info = new ClinicNotificationInfo($user_id, $title, $content, $type, 'unread', $ref_type, $ref_id);
        return $this->addData($info);
    }

    function markAsRead($id)
    {
        $id = (int)$id;
        if ($id <= 0) {
            return 0;
        }

        $notification = $this->getObject($id);
        $result = $this->update(array('status' => 'read'), "`id` = '$id'");

        if ($result && $notification) {
            $this->pushRealtimeEvent((int)$notification->getUserId());
        }

        return $result;
    }

    function markAllReadByUser($user_id)
    {
        $user_id = (int)$user_id;

        $result = $this->update(
            array('status' => 'read'),
            "`user_id` = '$user_id' AND `status` = 'unread'"
        );

        $this->pushRealtimeEvent($user_id);

        return $result;
    }
    
    function getByUser($user_id, $page = 1) {
        return $this->getObjects($page, "`user_id` = '$user_id' AND `is_active` = 1",
                                 array('created_at' => 'DESC'));
    }
    function countUnread($user_id) {
        $results = $this->select('COUNT(*) AS cnt',
                                 "`user_id` = '$user_id' AND `status` = 'unread' AND `is_active` = 1");
        if ($results && isset($results[0]['cnt'])) return intval($results[0]['cnt']);
        return 0;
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

    function pushRealtimeEvent($userId)
    {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }

        $databaseUrl = 'https://clinic-php-default-rtdb.asia-southeast1.firebasedatabase.app';
        $path = '/clinic_events/notifications/user_' . $userId . '.json';
        $url = $databaseUrl . $path;

        $payload = array(
            'user_id' => $userId,
            'unread_count' => $this->countUnread($userId),
            'event_id' => uniqid('noti_', true),
            'updated_at' => date('Y-m-d H:i:s')
        );

        $json = json_encode($payload);

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'PUT',
                'header' => "Content-Type: application/json\r\n",
                'content' => $json,
                'timeout' => 3
            )
        ));

        @file_get_contents($url, false, $context);

        return true;
    }

    function pushWithRealtime($user_id, $title, $content, $type = 'system', $ref_type = '', $ref_id = 0)
    {
        $newId = $this->push($user_id, $title, $content, $type, $ref_type, $ref_id);

        if ($newId) {
            $this->pushRealtimeEvent($user_id);
        }

        return $newId;
    }
}
