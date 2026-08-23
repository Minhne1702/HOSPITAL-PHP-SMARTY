<?php

class ClinicDoctorWeekdayInfo
{
    var $id;
    var $doctor_id;
    var $weekday;
    var $is_active;
    var $created_at;

    function __construct($doctor_id = 0, $weekday = 0, $is_active = 1, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->doctor_id = (int)$doctor_id;
        $this->weekday = (int)$weekday;
        $this->is_active = (int)$is_active;
        $this->created_at = $created_at !== '' ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($v) { $this->id = $v; }
    function getDoctorId() { return $this->doctor_id; }
    function setDoctorId($v) { $this->doctor_id = (int)$v; }
    function getWeekday() { return $this->weekday; }
    function setWeekday($v) { $this->weekday = (int)$v; }
    function getIsActive() { return $this->is_active; }
    function setIsActive($v) { $this->is_active = (int)$v; }
    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($v) { $this->created_at = $v; }
}
