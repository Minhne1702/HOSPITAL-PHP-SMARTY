<?php

/*************************************************************************
 * Class ClinicMapLayer1Info
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicMapLayer1Info
{
    var $id;
    var $disease_category_id;
    var $drug_category_id;
    var $priority;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($disease_category_id = 0, $drug_category_id = 0, $priority = 0, $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->disease_category_id = $disease_category_id;
        $this->drug_category_id = $drug_category_id;
        $this->priority = $priority;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getDiseaseCategoryId() { return $this->disease_category_id; }
    function setDiseaseCategoryId($nValue) { $this->disease_category_id = $nValue; }

    function getDrugCategoryId() { return $this->drug_category_id; }
    function setDrugCategoryId($nValue) { $this->drug_category_id = $nValue; }

    function getPriority() { return $this->priority; }
    function setPriority($nValue) { $this->priority = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
