<?php

/*************************************************************************
Drug Categories Add
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drug-categories', 'add');

include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');

$adminListUrl  = clinicEntityReturnUrl('drug-categories', '', 'op=clinic_admin&act=drug-categories&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('drug-categories', 'action=create', 'op=clinic_admin&act=drug-categories&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('drug-categories', 'action=cleantrash', 'op=clinic_admin&act=drug-categories&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_drug_categories'] ?? 'Quản lý nhóm thuốc' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

if (!$template->getTemplateVars('drug_category_form_action')) {
    $template->assign('drug_category_form_action', $adminAddUrl);
}
if (!$template->getTemplateVars('drug_category_back_url')) {
    $template->assign('drug_category_back_url', $adminListUrl);
}

if ($_POST) {
    
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        $dao = new ClinicDrugCategorys();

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
            $dup = $dao->checkDuplicate($test, 'slug');

            if ($dup) {
                $i++;
            }
        }

        $slug .= $i ? '-' . $i : '';

        include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

        $info = new ClinicDrugCategoryInfo(
            $code,
            $name,
            $desc,
            $active,
            0,
            date('Y-m-d H:i:s'),
            $slug
        );

        $newId = $dao->addData($info);

        if ($newId) {
            clinicEntityReturnRedirect(
                'drug-categories',
                'notice=add-success',
                'op=clinic_admin&act=drug-categories&mod=list&notice=add-success'
            );
        }

        $template->assign(
            'error_message',
            $amessages['save_error'] ?? 'Không thể lưu nhóm thuốc.'
        );
    }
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
$template->assign('admin_clinic_action', 'add');
$templateFile = 'drug-categories.tpl.html';