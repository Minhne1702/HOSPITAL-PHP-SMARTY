<?php
/*************************************************************************
Degree Prices
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $amessages, $template, $request, $db;

$clinicUserInfo->checkPermission('degree-prices', 'add');

# Top navigation
$topNav = array(
    $amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_degree_prices'] => '/' . clinicAdminScript() . '?op=manage&act=degree-prices',
    $amessages['add_new'] => ''
);
$template->assign('topNav', $topNav);

# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=clinic_admin&act=degree-prices';
$listTabs = array(
    $amessages['list_item'] => $tabLink . '&mod=list',
    $amessages['add_new'] => $tabLink . '&mod=add',
    $amessages['clean_trash'] => $tabLink . '&mod=cleantrash'
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

$formAction = $tabLink . '&mod=add';
$template->assign('formAction', $formAction);

if ($_POST) {
    clinicRequireCsrf();

    $ids = isset($_POST['id']) && is_array($_POST['id']) ? $_POST['id'] : array();
    $regularPrices = isset($_POST['price_regular']) && is_array($_POST['price_regular']) ? $_POST['price_regular'] : array();

    $surchargePercent = isset($_POST['surcharge_percent']) ? $_POST['surcharge_percent'] : 0;
    $surchargePercent = str_replace(',', '.', (string)$surchargePercent);
    $surchargePercent = (float)$surchargePercent;

    if ($surchargePercent < 0) {
        $surchargePercent = 0;
    }
    
    $errors = array();
    $updated = 0;

    foreach ($ids as $index => $id) {
        $id = (int)$id;

        if ($id <= 0) {
            continue;
        }

        $regularRaw = isset($regularPrices[$index]) ? $regularPrices[$index] : 0;

        // Xóa dấu chấm ngăn cách tiền: 120.000 -> 120000
        $regular = preg_replace('/[^0-9]/', '', (string)$regularRaw);
        $regular = (int)$regular;

        if ($regular <= 0) {
            $errors[] = 'Có dòng giá ngày thường không hợp lệ.';
            continue;
        }

        $holiday = (int)round($regular + ($regular * $surchargePercent / 100));

        /*
          DB của bạn đang có:
          price_min_vnd
          price_max_vnd
          price_regular_vnd
          price_holiday_vnd

          Nên lưu đồng bộ:
          price_min_vnd = giá thường
          price_regular_vnd = giá thường
          price_max_vnd = giá lễ / ngoài giờ
          price_holiday_vnd = giá lễ / ngoài giờ
        */
        $sql = "
            UPDATE `clinic_doctor_degrees`
            SET
                `price_min_vnd` = $regular,
                `price_regular_vnd` = $regular,
                `price_max_vnd` = $holiday,
                `price_holiday_vnd` = $holiday,
                `surcharge_percent` = $surchargePercent,
                `updated_at` = NOW()
            WHERE `id` = $id
            LIMIT 1
        ";

        $result = $db->query($sql);

        if ($result) {
            $updated++;
        } else {
            $errors[] = 'Không thể cập nhật học vị ID #' . $id . '.';
        }
    }

    if (!empty($errors)) {
        $template->assign('error_message', implode('<br>', array_unique($errors)));
    } else {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'update',
                'doctor_degree_prices',
                0,
                json_encode(array(
                    'updated' => $updated,
                    'surcharge_percent' => $surchargePercent,
                    'success' => true
                ), JSON_UNESCAPED_UNICODE)
            );

        header(
            'Location: /admin.php?op=clinic_admin'
                . '&act=degree-prices'
                . '&mod=list'
                . '&notice=update-success'
        );
        exit;
    }
}


$degreeRows = array();

$sql = "
    SELECT
        `id`,
        `name`,
        `price_regular_vnd`,
        `price_holiday_vnd`,
        `price_min_vnd`,
        `price_max_vnd`,
        `surcharge_percent`,
        `is_active`
    FROM `clinic_doctor_degrees`
    WHERE `is_active` = 1
    ORDER BY `id` ASC
";

$result = $db->query($sql);

if ($result) {
    while ($row = $db->fetchArray($result)) {
        $regular = isset($row['price_regular_vnd']) ? (int)$row['price_regular_vnd'] : 0;
        $holiday = isset($row['price_holiday_vnd']) ? (int)$row['price_holiday_vnd'] : 0;

        if ($regular <= 0 && isset($row['price_min_vnd'])) {
            $regular = (int)$row['price_min_vnd'];
        }

        if ($holiday <= 0 && isset($row['price_max_vnd'])) {
            $holiday = (int)$row['price_max_vnd'];
        }

        $degreeRows[] = array(
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'price_regular' => $regular,
            'price_holiday' => $holiday,
            'price_holiday_display' => $holiday,
            'surcharge_percent' => isset($row['surcharge_percent']) ? (float)$row['surcharge_percent'] : 0,
        );
    }
}

$template->assign('degree_rows', $degreeRows);

$surchargePercent = 0;

foreach ($degreeRows as $row) {
    if (isset($row['surcharge_percent']) && (float)$row['surcharge_percent'] > 0) {
        $surchargePercent = (float)$row['surcharge_percent'];
        break;
    }
}

$template->assign('surcharge_percent', $surchargePercent);
$template->assign('slot_day_start_h', 8);
$template->assign('slot_day_end_h', 20);

$template->assign('admin_clinic_action', 'add');
$templateFile = 'degree-prices.tpl.html';