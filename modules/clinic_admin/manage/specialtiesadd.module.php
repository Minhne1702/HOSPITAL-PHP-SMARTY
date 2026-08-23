<?php
/*************************************************************************
Specialties Add
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_specialtys.class.php';

global $clinicUserInfo, $amessages, $template, $request;

$clinicUserInfo->checkPermission('specialties', 'add');

$adminListUrl  = clinicEntityReturnUrl('specialties', '', 'op=clinic_admin&act=specialties&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('specialties', 'action=create', 'op=clinic_admin&act=specialties&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('specialties', 'action=cleantrash', 'op=clinic_admin&act=specialties&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_specialties'] ?? 'Quản lý chuyên khoa' => $adminListUrl,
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

if (!$template->getTemplateVars('specialty_form_action')) {
    $template->assign('specialty_form_action', $adminAddUrl);
}
if (!$template->getTemplateVars('specialty_back_url')) {
    $template->assign('specialty_back_url', $adminListUrl);
}

$dao = new ClinicSpecialtys();

$item = array(
    'name'        => '',
    'slug'        => '',
    'description' => '',
    'is_active'   => 1
);

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $name = trim((string)$request->element('category_name'));
    if ($name === '') {
        $name = trim((string)$request->element('name'));
    }

    $slug = trim((string)$request->element('slug'));
    $desc = trim((string)$request->element('description'));

    $active = (int)$request->element('is_active');
    if ($active !== 0 && $active !== 1) {
        $active = 1;
    }

    $item = array(
        'name'        => $name,
        'slug'        => $slug,
        'description' => $desc,
        'is_active'   => $active
    );

    if ($name === '') {
        $template->assign('error_message', 'Vui lòng nhập tên chuyên khoa.');
    } else {
        if ($slug === '') {
            if (function_exists('removeSign')) {
                $slug = strtolower(removeSign($name));
                $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
                $slug = trim($slug, '-');
            } else {
                $slug = strtolower($name);
                $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
                $slug = trim($slug, '-');
            }
        }

        $fields = array(
            'name'        => $name,
            'description' => $desc,
            'is_active'   => $active,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s')
        );

        /*
         * Chỉ thêm slug nếu bảng clinic_specialtys có cột slug.
         * Nếu bảng không có cột slug mà vẫn insert slug sẽ bị Unknown column.
         */
        if ($slug !== '') {
            $fields['slug'] = $slug;
        }

        $newId = $dao->addData($fields);

        if ($newId) {
            clinicEntityReturnRedirect(
                'specialties',
                'notice=add-success',
                'op=clinic_admin&act=specialties&mod=list&notice=add-success'
            );
        }

        $template->assign(
            'error_message',
            $amessages['save_error'] ?? 'Không thể lưu chuyên khoa.'
        );
    }
}

$template->assign('item', $item);
$template->assign('admin_clinic_action', 'add');

$templateFile = 'specialties.tpl.html';