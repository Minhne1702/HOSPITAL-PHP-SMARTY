<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

// Một file notifications.tpl.html; layout theo $current_user_role trong template/sidebar
$templateFile = 'notifications.tpl.html';


$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role'])    ? (string)$_SESSION['clinic_role']  : 'guest';
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;

include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');
$notificationsDao = new ClinicNotifications();


// ── GET: load thông báo ───────────────────────────────────────────────────────
$page    = max(1, (int)(isset($_GET['p']) ? $_GET['p'] : 1));
$perPage = 20;

$allNotifs = $notificationsDao->getObjects($page,
    "`user_id` = '$clinicUserId' AND `is_active` = 1",
    array('created_at' => 'DESC'), $perPage);

$notifData = array();
if ($allNotifs) {
    foreach ($allNotifs as $n) {
        $notifData[] = array(
            'id'         => $n->getId(),
            'title'      => $n->getTitle(),
            'message'    => $n->getContent(),
            'type'       => $n->getType(),
            'created_at' => $n->getCreatedAt(),
            'is_read'    => $n->getStatus() === 'read' ? 1 : 0,
            'ref_type'   => $n->getRefType(),
            'ref_id'     => $n->getRefId(),
        );
    }
}

$unreadCount = $notificationsDao->countUnread($clinicUserId);

$template->assign('notifications',      $notifData);
$template->assign('unread_count',       $unreadCount);
$template->assign('notification_count', $unreadCount);
$template->assign('current_page',       $page);
