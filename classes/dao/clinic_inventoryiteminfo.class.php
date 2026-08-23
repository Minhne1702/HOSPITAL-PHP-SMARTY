<?php

/*************************************************************************
 * Class ClinicInventoryItemInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicInventoryItemInfo
{
    var $id;
    var $drug_id;
    var $batch_number;
    var $expiry_date;
    var $quantity;
    var $import_date;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($drug_id = 0, $batch_number = '', $expiry_date = '', $quantity = 0, $import_date = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->drug_id = $drug_id;
        $this->batch_number = $batch_number;
        $this->expiry_date = $expiry_date;
        $this->quantity = $quantity;
        $this->import_date = $import_date;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getDrugId() { return $this->drug_id; }
    function setDrugId($nValue) { $this->drug_id = $nValue; }

    function getBatchNumber() { return $this->batch_number; }
    function setBatchNumber($nValue) { $this->batch_number = $nValue; }

    function getExpiryDate() { return $this->expiry_date; }
    function setExpiryDate($nValue) { $this->expiry_date = $nValue; }

    function getQuantity() { return $this->quantity; }
    function setQuantity($nValue) { $this->quantity = $nValue; }

    function getImportDate() { return $this->import_date; }
    function setImportDate($nValue) { $this->import_date = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
