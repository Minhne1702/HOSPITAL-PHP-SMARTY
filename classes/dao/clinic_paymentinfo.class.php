<?php

/*************************************************************************
 * Class ClinicPaymentInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicPaymentInfo
{
    var $id;
    var $invoice_id;
    var $amount;
    var $method;
    var $cashier_id;
    var $paid_at;
    var $notes;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($invoice_id = 0, $amount = 0, $method = 'cash', $cashier_id = 0, $paid_at = '', $notes = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->invoice_id = $invoice_id;
        $this->amount = $amount;
        $this->method = $method;
        $this->cashier_id = $cashier_id;
        $this->paid_at = $paid_at;
        $this->notes = $notes;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getInvoiceId() { return $this->invoice_id; }
    function setInvoiceId($nValue) { $this->invoice_id = $nValue; }

    function getAmount() { return $this->amount; }
    function setAmount($nValue) { $this->amount = $nValue; }

    function getMethod() { return $this->method; }
    function setMethod($nValue) { $this->method = $nValue; }

    function getCashierId() { return $this->cashier_id; }
    function setCashierId($nValue) { $this->cashier_id = $nValue; }

    function getPaidAt() { return $this->paid_at; }
    function setPaidAt($nValue) { $this->paid_at = $nValue; }

    function getNotes() { return $this->notes; }
    function setNotes($nValue) { $this->notes = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
