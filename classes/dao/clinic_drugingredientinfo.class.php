<?php

/*************************************************************************
 * Class ClinicDrugIngredientInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDrugIngredientInfo
{
    var $id;
    var $ingredient_code;
    var $ingredient_name;
    var $description;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($ingredient_code = '', $ingredient_name = '', $description = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->ingredient_code = $ingredient_code;
        $this->ingredient_name = $ingredient_name;
        $this->description = $description;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getIngredientCode() { return $this->ingredient_code; }
    function setIngredientCode($nValue) { $this->ingredient_code = $nValue; }

    function getIngredientName() { return $this->ingredient_name; }
    function setIngredientName($nValue) { $this->ingredient_name = $nValue; }

    function getDescription() { return $this->description; }
    function setDescription($nValue) { $this->description = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
