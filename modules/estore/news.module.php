<?php
$templateFile = 'news.tpl.html';

include_once(ROOT_PATH . 'classes/dao/articles.class.php');
include_once(ROOT_PATH . 'classes/dao/articlecategories.class.php');

$articles = new Articles(1);
$articleCategories = new ArticleCategories(1);

$slug = $request->element("slug");

// --- Slug các danh mục ---
// $slugPressRelease = $articleCategories->getSlugFromId(27); // thong-cao-bao-chi
// $slugFarmingNews = $articleCategories->getSlugFromId(28); // tin-tuc-nong-nghiep
// $slugAgentActivity = $articleCategories->getSlugFromId(29); // hoat-dong-dai-ly

// --- Slug các danh mục ---
$slugPressReleaseVn = $articleCategories->getSlugFromId(27); // vi: thong-cao-bao-chi
$slugFarmingNewsVn  = $articleCategories->getSlugFromId(28); // vi: tin-tuc-nong-nghiep
$slugAgentActivityVn= $articleCategories->getSlugFromId(29); // vi: hoat-dong-dai-ly

// Lấy object để đọc custom_en_url
$cat27 = $articleCategories->getObject(27, 'id');
$cat28 = $articleCategories->getObject(28, 'id');
$cat29 = $articleCategories->getObject(29, 'id');

$slugPressReleaseEn = $cat27 ? $cat27->getProperty('custom_en_url') : '';
$slugFarmingNewsEn  = $cat28 ? $cat28->getProperty('custom_en_url') : '';
$slugAgentActivityEn= $cat29 ? $cat29->getProperty('custom_en_url') : '';

// Slug dùng cho URL theo ngôn ngữ hiện tại
$slugPressRelease = ($lang=='en' && $slugPressReleaseEn) ? $slugPressReleaseEn : $slugPressReleaseVn;
$slugFarmingNews  = ($lang=='en' && $slugFarmingNewsEn)  ? $slugFarmingNewsEn  : $slugFarmingNewsVn;
$slugAgentActivity= ($lang=='en' && $slugAgentActivityEn)? $slugAgentActivityEn: $slugAgentActivityVn;

// --- Hàm lấy danh sách + pagination ---
function getNewsList($articles, $categoryId, $pageVar = 'page', $perPage = 4) {
    $page = 1;
    if (isset($_GET[$pageVar])) {
        $page = max(1,intval($_GET[$pageVar]));
    } elseif (isset($_GET['page'])) {
        $page = max(1,intval($_GET['page']));
    }
    $condition = "a.`status` = 1 AND a.`category_id` = $categoryId";
    $totalData = $articles->getNumItems('id', $condition, $perPage);
    $list = $articles->getObjects($page, $condition, array("a.id"=>"DESC"), $perPage);
    return [$list, $page, $totalData['pages']];
}

