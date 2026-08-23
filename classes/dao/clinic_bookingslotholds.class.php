<?php

include_once(ROOT_PATH . 'classes/database/model.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_bookingslotholdinfo.class.php');

class ClinicBookingSlotHolds extends Model
{
    var $_db;

    function __construct($database = '')
    {
        if (!$database) {
            global $db;
            $this->_db = $db;
        } else {
            $this->_db = $database;
        }
        $this->table = 'clinic_booking_slot_holds';
    }

    function deleteExpired()
    {
        $now = date('Y-m-d H:i:s');

        $condition = "`expires_at` < '$now'";

        return $this->delete($condition);
    }

    function getActiveHoldForSlot($doctorId, $slotStart)
{
    $doctorId = (int)$doctorId;
    $slot = addslashes(trim((string)$slotStart));

    if ($doctorId <= 0 || $slot === '') {
        return '';
    }

    $now = date('Y-m-d H:i:s');

    $res = $this->select(
        '*', "`doctor_id` = '$doctorId' AND `slot_start` = '$slot' AND `expires_at` > '" . addslashes($now) . "'", array('id' => 'DESC'), 0, 1);

    if (!$res || !isset($res[0])) {
        return '';
    }

    $r = $res[0];

    return self::fromRow($r);
}

    /** @param array<string, mixed> $r */
    private static function fromRow($r)
    {
        return new ClinicBookingSlotHoldInfo(
            isset($r['doctor_id']) ? $r['doctor_id'] : 0,
            isset($r['slot_start']) ? $r['slot_start'] : '',
            isset($r['patient_id']) ? $r['patient_id'] : 0,
            isset($r['expires_at']) ? $r['expires_at'] : '',
            isset($r['appointment_id']) && $r['appointment_id'] !== null && $r['appointment_id'] !== ''
                ? (int)$r['appointment_id']
                : null,
            isset($r['created_at']) ? $r['created_at'] : '',
            isset($r['id']) ? (int)$r['id'] : 0
        );
    }

    /** Xoá các hold của bệnh nhân / slot cụ thể trước khi đặt mới */
    function clearStaleForPatientOnSlot($doctorId, $slotStart, $patientId)
    {
        $doctorId = (int)$doctorId;
        $patientId = (int)$patientId;
        $slot = addslashes(trim((string)$slotStart));

        return $this->_db->query(
            "DELETE FROM `$this->table` WHERE `doctor_id` = '$doctorId' AND `slot_start` = '$slot' "
            . "AND (`expires_at` < NOW() OR `patient_id` = '$patientId')"
        );
    }

    function upsertPatientHold($doctorId, $slotStart, $patientId, $minutesHold)
    {
        $doctorId = (int)$doctorId;
        $patientId = (int)$patientId;
        $minutesHold = max(1, (int)$minutesHold);

        $slot = trim((string)$slotStart);
        $slotEscaped = addslashes($slot);

        if ($doctorId <= 0 || $patientId <= 0 || $slot == '') {
            return 0;
        }

        $this->deleteExpired();

        $exist = $this->getActiveHoldForSlot($doctorId, $slot);

        if ($exist && (int)$exist->getPatientId() !== $patientId) {
            return 0;
        }

        $this->_db->query(
            "DELETE FROM `$this->table`
         WHERE `doctor_id` = '$doctorId'
         AND `slot_start` = '$slotEscaped'
         AND `patient_id` = '$patientId'"
        );

        $expires = date('Y-m-d H:i:s', time() + $minutesHold * 60);

        return $this->add(array(
            'doctor_id' => $doctorId,
            'slot_start' => $slot,
            'patient_id' => $patientId,
            'expires_at' => $expires,
            'appointment_id' => null,
            'created_at' => date('Y-m-d H:i:s'),
        ), 'id', 'NULL');
    }

    function deletePatientHolds($patientId)
    {
        return $this->_db->query("DELETE FROM `$this->table` WHERE `patient_id` = '" . (int)$patientId . "'");
    }

    function attachAppointment($doctorId, $slotStart, $patientId, $appointmentId)
    {
        $doctorId = (int)$doctorId;
        $patientId = (int)$patientId;
        $appointmentId = (int)$appointmentId;
        $slotEscaped = addslashes(trim((string)$slotStart));

        return $this->update(
            array('appointment_id' => $appointmentId),
            "`doctor_id` = '$doctorId' AND `patient_id` = '$patientId' AND `slot_start` = '$slotEscaped'"
        );
    }
}
