<?php
/*************************************************************************
Clinic Admin Logout
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

unset(
    $_SESSION['clinic_user_id'],
    $_SESSION['clinic_full_name'],
    $_SESSION['clinic_role'],
    $_SESSION['clinic_admin_authenticated'],
    $_SESSION['store_customerId'],
    $_SESSION['username']
);

clinicAdminRedirect('login');