// --- Xác định slug ---
switch ($slug) {
    case $slugPressRelease:
        $templateFile = 'news_press_release.tpl.html';
        if ($lang == 'en') {
            $topNav = [
                ["name" => "Home", "url" => "/en"],
                ["name" => "News", "url" => "/en/news"],
                ["name" => "Press Releases", "url" => "/en/news/{$slugPressRelease}"],
            ];
        } else {
            $topNav = [
                ["name" => "Trang chủ", "url" => "/"],
                ["name" => "Tin tức", "url" => "/tin-tuc"],
                ["name" => "Thông cáo báo chí", "url" => "/tin-tuc/thong-cao-bao-chi"],
            ];
        }
        if ($topNav) $template->assign('topNav', $topNav);

        $listPressReleaseArticles = $articles->getObjects(1, "a.`status`=1 AND a.`category_id` = 27", array("a.id" => "DESC"), 99);
        $template->assign('listPressReleaseArticles', $listPressReleaseArticles);
        $template->assign('slugPressRelease', $slugPressRelease);
        break;
    case $slugFarmingNews:
        if ($lang == 'en') {
            $topNav = [
                ["name" => "Home", "url" => "/en"],
                ["name" => "News", "url" => "/en/news"],
                ["name" => "Agricultural News", "url" => "/en/news/{$slugFarmingNews}"],
            ];
        } else {
            $topNav = [
                ["name" => "Trang chủ", "url" => "/"],
                ["name" => "Tin tức", "url" => "/tin-tuc"],
                ["name" => "Tin tức nông nghiệp", "url" => "/tin-tuc/tin-tuc-nong-nghiep"],
            ];
        }
        if ($topNav) $template->assign('topNav', $topNav);

        // Chỉ hiển thị tin tức nông nghiệp
        list($farmingNewsList, $pageFarming, $totalPagesFarming) = getNewsList($articles, 28, 'tin-tuc-nong-nghiep-page', 4);
        $templateFile = 'news_farming.tpl.html';
        $template->assign([
            'slugFarmingNews' => $slugFarmingNews,
            'farmingNewsList' => $farmingNewsList,
            'pageFarming' => $pageFarming,
            'totalPagesFarming' => $totalPagesFarming
        ]);
        break;

    case $slugAgentActivity:
        if ($lang == 'en') {
            $topNav = [
                ["name" => "Home", "url" => "/en"],
                ["name" => "News", "url" => "/en/news"],
                ["name" => "Agency Activities", "url" => "/en/news/{$slugAgentActivity}"],
            ];
        } else {
            $topNav = [
                ["name" => "Trang chủ", "url" => "/"],
                ["name" => "Tin tức", "url" => "/tin-tuc"],
                ["name" => "Hoạt động đại lý", "url" => "/tin-tuc/hoat-dong-dai-ly"],
            ];
        }
        if ($topNav) $template->assign('topNav', $topNav);
        // Chỉ hiển thị hoạt động đại lý
        list($agentActivityNewsList, $pageAgent, $totalPagesAgent) = getNewsList($articles, 29, 'hoat-dong-dai-ly-page', 1);
        $templateFile = 'news_agent.tpl.html';
        $template->assign([
            'slugAgentActivity' => $slugAgentActivity,
            'agentActivityNewsList' => $agentActivityNewsList,
            'pageAgent' => $pageAgent,
            'totalPagesAgent' => $totalPagesAgent
        ]);
        break;

    default:
        if ($lang == 'en') {
            $topNav = [
                ["name" => "Home", "url" => "/en"],
                ["name" => "News", "url" => "/en/news"],
            ];
        } else {
            $topNav = [
                ["name" => "Trang chủ", "url" => "/"],
                ["name" => "Tin tức", "url" => "/tin-tuc"],
            ];
        }
        if ($topNav) $template->assign('topNav', $topNav);

        // --- Danh sách thông cáo báo chí ---
        $listPressReleaseArticles = $articles->getObjects(1, "a.`status`=1 AND a.`category_id` = 27", array("a.id" => "DESC"), 99);

        // Trang tổng hợp cả 2 danh sách
        list($farmingNewsList, $pageFarming, $totalPagesFarming) = getNewsList($articles, 28, 'tin-tuc-nong-nghiep-page', 4);
        list($agentActivityNewsList, $pageAgent, $totalPagesAgent) = getNewsList($articles, 29, 'hoat-dong-dai-ly-page', 1);

        $template->assign([
            'slugPressRelease' => $slugPressRelease,
            'listPressReleaseArticles' => $listPressReleaseArticles,

            'slugFarmingNews' => $slugFarmingNews,
            'farmingNewsList' => $farmingNewsList,
            'pageFarming' => $pageFarming,
            'totalPagesFarming' => $totalPagesFarming,

            'slugAgentActivity' => $slugAgentActivity,
            'agentActivityNewsList' => $agentActivityNewsList,
            'pageAgent' => $pageAgent,
            'totalPagesAgent' => $totalPagesAgent
        ]);
        break;
}

$news = $messages['news'];

$template->assign('pageKeywords', $news);
$template->assign('pageDescription', $news);
$template->assign('pageTitle', $news);
$template->assign('titlepage', $news);
