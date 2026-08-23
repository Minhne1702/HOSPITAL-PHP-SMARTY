<?php
class ClinicSystemSettingInfo
{
    public $config_key;
    public $config_value;
    public $updated_at;

    public function __construct($config_key, $config_value = '', $updated_at = '')
    {
        $this->config_key   = $config_key;
        $this->config_value = $config_value;
        $this->updated_at   = $updated_at;
    }

    public function getConfigKey()
    {
        return $this->config_key;
    }

    public function getConfigValue()
    {
        return $this->config_value;
    }

    public function getUpdatedAt()
    {
        return $this->updated_at;
    }
}
?>