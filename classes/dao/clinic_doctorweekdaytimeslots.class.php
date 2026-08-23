<?php

include_once(ROOT_PATH . 'classes/database/model.class.php');

class ClinicDoctorWeekdayTimeslots extends Model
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
        $this->table = 'clinic_doctor_weekday_timeslots';
    }

    function deleteForDoctor($doctorId)
    {
        return $this->delete("`doctor_id` = '" . (int)$doctorId . "'");
    }

    function deleteForDoctorWeekday($doctorId, $weekday)
    {
        $doctorId = (int)$doctorId;
        $weekday  = (int)$weekday;

        return $this->delete("`doctor_id` = '$doctorId' AND `weekday` = '$weekday'");
    }

    /**
     * @param int   $doctorId
     * @param int   $weekday  1..7
     * @param int[] $timeslotIds
     */
    function replaceDoctorWeekdaySlots($doctorId, $weekday, array $timeslotIds)
    {
        $doctorId = (int)$doctorId;
        $weekday  = (int)$weekday;
        if ($doctorId <= 0 || $weekday < 1 || $weekday > 7) {
            return;
        }
        $this->deleteForDoctorWeekday($doctorId, $weekday);
        $now = date('Y-m-d H:i:s');
        $seen = array();
        foreach ($timeslotIds as $tid) {
            $tid = (int)$tid;
            if ($tid <= 0 || isset($seen[$tid])) {
                continue;
            }
            $seen[$tid] = 1;
            $this->add(array(
                'doctor_id'   => $doctorId,
                'weekday'     => $weekday,
                'timeslot_id' => $tid,
                'created_at'  => $now,
            ), 'id', 'NULL');
        }
    }

    /**
     * JOIN clinic_timeslots — chỉ ca đang bật trong danh mục.
     *
     * @return array<int,array<string,mixed>>
     */
    //Lấy danh sách các khung giờ làm việc đang hoạt động của một bác sĩ theo thứ trong tuần.
    function listActiveJoinedForDoctorWeekday($doctorId, $weekday)
    {
        $doctorId = (int)$doctorId;
        $weekday = (int)$weekday;

        if ($doctorId <= 0) {
            return array();
        }

        if ($weekday < 1 || $weekday > 7) {
            return array();
        }
// Lấy dữ liệu bác sĩ và khung giờ
        $sql = "
        SELECT 
            m.`timeslot_id`,
            t.`label`,
            t.`start_time`,
            t.`end_time`,
            t.`sort_order`
        FROM `" . $this->table . "` m
        INNER JOIN `clinic_timeslots` t 
            ON t.`id` = m.`timeslot_id`
        WHERE m.`doctor_id` = '$doctorId'
            AND m.`weekday` = '$weekday'
            AND t.`is_active` = 1
        ORDER BY 
            t.`sort_order` ASC,
            t.`start_time` ASC,
            t.`id` ASC
    ";

        if (defined('SHOW_QUERY') && SHOW_QUERY) {
            echo $sql . '<br>';
        }

        $result = $this->_db->query($sql);

        if (!$result) {
            return array();
        }

        $slots = array();

        while ($row = $this->_db->fetchArray($result)) {
            $slots[] = $row;
        }

        $this->_db->freeResult($result);

        return $slots;
    }

    /** @return array<int,int> map timeslot_id => 1 */
    function mapDoctorWeekdaySlotIds($doctorId, $weekday)
    {
        $rows = $this->select(
            'timeslot_id',
            "`doctor_id` = '" . (int)$doctorId . "' AND `weekday` = '" . (int)$weekday . "'",
            array('timeslot_id' => 'ASC'),
            0,
            200
        );
        $out = array();
        if (!$rows) {
            return $out;
        }
        foreach ($rows as $r) {
            $out[(int)$r['timeslot_id']] = 1;
        }

        return $out;
    }

    function doctorHasTimeslotOnWeekday($doctorId, $weekday, $timeslotId)
    {

        if ($doctorId <= 0) {
            return false;
        }

        if ($weekday < 1 || $weekday > 7) {
            return false;
        }

        if ($timeslotId <= 0) {
            return false;
        }

        $result = $this->select(
            'id', "`doctor_id` = '$doctorId' AND `weekday` = '$weekday' AND `timeslot_id` = '$timeslotId'", array(), 0, 1
        );

        if ($result && isset($result[0])) {
            return true;
        }

        return false;
    }
}
