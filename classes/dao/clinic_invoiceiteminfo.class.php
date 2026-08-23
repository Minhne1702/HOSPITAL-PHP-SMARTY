<?php

/*************************************************************************
 * Class ClinicInvoiceItemInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicInvoiceItemInfo
{
    var $id;
    var $invoice_id;
    var $item_type;
    var $item_name;
    var $ref_id;
    var $quantity;
    var $unit_price;
    var $total_price;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($invoice_id = 0, $item_type = 'exam', $item_name = '', $ref_id = 0, $quantity = 1, $unit_price = 0, $total_price = 0, $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->invoice_id = $invoice_id;
        $this->item_type = $item_type;
        $this->item_name = $item_name;
        $this->ref_id = $ref_id;
        $this->quantity = $quantity;
        $this->unit_price = $unit_price;
        $this->total_price = $total_price;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getInvoiceId() { return $this->invoice_id; }
    function setInvoiceId($nValue) { $this->invoice_id = $nValue; }

    function getItemType() { return $this->item_type; }
    function setItemType($nValue) { $this->item_type = $nValue; }

    function getItemName() { return $this->item_name; }
    function setItemName($nValue) { $this->item_name = $nValue; }

    function getRefId() { return $this->ref_id; }
    function setRefId($nValue) { $this->ref_id = $nValue; }

    function getQuantity() { return $this->quantity; }
    function setQuantity($nValue) { $this->quantity = $nValue; }

    function getUnitPrice() { return $this->unit_price; }
    function setUnitPrice($nValue) { $this->unit_price = $nValue; }

    function getTotalPrice() { return $this->total_price; }
    function setTotalPrice($nValue) { $this->total_price = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
