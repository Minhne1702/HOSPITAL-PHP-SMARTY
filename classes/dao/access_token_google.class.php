<?php
/*************************************************************************
Class AccessTokenGoogle
Quản lý access_token Google/Firebase trong database
**************************************************************************/

include_once(ROOT_PATH.'classes/database/model.class.php');

class AccessTokenGoogle extends Model
{
    var $table;
    var $_db;

    function __construct($database = '')
    {
        global $db;

        $this->table ='clinic_access_token_google';
        $this->_db = $database ? $database : $db;
    }

    function getObject($id)
    {
        $result = $this->select('*', "`id` = '$id'");

        if ($result) {
            return new AccessTokenGoogleInfo(
                $result[0]['id'],
                $result[0]['access_token'],
                $result[0]['expire']
            );
        }

        return 0;
    }

    function getObjectNew()
    {
        $result = $this->select('*', '1=1', array('id' => 'DESC'), 1);

        if ($result) {
            return new AccessTokenGoogleInfo(
                $result[0]['id'],
                $result[0]['access_token'],
                $result[0]['expire']
            );
        }

        return 0;
    }

    function updateData($fields, $id)
    {
        return $this->update($fields, "`id` = '$id'");
    }

    function addData($fields)
    {
        return $this->add($fields);
    }
}

class AccessTokenGoogleInfo
{
    var $id;
    var $access_token;
    var $expire;

    function __construct($id, $access_token, $expire)
    {
        $this->id = $id;
        $this->access_token = $access_token;
        $this->expire = $expire;
    }

    function getId()
    {
        return $this->id;
    }

    function getAccessToken()
    {
        return $this->access_token;
    }

    function getExpire()
    {
        return $this->expire;
    }
}
?>