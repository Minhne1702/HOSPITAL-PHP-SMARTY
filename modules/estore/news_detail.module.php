<?php
$templateFile = 'news_detail.tpl.html';

include_once(ROOT_PATH . 'classes/dao/articles.class.php');
include_once(ROOT_PATH . 'classes/dao/articlecategories.class.php');
include_once(ROOT_PATH . 'classes/dao/menus.class.php');

$articles = new Articles(1);
$articleCategories = new ArticleCategories(1);
$menus = new Menus(1);

$slug = $request->element("slug");
$cat  = $request->element("cat");
$nameMenu  = $request->element("nameMenu");
$idCat = $articleCategories->getIdFromSlug($cat);
if (!$idCat && $lang == 'en') {
    $idCat = $articleCategories->getIdFromEnSlug($cat);
}
if (!$idCat) {
    $templateFile = '404.tpl.html';
    return;
}
$articleInfo = $articles->getObjects(1, "a.`status` = 1 AND a.`slug` = '$slug' AND a.`category_id` = $idCat",array(),1);
$article = $articleInfo ? $articleInfo[0] : null;
if (!$article) { $templateFile = '404.tpl.html'; return; }

$articleCatInfo = $articleCategories->getObject($idCat,'id');
// Get menu info
// $menuInfo = $menus->getObject($nameMenu,'url');

$categoryName = $articleCatInfo ? $articleCatInfo->getName() : '';
$categoryNameEn = $articleCatInfo ? $articleCatInfo->getProperty('custom_en_name') : '';
$categoryUrlEn = $articleCatInfo ? $articleCatInfo->getProperty('custom_en_url'): '';

if ($lang == 'en') {

    $catEn   = $categoryUrlEn ?: $cat;
    $titleEn = $article->getProperty('custom_en_title') ?: $article->getTitle();

    $topNav = [
        ["name" => "Home", "url" => "/en"],
        ["name" => "News", "url" => "/en/news"],
        ["name" => ($categoryNameEn ?: $categoryName), "url" => "/en/news/$catEn"],
        ["name" => $titleEn, "url" => "/en/$nameMenu/$catEn/$slug"],
    ];
} else {
    $topNav = [
        ["name" => "Trang chủ", "url" => "/"],
        ["name" => "Tin tức", "url" => "/tin-tuc"],
        ["name" => $categoryName, "url" => "/tin-tuc/$cat"],
        ["name" => $article->getTitle(), "url" => "/$nameMenu/$cat/$slug"],
    ];
}
if ($topNav) $template->assign('topNav', $topNav);

// viewed
if ($articleInfo[0]) {
    $articles->updateData(array("viewed" => $articleInfo[0]->getViewed() + 1), $articleInfo[0]->getId());
}
$template->assign('articleInfo', $articleInfo[0]);
$template->assign('articleCatInfo', $articleCatInfo);

//List related news
$condition = "a.`status` = 1 AND a.`category_id` = $idCat";
$listRelatedNews = $articles->getObjects(1, $condition, array("a.id"=>"DESC"), 3);
$template->assign('listRelatedNews', $listRelatedNews);
