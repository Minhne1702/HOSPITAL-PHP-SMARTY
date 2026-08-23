<?php

$templateFile = 'product.tpl.html';

include_once(ROOT_PATH . 'classes/dao/products.class.php');
include_once(ROOT_PATH . 'classes/dao/productcategories.class.php');
include_once(ROOT_PATH . 'classes/dao/static.class.php');
include_once(ROOT_PATH . 'classes/dao/users.class.php');
include_once(ROOT_PATH . 'classes/dao/articles.class.php');
include_once(ROOT_PATH . 'classes/dao/comments.class.php');
include_once(ROOT_PATH . 'classes/dao/ads.class.php');
include_once(ROOT_PATH . 'classes/dao/imgs.class.php');
include_once(ROOT_PATH . "classes/dao/uploads.class.php");
include_once(ROOT_PATH . "classes/dao/uploadalbums.class.php");

$uploadAlbums = new UploadAlbums($storeId);
$uploads = new Uploads($storeId);
$template->assign('uploads', $uploads);
$comments = new Comments($storeId);
$articles = new Articles($storeId);
$users = new Users($storeId);
$template->assign('users', $users);
$statics = new StaticPage($storeId);
$products = new Products($storeId);
$productCategories = new ProductCategories($storeId);
$ads = new Ads($storeId);
$slug = $request->element("slug");
$template->assign('slug', $slug);

#Breadcrumb
$topNav = [
    ["name" => "Trang chủ", "url" => "/"],
    ["name" => "Giải pháp bảo mật", "url" => "/giai-phap-bao-mat"],
];
if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));

$product = $messages['product'];

# Lấy danh sách hãng/loại sản phẩm
$productCategoryList = $productCategories->getObjects(1, "status = 1 AND CONCAT(',', list_parent_id, ',') LIKE '%,134,%'", ["position" => "ASC"], 999);
$template->assign("productCategoryList", $productCategoryList);

// Lấy danh sách id category
$categoryIds = [];
foreach ($productCategoryList as $cat) {
    $categoryIds[] = $cat->getId();
}
# pagination
$page = $request->element('page') ? intval($request->element('page')) : 1;
$itemsPerPage = 8;

$condition = "status = 1 AND category_id IN (" . implode(',', $categoryIds) . ")";

$countInfo = $products->getNumItems('id', $condition, $itemsPerPage);

$totalRows  = is_array($countInfo) ? intval($countInfo['rows'])  : 0;
$totalPages = is_array($countInfo) ? intval($countInfo['pages']) : 1;

if ($page > $totalPages) $page = $totalPages;
if ($page < 1) $page = 1;



# Lấy đúng số lượng theo pagination
if (!empty($categoryIds)) {
    $productList = $products->getObjects($page, "p.status = 1 AND p.category_id IN (" . implode(',', $categoryIds) . ")", ["p.price" => "ASC"], $itemsPerPage);
}else{$productList = [];}
$template->assign("productList", $productList);
    
$template->assign('page', $page);
$template->assign('totalPages', $totalPages);
$template->assign('totalRows', $totalRows);

#SEO
$productCateInfo = $productCategories->getObject(134);
$template->assign('productCateInfo', $productCateInfo);
$template->assign('pageKeywords', $productCateInfo->getProperty('custom_meta_keyword'));
$template->assign('pageDescription', $productCateInfo->getProperty('custom_captionSeo'));
$template->assign('pageTitle', $productCateInfo->getProperty('custom_titleSeo'));
$template->assign('titlepage', $productCateInfo->getName());