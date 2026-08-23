<?php

/*************************************************************************
 * Class ClinicDiseaseIngredientMapInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDiseaseIngredientMapInfo
{
    var $id;
    var $disease_id;
    var $ingredient_id;
    var $priority;
    var $notes;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($disease_id = 0, $ingredient_id = 0, $priority = 0, $notes = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->disease_id = $disease_id;
        $this->ingredient_id = $ingredient_id;
        $this->priority = $priority;
        $this->notes = $notes;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getDiseaseId() { return $this->disease_id; }
    function setDiseaseId($nValue) { $this->disease_id = $nValue; }

    function getIngredientId() { return $this->ingredient_id; }
    function setIngredientId($nValue) { $this->ingredient_id = $nValue; }

    function getPriority() { return $this->priority; }
    function setPriority($nValue) { $this->priority = $nValue; }

    function getNotes() { return $this->notes; }
    function setNotes($nValue) { $this->notes = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
