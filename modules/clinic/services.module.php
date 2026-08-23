<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'product.tpl.html';

$lang = isset($lang) ? $lang : 'vn';
$isEn = ($lang === 'en');

$topNav = array(
    array('name' => $isEn ? 'Home' : 'Trang chủ', 'url' => '/'),
    array('name' => $isEn ? 'Services' : 'Dịch vụ', 'url' => '/services'),
);
$template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));

$services = array();
$storeScope = isset($storeId) ? (int)$storeId : 1;
if ($storeScope <= 0) {
    $storeScope = 1;
}

$cat = strtolower(trim((string)($request->element('cat') ?? '')));

$svcKeys = array(
    'kham'         => $isEn ? 'Specialty Exam'         : 'Khám chuyên khoa',
    'tu-xa'        => $isEn ? 'Telemedicine'            : 'Khám từ xa (Telemedicine)',
    'kham-tong-quat'=> $isEn ? 'General Checkup'        : 'Khám tổng quát',
    'xet-nghiem'   => $isEn ? 'Medical Lab Tests'       : 'Xét nghiệm y học',
    'nha-khoa'     => $isEn ? 'Dentistry'               : 'Nha khoa',
    'tam-than'     => $isEn ? 'Mental Health'           : 'Sức khỏe tinh thần',
);
$svcDesc = array(
    'kham'         => $isEn ? 'In-person consultation with leading specialists. Accurate diagnosis, appropriate treatment plan.' : 'Thăm khám trực tiếp với bác sĩ chuyên khoa đầu ngành. Chẩn đoán chính xác, tư vấn phác đồ điều trị phù hợp.',
    'tu-xa'        => $isEn ? 'Health consultation via video call with doctors. Save time, no need to visit the clinic.' : 'Tư vấn sức khỏe qua video call với bác sĩ. Tiết kiệm thời gian, không cần đến phòng khám.',
    'kham-tong-quat'=> $isEn ? 'Comprehensive periodic health checkup package. Early detection of potential health issues.' : 'Gói kiểm tra sức khỏe định kỳ toàn diện. Phát hiện sớm các vấn đề sức khỏe tiềm ẩn.',
    'xet-nghiem'   => $isEn ? 'Blood, urine, biochemistry, microbiology tests with modern equipment. Same-day results.' : 'Xét nghiệm máu, nước tiểu, sinh hóa, vi sinh với thiết bị hiện đại. Kết quả trong ngày.',
    'nha-khoa'     => $isEn ? 'Dental examination and treatment. Teeth whitening, braces, implants.' : 'Khám và điều trị các bệnh về răng miệng. Tẩy trắng răng, niềng răng, cấy ghép implant.',
    'tam-than'     => $isEn ? 'Psychological counseling, mental health therapy. Support for anxiety, depression, chronic stress.' : 'Tư vấn tâm lý, trị liệu tâm thần. Hỗ trợ các vấn đề lo âu, trầm cảm, stress mãn tính.',
);
$svcPrice = array(
    'kham'         => $isEn ? '200,000 VND' : '200.000đ',
    'tu-xa'        => $isEn ? '150,000 VND' : '150.000đ',
    'kham-tong-quat'=> $isEn ? '500,000 VND' : '500.000đ',
    'xet-nghiem'   => $isEn ? '100,000 VND' : '100.000đ',
    'nha-khoa'     => $isEn ? '200,000 VND' : '200.000đ',
    'tam-than'     => $isEn ? '300,000 VND' : '300.000đ',
);

$allServices = array(
    array(
        'id' => 'kham',
        'category' => 'kham',
        'name' => $svcKeys['kham'],
        'description' => $svcDesc['kham'],
        'price' => $svcPrice['kham'],
        'color' => '#0ea5e9',
        'icon' => 'fa-solid fa-stethoscope',
    ),
    array(
        'id' => 'tu-xa',
        'category' => 'tu-xa',
        'name' => $svcKeys['tu-xa'],
        'description' => $svcDesc['tu-xa'],
        'price' => $svcPrice['tu-xa'],
        'color' => '#8b5cf6',
        'icon' => 'fa-solid fa-video',
    ),
    array(
        'id' => 'kham-tong-quat',
        'category' => 'kham',
        'name' => $svcKeys['kham-tong-quat'],
        'description' => $svcDesc['kham-tong-quat'],
        'price' => $svcPrice['kham-tong-quat'],
        'color' => '#10b981',
        'icon' => 'fa-solid fa-clipboard-list',
    ),
    array(
        'id' => 'xet-nghiem',
        'category' => 'xet-nghiem',
        'name' => $svcKeys['xet-nghiem'],
        'description' => $svcDesc['xet-nghiem'],
        'price' => $svcPrice['xet-nghiem'],
        'color' => '#f59e0b',
        'icon' => 'fa-solid fa-flask',
    ),
    array(
        'id' => 'nha-khoa',
        'category' => 'nha-khoa',
        'name' => $svcKeys['nha-khoa'],
        'description' => $svcDesc['nha-khoa'],
        'price' => $svcPrice['nha-khoa'],
        'color' => '#ef4444',
        'icon' => 'fa-solid fa-tooth',
    ),
    array(
        'id' => 'tam-than',
        'category' => 'kham',
        'name' => $svcKeys['tam-than'],
        'description' => $svcDesc['tam-than'],
        'price' => $svcPrice['tam-than'],
        'color' => '#ec4899',
        'icon' => 'fa-solid fa-brain',
    ),
);

if ($cat !== '') {
    foreach ($allServices as $service) {
        if ((string)($service['category'] ?? '') === $cat) {
            $services[] = $service;
        }
    }
} else {
    $services = $allServices;
}

$template->assign('services', $services);

$pageKeywords = $isEn ? 'medical services, consultation, lab tests, dentistry, telemedicine, MedicalCare' : 'dich vu y te, kham benh, xet nghiem, nha khoa, telemedicine, MedicalCare';
$pageDescription = $isEn ? 'List of medical services at MedicalCare: specialty exams, telemedicine, lab tests, dentistry and health consultation.' : 'Danh sách dịch vụ y tế tại MedicalCare: khám chuyên khoa, khám từ xa, xét nghiệm, nha khoa và tư vấn sức khỏe.';
$pageTitle = $isEn ? 'Services — MedicalCare' : 'Dịch vụ — MedicalCare';
$titlePage = $isEn ? 'Services' : 'Dịch vụ';

try {
    include_once ROOT_PATH . 'classes/dao/static.class.php';
    $statics = new StaticPage($storeScope);
    $staticServices = $statics->getObjectFromSlug('services-facilities');
    if ($staticServices) {
        $seoTitle = trim((string)$staticServices->getProperty('custom_titleSeo'));
        $seoDescription = trim((string)$staticServices->getProperty('custom_captionSeo'));
        $seoKeywords = trim((string)$staticServices->getProperty('custom_meta_keyword'));
        if ($seoTitle !== '') {
            $pageTitle = $seoTitle;
            $titlePage = $seoTitle;
        }
        if ($seoDescription !== '') {
            $pageDescription = $seoDescription;
        }
        if ($seoKeywords !== '') {
            $pageKeywords = $seoKeywords;
        }
    }
} catch (Throwable $e) {
    error_log('[services] ' . $e->getMessage());
}

$template->assign('pageKeywords', $pageKeywords);
$template->assign('pageDescription', $pageDescription);
$template->assign('pageTitle', $pageTitle);
$template->assign('titlepage', $titlePage);
