<?php
/*************************************************************************
Diseases Add
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('diseases', 'add');

include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php';

$adminListUrl  = clinicEntityReturnUrl('diseases', '', 'op=clinic_admin&act=diseases&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('diseases', 'action=create', 'op=clinic_admin&act=diseases&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('diseases', 'action=cleantrash', 'op=clinic_admin&act=diseases&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_diseases'] ?? 'Quản lý bệnh' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    'Danh sách' => $adminListUrl,
    'Thêm mới' => $adminAddUrl,
    'Dọn rác'  => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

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
    foreach ($categoryObjects as $categoryObject) {
        $groups[] = array(
            'id'   => (int)$categoryObject->getId(),
            'name' => trim((string)$categoryObject->getCategoryName())
        );
    }
}

$template->assign('groups', $groups);
$template->assign('disease_groups', $groups);

/*
 * Submit thêm bệnh
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateDiseaseAddData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        $dao = new ClinicDiseases();

        $categoryId     = (int)$request->element('category_id');
        $icdCode        = strtoupper(trim((string)$request->element('icd_code')));
        $diseaseName    = trim((string)$request->element('disease_name'));
        $description    = trim((string)$request->element('description'));
        $commonSymptoms = trim((string)$request->element('common_symptoms'));

        $isActive = (int)$request->element('is_active');
        if ($isActive !== 0 && $isActive !== 1) {
            $isActive = 1;
        }

        /*
         * Nếu không chọn nhóm thì để 0
         */
        if ($categoryId < 0) {
            $categoryId = 0;
        }

        /*
         * Check trùng mã ICD-10
         */
        $exist = $dao->getObjects(
    1,
    "`icd_code` = '" . addslashes($icdCode) . "'",
    array(),
    1
);

        if ($exist) {
            $template->assign('error_message', 'Mã ICD-10 đã tồn tại.');
            $template->assign('error', $validate);
        } else {
            include_once ROOT_PATH . 'classes/data/textfilter.class.php';

            $textFilter = new TextFilter();

            $slugInput = trim((string)$request->element('slug'));

            if ($slugInput === '') {
                $slugInput = $diseaseName;
            }

            $slug = $textFilter->urlize($slugInput, false, '-');

            if ($slug === '') {
                $slug = 'benh';
            }

            $baseSlug = $slug;
            $i = 0;

            while ($dao->checkDuplicate($slug, 'slug')) {
                $i++;
                $slug = $baseSlug . '-' . $i;
            }

            include_once ROOT_PATH . 'classes/dao/clinic_diseaseinfo.class.php';

            /*
             * Thứ tự constructor:
             * category_id, icd_code, disease_name, description,
             * common_symptoms, is_active, created_by, created_at, slug
             */
            $info = new ClinicDiseaseInfo(
                $categoryId,
                $icdCode,
                $diseaseName,
                $description,
                $commonSymptoms,
                $isActive,
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                date('Y-m-d H:i:s'),
                $slug
            );

            $newId = $dao->addData($info);

            if ($newId) {
    clinicEntityReturnRedirect(
        'diseases',
        'notice=add-success',
        'op=clinic_admin&act=diseases&mod=list&notice=add-success'
    );
}

            $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu bệnh.');
            $template->assign('error', $validate);
        }
    }
}

function validateDiseaseAddData($request)
{
    global $amessages;

    include_once ROOT_PATH . 'classes/data/validate.class.php';

    $validate = new Validate();

    $error = array();
    $error['invalid'] = 0;

    $icdCode        = trim((string)$request->element('icd_code'));
    $diseaseName    = trim((string)$request->element('disease_name'));
    $categoryId     = trim((string)$request->element('category_id'));
    $slug           = trim((string)$request->element('slug'));
    $description    = trim((string)$request->element('description'));
    $commonSymptoms = trim((string)$request->element('common_symptoms'));
    $isActive       = trim((string)$request->element('is_active'));

    $error['INPUT']['icd_code'] = $validate->validString(
        $icdCode,
        $amessages['icd_code'] ?? 'Mã ICD-10'
    );
    $error['INPUT']['icd_code']['value'] = $icdCode;

    $error['INPUT']['disease_name'] = $validate->validString(
        $diseaseName,
        $amessages['disease_name'] ?? 'Tên bệnh'
    );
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

    if (
        $error['INPUT']['icd_code']['error'] ||
        $error['INPUT']['disease_name']['error']
    ) {
        $error['invalid'] = 1;
    }

    return $error;
}

$template->assign('admin_clinic_action', 'add');
$templateFile = 'diseases.tpl.html';
?>