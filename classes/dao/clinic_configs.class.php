<?php



include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_configinfo.class.php');

class ClinicConfigs extends Model
{
    var $store_id;
    var $table;
    var $_db;

    function __construct($store_id = 0, $database = '')
    {
        $this->store_id = $store_id;

        if (!$database) {
            global $db;
            $this->_db = $db;
        } else $this->_db = $database;
        $this->table = 'clinic_page_config';
        $this->_ensureTable();
    }

    
    private function _ensureTable()
    {
        if (function_exists('clinicAllowRuntimeSchemaChanges') && !clinicAllowRuntimeSchemaChanges()) {
            return;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `clinic_page_config` (
            `id`         INT(11)      NOT NULL AUTO_INCREMENT,
            `role`       VARCHAR(50)  NOT NULL,
            `page`       VARCHAR(100) NOT NULL,
            `properties` TEXT         DEFAULT NULL COMMENT 'Serialized PHP array — đúng pattern cty',
            `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
            `updated_at` DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_role_page` (`role`, `page`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $this->_db->query($sql);
    }

   
    private function _escapeSqlString($blob)
    {
        $blob = (string)$blob;
        if ($this->_db && isset($this->_db->connection) && $this->_db->connection instanceof mysqli) {
            return mysqli_real_escape_string($this->_db->connection, $blob);
        }

        return str_replace(array('\\', "'"), array('\\\\', "\\'"), $blob);
    }


    function getByRolePage($role, $page)
    {
        $role = addslashes(strtolower(trim((string)$role)));
        $page = addslashes(strtolower(trim((string)$page)));

        $result = $this->select('*',
            "`role` = '$role' AND `page` = '$page'");

        if ($result) {
           
            return new ClinicConfigInfo(
                $result[0]['role'],
                $result[0]['page'],
                $result[0]['properties'] 
            );
        }
        return null;
    }

    function saveRolePage($role, $page, $properties)
    {
        $role = addslashes(strtolower(trim((string)$role)));
        $page = addslashes(strtolower(trim((string)$page)));

        
        $blob = is_array($properties) ? serialize($properties) : (string)$properties;
        $escaped = $this->_escapeSqlString($blob);

        $now = date('Y-m-d H:i:s');
        $existing = $this->select('id', "`role` = '$role' AND `page` = '$page'");

        if ($existing) {
            return (bool)$this->_db->query(
                "UPDATE `{$this->table}`
                 SET `properties` = '$escaped', `is_active` = 1, `updated_at` = '$now'
                 WHERE `role` = '$role' AND `page` = '$page'"
            );
        }

        return (bool)$this->_db->query(
            "INSERT INTO `{$this->table}`
             (`role`, `page`, `properties`, `is_active`, `updated_at`)
             VALUES ('$role', '$page', '$escaped', 1, '$now')"
        );
    }

    // ── Lấy tất cả config của một role ────────────────────────────────
    function getAllByRole($role)
    {
        $role = addslashes(strtolower(trim((string)$role)));
        $results = $this->select('*', "`role` = '$role' AND `is_active` = 1");

        $configs = array();
        if ($results) {
            foreach ($results as $row) {
                $configs[$row['page']] = new ClinicConfigInfo(
                    $row['role'], $row['page'], $row['properties']
                );
            }
        }
        return $configs;
    }

    function cleanTrash() {
        $result = $this->delete("`is_active` = 0");
        if($result) return 1;
        return 0;
    }

    function getNumItems($pk = 'id', $condition = '1>0', $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE) {
        $rows = $this->countItems('id', $condition);
        if($rows) {
            $pages = ceil($rows/DEFAULT_ADMIN_ROWS_PER_PAGE);
            return array('rows'=>$rows,'pages'=>$pages);
        }
        return 0;
    }

}
?>
