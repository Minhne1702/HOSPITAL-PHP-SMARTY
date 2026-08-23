<?php

class ClinicBookingSlotHoldInfo
{
    var $id;
    var $doctor_id;
    var $slot_start;
    var $patient_id;
    var $expires_at;
    var $appointment_id;
    var $created_at;

    function __construct($doctor_id = 0, $slot_start = '', $patient_id = 0, $expires_at = '', $appointment_id = null, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->doctor_id = (int)$doctor_id;
        $this->slot_start = $slot_start;
        $this->patient_id = (int)$patient_id;
        $this->expires_at = $expires_at;
        $this->appointment_id = $appointment_id !== null ? (int)$appointment_id : null;
        $this->created_at = $created_at !== '' ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($v) { $this->id = $v; }
    function getDoctorId() { return $this->doctor_id; }
    function setDoctorId($v) { $this->doctor_id = (int)$v; }
    function getSlotStart() { return $this->slot_start; }
    function setSlotStart($v) { $this->slot_start = $v; }
    function getPatientId() { return $this->patient_id; }
    function setPatientId($v) { $this->patient_id = (int)$v; }
    function getExpiresAt() { return $this->expires_at; }
    function setExpiresAt($v) { $this->expires_at = $v; }
    function getAppointmentId() { return $this->appointment_id; }
    function setAppointmentId($v) { $this->appointment_id = ($v !== null && $v !== '') ? (int)$v : null; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($v) { $this->created_at = $v; }

    function isExpired($nowTs = null)
    {
        if ($nowTs === null) {
            $nowTs = time();
        }

        $exp = strtotime($this->expires_at);

        if ($exp === false) {
            return true;
        }

        if ($exp < $nowTs) {
            return true;
        }

        return false;
    }
}
