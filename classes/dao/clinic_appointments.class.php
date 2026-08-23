<?php

/*************************************************************************
 * Class ClinicAppointments
 * -------------------------------------------------------------
 * HMS - Hospital Management System (DeraCMS 4.0 Project)
 * Table: appointments
 *************************************************************************/
include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');

class ClinicAppointments extends Model
{
    var $table;
    var $_db;

    function __construct($database = '')
    {
        if (!$database) {
            global $db;
            $this->_db = $db;
        } else $this->_db = $database;
        $this->table = "clinic_appointments";
    }

    /*-----------------------------------------------------------------------*
     * getObject
     *-----------------------------------------------------------------------*/
    function getObject($value = '0', $key = 'id', $condition = '1>0')
    {
        $result = array();
        try {
            $result = $this->select('*', "`$key` = '$value' AND ($condition)");
        } catch (\mysqli_sql_exception $e) {
            error_log('ClinicAppointments::getObject failed: ' . $e->getMessage());
            // Return empty string to prevent fatal error when table is missing.
        }
        if ($result) {
            return new ClinicAppointmentInfo(
                $result[0]['booking_code'],
                $result[0]['patient_id'],
                $result[0]['doctor_id'],
                $result[0]['doctor_schedule_id'],
                $result[0]['clinic_id'],
                $result[0]['book_time'],
                $result[0]['appointment_time'],
                $result[0]['symptoms_initial'],
                $result[0]['appointment_type'],
                $result[0]['status'],
                $result[0]['is_paid'],
                isset($result[0]['payment_deadline']) && $result[0]['payment_deadline'] !== null
                    ? $result[0]['payment_deadline']
                    : '',
                $result[0]['cancel_reason'],
                $result[0]['is_active'],
                $result[0]['created_by'],
                $result[0]['created_at'],
                $result[0]['id'],
                isset($result[0]['booking_source']) ? $result[0]['booking_source'] : 'web',
                isset($result[0]['consult_fee_vnd']) ? (int)$result[0]['consult_fee_vnd'] : 0
            );
        }
        return '';
    }

    /*-----------------------------------------------------------------------*
     * getObjects
     *-----------------------------------------------------------------------*/
    function getObjects($page = 1, $condition = '1>0', $sort = array(), $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE)
    {
        if (!$page) $page = 1;
        $start = ($page - 1) * $items_per_page;
        $results = array();
        try {
            $results = $this->select('*', "$condition", $sort, $start, $items_per_page);
        } catch (\mysqli_sql_exception $e) {
            error_log('ClinicAppointments::getObjects failed: ' . $e->getMessage());
            // Return empty array to prevent fatal error when table is missing.
        }

        if ($results) {
            $objects = array();
            foreach ($results as $key => $result) {
                $objects[] = new ClinicAppointmentInfo(
                    $result['booking_code'],
                    $result['patient_id'],
                    $result['doctor_id'],
                    $result['doctor_schedule_id'],
                    $result['clinic_id'],
                    $result['book_time'],
                    $result['appointment_time'],
                    $result['symptoms_initial'],
                    $result['appointment_type'],
                    $result['status'],
                    $result['is_paid'],
                    isset($result['payment_deadline']) && $result['payment_deadline'] !== null
                        ? $result['payment_deadline']
                        : '',
                    $result['cancel_reason'],
                    $result['is_active'],
                    $result['created_by'],
                    $result['created_at'],
                    $result['id'],
                    isset($result['booking_source']) ? $result['booking_source'] : 'web',
                    isset($result['consult_fee_vnd']) ? (int)$result['consult_fee_vnd'] : 0
                );
            }
            return $objects;
        }
        return '';
    }

    /*-----------------------------------------------------------------------*
     * addData
     *-----------------------------------------------------------------------*/
    function addData($fields, $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }
        if (!is_array($fields) || !$fields) return 0;

        if (array_key_exists($key, $fields) && ($fields[$key] === '' || $fields[$key] === '0' || $fields[$key] === 0 || $fields[$key] === null)) {
            unset($fields[$key]);
        }

