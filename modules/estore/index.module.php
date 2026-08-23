<?php

$templateFile = 'index.tpl.html';
# Get keywords, sort key, sort direction, current page
$sort_key = $request->element('sk');
if (!$sort_key) $sort_key = 'created';
$sort_direction = $request->element('sd');
if (!$sort_direction) $sort_direction = 'desc';
$page = $request->element('pg');
if (!$page) $page = 1;

# Get the product list
include_once(ROOT_PATH . 'classes/dao/products.class.php');
include_once(ROOT_PATH . 'classes/dao/productcategories.class.php');
include_once(ROOT_PATH . 'classes/dao/static.class.php');
include_once(ROOT_PATH . 'classes/dao/users.class.php');
include_once(ROOT_PATH . 'classes/dao/articles.class.php');
include_once(ROOT_PATH . 'classes/dao/ads.class.php');
include_once(ROOT_PATH . 'classes/dao/articles.class.php');
include_once(ROOT_PATH . 'classes/dao/articlecategories.class.php');
include_once(ROOT_PATH . "classes/dao/uploads.class.php");
include_once(ROOT_PATH . "classes/dao/uploadalbums.class.php");

$uploadAlbums = new UploadAlbums($storeId);
$uploads = new Uploads($storeId);
$template->assign('uploads', $uploads);
$articles = new Articles(1);
$articleCategories = new ArticleCategories(1);
$articles = new Articles($storeId);
$users = new Users($storeId);
$template->assign('users', $users);
$statics = new StaticPage($storeId);
$products = new Products($storeId);
$productCategories = new ProductCategories($storeId);
$ads = new Ads($storeId);

# Home Banner
$homeBanner = $ads->getObjects(1, "`status` = '1' AND gid = '1' ", array("id" => "ASC"), 999);
$template->assign('homeBanner', $homeBanner);

# List products on home
$productCategoryList = $productCategories->getObjects(1, "status = 1 AND CONCAT(',', list_parent_id, ',') LIKE '%,134,%'", ["position" => "ASC"], 999);
$categoryIds = [];
foreach ($productCategoryList as $cat) {
    $categoryIds[] = $cat->getId();
}

$homeProducts = $products->getObjects(1, "p.`status` = '1' AND p.`home` = '1' AND p.`category_id` IN (" . implode(',', $categoryIds) . ")", array("p.price" => "ASC"), 3);
$template->assign('homeProducts', $homeProducts);

# Component Tiêu chí so sánh
$staticCriteria = $statics->getObject(88, 'id');
if ($staticCriteria) {$template->assign('staticCriteria', $staticCriteria);}

# Component Hạ tầng hệ thống
$staticInfrastructure = $statics->getObject(89, 'id');
if ($staticInfrastructure) {$template->assign('staticInfrastructure', $staticInfrastructure);}

# Component Vì sao chọn chúng tôi
$staticWhyChooseUs = $statics->getObject(90, 'id');
if ($staticWhyChooseUs) {$template->assign('staticWhyChooseUs', $staticWhyChooseUs);}