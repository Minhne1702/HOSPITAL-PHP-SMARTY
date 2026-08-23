<?php

include_once(ROOT_PATH . 'classes/database/model.class.php');

class ClinicDoctorSlotBlocks extends Model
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
        $this->table = 'clinic_doctor_slot_blocks';
    }

    /**
     * @return array<int, int> map timeslot_id => 1
     */
    function blockedTimeslotIdMapForDoctorDate($doctorId, $dateYmd)
    {
        $doctorId = (int)$doctorId;
        $dateYmd = trim($dateYmd);

        if ($doctorId <= 0) {
            return array();
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateYmd)) {
            return array();
        }

        $dateYmd = addslashes($dateYmd);

        $rows = $this->select(
            '`timeslot_id`', "`doctor_id` = '$doctorId' AND `block_date` = '$dateYmd' AND `is_active` = 1", array('timeslot_id' => 'ASC'), 0, 500
        );

        $blockedMap = array();

        if (!$rows) {
            return $blockedMap;
        }

        foreach ($rows as $row) {
            $timeslotId = (int)$row['timeslot_id'];

            if ($timeslotId > 0) {
                $blockedMap[$timeslotId] = 1;
            }
        }

        return $blockedMap;
    }

    function isDoctorTimeslotBlockedOnDate($doctorId, $dateYmd, $timeslotId)
    {
        $doctorId = (int)$doctorId;
        $timeslotId = (int)$timeslotId;
        $dateYmd = trim($dateYmd);

        if ($doctorId <= 0) {
            return false;
        }

        if ($timeslotId <= 0) {
            return false;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateYmd)) {
            return false;
        }

        $dateYmd = addslashes($dateYmd);

        $result = $this->select(
            'id', "`doctor_id` = '$doctorId' AND `block_date` = '$dateYmd' AND `timeslot_id` = '$timeslotId' AND `is_active` = 1", array(), 0, 1
            );

        if ($result) {
            return true;
        }

        return false;
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    function listJoinedRecent($doctorIdFilter, $dateFrom, $dateTo, $limit = 200)
    {
        $doctorIdFilter = (int)$doctorIdFilter;
        $limit          = (int)$limit;
        if ($limit < 1) {
            $limit = 200;
        }
        if ($limit > 500) {
            $limit = 500;
        }

        $cond = '`b`.`is_active` = 1';
        if ($doctorIdFilter > 0) {
            $cond .= " AND `b`.`doctor_id` = '" . $doctorIdFilter . "'";
        }
        $df = addslashes(trim((string)$dateFrom));
        $dt = addslashes(trim((string)$dateTo));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $df)) {
            $cond .= " AND `b`.`block_date` >= '$df'";
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) {
            $cond .= " AND `b`.`block_date` <= '$dt'";
        }

        $sql = 'SELECT `b`.`id`, `b`.`doctor_id`, `b`.`block_date`, `b`.`timeslot_id`, `b`.`comment`, `b`.`created_at`,'
            . ' `d`.`full_name` AS doctor_name, `t`.`label` AS slot_label, `t`.`start_time`, `t`.`end_time`'
            . ' FROM `' . $this->table . '` `b`'
            . ' INNER JOIN `clinic_doctors` `d` ON `d`.`id` = `b`.`doctor_id`'
            . ' INNER JOIN `clinic_timeslots` `t` ON `t`.`id` = `b`.`timeslot_id`'
            . ' WHERE ' . $cond
            . ' ORDER BY `b`.`block_date` DESC, `d`.`full_name` ASC, `t`.`sort_order` ASC, `t`.`start_time` ASC'
            . ' LIMIT 0,' . $limit;

        $res = $this->_db->query($sql);
        if (!$res) {
            return array();
        }
        $out = array();
        while ($row = $this->_db->fetchArray($res)) {
            $out[] = $row;
        }
        $this->_db->freeResult($res);

        return $out;
    }
}
