<?php
/*************************************************************************
Drugs Edit
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drugs', 'edit');

include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php';

$adminListUrl  = clinicEntityReturnUrl('drugs', '', 'op=clinic_admin&act=drugs&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('drugs', 'action=create', 'op=clinic_admin&act=drugs&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('drugs', 'action=cleantrash', 'op=clinic_admin&act=drugs&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_drugs'] ?? 'Quản lý thuốc' => $adminListUrl,
    $amessages['edit_item'] ?? 'Sửa' => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Thùng rác' => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

$cats = (new ClinicDrugCategorys())->getObjects(
    1,
    '`is_active` = 1',
    array('category_name' => 'ASC'),
    500
);

$drugCategories = array();

if ($cats && is_array($cats)) {
    foreach ($cats as $c) {
        $drugCategories[] = array(
            'id' => (int)$c->getId(),
            'name' => trim((string)$c->getCategoryName())
        );
    }
}

$template->assign('drug_categories', $drugCategories);

$dao = new ClinicDrugs();

$itemId = (int)$request->element('id');
$obj = $itemId > 0 ? $dao->getObject($itemId) : null;

if (!$obj) {
    $template->assign('error_message', 'Thuốc không tồn tại.');
    $template->assign('admin_clinic_action', 'edit');
    $templateFile = 'drugs.tpl.html';
    return;
}

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
        assignDrugItem($template, $obj);
    } else {
        $name   = trim((string)$request->element('drug_name'));
        $code   = strtoupper(trim((string)$request->element('drug_code')));
        $catId  = (int)$request->element('category_id');
        $form   = trim((string)$request->element('dosage_form'));
        $unit   = trim((string)$request->element('unit'));
        $str    = trim((string)$request->element('strength'));
        $side   = trim((string)$request->element('side_effects'));
        $contra = trim((string)$request->element('contraindications'));
        $price  = (float)$request->element('price');
        $active = (int)$request->element('is_active');

        if ($active !== 0 && $active !== 1) {
            $active = 1;
        }

        $dupCode = $code !== '' ? $dao->checkDuplicate($code, 'drug_code', "`id` <> '$itemId'") : 0;

        if ($dupCode) {
            $validate['INPUT']['drug_code']['error'] = 1;
            $validate['INPUT']['drug_code']['message'] = $amessages['drug_code_existed'] ?? 'Mã thuốc đã tồn tại.';
            $validate['invalid'] = 1;
            $template->assign('error_message', $validate['INPUT']['drug_code']['message']);
            $template->assign('error', $validate);
            assignDrugItem($template, $obj);
        } else {
            include_once ROOT_PATH . 'classes/data/textfilter.class.php';

        $textFilter = new TextFilter();

        $slugInput = trim((string)$request->element('slug'));

        if ($slugInput === '') {
            $slugInput = $name;
        }

        $slug = $textFilter->urlize($slugInput, false, '-');

        if ($slug === '') {
            $slug = 'item';
        }

        $i = 0;
        $dup = 1;

        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $dao->checkDuplicate($test, 'slug', "`id` <> '$itemId'");

            if ($dup) {
                $i++;
            }
        }

        $slug .= $i ? '-' . $i : '';

        include_once ROOT_PATH . 'classes/dao/clinic_druginfo.class.php';

        $upd = new ClinicDrugInfo(
            $catId,
            $code,
            $name,
            $form,
            $unit,
            $str,
            $side,
            $contra,
            $price,
            $active,
            (int)$obj->getCreatedBy(),
            (string)$obj->getCreatedAt(),
            $slug,
            $itemId
        );

        if ($dao->updateData($upd, $itemId)) {
            clinicEntityReturnRedirect(
                'drugs',
                'notice=edit-success',
                'op=clinic_admin&act=drugs&mod=list&notice=edit-success'
            );
        }

        $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu thuốc.');
        assignDrugItem($template, $obj);
    }
}
} else {
    assignDrugItem($template, $obj);
}

function assignDrugItem($template, $obj) {
    $template->assign('item', array(
        'id' => (int)$obj->getId(),
        'drug_name' => trim((string)$obj->getDrugName()),
        'drug_code' => method_exists($obj, 'getDrugCode') ? trim((string)$obj->getDrugCode()) : '',
        'category_id' => (int)$obj->getCategoryId(),
        'dosage_form' => trim((string)$obj->getDosageForm()),
        'strength' => trim((string)$obj->getStrength()),
        'unit' => trim((string)$obj->getUnit()),
        'price' => method_exists($obj, 'getPrice') ? (float)$obj->getPrice() : 0,
        'is_active' => (int)$obj->getIsActive(),
        'slug' => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
        'side_effects' => trim((string)$obj->getSideEffects()),
        'contraindications' => trim((string)$obj->getContraindications()),
    ));
}

function validateData($request) {
    global $amessages;

    include_once ROOT_PATH . 'classes/data/validate.class.php';

    $error = array();
    $validate = new Validate();

    $error['invalid'] = 0;

    $drugName = trim((string)$request->element('drug_name'));
    $slug = trim((string)$request->element('slug'));
    $drugCode = trim((string)$request->element('drug_code'));
    $categoryId = trim((string)$request->element('category_id'));
    $dosageForm = trim((string)$request->element('dosage_form'));
    $unit = trim((string)$request->element('unit'));
    $strength = trim((string)$request->element('strength'));
    $sideEffects = trim((string)$request->element('side_effects'));
    $contraindications = trim((string)$request->element('contraindications'));
    $price = trim((string)$request->element('price'));
    $isActive = trim((string)$request->element('is_active'));

    $error['INPUT']['drug_name'] = $validate->validString($drugName, $amessages['drug_name'] ?? 'Tên thuốc');
    $error['INPUT']['drug_name']['value'] = $drugName;

    $error['INPUT']['slug'] = $validate->pasteString($slug);
    $error['INPUT']['slug']['value'] = $slug;

    $error['INPUT']['drug_code'] = $validate->pasteString($drugCode);
    $error['INPUT']['drug_code']['value'] = $drugCode;

    $error['INPUT']['category_id'] = $validate->validInteger($categoryId, $amessages['drug_category'] ?? 'Danh mục thuốc');
    $error['INPUT']['category_id']['value'] = $categoryId;

    $error['INPUT']['dosage_form'] = $validate->validString($dosageForm, $amessages['dosage_form'] ?? 'Dạng bào chế');
    $error['INPUT']['dosage_form']['value'] = $dosageForm;

    $error['INPUT']['unit'] = $validate->validString($unit, $amessages['unit'] ?? 'Đơn vị tính');
    $error['INPUT']['unit']['value'] = $unit;

    $error['INPUT']['strength'] = $validate->validString($strength, $amessages['strength'] ?? 'Hàm lượng');
    $error['INPUT']['strength']['value'] = $strength;

    $error['INPUT']['side_effects'] = $validate->pasteString($sideEffects);
    $error['INPUT']['side_effects']['value'] = $sideEffects;

    $error['INPUT']['contraindications'] = $validate->pasteString($contraindications);
    $error['INPUT']['contraindications']['value'] = $contraindications;

    $error['INPUT']['price'] = $validate->pasteString($price);
    $error['INPUT']['price']['value'] = $price === '' ? '0' : $price;

    $error['INPUT']['is_active'] = $validate->pasteString($isActive);
    $error['INPUT']['is_active']['value'] = $isActive === '' ? '1' : $isActive;

    if (
        $error['INPUT']['drug_name']['error'] ||
        $error['INPUT']['category_id']['error'] ||
        $error['INPUT']['dosage_form']['error'] ||
        $error['INPUT']['unit']['error'] ||
        $error['INPUT']['strength']['error']
    ) {
        $error['invalid'] = 1;
    }

    return $error;
}

$template->assign('id', $itemId);
$template->assign('admin_clinic_action', 'edit');

$templateFile = 'drugs.tpl.html';