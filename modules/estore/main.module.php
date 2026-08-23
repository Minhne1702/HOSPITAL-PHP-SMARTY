<?php

// if ($_SERVER['REMOTE_ADDR'] == DEBUG_IP) {
    // ini_set('display_errors', 1);
    // ini_set('display_startup_errors', 1);
    // error_reporting(E_ALL);
// }

include_once(ROOT_PATH . 'classes/dao/templates.class.php');
$estores = new EStores();
$templates = new Templates();
$cId = 0;
$cCategory = '';
$pCategory = '';
$crpg = getCurrentPage();
//lấy link ra rồi cắt đuôi url ví dụ như : tintuc.html để đem ra tpl so sánh nếu = thì active ....
$currentpage =  getCurrentURlLg($crpg);
$template->assign('currentpage', $currentpage);

// Detect lang từ ?lang=en hoặc URL /en/..., rồi assign ra tpl
// $lang = strtolower($request->element('lang') ?: (preg_match('#^/en(?:/|$)#', $_SERVER['REQUEST_URI'] ?? '') ? 'en' : 'vn'));
$lang = strtolower(trim($request->element('lang') ?: (preg_match('#^/en(?:/|$)#', $_SERVER['REQUEST_URI'] ?? '') ? 'en' : 'vn'), '/'));
$template->assign('lang', $lang);

$messages = []; // reset để tránh dính EN từ trước
if ($lang === 'en') {
    include ROOT_PATH . 'languages/en.php';
} else {
    include ROOT_PATH . 'languages/vn.php';
}
$template->assign('messages', $messages);

#login
$CustomerId = $_SESSION["store_customerId"] ?? 0;

// echo '<pre>';
// var_dump($_SESSION);
// echo '</pre>';
// die;

$template->assign('CustomerId', $CustomerId);
# Checking if this estore is enable
if ($estore->getStatus() == S_EXPIRED) $act = 'suspended';
elseif ($estore->getStatus() != S_ENABLED) $act = 'disabled';
#Get user template
$templateId = $estore->getProperty('domain_template_id');
$userTemplate = $templates->getTemplateFolderFromId($templateId);
if (isset($_SESSION['template']))
	$userTemplate = $_SESSION['template'];
if ($request->element('template'))
	$_SESSION['template'] = $request->element('template');
if (!$userTemplate) $userTemplate = STANDARD_TEMPLATE;

$template_dir[] = ROOT_PATH . TEMPLATE_PATH . '/' . $userTemplate . '/';
$template->assign('userTemplate', $userTemplate);
// Change by XuyenTran
if ($crpg == PROTOCOL . DOMAIN . ':443/') {
	$crpg = PROTOCOL . DOMAIN . ":443/index.html";
}
$template->assign('crpg', $crpg);
$currentUrlx = getCurrentUrlNoLang($crpg, DOMAIN);

$currentUrlx1 = PROTOCOL . DOMAIN . '/' . ltrim($currentUrlx, '/');

$template->assign('currentUrlx1', $currentUrlx1);
$template->assign('rootUrl', PROTOCOL . DOMAIN);

#Allow order
$orderOn = $estore->getProperty('order_on');
$template->assign('orderOn', $orderOn);
include_once(ROOT_PATH . 'classes/dao/optionstructure.class.php');
include_once(ROOT_PATH . 'classes/dao/optionvalue.class.php');
$optionStructure = new OptionStructure($storeId);
$fieldValue = new OptionValue($storeId);
include_once(ROOT_PATH . 'classes/dao/products.class.php');
include_once(ROOT_PATH . 'classes/dao/productcategories.class.php');
$products = new Products($sId);
include_once(ROOT_PATH . 'classes/dao/articles.class.php');
$articles = new Articles($sId);
include_once(ROOT_PATH . 'classes/dao/articlecategories.class.php');
$articleCategories = new ArticleCategories($storeId);
$productCategories = new ProductCategories($storeId);
include_once(ROOT_PATH . "classes/dao/currencies.class.php");
$currencies = new Currencies($storeId);
include_once(ROOT_PATH . 'classes/dao/static.class.php');
$statics = new StaticPage($sId);
include_once(ROOT_PATH . "classes/dao/searchs.class.php");
$searchs = new Search($storeId);
include_once(ROOT_PATH . 'classes/dao/menus.class.php');
include_once(ROOT_PATH . 'classes/dao/menucategories.class.php');
$menus = new Menus(1);
$template->assign('menus', $menus);
$menuCategories = new MenuCategories();
include_once(ROOT_PATH . 'classes/dao/productoptions.class.php');
$productOptions = new ProductOptions(1);
$template->assign('productOptions', $productOptions);
include_once(ROOT_PATH . 'classes/dao/orders.class.php');
$orders = new Orders(1);
include_once(ROOT_PATH . 'classes/dao/imgs.class.php');
$imgs = new Imgs();
$template->assign('imgs', $imgs);
$estore = $estores->getObject(1);
$template->assign('estore', $estore);
$template->assign('optionStructure', $optionStructure);

if ($act) include_once(ROOT_PATH . 'modules/estore/' . strtolower($act) . '.module.php');

$template->assign('lang', $lang);
$template->assign('messages', $messages);

# signup & login
$customerName = '';
if ($CustomerId) {
    $customerName = $customers->getUserNameFromId($CustomerId);
}
if ($customerName) $template->assign('customerName', $customerName);

#cart
include_once(ROOT_PATH . "classes/dao/carts.class.php");
include_once(ROOT_PATH . "classes/dao/cartitems.class.php");
$carts = new Carts($storeId);
$cartItems = new CartItems($storeId);
$cartId = $carts->getCurrentCartId();
if ($cartId) {
    $totalQuantityCart = $cartItems->getTotalQuantity($cartId);
} else {
    $totalQuantityCart = 0;
}
if ($totalQuantityCart) $template->assign('totalQuantityCart', $totalQuantityCart);
# Top menu
$menu = $menus->getObjects(1, "`status` = 1", array("position" => "ASC"), 99);
if ($menu) $template->assign('menu', $menu);
$menuTree = [];
$menuByParent = [];
if (!empty($menu)) {
    foreach ($menu as $item) {
        // Nếu parent_id NULL thì cho về 0
        $parentId = $item->getParentId() ? (int)$item->getParentId() : 0;
        $menuByParent[$parentId][] = $item;
    }
    if (!function_exists('buildMenuTree')) {
        function buildMenuTree($parentId, $menuByParent) {
            $branch = [];
            if (!empty($menuByParent[$parentId])) {
                foreach ($menuByParent[$parentId] as $item) {

                    $children = buildMenuTree($item->getId(), $menuByParent);

                    $branch[] = [
                        'item' => $item,
                        'children' => $children
                    ];
                }
            }
            return $branch;
        }
    }
    $menuTree = buildMenuTree(0, $menuByParent);
}
$template->assign('menuTree', $menuTree);
