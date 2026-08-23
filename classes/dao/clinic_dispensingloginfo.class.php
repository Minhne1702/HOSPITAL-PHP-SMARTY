<?php

/*************************************************************************
 * Class ClinicDispensingLogInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDispensingLogInfo
{
    var $id;
    var $prescription_item_id;
    var $inventory_item_id;
    var $quantity_dispensed;
    var $pharmacist_id;
    var $dispensed_at;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($prescription_item_id = 0, $inventory_item_id = 0, $quantity_dispensed = 0, $pharmacist_id = 0, $dispensed_at = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->prescription_item_id = $prescription_item_id;
        $this->inventory_item_id = $inventory_item_id;
        $this->quantity_dispensed = $quantity_dispensed;
        $this->pharmacist_id = $pharmacist_id;
        $this->dispensed_at = $dispensed_at;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getPrescriptionItemId() { return $this->prescription_item_id; }
    function setPrescriptionItemId($nValue) { $this->prescription_item_id = $nValue; }

    function getInventoryItemId() { return $this->inventory_item_id; }
    function setInventoryItemId($nValue) { $this->inventory_item_id = $nValue; }

    function getQuantityDispensed() { return $this->quantity_dispensed; }
    function setQuantityDispensed($nValue) { $this->quantity_dispensed = $nValue; }

    function getPharmacistId() { return $this->pharmacist_id; }
    function setPharmacistId($nValue) { $this->pharmacist_id = $nValue; }

    function getDispensedAt() { return $this->dispensed_at; }
    function setDispensedAt($nValue) { $this->dispensed_at = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
