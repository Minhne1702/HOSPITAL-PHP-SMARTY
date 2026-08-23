<?php

include_once(ROOT_PATH . 'classes/dao/products.class.php');
include_once(ROOT_PATH . 'classes/dao/productcategories.class.php');
include_once(ROOT_PATH . 'classes/dao/static.class.php');
include_once(ROOT_PATH . 'classes/dao/users.class.php');
include_once(ROOT_PATH . 'classes/dao/articles.class.php');
include_once(ROOT_PATH . 'classes/dao/ads.class.php');
include_once(ROOT_PATH . 'classes/dao/adscategories.class.php');
include_once(ROOT_PATH . 'classes/dao/articlecategories.class.php');
include_once(ROOT_PATH . "classes/dao/uploads.class.php");
include_once(ROOT_PATH . "classes/dao/uploadalbums.class.php");
include_once(ROOT_PATH . 'classes/dao/menus.class.php');

$uploadAlbums = new UploadAlbums($storeId);
$uploads = new Uploads($storeId);
$template->assign('uploads', $uploads);
$articles = new Articles($storeId);
$articleCategories = new ArticleCategories($storeId);
$users = new Users($storeId);
$template->assign('users', $users);
$statics = new StaticPage($storeId);
$products = new Products($storeId);
$productCategories = new ProductCategories($storeId);
$ads = new Ads($storeId);
$adsCategories = new AdsCategories($storeId);
$menus = new Menus($storeId);

$slug = $request->element("slug");
$pageKeywords = '';
$pageDescription = '';
$pageTitle = '';
$productSolutionCategory = null;
$topNav = [];

# Giải pháp
if (strpos($slug, 'giai-phap-') === 0) {
    $slug = substr($slug, strlen('giai-phap-'));
    $productSolutionCategory = $productCategories->getObject($slug,'slug',"`list_parent_id` = 134");
    $template->assign('productSolutionCategory', $productSolutionCategory);
}

# Hạ tầng
$productInfrastructureCategory = $productCategories->getObject($slug,'slug',"`list_parent_id` = 135");

# Chi tiết sản phẩm
$detailProduct = $products->getObject($slug, "slug");

# Chi tiết bài viết
$detailArticle = $articles->getObject($slug, "slug");

