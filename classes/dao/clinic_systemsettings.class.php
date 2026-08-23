<?php
include_once ROOT_PATH . 'classes/database/model.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_systemsettinginfo.class.php';

class ClinicSystemSettings extends Model
{
    public $table;
    public $_db;

    public function __construct($database = '')
    {
        if (!$database) {
            global $db;
            $this->_db = $db;
        } else {
            $this->_db = $database;
        }

        $this->table = 'clinic_system_settings';
    }

    public function getObject($key)
    {
        $key = addslashes($key);
        $result = $this->select('*', "`config_key` = '$key'", array(), 0, 1);

        if ($result) {
            return new ClinicSystemSettingInfo(
                $result[0]['config_key'],
                $result[0]['config_value'],
                $result[0]['updated_at']
            );
        }

        return null;
    }

    public function getValue($key, $default = '')
    {
        $item = $this->getObject($key);
        if ($item) {
            return $item->getConfigValue();
        }

        return $default;
    }

    public function addData($data)
    {
        $key   = addslashes($data['config_key']);
        $value = addslashes($data['config_value']);

        return $this->_db->query(
            "INSERT INTO `$this->table`
        (`config_key`, `config_value`)
        VALUES
        ('$key', '$value')"
        );
    }

    public function updateData($data, $condition)
    {
        $value = addslashes($data['config_value']);

        return $this->_db->query(
            "UPDATE `$this->table`
        SET `config_value` = '$value'
        WHERE $condition"
        );
    }

    public function setValue($key, $value)
    {
        $key = addslashes($key);
        $value = addslashes((string)$value);

        $exists = $this->getObject($key);

        if ($exists) {
            return $this->updateData(
                array('config_value' => $value),
                "`config_key` = '$key'"
            );
        }

        return $this->addData(array(
            'config_key'   => $key,
            'config_value' => $value
        ));
    }

    public function getAllSettings()
    {
        $result = $this->select('*', '1>0');

        $data = array();

        if ($result) {
            foreach ($result as $row) {
                $data[$row['config_key']] = $row['config_value'];
            }
        }

        return $data;
    }
}
?>