<?php

/*************************************************************************
 * Class ClinicPrescriptionItemInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicPrescriptionItemInfo
{
    var $id;
    var $prescription_id;
    var $drug_id;
    var $quantity;
    var $dosage_instruction;
    var $price_snapshot;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($prescription_id = 0, $drug_id = 0, $quantity = 1, $dosage_instruction = '', $price_snapshot = 0, $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->prescription_id = $prescription_id;
        $this->drug_id = $drug_id;
        $this->quantity = $quantity;
        $this->dosage_instruction = $dosage_instruction;
        $this->price_snapshot = $price_snapshot;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getPrescriptionId() { return $this->prescription_id; }
    function setPrescriptionId($nValue) { $this->prescription_id = $nValue; }

    function getDrugId() { return $this->drug_id; }
    function setDrugId($nValue) { $this->drug_id = $nValue; }

    function getQuantity() { return $this->quantity; }
    function setQuantity($nValue) { $this->quantity = $nValue; }

    function getDosageInstruction() { return $this->dosage_instruction; }
    function setDosageInstruction($nValue) { $this->dosage_instruction = $nValue; }

    function getPriceSnapshot() { return $this->price_snapshot; }
    function setPriceSnapshot($nValue) { $this->price_snapshot = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
