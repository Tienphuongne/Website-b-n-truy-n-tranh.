<?php

class HomeController
{
    public function index()
    {
        $featured = [];
        $latest = [];
        $bestSellers = [];
        $discounted = [];
        $mostLoved = [];
        $categories = [];
        $recentlyViewed = [];
        $databaseError = null;

        try {
            $products = new ProductModel();
            $featured = $products->getFeatured();
            $latest = $products->getLatest();
            $bestSellers = $products->getBestSellers();
            $discounted = $products->getDiscounted();
            $mostLoved = $products->getMostLoved();
            $categories = $products->getCategories();
            $recentIds = array_values(array_filter(
                array_map('intval', $_SESSION['recently_viewed'] ?? []),
                static fn($id) => $id > 0
            ));
            $recentlyViewed = $recentIds ? $products->getByIds(array_slice($recentIds, 0, 8)) : [];
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Cửa hàng đang chuẩn bị dữ liệu. Vui lòng quay lại sau.';
        }

        $title = 'Truyện tranh chính hãng';
        $view = 'home/index';
        require PATH_VIEW . 'main.php';
    }
}