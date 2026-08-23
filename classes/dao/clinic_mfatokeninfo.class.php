<?php

/*************************************************************************
 * Class ClinicMfaTokenInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicMfaTokenInfo
{
    var $id;
    var $user_id;
    var $token;
    var $type;
    var $expires_at;
    var $is_used;
    var $created_at;

    # Constructor
    function __construct($user_id = 0, $token = '', $type = 'email', $expires_at = '', $is_used = 0, $created_at = '', $id = 0)
    {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->token = $token;
        $this->type = $type;
        $this->expires_at = $expires_at;
        $this->is_used = $is_used;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getUserId() { return $this->user_id; }
    function setUserId($nValue) { $this->user_id = $nValue; }

    function getToken() { return $this->token; }
    function setToken($nValue) { $this->token = $nValue; }

    function getType() { return $this->type; }
    function setType($nValue) { $this->type = $nValue; }

    function getExpiresAt() { return $this->expires_at; }
    function setExpiresAt($nValue) { $this->expires_at = $nValue; }

    function getIsUsed() { return $this->is_used; }
    function setIsUsed($nValue) { $this->is_used = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