if ($productSolutionCategory) {
    $templateFile = 'solution.tpl.html';

    $ads = $ads->getObjects(1, "status = '1' AND gid = 3", array(), 999);
    $template->assign('ads', $ads);
    #banner giải pháp bảo mật
    $solutionBanner = null;
    foreach ($ads as $item) {
        if ($item->getProperty('custom_id_product_category') == $productSolutionCategory->getId()) {
            $avatar = $item->getAvatarImage($uploads);
            if ($avatar) {
                $solutionBanner = $avatar;
                $solutionBanner->name = $item->getName();
                break;
            }
        }
    }
    $template->assign('solutionBanner', $solutionBanner);

    #logo banner giải pháp bảo mật
    $logoBannerSolution = null;
    foreach ($ads as $item) {
        if ($item->getProperty('custom_id_product_category') == $productSolutionCategory->getId()) {
            $images = $item->getFileImages($uploads);
            if (!empty($images)) {
                $logoBannerSolution = $images[0];
                break;
            }
        }
    }
    $template->assign('logoBannerSolution', $logoBannerSolution);

    $nameCategory = $productSolutionCategory->getName();
    if ($nameCategory) $template->assign('nameCategory', $nameCategory);

    $topNav = [
        ["name" => "Trang chủ", "url" => "/"],
        ["name" => "Giải pháp $nameCategory", "url" => "/giai-phap-$slug"],
    ];

    # H1
    $h1 = '';
    $h1 = $productSolutionCategory->getProperty('custom_tiile_h1');
    $template->assign('h1', $h1);

    # Giới thiệu 
    $introduction = '';
    $introduction = $productSolutionCategory->getDescription();
    $template->assign('introduction', $introduction);

    # Block Giá trị cốt lõi
    $coreValueBlock = $productSolutionCategory->getProperty('custom_core_value_block');
    $template->assign('coreValueBlock', $coreValueBlock);

    # Tên cột 1 và tên cột 2 của block danh mục sản phẩm
    $nameCol1ofCategory = '';
    $nameCol2ofCategory = '';
    $nameCol1ofCategory = $productSolutionCategory->getProperty('custom_name_col1'); 
    $nameCol2ofCategory = $productSolutionCategory->getProperty('custom_name_col2');
    $template->assign('nameCol1ofCategory', $nameCol1ofCategory);
    $template->assign('nameCol2ofCategory', $nameCol2ofCategory);

    # Danh sách sản phẩm thuộc cột 1 của block danh mục sản phẩm
    $idsListProductsCol1ofCategory = $productSolutionCategory->getProperty('custom_category_block_col1_product_ids'); 
    $listProductsCol1ofCategory = [];
    if ($idsListProductsCol1ofCategory) {
        $idsListProductsCol1ofCategory = explode(',', $idsListProductsCol1ofCategory);
        $listProductsCol1ofCategory = $products->getObjects(1, "p.status = '1' AND p.id IN (" . implode(',', $idsListProductsCol1ofCategory) . ")", array("p.price" => "ASC"), 999);
    }
    $template->assign('listProductsCol1ofCategory', $listProductsCol1ofCategory);

    # Danh sách sản phẩm thuộc cột 2 của block danh mục sản phẩm
    $idsListProductsCol2ofCategory = $productSolutionCategory->getProperty('custom_category_block_col2_product_ids'); 
    $listProductsCol2ofCategory = [];
    if ($idsListProductsCol2ofCategory) {
        $idsListProductsCol2ofCategory = explode(',', $idsListProductsCol2ofCategory);
        $listProductsCol2ofCategory = $products->getObjects(1, "p.status = '1' AND p.id IN (" . implode(',', $idsListProductsCol2ofCategory) . ")", array("p.price" => "ASC"), count($idsListProductsCol2ofCategory));
    }
    $template->assign('listProductsCol2ofCategory', $listProductsCol2ofCategory);

    # Danh sách sản phẩm nổi bật 
    $idsListProductsFeatured = $productSolutionCategory->getProperty('custom_product_featured_ids');
    $listProductsFeaturedOfCategory = [];
    if ($idsListProductsFeatured) {
        $idsListProductsFeatured = explode(',', $idsListProductsFeatured);
        $listProductsFeaturedOfCategory = $products->getObjects(1, "p.status = '1' AND p.id IN (" . implode(',', $idsListProductsFeatured) . ")", array("p.price" => "ASC"), 999);
    }
    $template->assign('listProductsFeaturedOfCategory', $listProductsFeaturedOfCategory);

    #Block bảng so sánh
    $compareBlock = $productSolutionCategory->getProperty('custom_compare_table_block');
    $template->assign('compareBlock', $compareBlock);

    #Block Faq
    $faqBlock = $productSolutionCategory->getProperty('custom_faq_block');
    $template->assign('faqBlock', $faqBlock);
    $template->assign('productCategory', $productSolutionCategory);

    # Meta
    $pageKeywords = $productSolutionCategory->getProperty('custom_meta_keyword');
    $pageDescription = $productSolutionCategory->getProperty('custom_captionSeo');
    $pageTitle = $productSolutionCategory->getProperty('custom_titleSeo');

    # Schema org
    $schemaProductList = [];
    foreach ($listProductsFeaturedOfCategory as $product) {
        $avatar = $product->getAvatarImage($uploads);
        $schemaProductList[] = [
            'price' => (int)$product->getPrice(),
            'name' => $product->getName(),
            'description' => trim(preg_replace('/\s+/u', ' ',strip_tags(html_entity_decode($product->getDescription(), ENT_QUOTES, 'UTF-8')))),
            'avatar'=> $avatar ? PROTOCOL.DOMAIN."/{$avatar->getPath()}/{$avatar->getUrlL()}" : PROTOCOL.DOMAIN."/{$templatePath}/{$userTemplate}/img/404/no-image.webp",
            'url' => PROTOCOL.DOMAIN."/{$product->getSlug()}",
            'brand' => $product->getCategoryName(),
            'slug' => $product->getSlug(),
        ];
    }
    $template->assign('schemaProductList', $schemaProductList);
}
else if($productInfrastructureCategory){
    if($slug == 'web-hosting-vps') {
        $templateFile = 'hosting.tpl.html';

        $linuxProducts = $products->getObjects(1, "p.status = '1' AND p.category_id = '136' AND p.operating_system = '1' AND p.home = '1'", array("p.position" => "ASC"), 999);
        $template->assign('linuxProducts', $linuxProducts);

        $windowsServerProducts = $products->getObjects(1, "p.status = '1' AND p.category_id = '136' AND p.operating_system = '2' AND p.home = '1'", array("p.position" => "ASC"), 999);
        $template->assign('windowsServerProducts', $windowsServerProducts);

        $webHostingCate = $productCategories->getObject(136);

        $pageKeywords = $webHostingCate->getProperty('custom_meta_keyword');
        $pageDescription = $webHostingCate->getProperty('custom_captionSeo');
        $pageTitle = $webHostingCate->getProperty('custom_titleSeo');
        
    } else if($slug == 'cloud-server') {
        $templateFile = 'nvme-enterprise.tpl.html';
    } else if($slug == 'email-hosting') {
        $templateFile = 'email-benefits.tpl.html';

        $emailProducts = $products->getObjects(1, "p.status = '1' AND p.category_id = '140' AND p.home = '1'", array("p.position" => "ASC"), 999);
        $template->assign('emailProducts', $emailProducts);

        $emailHostingCate = $productCategories->getObject(140);

        $pageKeywords = $emailHostingCate->getProperty('custom_meta_keyword');
        $pageDescription = $emailHostingCate->getProperty('custom_captionSeo');
        $pageTitle = $emailHostingCate->getProperty('custom_titleSeo');

    } else if($slug == 'ten-mien') {
        $templateFile = 'domain.tpl.html';

        $domainProducts = $products->getObjects(1, "p.status = '1' AND p.category_id = '139' AND p.home = '1'", array("p.position" => "ASC"), 999);
        $template->assign('domainProducts', $domainProducts);

        $domainCate = $productCategories->getObject(139);

        $pageKeywords = $domainCate->getProperty('custom_meta_keyword');
        $pageDescription = $domainCate->getProperty('custom_captionSeo');
        $pageTitle = $domainCate->getProperty('custom_titleSeo');
    }
    $topNav = [
        ["name" => "Trang chủ", "url" => "/"],
        ["name" => $productInfrastructureCategory->getName(), "url" => "/$slug"],
    ];

    $pageKeywords = $productInfrastructureCategory->getProperty('custom_meta_keyword');
    $pageDescription = $productInfrastructureCategory->getProperty('custom_captionSeo');
    $pageTitle = $productInfrastructureCategory->getProperty('custom_titleSeo');
    $template->assign('productCategory', $productInfrastructureCategory);
}else if ($slug == 'trung-tam-tro-giup') {
    $templateFile = 'helpcenter.tpl.html';
    $topNav = [
        ["name" => "Trang chủ", "url" => "/"],
        ["name" => "Trung tâm trợ giúp", "url" => "/trung-tam-tro-giup"],
    ];
    $template->assign('productCategory', $productInfrastructureCategory);
    # get all category
    $allCategories = $articleCategories->getObjects(1, "1>0", [], 9999);
    $childIds = [36]; # Trung tâm trợ giúp
    foreach ($allCategories as $cat) {
        if ($cat->getParentId() == 36) {
            $childIds[] = $cat->getId();
        }
    }
    $categoryIdsStr = implode(',', $childIds);
    $listHelpCenter = $articles->getObjects(1,"a.status = '1' AND a.category_id IN ($categoryIdsStr)",["a.id" => "DESC"],12);
    $template->assign('listHelpCenter', $listHelpCenter);

    $helpCenterMenu = $menus->getObject(110);
    # Meta
    $pageKeywords = $helpCenterMenu->getProperty('custom_meta_keyword');
    $pageDescription = $helpCenterMenu->getProperty('custom_intro');
    $pageTitle = $helpCenterMenu->getProperty('custom_titleSeo');

} else if ($detailProduct) {
    $templateFile = 'detail-product.tpl.html';
    $productName = $detailProduct->getName();
    $topNav = [
        ["name" => "Trang chủ", "url" => "/"],
        ["name" => "{$productName}", "url" => "/{$detailProduct->getSlug()}"],
    ];
    $products->increaseViewed((int)$detailProduct->viewed + 1, (int)$detailProduct->id);
    $detailProduct->viewed++;

    # Lấy banner theo danh mục sản phẩm
    $productCategoryId = $detailProduct->getCategoryId();

    $allAds = $ads->getObjects(1, "status = '1'", ["id"=>"ASC"], 999);
    $adsBanners = [];

    foreach ($allAds as $ad) {
        $adCategoryId = $ad->getProperty('custom_id_product_category');

        if ($adCategoryId == $productCategoryId && $ad->getGid() == 2) {
            $avatarId = $ad->getAvatar();
            if ($avatarId) {
                $banner = $uploads->getObject($avatarId);
                if ($banner) {
                    $adsBanners[] = $banner;
                }
            }
        }
    }

    $template->assign('adsBanners', $adsBanners);

    # FAQ Chi tiết sản phẩm
    $staticFAQ = $statics->getObject(93);
    if ($staticFAQ) { $template->assign('staticFAQ', $staticFAQ);}

    $template->assign('detailProduct', $detailProduct);
    # Sản phẩm liên quan
    $relatedProducts = $products->getObjects(1, "p.status = '1' AND p.id != '{$detailProduct->id}' AND p.category_id = '{$detailProduct->category_id}'", array("p.price" => "ASC"), 4);
    $template->assign('relatedProducts', $relatedProducts);

    #SEO
    $pageTitle = $detailProduct->getProperty('custom_titleSeo');
    $pageKeywords = $detailProduct->getProperty('custom_meta_keyword');
    $pageDescription = $detailProduct->getProperty('custom_captionSeo');

    #schema org
    $description = trim(preg_replace('/\s+/u', ' ',strip_tags(html_entity_decode($detailProduct->getDescription(), ENT_QUOTES, 'UTF-8'))));
    $template->assign("productDescription", $description);
    $schemaPrice = (int)$detailProduct->getPrice();
    $template->assign("schemaPrice", $schemaPrice);
} else if ($detailArticle) {
    $templateFile = 'blog.tpl.html';

    $topNav = [
        ["name" => "Trang chủ", "url" => "/"],
        ["name" => "{$detailArticle->getTitle()}", "url" => "/{$detailArticle->getSlug()}"],
    ];

    $articles->increaseViewed((int)$detailArticle->viewed + 1, (int)$detailArticle->id);
    $detailArticle->viewed++;

    // var_dump($estore->getProperty('custom_link_zalo'));die;

    # Bài viết mới nhất
    $newArticles = $articles->getObjects(1,"a.status = '1'",array("a.date_created" => "DESC"),5);
    $template->assign('newArticles', $newArticles);

    # Bài viết liên quan
    $relatedArticles = $articles->getObjects(1, "a.status = '1' AND a.id != '{$detailArticle->id}' AND a.category_id = '{$detailArticle->category_id}'", array("a.date_created" => "DESC"), 2);
    $template->assign('relatedArticles', $relatedArticles);

    $template->assign('detailArticle', $detailArticle);

    #SEO
    $pageTitle = $detailArticle->getProperty('custom_titleSeo');
    $pageKeywords = $detailArticle->getProperty('custom_meta_keyword');
    $pageDescription = $detailArticle->getProperty('custom_captionSeo');

}else {
    $templateFile = '404.tpl.html';
    $template->assign('pageKeywords', $pageKeywords);
    $template->assign('pageDescription', $pageDescription);
    $template->assign('pageTitle', $pageTitle);
    $template->assign('titlePage', $pageTitle);
    return;
}

$template->assign('pageKeywords', $pageKeywords);
$template->assign('pageDescription', $pageDescription);
$template->assign('pageTitle', $pageTitle);
$template->assign('titlePage', $pageTitle);

if ($topNav) $template->assign('topNav', $topNav);
$template->assign('breadcrumbJson', buildBreadcrumbSchema($topNav));