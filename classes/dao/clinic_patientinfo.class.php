<?php

/*************************************************************************
 * Class ClinicPatientInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicPatientInfo
{
    var $id;
    var $user_id;
    var $cccd;
    var $full_name;
    var $birth_date;
    var $gender;
    var $bhyt_code;
    var $phone;
    var $email;
    var $address;
    var $medical_history;
    var $drug_allergies;
    var $is_active;
    var $created_by;
    var $created_at;
    var $slug;

    # Constructor
    function __construct($user_id = 0, $cccd = '', $full_name = '', $birth_date = '', $gender = '', $bhyt_code = '', $phone = '', $email = '', $address = '', $medical_history = '', $drug_allergies = '', $is_active = 1, $created_by = 0, $created_at = '', $slug = '', $id = 0)
    {
        $this->slug = $slug;
        $this->id = $id;
        $this->user_id = $user_id;
        $this->cccd = $cccd;
        $this->full_name = $full_name;
        $this->birth_date = $birth_date;
        $this->gender = $gender;
        $this->bhyt_code = $bhyt_code;
        $this->phone = $phone;
        $this->email = $email;
        $this->address = $address;
        $this->medical_history = $medical_history;
        $this->drug_allergies = $drug_allergies;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getUserId() { return $this->user_id; }
    function setUserId($nValue) { $this->user_id = $nValue; }

    function getCccd() { return $this->cccd; }
    function setCccd($nValue) { $this->cccd = $nValue; }

    function getFullName() { return $this->full_name; }
    function setFullName($nValue) { $this->full_name = $nValue; }

    function getBirthDate() { return $this->birth_date; }
    function setBirthDate($nValue) { $this->birth_date = $nValue; }

    function getGender() { return $this->gender; }
    function setGender($nValue) { $this->gender = $nValue; }

    function getBhytCode() { return $this->bhyt_code; }
    function setBhytCode($nValue) { $this->bhyt_code = $nValue; }

    function getPhone() { return $this->phone; }
    function setPhone($nValue) { $this->phone = $nValue; }

    function getEmail() { return $this->email; }
    function setEmail($nValue) { $this->email = $nValue; }

    function getAddress() { return $this->address; }
    function setAddress($nValue) { $this->address = $nValue; }

    function getMedicalHistory() { return $this->medical_history; }
    function setMedicalHistory($nValue) { $this->medical_history = $nValue; }

    function getDrugAllergies() { return $this->drug_allergies; }
    function setDrugAllergies($nValue) { $this->drug_allergies = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }

    function getSlug() { return $this->slug; }
    function setSlug($nValue) { $this->slug = $nValue; }
}
