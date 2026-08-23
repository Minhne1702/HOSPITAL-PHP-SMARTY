<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'index.tpl.html';

include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');

$specialtysDao = new ClinicSpecialtys();
$doctorsDao = new ClinicDoctors();
$degreeDao = new ClinicDoctorDegrees();

$lang = isset($lang) ? $lang : 'vn';
$isEn = ($lang === 'en');

# Chuyên khoa — đọc trực tiếp name/name_en từ DB
$specObjs = $specialtysDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
$specialties = array();
if ($specObjs && is_array($specObjs)) {
    foreach ($specObjs as $row) {
        if (!is_object($row) || !method_exists($row, 'getName')) continue;
        $nameVN = trim((string)$row->getName());
        if ($nameVN === '') continue;
        $specialties[] = array(
            '_id'  => $nameVN,
            'name' => trim((string)$row->getName($lang)),
        );
    }
}

$heroSpecialties = array_slice($specialties, 0, 4);
$specialtiesGrid = array_slice($specialties, 0, 8);

# Bác sĩ nổi bật
$doctorObjs = $doctorsDao->getObjects(1, '`is_active` = 1', array('full_name' => 'ASC'), 8);

$featuredDoctors = array();
if ($doctorObjs) {
    foreach ($doctorObjs as $d) {
        $degree = trim((string)$d->getDegree());
        $specialty = trim((string)$d->getSpecialty());
        $displaySpec = method_exists($specialtysDao, 'getLocalizedNameByName')
            ? $specialtysDao->getLocalizedNameByName($specialty, $lang)
            : $specialty;
        $displayDegree = method_exists($degreeDao, 'getLocalizedNameByName')
            ? $degreeDao->getLocalizedNameByName($degree, $lang)
            : $degree;
        $displayBio = trim((string)$d->getBio($lang));

        $featuredDoctors[] = array(
            '_id'       => $d->getId(),
            'full_name' => $d->getFullName(),
            'specialty' => $displaySpec,
            'degree'    => $displayDegree !== '' ? $displayDegree : ($isEn ? 'Doctor' : $messages['clinic_index_unknown_doctor']),
            'avatar'    => trim((string)$d->getAvatar()),
            'bio'       => $displayBio,
        );
    }
}

$template->assign('specialties', $specialtiesGrid);
$template->assign('hero_specialties', $heroSpecialties);
$template->assign('featured_doctors', $featuredDoctors);
$template->assign('specialties_all_json', json_encode($specialties));
