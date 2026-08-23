<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * ClinicDebtInfo
 * -------------------------------------------------------------
 *************************************************************************/

class ClinicDebtInfo
{
    var $id;
    var $patient_id;
    var $patient_name;
    var $patient_code;
    var $invoice_id;
    var $total_amount;
    var $paid_amount;
    var $reason;
    var $status;
    var $is_active;
    var $created_by;
    var $created_at;

    function __construct(
        $patient_id     = 0,
        $patient_name   = '',
        $patient_code   = '',
        $invoice_id     = 0,
        $total_amount   = 0,
        $paid_amount    = 0,
        $reason         = '',
        $status         = 'open',
        $is_active      = 1,
        $created_by     = 0,
        $created_at     = '',
        $id             = 0
    ) {
        $this->id             = $id;
        $this->patient_id     = $patient_id;
        $this->patient_name   = $patient_name;
        $this->patient_code   = $patient_code;
        $this->invoice_id     = (int)$invoice_id;
        $this->total_amount   = $total_amount;
        $this->paid_amount    = $paid_amount;
        $this->reason         = $reason;
        $this->status         = $status;
        $this->is_active      = $is_active;
        $this->created_by     = $created_by;
        $this->created_at     = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId()            { return $this->id; }
    function setId($v)          { $this->id = $v; }

    function getPatientId()     { return $this->patient_id; }
    function setPatientId($v)   { $this->patient_id = $v; }

    function getPatientName()   { return $this->patient_name; }
    function setPatientName($v) { $this->patient_name = $v; }

    function getPatientCode()   { return $this->patient_code; }
    function setPatientCode($v) { $this->patient_code = $v; }

    function getInvoiceId()     { return $this->invoice_id; }
    function setInvoiceId($v)   { $this->invoice_id = (int)$v; }

    function getTotalAmount()   { return $this->total_amount; }
    function setTotalAmount($v) { $this->total_amount = $v; }

    function getPaidAmount()    { return $this->paid_amount; }
    function setPaidAmount($v)  { $this->paid_amount = $v; }

    function getRemainingAmount() { return max(0, $this->total_amount - $this->paid_amount); }

    function getReason()        { return $this->reason; }
    function setReason($v)      { $this->reason = $v; }

    function getStatus()        { return $this->status; }
    function setStatus($v)      { $this->status = $v; }

    function getIsActive()      { return $this->is_active; }
    function setIsActive($v)    { $this->is_active = $v; }

    function getCreatedBy()     { return $this->created_by; }
    function setCreatedBy($v)   { $this->created_by = $v; }

    function getCreatedAt()     { return $this->created_at; }
    function setCreatedAt($v)   { $this->created_at = $v; }
}
