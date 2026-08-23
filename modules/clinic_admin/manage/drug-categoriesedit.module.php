<?php
/*************************************************************************
Drug Categories Edit
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drug-categories', 'edit');

$listUrl  = clinicEntityReturnUrl('drug-categories', '', 'op=clinic_admin&act=drug-categories&mod=list');
$addUrl   = clinicEntityReturnUrl('drug-categories', 'action=create', 'op=clinic_admin&act=drug-categories&mod=add');
$cleanUrl = clinicEntityReturnUrl('drug-categories', 'action=cleantrash', 'op=clinic_admin&act=drug-categories&mod=cleantrash');

# Top navigation
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_drug_categories'] ?? 'Quản lý nhóm thuốc' => $listUrl,
    $amessages['edit_item'] ?? 'Sửa' => ''
);
$template->assign('topNav', $topNav);

# Tabs
$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $listUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $addUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $cleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');

if (!$template->getTemplateVars('drug_category_back_url')) {
    $template->assign('drug_category_back_url', $listUrl);
}

$dao = new ClinicDrugCategorys();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
        'drug-categories',
        'notice=edit-fail',
        'op=clinic_admin&act=drug-categories&mod=list&notice=edit-fail'
    );
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    clinicEntityReturnRedirect(
        'drug-categories',
        'notice=edit-fail',
        'op=clinic_admin&act=drug-categories&mod=list&notice=edit-fail'
    );
}

if (!$template->getTemplateVars('drug_category_form_action')) {
    $template->assign(
        'drug_category_form_action',
        clinicEntityReturnUrl(
            'drug-categories',
            'action=edit&id=' . $itemId,
            'op=clinic_admin&act=drug-categories&mod=edit&id=' . $itemId
        )
    );
}

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('item', drugCategoryToArray($obj));
        $template->assign('id', $itemId);
    } else {
        $name = trim((string)$request->element('category_name'));
        $code = strtoupper(trim((string)$request->element('category_code')));
        $desc = trim((string)$request->element('description'));

        $active = (int)$request->element('is_active');
        if ($active !== 0 && $active !== 1) {
            $active = 1;
        }

        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');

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

        include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

        $upd = new ClinicDrugCategoryInfo(
            $code,
            $name,
            $desc,
            $active,
            method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
            method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
            $slug,
            $itemId
        );

        if ($dao->updateData($upd, $itemId)) {
            clinicEntityReturnRedirect(
                'drug-categories',
                'notice=edit-success',
                'op=clinic_admin&act=drug-categories&mod=list&notice=edit-success'
            );
        }

        $template->assign(
            'error_message',
            $amessages['save_error'] ?? 'Không thể cập nhật nhóm thuốc.'
        );

        $template->assign('item', drugCategoryToArray($obj));
        $template->assign('id', $itemId);
    }
} else {
    $template->assign('item', drugCategoryToArray($obj));
    $template->assign('id', $itemId);
}

function validateData($request) {
    global $amessages;

    include_once(ROOT_PATH . 'classes/data/validate.class.php');

    $error = array();
    $validate = new Validate();

    $error['invalid'] = 0;

    $categoryName = trim((string)$request->element('category_name'));
    $categoryCode = trim((string)$request->element('category_code'));
    $description  = trim((string)$request->element('description'));
    $isActive     = trim((string)$request->element('is_active'));
    $slug         = trim((string)$request->element('slug'));

    $error['INPUT']['category_name'] = $validate->validString(
        $categoryName,
        $amessages['category_name'] ?? 'Tên nhóm thuốc'
    );
    $error['INPUT']['category_name']['value'] = $categoryName;

    /*
     * Mã nhóm không bắt buộc.
     */
    $error['INPUT']['category_code'] = $validate->pasteString($categoryCode);
    $error['INPUT']['category_code']['value'] = $categoryCode;

    $error['INPUT']['description'] = $validate->pasteString($description);
    $error['INPUT']['description']['value'] = $description;

    $error['INPUT']['is_active'] = $validate->pasteString($isActive);
    $error['INPUT']['is_active']['value'] = $isActive === '' ? '1' : $isActive;

    $error['INPUT']['slug'] = $validate->pasteString($slug);
    $error['INPUT']['slug']['value'] = $slug;

    if ($error['INPUT']['category_name']['error']) {
        $error['invalid'] = 1;
    }

    return $error;
}

function drugCategoryToArray($obj) {
    return array(
        'id' => (int)$obj->getId(),
        'code' => trim((string)$obj->getCategoryCode()),
        'name' => trim((string)$obj->getCategoryName()),
        'description' => trim((string)$obj->getDescription()),
        'is_active' => ((int)$obj->getIsActive() === 1) ? 1 : 0,
        'slug' => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
    );
}
$template->assign('admin_clinic_action', 'edit');
$templateFile = 'drug-categories.tpl.html';