<?php

/*************************************************************************
 * Class ClinicNotificationInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicNotificationInfo
{
    var $id;
    var $user_id;
    var $title;
    var $content;
    var $type;
    var $status;
    var $ref_type;
    var $ref_id;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($user_id = 0, $title = '', $content = '', $type = 'system', $status = 'unread', $ref_type = '', $ref_id = 0, $is_active = 1, $created_by = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->title = $title;
        $this->content = $content;
        $this->type = $type;
        $this->status = $status;
        $this->ref_type = $ref_type;
        $this->ref_id = $ref_id;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getUserId() { return $this->user_id; }
    function setUserId($nValue) { $this->user_id = $nValue; }

    function getTitle() { return $this->title; }
    function setTitle($nValue) { $this->title = $nValue; }

    function getContent() { return $this->content; }
    function setContent($nValue) { $this->content = $nValue; }

    function getType() { return $this->type; }
    function setType($nValue) { $this->type = $nValue; }

    function getStatus() { return $this->status; }
    function setStatus($nValue) { $this->status = $nValue; }

    function getRefType() { return $this->ref_type; }
    function setRefType($nValue) { $this->ref_type = $nValue; }

    function getRefId() { return $this->ref_id; }
    function setRefId($nValue) { $this->ref_id = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
