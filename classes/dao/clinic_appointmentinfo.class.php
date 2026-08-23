<?php

/*************************************************************************
 * Class ClinicAppointmentInfo
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 *************************************************************************/
class ClinicAppointmentInfo
{
    var $id;
    var $booking_code;
    var $patient_id;
    var $doctor_id;
    var $doctor_schedule_id;
    var $clinic_id;
    var $book_time;
    var $appointment_time;
    var $symptoms_initial;
    var $appointment_type;
    var $status;
    var $is_paid;
    var $payment_deadline;
    var $cancel_reason;
    var $is_active;
    var $created_by;
    var $created_at;
    var $booking_source;
    var $consult_fee_vnd;

    # Constructor
    function __construct($booking_code = '', $patient_id = 0, $doctor_id = 0, $doctor_schedule_id = 0, $clinic_id = 0, $book_time = '', $appointment_time = '', $symptoms_initial = '', $appointment_type = 'normal', $status = CLINIC_APT_STATUS_PENDING_CONFIRMATION, $is_paid = 0, $payment_deadline = '', $cancel_reason = '', $is_active = 1, $created_by = 0, $created_at = '', $id = 0, $booking_source = 'web',$consult_fee_vnd = 0)
    {
        $this->id = $id;
        $this->booking_code = $booking_code;
        $this->patient_id = $patient_id;
        $this->doctor_id = $doctor_id;
        $this->doctor_schedule_id = $doctor_schedule_id;
        $this->clinic_id = $clinic_id;
        $this->book_time = $book_time;
        $this->appointment_time = $appointment_time;
        $this->symptoms_initial = $symptoms_initial;
        $this->appointment_type = $appointment_type;
        $this->status = $status;
        $this->is_paid = $is_paid;
        $this->payment_deadline = $payment_deadline;
        $this->cancel_reason = $cancel_reason;
        $this->is_active = $is_active;
        $this->created_by = $created_by;
        $this->created_at = $created_at ? $created_at : date('Y-m-d H:i:s');
        $this->booking_source = $booking_source;
        $this->consult_fee_vnd = (int)$consult_fee_vnd;
    }

    function getId() { return $this->id; }
    function setId($nValue) { $this->id = $nValue; }

    function getBookingCode() { return $this->booking_code; }
    function setBookingCode($nValue) { $this->booking_code = $nValue; }

    function getPatientId() { return $this->patient_id; }
    function setPatientId($nValue) { $this->patient_id = $nValue; }

    function getDoctorId() { return $this->doctor_id; }
    function setDoctorId($nValue) { $this->doctor_id = $nValue; }

    function getDoctorScheduleId() { return $this->doctor_schedule_id; }
    function setDoctorScheduleId($nValue) { $this->doctor_schedule_id = $nValue; }

    function getClinicId() { return $this->clinic_id; }
    function setClinicId($nValue) { $this->clinic_id = $nValue; }

    function getBookTime() { return $this->book_time; }
    function setBookTime($nValue) { $this->book_time = $nValue; }

    function getAppointmentTime() { return $this->appointment_time; }
    function setAppointmentTime($nValue) { $this->appointment_time = $nValue; }

    function getSymptomsInitial() { return $this->symptoms_initial; }
    function setSymptomsInitial($nValue) { $this->symptoms_initial = $nValue; }

    function getAppointmentType() { return $this->appointment_type; }
    function setAppointmentType($nValue) { $this->appointment_type = $nValue; }

    function getStatus() { return $this->status; }
    function setStatus($nValue) { $this->status = $nValue; }

    function getIsPaid() { return $this->is_paid; }
    function setIsPaid($nValue) { $this->is_paid = $nValue; }

    function getPaymentDeadline() { return $this->payment_deadline; }
    function setPaymentDeadline($nValue) { $this->payment_deadline = $nValue; }

    function getCancelReason() { return $this->cancel_reason; }
    function setCancelReason($nValue) { $this->cancel_reason = $nValue; }

    function getIsActive() { return $this->is_active; }
    function setIsActive($nValue) { $this->is_active = $nValue; }

    function getCreatedBy() { return $this->created_by; }
    function setCreatedBy($nValue) { $this->created_by = $nValue; }

    function getCreatedAt() { return $this->created_at; }
    function setCreatedAt($nValue) { $this->created_at = $nValue; }

    function getConsultFeeVnd() { return $this->consult_fee_vnd; }
    function setConsultFeeVnd($nValue) { $this->consult_fee_vnd = (int)$nValue; }

    function getBookingSource()
    {
        return $this->booking_source;
    }

    function setBookingSource($value)
    {
        $this->booking_source = $value;
    }
}
