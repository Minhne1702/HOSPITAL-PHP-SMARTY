<?php

/*************************************************************************
 * Class ClinicSpecialtyInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicSpecialtyInfo
{
    var $id;
    var $code;
    var $name;
    var $description;
    var $icon;
    var $color;
    var $sort_order;
    var $slug;
    var $is_active;
    var $created_at;
    var $updated_at;
    var $name_en;

    # Constructor
    function __construct($code = '', $name = '', $description = '', $icon = '', $color = '', $sort_order = 0, $is_active = 1, $created_at = '', $updated_at = '', $slug = '', $id = 0, $name_en = '')
    {
        $this->id = $id;
        $this->code = $code;
        $this->name = $name;
        $this->name_en = $name_en;
        $this->description = $description;
        $this->icon = $icon;
        $this->color = $color;
        $this->sort_order = $sort_order;
        $this->slug = $slug;
        $this->is_active = $is_active;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
        $this->updated_at = $updated_at ? $updated_at : date('Y-m-d H:i:s');
    }

    function getCode() { return $this->code; }
    function setCode($nValue) { $this->code = $nValue; }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getName($lang = 'vn') {
        if ($lang === 'en') {
            $en = trim((string)$this->name_en);
            if ($en !== '') return $en;
        }
        return $this->name;
    }
    function setName($nValue) { $this->name = $nValue; }

    function getNameEn() { return $this->name_en; }
    function setNameEn($nValue) { $this->name_en = $nValue; }

    function getDescription() { return $this->description; }
    function setDescription($nValue) { $this->description = $nValue; }

    function getIcon() { return $this->icon; }
    function setIcon($nValue) { $this->icon = $nValue; }

    function getColor() { return $this->color; }
    function setColor($nValue) { $this->color = $nValue; }

    function getSortOrder() { return $this->sort_order; }
    function setSortOrder($nValue) { $this->sort_order = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }

    function getUpdatedAt() { return $this->updated_at; }
    function setUpdatedAt($nValue) { $this->updated_at = $nValue; }
}
