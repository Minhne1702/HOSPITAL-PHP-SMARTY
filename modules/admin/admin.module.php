<?php
/*************************************************************************
Admin module
----------------------------------------------------------------
Derasoft CMS Project
Company: Derasoft Co., Ltd                                  
Email: info@derasoft.com                                    
Last updated: 10/08/2008
**************************************************************************/
$act = $request->element("act");
if(!$act) $act = "index";
$error = '';
$errorClass = '';

$legacyModule = ROOT_PATH."modules/admin/admin".strtolower($act).".module.php";
if ($act && file_exists($legacyModule)) {
	include_once($legacyModule);
} else {
	include_once(ROOT_PATH.'modules/admin/dashboard.module.php');
}
$template->assign("error",$error);
$template->assign("infoClass",$errorClass);
?>
