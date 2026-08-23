<?php

/*************************************************************************
 * Class ClinicInvoiceInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicInvoiceInfo
{
    var $id;
    var $medical_record_id;
    var $appointment_id;
    var $patient_id;
    var $exam_fee;
    var $drug_fee;
    var $bhyt_discount;
    var $voucher_discount;
    var $total_amount;
    var $status;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($medical_record_id = 0, $appointment_id = 0, $patient_id = 0, $exam_fee = 0, $drug_fee = 0, $bhyt_discount = 0, $voucher_discount = 0, $total_amount = 0, $status = 'unpaid', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->medical_record_id = $medical_record_id;
        $this->appointment_id = $appointment_id;
        $this->patient_id = $patient_id;
        $this->exam_fee = $exam_fee;
        $this->drug_fee = $drug_fee;
        $this->bhyt_discount = $bhyt_discount;
        $this->voucher_discount = $voucher_discount;
        $this->total_amount = $total_amount;
        $this->status = $status;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getMedicalRecordId() { return $this->medical_record_id; }
    function setMedicalRecordId($nValue) { $this->medical_record_id = $nValue; }

    function getAppointmentId() { return $this->appointment_id; }
    function setAppointmentId($nValue) { $this->appointment_id = $nValue; }

    function getPatientId() { return $this->patient_id; }
    function setPatientId($nValue) { $this->patient_id = $nValue; }

    function getExamFee() { return $this->exam_fee; }
    function setExamFee($nValue) { $this->exam_fee = $nValue; }

    function getDrugFee() { return $this->drug_fee; }
    function setDrugFee($nValue) { $this->drug_fee = $nValue; }

    function getBhytDiscount() { return $this->bhyt_discount; }
    function setBhytDiscount($nValue) { $this->bhyt_discount = $nValue; }

    function getVoucherDiscount() { return $this->voucher_discount; }
    function setVoucherDiscount($nValue) { $this->voucher_discount = $nValue; }

    function getTotalAmount() { return $this->total_amount; }
    function setTotalAmount($nValue) { $this->total_amount = $nValue; }

    function getStatus() { return $this->status; }
    function setStatus($nValue) { $this->status = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
