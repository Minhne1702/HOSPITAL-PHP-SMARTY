<?php

/*************************************************************************
 * Class ClinicPrescriptionInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicPrescriptionInfo
{
    var $id;
    var $medical_record_id;
    var $doctor_id;
    var $status;
    var $notes;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($medical_record_id = 0, $doctor_id = 0, $status = 'pending', $notes = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->medical_record_id = $medical_record_id;
        $this->doctor_id = $doctor_id;
        $this->status = $status;
        $this->notes = $notes;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getMedicalRecordId() { return $this->medical_record_id; }
    function setMedicalRecordId($nValue) { $this->medical_record_id = $nValue; }

    function getDoctorId() { return $this->doctor_id; }
    function setDoctorId($nValue) { $this->doctor_id = $nValue; }

    function getStatus() { return $this->status; }
    function setStatus($nValue) { $this->status = $nValue; }

    function getNotes() { return $this->notes; }
    function setNotes($nValue) { $this->notes = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
