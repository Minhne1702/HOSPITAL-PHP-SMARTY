<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$act = isset($_GET['act']) ? trim($_GET['act']) : '';
$kw  = isset($_GET['q']) ? trim($_GET['q']) : '';

global $amessages;
$out = [];
$limit = 20;

if ($act == '') {
    echo json_encode([
        'success' => false,
        'message' => $amessages['clinic_search_missing_act']
    ]);
    exit;
}

$allowActs = ['user', 'doctor', 'patient', 'disease', 'drug', 'specialty', 'prescription'];

if (!in_array($act, $allowActs)) {
    echo json_encode([
        'success' => false,
        'message' => $amessages['clinic_search_invalid_act']
    ]);
    exit;
}

if ($kw == '') {
    echo json_encode([
        'success' => true,
        'message' => $amessages['clinic_search_ok'],
        'results' => $out
    ]);
    exit;
}

$safeKw = addslashes($kw);

switch ($act) {
    case 'user':
        include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');

        $dao = new ClinicUsers();

        $cond = "(`full_name` LIKE '%$safeKw%' 
                OR `email` LIKE '%$safeKw%' 
                OR `phone` LIKE '%$safeKw%') 
                AND `is_active` = 1";

        $results = $dao->getObjects(1, $cond, ['full_name' => 'ASC'], $limit);

        if ($results) {
            foreach ($results as $u) {
                $out[] = [
                    'id'         => (int)$u->getId(),
                    'role'       => $u->getRole(),
                    'type'       => $u->getType(),
                    'full_name'  => $u->getFullName(),
                    'email'      => $u->getEmail(),
                    'phone'      => $u->getPhone(),
                    'is_active'  => (int)$u->getIsActive(),
                    'created_by' => (int)$u->getCreatedBy(),
                    'created_at' => $u->getCreatedAt()
                ];
            }
        }
        break;

    case 'doctor':
        include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');

        $dao = new ClinicDoctors();

        $cond = "`is_active` = 1 AND `full_name` LIKE '%$safeKw%'";

        $results = $dao->getObjects(1, $cond, ['full_name' => 'ASC'], $limit);

        if ($results) {
            foreach ($results as $d) {
                $out[] = [
                    'id'          => (int)$d->getId(),
                    'user_id'     => (int)$d->getUserId(),
                    'doctor_code' => $d->getDoctorCode(),
                    'full_name'   => $d->getFullName(),
                    'specialty'   => $d->getSpecialty(),
                    'degree'      => $d->getDegree(),
                    'bio'         => $d->getBio(),
                    'is_active'   => (int)$d->getIsActive(),
                    'created_by'  => (int)$d->getCreatedBy(),
                    'created_at'  => $d->getCreatedAt(),
                    'slug'        => $d->getSlug()
                ];
            }
        }
        break;

    case 'patient':
        include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');

        $dao = new ClinicPatients();

        $results = $dao->search($kw, 1);

        if ($results) {
            foreach ($results as $p) {
                $out[] = [
                    'id'               => (int)$p->getId(),
                    'user_id'          => (int)$p->getUserId(),
                    'full_name'        => $p->getFullName(),
                    'birth_date'       => $p->getBirthDate(),
                    'phone'            => $p->getPhone(),
                    'email'            => $p->getEmail(),
                    'address'          => $p->getAddress(),
                    'cccd'             => $p->getCccd(),
                    'gender'           => $p->getGender(),
                    'bhyt_code'        => $p->getBhytCode(),
                    'medical_history'  => $p->getMedicalHistory(),
                    'drug_allergies'   => $p->getDrugAllergies(),
                    'is_active'        => (int)$p->getIsActive(),
                    'created_by'       => (int)$p->getCreatedBy(),
                    'created_at'       => $p->getCreatedAt(),
                    'slug'             => $p->getSlug()
                ];
            }
        }
        break;

    case 'disease':
        include_once(ROOT_PATH.'classes/dao/clinic_diseases.class.php');

        $dao = new ClinicDiseases();

        $cond = "`disease_name` LIKE '%$safeKw%' AND `is_active` = 1";

        $results = $dao->getObjects(1, $cond, ['disease_name' => 'ASC'], $limit);

        if ($results) {
            foreach ($results as $d) {
                $out[] = [
                    'id'              => (int)$d->getId(),
                    'category_id'     => (int)$d->getCategoryId(),
                    'name'            => $d->getDiseaseName(),
                    'icd_code'        => $d->getIcdCode(),
                    'description'     => $d->getDescription(),
                    'common_symptoms' => $d->getCommonSymptoms(),
                    'is_active'       => (int)$d->getIsActive(),
                    'created_by'      => (int)$d->getCreatedBy(),
                    'created_at'      => $d->getCreatedAt(),
                    'slug'            => $d->getSlug()
                ];
            }
        }
        break;

    case 'drug':
        include_once(ROOT_PATH.'classes/dao/clinic_drugs.class.php');

        $dao = new ClinicDrugs();

        $cond = "`drug_name` LIKE '%$safeKw%' AND `is_active` = 1";

        $results = $dao->getObjects(1, $cond, ['drug_name' => 'ASC'], $limit);

        if ($results) {
            foreach ($results as $d) {
                $out[] = [
                    'id'                => (int)$d->getId(),
                    'category_id'       => (int)$d->getCategoryId(),
                    'name'              => $d->getDrugName(),
                    'drug_code'         => $d->getDrugCode(),
                    'dosage_form'       => $d->getDosageForm(),
                    'unit'              => $d->getUnit(),
                    'strength'          => $d->getStrength(),
                    'side_effects'      => $d->getSideEffects(),
                    'contraindications' => $d->getContraindications(),
                    'price'             => $d->getPrice(),
                    'is_active'         => (int)$d->getIsActive(),
                    'created_by'        => (int)$d->getCreatedBy(),
                    'created_at'        => $d->getCreatedAt(),
                    'slug'              => $d->getSlug()
                ];
            }
        }
        break;
    case 'specialty':
        include_once(ROOT_PATH.'classes/dao/clinic_specialtys.class.php');

        $dao = new ClinicSpecialtys();

        $cond = "`name` LIKE '%$safeKw%' AND `is_active` = 1";

        $results = $dao->getObjects(1, $cond, ['name' => 'ASC'], $limit);

        if ($results) {
            foreach ($results as $c) {
                $out[] = [
                    'id'          => (int)$c->getId(),
                    'code'        => $c->getCode(),
                    'name'        => $c->getName(),
                    'icon'        => $c->getIcon(),
                    'description' => $c->getDescription(),
                    'is_active'   => (int)$c->getIsActive(),
                    'created_at'  => $c->getCreatedAt(),
                    'slug'        => $c->getSlug()
                ];
            }
        }
        break;
    case 'prescription':
        include_once(ROOT_PATH.'classes/dao/clinic_prescriptions.class.php');
        $dao = new ClinicPrescriptions();
        $cond = "`id` LIKE '%$safeKw%' AND `is_active` = 1";
        $results = $dao->getObjects(1, $cond, ['id' => 'ASC'], $limit);
        if ($results) {
            foreach ($results as $p) {
                $out[] = [
                    'id'            => (int)$p->getId(),
                    'medical_record_id' => (int)$p->getMedicalRecordId(),
                    'doctor_id'     => (int)$p->getDoctorId(),
                    'status'        => $p->getStatus(),
                    'notes'         => $p->getNotes(),
                    'is_active'     => (int)$p->getIsActive(),
                    'created_by'    => (int)$p->getCreatedBy(),
                    'created_at'    => $p->getCreatedAt()
                ];
            }
        }
}

echo json_encode([
    'success' => true,
    'message' => $amessages['clinic_search_ok'],
    'results' => $out
]);
exit;