<?php

/*************************************************************************
 * Class ClinicQueueEntryInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicQueueEntryInfo
{
    var $id;
    var $appointment_id;
    var $patient_id;
    var $clinic_id;
    var $queue_number;
    var $priority;
    var $status;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($appointment_id = 0, $patient_id = 0, $clinic_id = 0, $queue_number = 0, $priority = 0, $status = 'waiting', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->appointment_id = $appointment_id;
        $this->patient_id = $patient_id;
        $this->clinic_id = $clinic_id;
        $this->queue_number = $queue_number;
        $this->priority = $priority;
        $this->status = $status;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getAppointmentId() { return $this->appointment_id; }
    function setAppointmentId($nValue) { $this->appointment_id = $nValue; }

    function getPatientId() { return $this->patient_id; }
    function setPatientId($nValue) { $this->patient_id = $nValue; }

    function getClinicId() { return $this->clinic_id; }
    function setClinicId($nValue) { $this->clinic_id = $nValue; }

    function getQueueNumber() { return $this->queue_number; }
    function setQueueNumber($nValue) { $this->queue_number = $nValue; }

    function getPriority() { return $this->priority; }
    function setPriority($nValue) { $this->priority = $nValue; }

    function getStatus() { return $this->status; }
    function setStatus($nValue) { $this->status = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
