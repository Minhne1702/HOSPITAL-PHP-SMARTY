<?php
/*************************************************************************
Specialties List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';

global $clinicUserInfo, $amessages, $template, $request;

$clinicUserInfo->checkPermission('specialties', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_specialtys.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';

if (isset($_GET['action']) && $_GET['action'] === 'toggle' && ($toggleId = (int)($_GET['id'] ?? 0)) > 0) {
    $toggleDao = new ClinicSpecialtys();
    $toggleObj = $toggleDao->getObject($toggleId);

    if ($toggleObj && is_object($toggleObj)) {
        $newActive = ((int)$toggleObj->getIsActive() === 1) ? 0 : 1;

        if (method_exists($toggleDao, 'updateData')) {
            $toggleDao->updateData(array(
                'is_active'  => $newActive,
                'updated_at' => date('Y-m-d H:i:s')
            ), $toggleId);
        } else {
            $toggleDao->update(array(
                'is_active'  => $newActive,
                'updated_at' => date('Y-m-d H:i:s')
            ), "`id` = '" . (int)$toggleId . "'");
        }
    }

    header('Location: /admin/specialties');
    exit;
}

$topNav = array(
    $amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_specialties'] => '/' . clinicAdminScript() . '?op=manage&act=specialties',
    $amessages['list_item'] => ''
);
$template->assign('topNav', $topNav);

$tabLink = '/' . clinicAdminScript() . '?op=manage&act=specialties';

$listTabs = array(
    $amessages['list_item'] => $tabLink . '&mod=list',
    $amessages['add_new'] => $tabLink . '&mod=add',
    $amessages['clean_trash'] => $tabLink . '&mod=cleantrash'
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

$notice = strtolower(trim((string)$request->element('notice')));

$noticeMap = array(
    'add-success'    => array('success', 'Tạo chuyên khoa thành công.'),
    'add-fail'       => array('error', 'Không thể tạo chuyên khoa.'),
    'edit-success'   => array('success', 'Cập nhật chuyên khoa thành công.'),
    'edit-fail'      => array('error', 'Không thể cập nhật chuyên khoa.'),
    'delete-success' => array('success', 'Đã ẩn chuyên khoa.'),
    'delete-fail'    => array('error', 'Không thể ẩn chuyên khoa.'),
    'clean-success'  => array('success', 'Đã xóa vĩnh viễn chuyên khoa.'),
    'clean-fail'     => array('error', 'Không thể xóa vĩnh viễn chuyên khoa.'),
    'restore-success'=> array('success', 'Khôi phục chuyên khoa thành công.'),
    'restore-fail'   => array('error', 'Không thể khôi phục chuyên khoa.')
);

if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

$specialtiesDao = new ClinicSpecialtys();
$doctorsDao = new ClinicDoctors();

$filter = array(
    'q' => trim((string)$request->element('q'))
);

$condition = '`is_active` = 1';

if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $condition .= " AND (`name` LIKE '%$q%' OR `description` LIKE '%$q%')";
}

$kw = $filter['q'];

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp') ? (int)$request->element('ipp') : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp, true)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;

if ($page < 1) {
    $page = 1;
}

$rowsPages = $specialtiesDao->getNumItems('id', $condition, $items_per_page);

if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array(
        'rows' => 0,
        'pages' => 1
    );
}

$rows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;
$pages = isset($rowsPages['pages']) ? (int)$rowsPages['pages'] : 1;

if ($pages < 1) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$start_num = ($page - 1) * $items_per_page + 1;

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);
$template->assign('rowsPages', $rowsPages);
$template->assign('rows', $rows);
$template->assign('pages', $pages);
$template->assign('startNum', $start_num);

$baseParams = 'op=clinic_admin'
    . '&act=specialties'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&ipp=' . (int)$items_per_page;

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=specialties'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&pg=1'
    . '&ipp=';

if (function_exists('optionPager')) {
    $template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
}

if (function_exists('optionRowsPerPage')) {
    $template->assign('optionRowsPerPage', optionRowsPerPage($items_per_page));
}

$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);

$pagination = '';

if ($pages > 1) {
    $pagination .= '<nav class="admin-pagination">';

    for ($i = 1; $i <= $pages; $i++) {
        $url = $pagerUrl . $i;

        if ($i === (int)$page) {
            $pagination .= '<span class="active">' . $i . '</span>';
        } else {
            $pagination .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
        }
    }

    $pagination .= '</nav>';
}

$template->assign('pagination', $pagination);
$template->assign('pager', $pagination);

$categoryObjects = $specialtiesDao->getObjects(
    $page,
    $condition,
    array('name' => 'ASC'),
    $items_per_page
);

if (!$categoryObjects || !is_array($categoryObjects)) {
    $categoryObjects = array();
}

$doctorCountBySpecialty = array();

$doctorObjects = $doctorsDao->getObjects(1, '1>0', array('id' => 'DESC'), 1000);

if (!$doctorObjects || !is_array($doctorObjects)) {
    $doctorObjects = array();
}

foreach ($doctorObjects as $docObj) {
    if (!$docObj || !is_object($docObj)) {
        continue;
    }

    $specName = trim((string)$docObj->getSpecialty());

    if ($specName === '') {
        continue;
    }

    $specFold = strtolower($specName);

    foreach ($categoryObjects as $catObj) {
        if (!$catObj || !is_object($catObj)) {
            continue;
        }

        $catFold = strtolower(trim((string)$catObj->getName()));

        if ($catFold === '') {
            continue;
        }

        if ($catFold === $specFold || strpos($specFold, $catFold) !== false || strpos($catFold, $specFold) !== false) {
            $cid = (int)$catObj->getId();

            if (!isset($doctorCountBySpecialty[$cid])) {
                $doctorCountBySpecialty[$cid] = 0;
            }

            $doctorCountBySpecialty[$cid]++;
            break;
        }
    }
}

$specialties = array();

foreach ($categoryObjects as $catObj) {
    if (!$catObj || !is_object($catObj)) {
        continue;
    }

    $id = (int)$catObj->getId();

    $specialties[] = array(
        'id'           => $id,
        'name'         => trim((string)$catObj->getName()),
        'description'  => trim((string)$catObj->getDescription()),
        'doctor_count' => isset($doctorCountBySpecialty[$id]) ? (int)$doctorCountBySpecialty[$id] : 0,
        'is_active'    => ((int)$catObj->getIsActive() === 1) ? 1 : 0
    );
}

$template->assign('specialties', $specialties);
$template->assign('filter', $filter);

$templateFile = 'specialties.tpl.html';