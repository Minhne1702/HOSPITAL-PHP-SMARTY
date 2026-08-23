<?php

/*************************************************************************
 * Class ClinicAuditLogInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicAuditLogInfo
{
    var $id;
    var $user_id;
    var $action;
    var $entity_type;
    var $entity_id;
    var $ip_address;
    var $user_agent;
    var $details;
    var $created_at;

    # Constructor
    function __construct($user_id = 0, $action = '', $entity_type = '', $entity_id = 0, $ip_address = '', $user_agent = '', $details = '', $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->action = $action;
        $this->entity_type = $entity_type;
        $this->entity_id = $entity_id;
        $this->ip_address = $ip_address;
        $this->user_agent = $user_agent;
        $this->details = $details;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getUserId() { return $this->user_id; }
    function setUserId($nValue) { $this->user_id = $nValue; }

    function getAction() { return $this->action; }
    function setAction($nValue) { $this->action = $nValue; }

    function getEntityType() { return $this->entity_type; }
    function setEntityType($nValue) { $this->entity_type = $nValue; }

    function getEntityId() { return $this->entity_id; }
    function setEntityId($nValue) { $this->entity_id = $nValue; }

    function getIpAddress() { return $this->ip_address; }
    function setIpAddress($nValue) { $this->ip_address = $nValue; }

    function getUserAgent() { return $this->user_agent; }
    function setUserAgent($nValue) { $this->user_agent = $nValue; }

    function getDetails() { return $this->details; }
    function setDetails($nValue) { $this->details = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
