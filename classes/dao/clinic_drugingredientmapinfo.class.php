<?php

/*************************************************************************
 * Class ClinicDrugIngredientMapInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDrugIngredientMapInfo
{
    var $id;
    var $drug_id;
    var $ingredient_id;
    var $concentration;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($drug_id = 0, $ingredient_id = 0, $concentration = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->drug_id = $drug_id;
        $this->ingredient_id = $ingredient_id;
        $this->concentration = $concentration;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getDrugId() { return $this->drug_id; }
    function setDrugId($nValue) { $this->drug_id = $nValue; }

    function getIngredientId() { return $this->ingredient_id; }
    function setIngredientId($nValue) { $this->ingredient_id = $nValue; }

    function getConcentration() { return $this->concentration; }
    function setConcentration($nValue) { $this->concentration = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
