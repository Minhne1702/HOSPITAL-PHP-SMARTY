<?php

$templateFile = 'contact.tpl.html';

include_once(ROOT_PATH.'classes/dao/contacts.class.php');
$contacts = new Contacts(1);


$topNav = [
    [
        "name" => "Trang chủ",
        "url" => "/"
    ],
    [

        "name" => "Liên hệ",
        "url" => "/lien-he"
    ],
];

if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));


$template->assign('pageKeywords', 'Liên hệ, thông tin liên hệ, địa chỉ liên hệ, số điện thoại liên hệ, email liên hệ');
$template->assign('pageDescription', 'Liên hệ với chúng tôi để biết thêm thông tin về sản phẩm, dịch vụ hoặc hỗ trợ khách hàng. Chúng tôi luôn sẵn sàng giúp đỡ bạn qua số điện thoại, email hoặc địa chỉ liên hệ của chúng tôi.');
$template->assign('pageTitle', 'Liên hệ');
$template->assign('titlepage', 'Liên hệ');