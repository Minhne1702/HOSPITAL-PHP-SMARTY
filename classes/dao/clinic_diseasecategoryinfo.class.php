<?php

/*************************************************************************
 * Class ClinicDiseaseCategoryInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDiseaseCategoryInfo
{
    var $id;
    var $parent_id;
    var $category_code;
    var $category_name;
    var $description;
    var $slug;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($parent_id = 0, $category_code = '', $category_name = '', $description = '', $is_active = 1, $created_by = 0, $created_at = '', $slug = '', $id = 0)
    {
        $this->id = $id;
        $this->parent_id = $parent_id;
        $this->category_code = $category_code;
        $this->category_name = $category_name;
        $this->description = $description;
        $this->slug = $slug;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getParentId() { return $this->parent_id; }
    function setParentId($nValue) { $this->parent_id = $nValue; }

    function getCategoryCode() { return $this->category_code; }
    function setCategoryCode($nValue) { $this->category_code = $nValue; }

    function getCategoryName() { return $this->category_name; }
    function setCategoryName($nValue) { $this->category_name = $nValue; }

    function getDescription() { return $this->description; }
    function setDescription($nValue) { $this->description = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
