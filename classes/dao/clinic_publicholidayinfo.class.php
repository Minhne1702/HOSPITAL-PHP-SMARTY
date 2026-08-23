<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * Module Name / Class Name
 * -------------------------------------------------------------
 *************************************************************************/

class ClinicPublicHolidayInfo
{
    var $id;
    var $holiday_month;
    var $holiday_day;
    var $title;
    var $is_active;
    var $created_at;
    var $slug;

    /**
     * @param int    $holiday_month 1–12
     * @param int    $holiday_day   1–31
     */
    function __construct($holiday_month = 1, $holiday_day = 1, $title = '', $is_active = 1, $created_at = '', $id = 0, $slug = '')
    {
        $this->id            = (int)$id;
        $this->holiday_month = (int)$holiday_month;
        $this->holiday_day   = (int)$holiday_day;
        $this->title         = $title;
        $this->is_active     = (int)$is_active;
        $this->created_at    = $created_at !== '' ? $created_at : date('Y-m-d H:i:s');
        $this->slug          = $slug;
    }

    function getId()
    {
        return $this->id;
    }
    function setId($v)
    {
        $this->id = $v;
    }
    function getHolidayMonth()
    {
        return $this->holiday_month;
    }
    function setHolidayMonth($v)
    {
        $this->holiday_month = (int)$v;
    }
    function getHolidayDay()
    {
        return $this->holiday_day;
    }
    function setHolidayDay($v)
    {
        $this->holiday_day = (int)$v;
    }

    /** dd/MM (hiển thị danh mục, không có năm). */
    function getDisplayDdMm()
    {
        return sprintf('%02d/%02d', $this->holiday_day, $this->holiday_month);
    }

    function getTitle()
    {
        return $this->title;
    }
    function setTitle($v)
    {
        $this->title = $v;
    }
    function getIsActive()
    {
        return $this->is_active;
    }
    function setIsActive($v)
    {
        $this->is_active = (int)$v;
    }
    function getCreatedAt()
    {
        return $this->created_at;
    }
    function setCreatedAt($v)
    {
        $this->created_at = $v;
    }
    function getSlug()
    {
        return $this->slug;
    }
    function setSlug($v)
    {
        $this->slug = $v;
    }
}
