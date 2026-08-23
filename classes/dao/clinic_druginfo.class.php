<?php

/*************************************************************************
 * Class ClinicDrugInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDrugInfo
{
    var $id;
    var $category_id;
    var $drug_code;
    var $drug_name;
    var $dosage_form;
    var $unit;
    var $strength;
    var $side_effects;
    var $contraindications;
    var $price;
    var $slug;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($category_id = 0, $drug_code = '', $drug_name = '', $dosage_form = '', $unit = '', $strength = '', $side_effects = '', $contraindications = '', $price = 0, $is_active = 1, $created_by = 0, $created_at = '', $slug = '', $id = 0)
    {
        $this->id = $id;
        $this->category_id = $category_id;
        $this->drug_code = $drug_code;
        $this->drug_name = $drug_name;
        $this->dosage_form = $dosage_form;
        $this->unit = $unit;
        $this->strength = $strength;
        $this->side_effects = $side_effects;
        $this->contraindications = $contraindications;
        $this->price = $price;
        $this->slug = $slug;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getCategoryId() { return $this->category_id; }
    function setCategoryId($nValue) { $this->category_id = $nValue; }

    function getDrugCode() { return $this->drug_code; }
    function setDrugCode($nValue) { $this->drug_code = $nValue; }

    function getDrugName() { return $this->drug_name; }
    function setDrugName($nValue) { $this->drug_name = $nValue; }

    function getDosageForm() { return $this->dosage_form; }
    function setDosageForm($nValue) { $this->dosage_form = $nValue; }

    function getUnit() { return $this->unit; }
    function setUnit($nValue) { $this->unit = $nValue; }

    function getStrength() { return $this->strength; }
    function setStrength($nValue) { $this->strength = $nValue; }

    function getSideEffects() { return $this->side_effects; }
    function setSideEffects($nValue) { $this->side_effects = $nValue; }

    function getContraindications() { return $this->contraindications; }
    function setContraindications($nValue) { $this->contraindications = $nValue; }

    function getPrice() { return $this->price; }
    function setPrice($nValue) { $this->price = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
