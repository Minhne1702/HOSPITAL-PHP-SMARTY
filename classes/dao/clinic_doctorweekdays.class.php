<?php

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdayinfo.class.php');

class ClinicDoctorWeekdays extends Model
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
        $this->table = 'clinic_doctor_weekdays';
    }

    function getRow($doctorId, $weekday)
    {
        $doctorId = (int)$doctorId;
        $weekday = (int)$weekday;

        if ($doctorId <= 0) {
            return '';
        }

        if ($weekday < 1 || $weekday > 7) {
            return '';
        }

        $result = $this->select(
            '*', "`doctor_id` = '$doctorId' AND `weekday` = '$weekday'", array(), 0, 1
        );

        if (!$result) {
            return '';
        }

        if (!isset($result[0])) {
            return '';
        }

        $row = $result[0];

        $doctorIdValue = isset($row['doctor_id']) ? $row['doctor_id'] : 0;
        $weekdayValue = isset($row['weekday']) ? $row['weekday'] : 0;
        $isActive = isset($row['is_active']) ? $row['is_active'] : 1;
        $createdAt = isset($row['created_at']) ? $row['created_at'] : '';
        $id = isset($row['id']) ? (int)$row['id'] : 0;

        return new ClinicDoctorWeekdayInfo(
            $doctorIdValue,
            $weekdayValue,
            $isActive,
            $createdAt,
            $id
        );
    }

    function replaceRow(ClinicDoctorWeekdayInfo $info)
    {
        $doctorId = (int)$info->getDoctorId();
        $weekday = (int)$info->getWeekday();
        if ($doctorId <= 0 || $weekday < 1 || $weekday > 7) {
            return 0;
        }
        $exist = $this->getRow($doctorId, $weekday);
        $data = array(
            'doctor_id' => $doctorId,
            'weekday' => $weekday,
            'is_active' => (int)$info->getIsActive(),
            'created_at' => $info->getCreatedAt(),
        );
        if ($exist) {
            return $this->update($data, "`doctor_id` = '$doctorId' AND `weekday` = '$weekday'");
        }
        return $this->add($data, 'id', 'NULL');
    }

    function deleteForDoctor($doctorId)
    {
        return $this->delete("`doctor_id` = '" . (int)$doctorId . "'");
    }

    function listDoctorWeekdays($doctorId)
    {
        $doctorId = (int)$doctorId;
        $out = array();
        $res = $this->select('weekday,is_active', "`doctor_id` = '$doctorId'", array('weekday' => 'ASC'), 0, 99);
        if (!$res) {
            return $out;
        }
        foreach ($res as $r) {
            $out[(int)$r['weekday']] = (int)$r['is_active'] === 1;
        }
        return $out;
    }
}
