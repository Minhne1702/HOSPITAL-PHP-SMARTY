<?php

class ClinicDoctorInfo
{
    var $id;
    var $user_id;
    var $clinic_id;
    var $doctor_code;
    var $full_name;
    var $specialty;
    var $degree;
    var $avatar;
    var $bio;
    var $bio_en;
    var $slug;
    var $license_number;
    var $is_active;
    var $created_by;
    var $created_at;

    # Constructor
    function __construct($user_id = 0, $clinic_id = 0, $doctor_code = '', $full_name = '', $specialty = '', $license_number = '', $is_active = 1, $created_by = 0, $created_at = '', $slug = '', $id = 0, $degree = '', $avatar = '', $bio = '', $bio_en = '')
    {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->clinic_id = $clinic_id;
        $this->doctor_code = $doctor_code;
        $this->full_name = $full_name;
        $this->specialty = $specialty;
        $this->license_number = $license_number;
        $this->degree = $degree;
        $this->avatar = $avatar;
        $this->bio = $bio;
        $this->bio_en = $bio_en;
        $this->slug = $slug;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getUserId() { return $this->user_id; }
    function setUserId($nValue) { $this->user_id = $nValue; }

    function getClinicId() { return $this->clinic_id; }
    function setClinicId($nValue) { $this->clinic_id = $nValue; }

    function getDoctorCode() { return $this->doctor_code; }
    function setDoctorCode($nValue) { $this->doctor_code = $nValue; }

    function getFullName() { return $this->full_name; }
    function setFullName($nValue) { $this->full_name = $nValue; }

    function getSpecialty() { return $this->specialty; }
    function setSpecialty($nValue) { $this->specialty = $nValue; }

    function getLicenseNumber() { return $this->license_number; }
    function setLicenseNumber($nValue) { $this->license_number = $nValue; }

    function getDegree() { return $this->degree; }
    function setDegree($nValue) { $this->degree = $nValue; }

    function getAvatar() { return $this->avatar; }
    function setAvatar($nValue) { $this->avatar = $nValue; }

    function getBio($lang = 'vn') {
        if ($lang === 'en') {
            return trim((string)$this->bio_en);
        }
        return $this->bio;
    }
    function setBio($nValue) { $this->bio = $nValue; }

    function getBioEn() { return $this->bio_en; }
    function setBioEn($nValue) { $this->bio_en = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }
}
