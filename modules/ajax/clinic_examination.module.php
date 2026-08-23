<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'message' => $amessages['ajax_login_required']]);
    exit;
}

global $clinicUserInfo;
$clinicUserInfo->checkPermission('examination', 'view');

$doctorsDao = new ClinicDoctors();
$doctorInfo = $doctorsDao->getByUserId($clinicUserId);
if (!$doctorInfo) {
    echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_examination_doctor_not_found']]);
    exit;
}
$doctorId = (int)$doctorInfo->getId();

$patientsDao          = new ClinicPatients();
$appointmentsDao      = new ClinicAppointments();
$queueDao             = new ClinicQueueEntrys();
$recordsDao           = new ClinicMedicalRecords();
$prescriptionsDao     = new ClinicPrescriptions();
$prescriptionItemsDao = new ClinicPrescriptionItems();
$drugsDao             = new ClinicDrugs();
// ── suggest drugs by disease mapping (multi-disease, 3-layer mapping) ─────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && (string)($_GET['action'] ?? '') === 'suggest_drugs') {
    header('Content-Type: application/json; charset=utf-8');

    include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer1s.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer2s.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3s.class.php');

    $diseaseIds = array();
    if (isset($_GET['disease_ids']) && is_array($_GET['disease_ids'])) {
        $diseaseIds = array_values(array_unique(array_map('intval', $_GET['disease_ids'])));
    } elseif (isset($_GET['disease_id'])) {
        $did = (int)$_GET['disease_id'];
        if ($did > 0) $diseaseIds = array($did);
    }

    if (empty($diseaseIds)) {
        echo json_encode(array(
            'success' => false,
            'message' => 'Thiếu disease_id hoặc disease_ids.',
            'data' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $diseasesDao   = new ClinicDiseases();
    $catsDao       = new ClinicDrugCategorys();
    $map1Dao       = new ClinicMapLayer1s();
    $map2Dao       = new ClinicMapLayer2s();
    $map3Dao       = new ClinicMapLayer3s();

    $resultDiseases = array();

    foreach ($diseaseIds as $diseaseId) {
        $diseaseObj = $diseasesDao->getObject($diseaseId);
        if (!$diseaseObj) continue;

        $diseaseName = (string)$diseaseObj->getDiseaseName();
        $icdCode     = (string)$diseaseObj->getIcdCode();
        $diseaseKey  = 'disease_' . $diseaseId;

        $groups   = array();
        $seenDrug = array();
        $catCache = array();
        $getCatName = function ($catId) use ($catsDao, &$catCache) {
            $catId = (int)$catId;
            if (isset($catCache[$catId])) return $catCache[$catId];
            $catObj = $catId > 0 ? $catsDao->getObject($catId) : null;
            $catCache[$catId] = $catObj ? (string)$catObj->getCategoryName() : 'Khác';
            return $catCache[$catId];
        };

        $addDrug = function ($drugObj, $priority) use (&$groups, &$seenDrug, $getCatName) {
            if (!$drugObj || (int)$drugObj->getIsActive() !== 1) return;
            $drugId = (int)$drugObj->getId();
            if ($drugId <= 0 || isset($seenDrug[$drugId])) return;

            $catId = (int)$drugObj->getCategoryId();
            if (!isset($groups[$catId])) {
                $groups[$catId] = array(
                    'category_id' => $catId,
                    'category'    => $getCatName($catId),
                    'priority'    => (int)$priority,
                    'drugs'       => array(),
                );
            }
            $groups[$catId]['priority'] = max((int)$groups[$catId]['priority'], (int)$priority);

            $groups[$catId]['drugs'][] = array(
                'id'        => $drugId,
                'name'      => (string)$drugObj->getDrugName(),
                'unit'      => (string)$drugObj->getUnit(),
                'strength'  => (string)$drugObj->getStrength(),
                'ham_luong' => (string)$drugObj->getStrength(), // giữ tương thích với code cũ
                'price'     => (float)$drugObj->getPrice(),
                'priority'  => (int)$priority,
            );
            $seenDrug[$drugId] = true;
        };

        // Layer 3: 1 disease -> many explicit drugs
        $layer3Maps = $map3Dao->getByDisease($diseaseId);
        if ($layer3Maps) {
            foreach ($layer3Maps as $m) {
                $addDrug($drugsDao->getObject((int)$m->getDrugId()), (int)$m->getPriority());
            }
        }

        // Layer 2: 1 disease -> many drug categories
        $layer2Maps = $map2Dao->getByDisease($diseaseId);
        if ($layer2Maps) {
            foreach ($layer2Maps as $m) {
                $priority = (int)$m->getPriority();
                $drugObjs = $drugsDao->getByCategory((int)$m->getDrugCategoryId(), 1);
                if ($drugObjs) {
                    foreach ($drugObjs as $drugObj) {
                        $addDrug($drugObj, $priority);
                    }
                }
            }
        }

        // Layer 1: disease category -> drug categories
        $diseaseCategoryId = (int)$diseaseObj->getCategoryId();
        if ($diseaseCategoryId > 0) {
            $layer1Maps = $map1Dao->getByDiseaseCategory($diseaseCategoryId);
            if ($layer1Maps) {
                foreach ($layer1Maps as $m) {
                    $priority = (int)$m->getPriority();
                    $drugObjs = $drugsDao->getByCategory((int)$m->getDrugCategoryId(), 1);
                    if ($drugObjs) {
                        foreach ($drugObjs as $drugObj) {
                            $addDrug($drugObj, $priority);
                        }
                    }
                }
            }
        }

        $data = array_values($groups);
        usort($data, function ($a, $b) {
            if ((int)$a['priority'] === (int)$b['priority']) {
                return strcasecmp((string)$a['category'], (string)$b['category']);
            }
            return (int)$b['priority'] - (int)$a['priority'];
        });
        foreach ($data as &$group) {
            usort($group['drugs'], function ($a, $b) {
                if ((int)$a['priority'] === (int)$b['priority']) {
                    return strcasecmp((string)$a['name'], (string)$b['name']);
                }
                return (int)$b['priority'] - (int)$a['priority'];
            });
        }
        unset($group);

        $resultDiseases[] = array(
            'disease_id'   => $diseaseId,
            'disease_name' => $diseaseName,
            'icd_code'     => $icdCode,
            'groups'       => $data,
        );
    }

    echo json_encode(array(
        'success'       => true,
        'message'       => 'OK',
        'data'          => $resultDiseases,
        // Nếu frontend cũ đang dùng disease_id đơn và đọc data dạng nhóm thuốc,
        // có thể chuyển sang dùng legacy_groups mà không mất cấu trúc mới.
        'legacy_groups' => (count($resultDiseases) === 1) ? $resultDiseases[0]['groups'] : array(),
    ), JSON_UNESCAPED_UNICODE);
    exit;
}
// ── start exam: update queue/appointment status ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'start_exam') {
    $startQueueId       = (int)($_POST['queue_id']       ?? 0);
    $startAppointmentId = (int)($_POST['appointment_id']  ?? 0);

    if ($startQueueId <= 0 && $startAppointmentId <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_examination_missing_info']]);
        exit;
    }

    $updated = false;
    if ($startAppointmentId > 0) {
        $apptObj = $appointmentsDao->getObject($startAppointmentId);
        if ($apptObj && (string)$apptObj->getStatus() === CLINIC_APT_STATUS_WAITING_EXAM) {
            $appointmentsDao->setStatus($startAppointmentId, CLINIC_APT_STATUS_IN_EXAM);
            $updated = true;
        }
    }
    if ($startQueueId > 0) {
        $qeObj = $queueDao->getObject($startQueueId);
        if ($qeObj && (string)$qeObj->getStatus() === CLINIC_QUEUE_STATUS_WAITING) {
            $queueDao->update(['status' => CLINIC_QUEUE_STATUS_IN_PROGRESS], "id = '$startQueueId'");
            $updated = true;
        }
    }

    $startResponse = [
        'success' => true,
        'message' => $updated ? $amessages['ajax_status_updated'] : $amessages['ajax_no_change'],
    ];
    echo json_encode($startResponse);
    exit;
}

// ── save examination ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'save') {
    $postPatientId  = (int)($_POST['patient_id']  ?? 0);
    $postQueueId    = (int)($_POST['queue_id']     ?? 0);
    $postedAppointmentId = (int)($_POST['appointment_id'] ?? 0);
    $examStatus     = (string)($_POST['exam_status'] ?? 'draft');

    $symptoms          = addslashes(trim((string)($_POST['symptoms']          ?? '')));
    $clinicalExam      = addslashes(trim((string)($_POST['clinical_exam']     ?? '')));
    $diagnosisPrimary  = addslashes(trim((string)($_POST['diagnosis_primary'] ?? '')));
    $icdCode           = addslashes(trim((string)($_POST['icd_code']          ?? '')));
    $diagnosisSecondary = addslashes(trim((string)($_POST['diagnosis_secondary'] ?? '')));
    $doctorNote        = addslashes(trim((string)($_POST['doctor_note']       ?? '')));
    $prescriptionNote  = addslashes(trim((string)($_POST['prescription_note'] ?? '')));

    $bloodPressure = addslashes(trim((string)($_POST['blood_pressure'] ?? '')));
    $pulse         = (int)($_POST['pulse']       ?? 0);
    $temperature   = (float)($_POST['temperature'] ?? 0);
    $spo2          = (int)($_POST['spo2']         ?? 0);
    $weight        = (float)($_POST['weight']      ?? 0);
    $respiration   = (int)($_POST['respiration']  ?? 0);

    if ($postPatientId <= 0) {
        echo json_encode(['success' => false, 'field' => 'patient_id', 'message' => $amessages['clinic_ajax_patient_invalid_id']]);
        exit;
    }

    $postAppointmentId = $postedAppointmentId;
    if ($postQueueId > 0) {
        $qe = $queueDao->getObject($postQueueId);
        if ($qe && (int)$qe->getAppointmentId() > 0) $postAppointmentId = (int)$qe->getAppointmentId();
    }
    if (!$postAppointmentId && $postPatientId > 0) {
        $activeAppts = $appointmentsDao->getObjects(
            1,
            "patient_id = '$postPatientId' AND doctor_id = '$doctorId' AND status = '" . CLINIC_APT_STATUS_IN_EXAM . "'",
            ['book_time' => 'DESC'],
            1
        );
        if ($activeAppts) $postAppointmentId = (int)$activeAppts[0]->getId();
    }

    $symptomsAll = stripslashes($symptoms);
    $vitals = [];
    if ($bloodPressure) $vitals[] = '[HA]: ' . stripslashes($bloodPressure);
    if ($pulse)         $vitals[] = $amessages['clinic_ajax_examination_vital_pulse'] . $pulse . ' l/p';
    if ($temperature)   $vitals[] = $amessages['clinic_ajax_examination_vital_temp'] . $temperature . '°C';
    if ($spo2)          $vitals[] = '[SpO2]: ' . $spo2 . '%';
    if ($weight)        $vitals[] = $amessages['clinic_ajax_examination_vital_weight'] . $weight . 'kg';
    if ($respiration)   $vitals[] = $amessages['clinic_ajax_examination_vital_respiration'] . $respiration . ' l/p';
    if ($vitals)        $symptomsAll .= "\n" . implode(' | ', $vitals);

    $diagNotes = stripslashes($diagnosisPrimary);
    if ($icdCode)            $diagNotes .= "\n[ICD-10]: " . stripslashes($icdCode);
    if ($diagnosisSecondary) $diagNotes .= "\n" . $amessages['clinic_ajax_examination_diag_diff'] . stripslashes($diagnosisSecondary);
    if ($clinicalExam)       $diagNotes .= "\n" . $amessages['clinic_ajax_examination_diag_clinical'] . stripslashes($clinicalExam);
    if ($doctorNote)         $diagNotes .= "\n" . $amessages['clinic_ajax_examination_diag_note'] . stripslashes($doctorNote);

    $existingRecord = null;
    if ($postAppointmentId > 0) {
        $existingRecord = $recordsDao->getByAppointment($postAppointmentId);
    }

    if ($existingRecord) {
        $existingRecord->setSymptoms(addslashes($symptomsAll));
        $existingRecord->setDiagnosisNotes(addslashes($diagNotes));
        $recordsDao->updateData($existingRecord, $existingRecord->getId());
        $recordId = (int)$existingRecord->getId();
    } else {
        $recObj = new ClinicMedicalRecordInfo(
            $postPatientId,
            $postAppointmentId,
            $doctorId,
            0,
            addslashes($symptomsAll),
            addslashes($diagNotes),
            1,
            $clinicUserId,
            date('Y-m-d H:i:s')
        );
        $recordId = (int)$recordsDao->addData($recObj);
    }

    if ($recordId && $examStatus === CLINIC_APT_STEP_COMPLETED) {
        $drugNames = isset($_POST['drug_name']) && is_array($_POST['drug_name']) ? $_POST['drug_name'] : [];
        $rxId = 0;
        if (!empty($drugNames)) {
            $existingRx = $prescriptionsDao->getByMedicalRecord($recordId);
            if (!$existingRx) {
                $rxObj = new ClinicPrescriptionInfo(
                    $recordId,
                    $doctorId,
                    CLINIC_RX_STATUS_PENDING,
                    addslashes(stripslashes($prescriptionNote)),
                    1,
                    $clinicUserId,
                    date('Y-m-d H:i:s')
                );
                $rxId = (int)$prescriptionsDao->addData($rxObj);
            } else {
                $rxId = (int)$existingRx->getId();
                $prescriptionsDao->update(
                    ['notes' => addslashes(stripslashes($prescriptionNote))],
                    "id = '$rxId'"
                );
                $prescriptionItemsDao->update(['is_active' => 0], "prescription_id = '$rxId'");
            }

            if ($rxId) {
                $drugQtys         = isset($_POST['drug_qty'])          && is_array($_POST['drug_qty'])         ? $_POST['drug_qty']         : [];
                $drugDosages      = isset($_POST['drug_dosage'])       && is_array($_POST['drug_dosage'])      ? $_POST['drug_dosage']      : [];
                $drugInstructions = isset($_POST['drug_instruction'])  && is_array($_POST['drug_instruction']) ? $_POST['drug_instruction'] : [];
                $drugConcentrations = isset($_POST['drug_concentration']) && is_array($_POST['drug_concentration']) ? $_POST['drug_concentration'] : [];
                $drugDays         = isset($_POST['drug_days'])         && is_array($_POST['drug_days'])        ? $_POST['drug_days']        : [];
                $drugUnits        = isset($_POST['drug_unit'])         && is_array($_POST['drug_unit'])        ? $_POST['drug_unit']        : [];

                foreach ($drugNames as $i => $drugName) {
                    $drugName = trim((string)$drugName);
                    if ($drugName === '') continue;

                    $qty           = (int)($drugQtys[$i]          ?? 1);
                    $dosage        = trim((string)($drugDosages[$i]      ?? ''));
                    $instruction   = trim((string)($drugInstructions[$i] ?? ''));
                    $concentration = trim((string)($drugConcentrations[$i] ?? ''));
                    $days          = (int)($drugDays[$i]           ?? 1);
                    $unit          = trim((string)($drugUnits[$i]        ?? 'vien'));

                    $dosageStr = $dosage;
                    if ($days)          $dosageStr .= ' x ' . $days . $amessages['clinic_ajax_examination_dosage_days'];
                    if ($instruction)   $dosageStr .= ' (' . $instruction . ')';
                    if ($concentration) $dosageStr .= ' - ' . $concentration;

                    $drugDbId = 0;
                    $drugRows = $drugsDao->getObjects(
                        1,
                        "drug_name = '" . addslashes($drugName) . "' AND is_active = 1",
                        [],
                        1
                    );
                    if ($drugRows) $drugDbId = (int)$drugRows[0]->getId();

                    $itemObj = new ClinicPrescriptionItemInfo(
                        $rxId,
                        $drugDbId,
                        $qty,
                        addslashes($dosageStr),
                        0,
                        1,
                        $clinicUserId,
                        date('Y-m-d H:i:s')
                    );
                    $prescriptionItemsDao->addData($itemObj);
                }
            }
        }

        if ($postAppointmentId > 0) {
            $appointmentsDao->setStatus($postAppointmentId, CLINIC_APT_STATUS_PENDING_PAYMENT);
        }
        if ($postQueueId > 0) {
            $queueDao->update(['status' => CLINIC_QUEUE_STATUS_DONE], "id = '$postQueueId'");
        }

        // Realtime push to cashier
        clinicPushRealtimeToRole(
            CLINIC_ROLE_CASHIER,
            'pending_payment',
            array(
                'appointment_id' => $postAppointmentId,
                'patient_id'     => $postPatientId,
            )
        );

        $examAuditData = ['patient_id' => $postPatientId, 'appointment_id' => $postAppointmentId, 'status' => CLINIC_APT_STEP_COMPLETED];
        clinicWriteAuditLog($clinicUserId, 'create', 'medical_record', $recordId, $examAuditData);

        // Tự động tạo hóa đơn cho thu ngân
        try {
            include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
            include_once(ROOT_PATH . 'classes/dao/clinic_invoiceitems.class.php');
            include_once(ROOT_PATH . 'classes/dao/clinic_invoiceinfo.class.php');
            include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');

            $invDao      = new ClinicInvoices();
            $invItemDao  = new ClinicInvoiceItems();
            $degreesDao  = new ClinicDoctorDegrees();

            $existingInv = ($postAppointmentId > 0)
                ? $invDao->getByAppointment($postAppointmentId)
                : null;

            if (!$existingInv) {
                $examFeeDefault = 150000;

                $aptForFee = ($postAppointmentId > 0) ? $appointmentsDao->getObject($postAppointmentId) : null;
                $isPrePaid = false;

                if ($aptForFee) {
                    if (method_exists($aptForFee, 'getIsPaid') && (int)$aptForFee->getIsPaid() === 1) {
                        $isPrePaid = true;
                        $examFeeDefault = 0;
                    } elseif (method_exists($aptForFee, 'getConsultFeeVnd') && (int)$aptForFee->getConsultFeeVnd() > 0) {
                        $examFeeDefault = (int)$aptForFee->getConsultFeeVnd();
                    } elseif ($doctorInfo) {
                    $lookupFee = clinicBookingConsultFeeFromDoctorDegree(
                        $doctorInfo,
                        $degreesDao
                    );

                    if ($lookupFee > 0) {
                        $examFeeDefault = $lookupFee;
                    }
                }
                } else {
                    if ($doctorInfo) {
                    $lookupFee = clinicBookingConsultFeeFromDoctorDegree(
                        $doctorInfo,
                        $degreesDao
                    );

                    if ($lookupFee > 0) {
                        $examFeeDefault = $lookupFee;
                    }
                }
                }

                $drugFeeCalc    = 0.0;
                $invItemsToAdd  = [];

                if (!$isPrePaid) {
                    $invItemsToAdd[] = [
                        'item_type'  => 'service',
                        'item_name'  => $amessages['clinic_ajax_examination_invoice_exam_fee'],
                        'ref_id'     => 0,
                        'quantity'   => 1,
                        'unit_price' => $examFeeDefault,
                    ];
                }

                if (!empty($rxId)) {
                    $rxItemObjs = $prescriptionItemsDao->getObjects(
                        1,
                        "`prescription_id` = '$rxId' AND `is_active` = 1",
                        [],
                        999
                    );
                    if ($rxItemObjs && is_array($rxItemObjs)) {
                        foreach ($rxItemObjs as $rxi) {
                            $dObj      = $drugsDao->getObject((int)$rxi->getDrugId());
                            $dPrice    = $dObj ? (float)$dObj->getPrice() : 0;
                            $qty       = max(1, (int)$rxi->getQuantity());
                            $drugFeeCalc += $dPrice * $qty;
                            $invItemsToAdd[] = [
                                'item_type'  => 'drug',
                                'item_name'  => $dObj
                                    ? trim((string)$dObj->getDrugName())
                                    : $amessages['clinic_ajax_examination_invoice_drug_prefix'] . $rxi->getDrugId(),
                                'ref_id'     => (int)$rxi->getDrugId(),
                                'quantity'   => $qty,
                                'unit_price' => $dPrice,
                            ];
                            if ($dPrice > 0) {
                                $prescriptionItemsDao->update(
                                    ['price_snapshot' => $dPrice],
                                    "id = '" . (int)$rxi->getId() . "'"
                                );
                            }
                        }
                    }
                }

                $invPatient = $patientsDao->getObject($postPatientId);
                $bhytCode   = $invPatient ? trim((string)$invPatient->getBhytCode()) : '';
                $bhytDisc   = ($bhytCode !== '')
                    ? round(($examFeeDefault + $drugFeeCalc) * 0.8, 0)
                    : 0.0;
                $totalInv   = max(0.0, $examFeeDefault + $drugFeeCalc - $bhytDisc);

                $invObj = new ClinicInvoiceInfo(
                    $recordId,
                    $postAppointmentId,
                    $postPatientId,
                    $examFeeDefault,
                    $drugFeeCalc,
                    $bhytDisc,
                    0.0,
                    $totalInv,
                    'unpaid',
                    1,
                    $clinicUserId,
                    date('Y-m-d H:i:s')
                );
                $newInvId = (int)$invDao->addData($invObj);
                if ($newInvId > 0 && !empty($invItemsToAdd)) {
                    $invItemDao->addBulk($newInvId, $invItemsToAdd);
                    $invAuditData = ['appointment_id' => $postAppointmentId, 'total' => $totalInv];
                    clinicWriteAuditLog($clinicUserId, 'create', 'invoice', $newInvId, $invAuditData);
                }
            }
        } catch (Throwable $invEx) {
            error_log('[examination] invoice create failed: ' . $invEx->getMessage());
        } catch (Exception $invEx) {
            error_log('[examination] invoice create failed: ' . $invEx->getMessage());
        }

        echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_examination_completed'], 'redirect' => '/queue?exam_done=1']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_examination_draft_saved'], 'redirect' => '/examination?patient_id=' . $postPatientId . '&queue_id=' . $postQueueId . '&saved=1']);
    exit;
}

echo json_encode(['success' => false, 'message' => $amessages['ajax_invalid_request']]);
exit;
