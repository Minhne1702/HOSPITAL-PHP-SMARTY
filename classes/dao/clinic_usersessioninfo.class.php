<?php

/*************************************************************************
 * Class ClinicUserSessionInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicUserSessionInfo
{
    var $id;
    var $user_id;
    var $token_hash;
    var $ip_address;
    var $device_info;
    var $expires_at;
    var $is_active;
    var $created_at;

    # Constructor
    function __construct($user_id = 0, $token_hash = '', $ip_address = '', $device_info = '', $expires_at = '', $is_active = 1, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->token_hash = $token_hash;
        $this->ip_address = $ip_address;
        $this->device_info = $device_info;
        $this->expires_at = $expires_at;
        $this->is_active = $is_active;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getUserId() { return $this->user_id; }
    function setUserId($nValue) { $this->user_id = $nValue; }

    function getTokenHash() { return $this->token_hash; }
    function setTokenHash($nValue) { $this->token_hash = $nValue; }

    function getIpAddress() { return $this->ip_address; }
    function setIpAddress($nValue) { $this->ip_address = $nValue; }

    function getDeviceInfo() { return $this->device_info; }
    function setDeviceInfo($nValue) { $this->device_info = $nValue; }

    function getExpiresAt() { return $this->expires_at; }
    function setExpiresAt($nValue) { $this->expires_at = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
