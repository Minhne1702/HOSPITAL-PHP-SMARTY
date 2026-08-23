<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctorweekdays.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_publicholidays.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_bookingslotholds.class.php');

$doctorId = (int)($_GET['doctor_id'] ?? 0);
$date     = trim((string)($_GET['date'] ?? ''));
$dateEsc  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';

if ($doctorId <= 0 || $dateEsc === '') {
    echo json_encode(['success' => false, 'message' => '', 'slots' => []]);
    exit;
}

$weekdaysDao = new ClinicDoctorWeekdays();
$holidaysDao = new ClinicPublicHolidays();
$appointmentsDao = new ClinicAppointments();
$holdsDao = new ClinicBookingSlotHolds();

$slots = clinicBookingBuildSlotsPayload($doctorId, $dateEsc, $weekdaysDao, $holidaysDao, $appointmentsDao, $holdsDao, 0, false);
echo json_encode(['success' => true, 'message' => '', 'slots' => is_array($slots) ? $slots : []]);
exit;
