<?php

include_once(ROOT_PATH . 'classes/database/model.class.php');

class ClinicTimeslots extends Model
{
    var $_db;

    function __construct($database = '')
    {
        if (!$database) {
            global $db;
            $this->_db = $db;
        } else {
            $this->_db = $database;
        }

        $this->table = 'clinic_timeslots';
    }

    function getRowById($id)
    {
        $id = (int)$id;

        if ($id <= 0) {
            return null;
        }

        $result = $this->select('*', "`id` = '$id'", array(), 0, 1);

        if (!$result || !isset($result[0])) {
            return null;
        }

        return $result[0];
    }

    function listAllSorted($activeOnly = false)
    {
        if ($activeOnly) {
            $cond = '`is_active` = 1';
        } else {
            $cond = '`is_active` <> -1';
        }

        return $this->select(
            '*',
            $cond,
            array(
                'sort_order' => 'ASC',
                'start_time' => 'ASC',
                'id' => 'ASC'
            ),
            0,
            500
        );
    }

    function listTrashSorted()
    {
        return $this->select(
            '*',
            '`is_active` = -1',
            array(
                'sort_order' => 'ASC',
                'start_time' => 'ASC',
                'id' => 'ASC'
            ),
            0,
            500
        );
    }

    function toggleActive($id)
    {
        $id = (int)$id;

        $row = $this->getRowById($id);

        if (!$row || (int)$row['is_active'] === -1) {
            return false;
        }

        $new = ((int)$row['is_active'] === 1) ? 0 : 1;

        return $this->update(array('is_active' => $new), "`id` = '$id'") ? $new : false;
    }

    function deleteForeverFromTrash($id)
{
    $id = (int)$id;

    if ($id <= 0) {
        return false;
    }

    global $db;

    $sql = "DELETE FROM `clinic_timeslots`
            WHERE `id` = '$id'
            AND `is_active` = -1
            LIMIT 1";

    return $db->query($sql) ? true : false;
}
}
?>