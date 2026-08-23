<?php

/*************************************************************************
 * Class ClinicMedicalRecordInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicMedicalRecordInfo
{
    var $id;
    var $patient_id;
    var $appointment_id;
    var $doctor_id;
    var $disease_id;
    var $symptoms;
    var $diagnosis_notes;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($patient_id = 0, $appointment_id = 0, $doctor_id = 0, $disease_id = 0, $symptoms = '', $diagnosis_notes = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->patient_id = $patient_id;
        $this->appointment_id = $appointment_id;
        $this->doctor_id = $doctor_id;
        $this->disease_id = $disease_id;
        $this->symptoms = $symptoms;
        $this->diagnosis_notes = $diagnosis_notes;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getPatientId() { return $this->patient_id; }
    function setPatientId($nValue) { $this->patient_id = $nValue; }

    function getAppointmentId() { return $this->appointment_id; }
    function setAppointmentId($nValue) { $this->appointment_id = $nValue; }

    function getDoctorId() { return $this->doctor_id; }
    function setDoctorId($nValue) { $this->doctor_id = $nValue; }

    function getDiseaseId() { return $this->disease_id; }
    function setDiseaseId($nValue) { $this->disease_id = $nValue; }

    function getSymptoms() { return $this->symptoms; }
    function setSymptoms($nValue) { $this->symptoms = $nValue; }

    function getDiagnosisNotes() { return $this->diagnosis_notes; }
    function setDiagnosisNotes($nValue) { $this->diagnosis_notes = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
