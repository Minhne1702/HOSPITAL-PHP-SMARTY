
<?php

include_once(ROOT_PATH . 'classes/dao/customers.class.php');
$customers = new Customers(1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
 
// Unset clinic and estore specific session variables instead of destroying the whole session.
// This is safer and prevents unintended side-effects.
unset($_SESSION['clinic_user_id']);
unset($_SESSION['clinic_role']);
unset($_SESSION['clinic_full_name']);
unset($_SESSION['clinic_portal_level']);
unset($_SESSION['clinic_portal_level_schema']);
unset($_SESSION['store_customerId']);
 
header("Location: /"); // Redirect to homepage
exit;