<?php

/*************************************************************************
 * Class ClinicDiseaseInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDiseaseInfo
{
    var $id;
    var $category_id;
    var $icd_code;
    var $disease_name;
    var $description;
    var $common_symptoms;
    var $slug;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($category_id = 0, $icd_code = '', $disease_name = '', $description = '', $common_symptoms = '', $is_active = 1, $created_by = 0, $created_at = '', $slug = '', $id = 0)
    {
        $this->id = $id;
        $this->category_id = $category_id;
        $this->icd_code = $icd_code;
        $this->disease_name = $disease_name;
        $this->description = $description;
        $this->common_symptoms = $common_symptoms;
        $this->slug = $slug;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getCategoryId() { return $this->category_id; }
    function setCategoryId($nValue) { $this->category_id = $nValue; }

    function getIcdCode() { return $this->icd_code; }
    function setIcdCode($nValue) { $this->icd_code = $nValue; }

    function getDiseaseName() { return $this->disease_name; }
    function setDiseaseName($nValue) { $this->disease_name = $nValue; }

    function getDescription() { return $this->description; }
    function setDescription($nValue) { $this->description = $nValue; }

    function getCommonSymptoms() { return $this->common_symptoms; }
    function setCommonSymptoms($nValue) { $this->common_symptoms = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
