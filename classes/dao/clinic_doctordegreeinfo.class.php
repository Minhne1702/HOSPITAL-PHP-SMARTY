<?php

/*************************************************************************
 * Class ClinicDoctorDegreeInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicDoctorDegreeInfo
{
    var $id;
    var $name;
    var $group_key;
    var $price_min_vnd;
    var $price_max_vnd;
    /** Giá ngày thường — ưu tiên khi đặt lịch không phải ngày lễ trong danh mục lễ. */
    var $price_regular_vnd;
    /** Giá ngày lễ — áp khi khám trùng danh mục ngày lễ BV. */
    var $price_holiday_vnd;
    var $surcharge_percent;
    var $is_active;
    var $created_at;
    var $updated_at;
    var $name_en;
    var $slug;

    # Constructor
    function __construct($name = '', $group_key = 'info', $is_active = 1, $created_at = '', $updated_at = '', $id = 0, $price_min_vnd = 0, $price_max_vnd = 0, $price_regular_vnd = 0, $price_holiday_vnd = 0, $surcharge_percent = 0, $name_en = '', $slug = '')
    {
        $this->id = $id;
        $this->name = $name;
        $this->name_en = $name_en;
        $this->group_key = $group_key ? $group_key : 'info';
        $this->price_min_vnd = (int)$price_min_vnd;
        $this->price_max_vnd = (int)$price_max_vnd;
        $this->price_regular_vnd = (int)$price_regular_vnd;
        $this->price_holiday_vnd = (int)$price_holiday_vnd;
        $this->surcharge_percent = (float)$surcharge_percent;
        $this->is_active = (int)$is_active;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
        $this->updated_at = $updated_at ? $updated_at : date('Y-m-d H:i:s');
        $this->slug = $slug;
    }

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

    function getGroupKey() { return $this->group_key; }
    function setGroupKey($nValue) { $this->group_key = $nValue; }

    function getPriceMinVnd() { return $this->price_min_vnd; }
    function setPriceMinVnd($nValue) { $this->price_min_vnd = (int)$nValue; }

    function getPriceMaxVnd() { return $this->price_max_vnd; }
    function setPriceMaxVnd($nValue) { $this->price_max_vnd = (int)$nValue; }

    function getPriceRegularVnd() { return $this->price_regular_vnd; }
    function setPriceRegularVnd($nValue) { $this->price_regular_vnd = (int)$nValue; }

    function getPriceHolidayVnd() { return $this->price_holiday_vnd; }
    function setPriceHolidayVnd($nValue) { $this->price_holiday_vnd = (int)$nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = (int)$nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }

    function getUpdatedAt() { return $this->updated_at; }
    function setUpdatedAt($nValue) { $this->updated_at = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getSurchargePercent() { return $this->surcharge_percent; }
function setSurchargePercent($nValue) { $this->surcharge_percent = (float)$nValue; }
}
