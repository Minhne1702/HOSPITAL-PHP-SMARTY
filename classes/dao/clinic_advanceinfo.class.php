<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * Module Name / Class Name
 * -------------------------------------------------------------
 *************************************************************************/

class ClinicAdvanceInfo
{
    var $id;
    var $patient_id;
    var $patient_name;
    var $patient_code;
    var $amount;
    var $payment_method;
    var $note;
    var $cashier_id;
    var $invoice_id;
    var $used_at;
    var $is_active;
    var $created_by;
    var $created_at;

    function __construct(
        $patient_id     = 0,
        $patient_name   = '',
        $patient_code   = '',
        $amount         = 0,
        $payment_method = 'cash',
        $note           = '',
        $cashier_id     = 0,
        $is_active      = 1,
        $created_by     = 0,
        $created_at     = '',
        $id             = 0,
        $invoice_id     = 0,
        $used_at        = ''
    ) {
        $this->id             = $id;
        $this->patient_id     = $patient_id;
        $this->patient_name   = $patient_name;
        $this->patient_code   = $patient_code;
        $this->amount         = $amount;
        $this->payment_method = $payment_method;
        $this->note           = $note;
        $this->cashier_id     = $cashier_id;
        $this->invoice_id     = (int)$invoice_id;
        $this->used_at        = $used_at !== '' ? (string)$used_at : null;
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

    function getAmount()        { return $this->amount; }
    function setAmount($v)      { $this->amount = $v; }

    function getPaymentMethod() { return $this->payment_method; }
    function setPaymentMethod($v){ $this->payment_method = $v; }

    function getNote()          { return $this->note; }
    function setNote($v)        { $this->note = $v; }

    function getCashierId()     { return $this->cashier_id; }
    function setCashierId($v)   { $this->cashier_id = $v; }

    function getInvoiceId()     { return $this->invoice_id; }
    function setInvoiceId($v)   { $this->invoice_id = (int)$v; }

    function getUsedAt()        { return $this->used_at; }
    function setUsedAt($v)      { $this->used_at = (string)$v; }

    function getIsActive()      { return $this->is_active; }
    function setIsActive($v)    { $this->is_active = $v; }

    function getCreatedBy()     { return $this->created_by; }
    function setCreatedBy($v)   { $this->created_by = $v; }

    function getCreatedAt()     { return $this->created_at; }
    function setCreatedAt($v)   { $this->created_at = $v; }
}
