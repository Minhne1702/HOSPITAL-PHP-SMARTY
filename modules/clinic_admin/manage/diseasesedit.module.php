<?php
/*************************************************************************
Diseases Edit
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('diseases', 'edit');

include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php';

$adminListUrl  = clinicEntityReturnUrl('diseases', '', 'op=clinic_admin&act=diseases&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('diseases', 'action=create', 'op=clinic_admin&act=diseases&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('diseases', 'action=cleantrash', 'op=clinic_admin&act=diseases&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_diseases'] ?? 'Quản lý bệnh' => $adminListUrl,
    $amessages['edit_item'] ?? 'Sửa' => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    'Danh sách' => $adminListUrl,
    'Thêm mới' => $adminAddUrl,
    'Dọn rác'  => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

$dao = new ClinicDiseases();
$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
    'diseases',
    'notice=edit-fail',
    'op=clinic_admin&act=diseases&mod=list&notice=edit-fail'
);
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    clinicEntityReturnRedirect(
    'diseases',
    'notice=edit-fail',
    'op=clinic_admin&act=diseases&mod=list&notice=edit-fail'
);
}

/*
 * Load nhóm bệnh
 */
$categoryDao = new ClinicDiseaseCategorys();

$categoryObjects = $categoryDao->getObjects(
    1,
    '`is_active` <> -1',
    array('category_name' => 'ASC'),
    500
);

$groups = array();

if ($categoryObjects && is_array($categoryObjects)) {
    foreach ($categoryObjects as $catObj) {
        $groups[] = array(
            'id'   => (int)$catObj->getId(),
            'name' => trim((string)$catObj->getCategoryName())
        );
    }
}

$template->assign('groups', $groups);
$template->assign('disease_groups', $groups);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
//     echo '<pre>';
// echo "DEBUG EDIT MODULE\n";
// echo 'REQUEST_METHOD = ' . $_SERVER['REQUEST_METHOD'] . "\n";
// echo 'REQUEST_URI = ' . $_SERVER['REQUEST_URI'] . "\n";
// echo 'GET action = ' . ($_GET['action'] ?? 'NULL') . "\n";
// echo 'GET id = ' . ($_GET['id'] ?? 'NULL') . "\n";
// echo 'REQUEST id = ' . $request->element('id') . "\n";
// echo 'disease_form_action = ' . ($template->getTemplateVars('disease_form_action') ?: 'NULL') . "\n";
// print_r($_POST);
// echo '</pre>';
// exit;
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateDiseaseEditData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('item', diseaseToArray($obj, $itemId));
        $template->assign('id', $itemId);
    } else {
        $name  = trim((string)$request->element('disease_name'));
        $catId = (int)$request->element('category_id');
        $icd   = strtoupper(trim((string)$request->element('icd_code')));
        $desc  = trim((string)$request->element('description'));
        $symp  = trim((string)$request->element('common_symptoms'));

        if ($catId < 0) {
            $catId = 0;
        }

        $active = (int)$request->element('is_active');
        if ($active !== 0 && $active !== 1) {
            $active = 1;
        }

        $exist = $dao->getObjects(
            1,
            "`icd_code` = '" . addslashes($icd) . "' AND `id` <> '$itemId' AND `is_active` <> -1",
            array(),
            1
        );

        if ($exist) {
            $template->assign('error_message', 'Mã ICD-10 đã tồn tại.');
            $template->assign('error', $validate);
            $template->assign('item', diseaseToArray($obj, $itemId));
            $template->assign('id', $itemId);
        } else {
            include_once ROOT_PATH . 'classes/data/textfilter.class.php';

            $textFilter = new TextFilter();

            $slugInput = trim((string)$request->element('slug'));

            if ($slugInput === '') {
                $slugInput = $name;
            }

            $slug = $textFilter->urlize($slugInput, false, '-');

            if ($slug === '') {
                $slug = 'benh';
            }

            $baseSlug = $slug;
            $i = 0;

            while ($dao->checkDuplicate($slug, 'slug', "`id` <> '$itemId'")) {
                $i++;
                $slug = $baseSlug . '-' . $i;
            }

            include_once ROOT_PATH . 'classes/dao/clinic_diseaseinfo.class.php';

            $upd = new ClinicDiseaseInfo(
                $catId,
                $icd,
                $name,
                $desc,
                $symp,
                $active,
                method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
                method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
                $slug,
                $itemId
            );

            if ($dao->updateData($upd, $itemId)) {
    clinicEntityReturnRedirect(
        'diseases',
        'notice=edit-success',
        'op=clinic_admin&act=diseases&mod=list&notice=edit-success'
    );
}

            $template->assign('error_message', $amessages['save_error'] ?? 'Không thể cập nhật bệnh.');
            $template->assign('error', $validate);
            $template->assign('item', diseaseToArray($obj, $itemId));
            $template->assign('id', $itemId);
        }
    }
} else {
    $template->assign('item', diseaseToArray($obj, $itemId));
    $template->assign('id', $itemId);
}

function validateDiseaseEditData($request)
{
    global $amessages;

    include_once ROOT_PATH . 'classes/data/validate.class.php';

    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;

    $diseaseName = trim((string)$request->element('disease_name'));
    $icdCode = trim((string)$request->element('icd_code'));
    $categoryId = trim((string)$request->element('category_id'));
    $slug = trim((string)$request->element('slug'));
    $description = trim((string)$request->element('description'));
    $commonSymptoms = trim((string)$request->element('common_symptoms'));
    $isActive = trim((string)$request->element('is_active'));

    $error['INPUT']['icd_code'] = $validate->validString($icdCode, $amessages['icd_code'] ?? 'Mã ICD-10');
    $error['INPUT']['icd_code']['value'] = $icdCode;

    $error['INPUT']['disease_name'] = $validate->validString($diseaseName, $amessages['disease_name'] ?? 'Tên bệnh');
    $error['INPUT']['disease_name']['value'] = $diseaseName;

    $error['INPUT']['category_id'] = $validate->pasteString($categoryId);
    $error['INPUT']['category_id']['value'] = $categoryId === '' ? '0' : $categoryId;

    $error['INPUT']['slug'] = $validate->pasteString($slug);
    $error['INPUT']['slug']['value'] = $slug;

    $error['INPUT']['description'] = $validate->pasteString($description);
    $error['INPUT']['description']['value'] = $description;

    $error['INPUT']['common_symptoms'] = $validate->pasteString($commonSymptoms);
    $error['INPUT']['common_symptoms']['value'] = $commonSymptoms;

    $error['INPUT']['is_active'] = $validate->pasteString($isActive);
    $error['INPUT']['is_active']['value'] = $isActive === '' ? '1' : $isActive;

    if ($error['INPUT']['icd_code']['error'] || $error['INPUT']['disease_name']['error']) {
        $error['invalid'] = 1;
    }

    return $error;
}

function diseaseToArray($obj, $id)
{
    if (!$obj || !is_object($obj)) {
        return array();
    }

    return array(
        'id'             => (int)$id,
        'icd_code'        => trim((string)$obj->getIcdCode()),
        'name'            => trim((string)$obj->getDiseaseName()),
        'disease_name'    => trim((string)$obj->getDiseaseName()),
        'category_id'     => (int)$obj->getCategoryId(),
        'description'     => trim((string)$obj->getDescription()),
        'symptoms'        => trim((string)$obj->getCommonSymptoms()),
        'common_symptoms' => trim((string)$obj->getCommonSymptoms()),
        'is_active'       => ((int)$obj->getIsActive() === 1) ? 1 : 0,
        'slug'            => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
    );
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'diseases.tpl.html';
?>