        $result = $this->add($fields, $key, 'NULL');
        if ($result) return $result;
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * updateData
     *-----------------------------------------------------------------------*/
    function updateData($fields, $value = '', $key = 'id')
    {
        if (is_object($fields)) {
            $fields = get_object_vars($fields);
        }
        if (!is_array($fields) || !$fields) return 0;

        if (array_key_exists($key, $fields)) {
            unset($fields[$key]);
        }

        $result = $this->update($fields, "`$key` = '$value'");
        if ($result) return $result;
        return 0;
    }

    /*-----------------------------------------------------------------------*
     * changeStatus
     *-----------------------------------------------------------------------*/
    function changeStatus($id = 0, $status = '', $condition = '')
    {
        if (!$id) return 0;
        if ($this->update(array('is_active' => $status), "`id` = '$id'" . ($condition ? " AND $condition" : ""))) return 1;
        return 0;
    }

    function generateBookingCode()
    {
        for ($i = 0; $i < 20; $i++) {
            $randomNumber = rand(0, 99999999);

            $bookingCode = str_pad($randomNumber, 8, '0', STR_PAD_LEFT);

            $exist = $this->select(
                'id',
                "`booking_code` = '$bookingCode'"
            );

            if (!$exist) {
                return $bookingCode;
            }
        }

        $randomNumber = rand(0, 99999999);
        $bookingCode = str_pad($randomNumber, 8, '0', STR_PAD_LEFT);

        return $bookingCode;
    }

    function getByBookingCode($booking_code) { return $this->getObject($booking_code, 'booking_code'); }

    function moveToNextStatus($appointment_id) {
        $obj = $this->getObject($appointment_id);
        if (!$obj) return 0;
        $map = array(
            CLINIC_APT_STATUS_PENDING_CONFIRMATION => CLINIC_APT_STATUS_WAITING_EXAM,
            CLINIC_APT_STATUS_WAITING_EXAM         => CLINIC_APT_STATUS_IN_EXAM,
            CLINIC_APT_STATUS_IN_EXAM              => CLINIC_APT_STATUS_PENDING_PAYMENT,
            CLINIC_APT_STATUS_PENDING_PAYMENT      => CLINIC_APT_STATUS_PENDING_DISPENSE,
            CLINIC_APT_STATUS_PENDING_DISPENSE     => CLINIC_APT_STATUS_COMPLETED,
        );
        $cur = $obj->getStatus();
        if (!isset($map[$cur])) return 0;
        return $this->update(array('status' => $map[$cur]), "`id` = '$appointment_id'");
    }

    function setStatus($appointment_id, $status, $reason = '') {
        $data = array('status' => $status);
        if ($reason) $data['cancel_reason'] = $reason;
        return $this->update($data, "`id` = '$appointment_id'");
    }

    function markPaid($appointment_id) {
        return $this->update(array('is_paid' => 1), "`id` = '$appointment_id'");
    }

    function autoCancelExpired()
    {
        $now = date('Y-m-d H:i:s');

        $condition = "`status` = '" . CLINIC_APT_STATUS_PENDING_CONFIRMATION . "'";
        $condition .= " AND `is_paid` = 0";
        $condition .= " AND `payment_deadline` IS NOT NULL";
        $condition .= " AND `payment_deadline` < '$now'";

        $data = array(
            'status' => CLINIC_APT_STATUS_CANCELLED,
            'cancel_reason' => 'Auto-cancelled: quá hạn thanh toán'
        );

        return $this->update($data, $condition);
    }

    function getByPatient($patient_id, $page = 1) {
        return $this->getObjects($page, "`patient_id` = '$patient_id'", array('book_time' => 'DESC'));
    }

    function getActiveByPatient($patient_id) {
        $cond = "`patient_id` = '$patient_id' AND `status` NOT IN ('"
            . CLINIC_APT_STATUS_COMPLETED . "','" . CLINIC_APT_STATUS_CANCELLED . "')";
        return $this->getObjects(1, $cond, array('book_time' => 'DESC'), 9999);
    }

    function getByDoctorAndStatus($doctor_id, $status, $page = 1) {
        return $this->getObjects($page, "`doctor_id` = '$doctor_id' AND `status` = '$status'",
                                 array('book_time' => 'ASC'));
    }

}
