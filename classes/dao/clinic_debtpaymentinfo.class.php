<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * ClinicDebtPaymentInfo
 * -------------------------------------------------------------
 *************************************************************************/

class ClinicDebtPaymentInfo
{
    var $id;
    var $debt_id;
    var $amount;
    var $payment_method;
    var $note;
    var $cashier_id;
    var $is_active;
    var $created_by;
    var $created_at;

    function __construct(
        $debt_id        = 0,
        $amount         = 0,
        $payment_method = 'cash',
        $note           = '',
        $cashier_id     = 0,
        $is_active      = 1,
        $created_by     = 0,
        $created_at     = '',
        $id             = 0
    ) {
        $this->id             = $id;
        $this->debt_id        = $debt_id;
        $this->amount         = $amount;
        $this->payment_method = $payment_method;
        $this->note           = $note;
        $this->cashier_id     = $cashier_id;
        $this->is_active      = $is_active;
        $this->created_by     = $created_by;
        $this->created_at     = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId()            { return $this->id; }
    function setId($v)          { $this->id = $v; }

    function getDebtId()        { return $this->debt_id; }
    function setDebtId($v)      { $this->debt_id = $v; }

    function getAmount()        { return $this->amount; }
    function setAmount($v)      { $this->amount = $v; }

    function getPaymentMethod() { return $this->payment_method; }
    function setPaymentMethod($v){ $this->payment_method = $v; }

    function getNote()          { return $this->note; }
    function setNote($v)        { $this->note = $v; }

    function getCashierId()     { return $this->cashier_id; }
    function setCashierId($v)   { $this->cashier_id = $v; }

    function getIsActive()      { return $this->is_active; }
    function setIsActive($v)    { $this->is_active = $v; }

    function getCreatedBy()     { return $this->created_by; }
    function setCreatedBy($v)   { $this->created_by = $v; }

    function getCreatedAt()     { return $this->created_at; }
    function setCreatedAt($v)   { $this->created_at = $v; }
}
