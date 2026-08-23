<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'accessdenied.tpl.html';
$template->assign('aScript', 'index.php?op=clinic');
$template->assign('error_message', $messages['clinic_access_denied_desc']);
