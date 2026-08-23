<?php
/*************************************************************************
Degree Prices
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
adminClinicSetTemplateContext($template);
if (!isset($mod) || $mod === '') { $mod = 'list'; }
global $clinicUserInfo;

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('degree-prices', 'view');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_degree_prices'] => '/' . clinicAdminScript() . '?op=clinic_admin&act=degree-prices',
                $amessages['list_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=clinic_admin&act=degree-prices';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id','name','price_min_vnd','is_active','created_at');
$sort_key = $request->element('sk','id');
if(!in_array($sort_key,$allow_sort_keys)) $sort_key='id';
$template->assign('sk',$sort_key);
$sort_direction = $request->element('sd','DESC');
$template->assign('sd',$sort_direction);

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('degree-prices', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('degree-prices', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('degree-prices', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('degree-prices', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);
$notice = trim((string)$request->element('notice'));
if ($notice === 'update-success') {
    $template->assign('success', 'Cập nhật bảng giá học vị thành công.');
}
$templateFile = 'degree-prices.tpl.html';
include_once ROOT_PATH . 'modules/clinic/degree-prices.module.php';
