<?php
/*************************************************************************
Class ClinicSlugInfo
----------------------------------------------------------------
DeraCMS 4.0 Project — HMS
Company: Derasoft Co., Ltd
Pattern theo classes/dao/sluginfo.class.php
**************************************************************************/
class ClinicSlugInfo {
    var $id;
    var $entity_type;
    var $entity_id;
    var $slug;
    var $date_created;

    function __construct($entity_type = '', $entity_id = 0, $slug = '', $date_created = '', $id = 0) {
        $this->id = $id;
        $this->entity_type = $entity_type;
        $this->entity_id = $entity_id;
        $this->slug = $slug;
        $this->date_created = $date_created ?: date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getEntityType() { return $this->entity_type; }
    function setEntityType($nValue) { $this->entity_type = $nValue; }

    function getEntityId() { return $this->entity_id; }
    function setEntityId($nValue) { $this->entity_id = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getDateCreated() { return $this->date_created; }
    function setDateCreated($nValue) { $this->date_created = $nValue; }
}
?>
