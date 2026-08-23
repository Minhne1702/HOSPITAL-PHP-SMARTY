<?php


class ClinicConfigInfo
{
    var $role;
    var $page;
    var $properties;

    /**
     * @param string       $role        Vai trò: admin, doctor, receptionist...
     * @param string       $page        Trang: dashboard, schedule, users...
     * @param string|array $properties  Serialized string (từ DB) hoặc PHP array
     */
    function __construct($role = '', $page = '', $properties = '')
    {
        $this->role = $role;
        $this->page = $page;

       
        if (is_array($properties)) {
            $this->properties = $properties;
        } elseif ($properties !== '' && $properties !== null) {
            $raw = (string)$properties;
            $unserialized = @unserialize($raw);
            if (!is_array($unserialized)) {
                $unserialized = @unserialize(stripslashes($raw));
            }
            $this->properties = is_array($unserialized) ? $unserialized : array();
        } else {
            $this->properties = array();
        }
    }

    function getRole() { return $this->role; }
    function getPage() { return $this->page; }


    function getProperty($key)
    {
        if (isset($this->properties[$key])) return $this->properties[$key];
        return '';
    }

    
    function setProperty($key, $nValue)
    {
        $this->properties[$key] = $nValue;
    }

    function getProperties()
    {
        return $this->properties;
    }

    function setProperties($nValue)
    {
        $this->properties = $nValue;
    }

    
    function serializeProperties()
    {
        return serialize($this->properties);
    }
}
?>
