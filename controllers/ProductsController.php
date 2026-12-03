<?php

class ProductsController extends BaseController
{
    public function index()
    {
        $filters = [
            'q' => limit_text(trim(request_string($_GET, 'q')), 100),
            'category' => filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: '',
            'genre' => filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT) ?: '',
            'author' => filter_input(INPUT_GET, 'author', FILTER_VALIDATE_INT) ?: '',
            'min_price' => $this->priceFilter($_GET['min_price'] ?? ''),
            'max_price' => $this->priceFilter($_GET['max_price'] ?? ''),
            'in_stock' => !empty($_GET['in_stock']),
            'sort' => request_string($_GET, 'sort', 'newest'),
        ];
        if (!in_array($filters['sort'], ['newest', 'best_selling', 'price_asc', 'price_desc', 'rating'], true)) {
            $filters['sort'] = 'newest';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = ['items' => [], 'total' => 0, 'page' => $page, 'per_page' => 12];
        $categories = $genres = $authors = [];
        $activeFilters = [];
        $databaseError = null;

        try {
            $model = new ProductModel();
            $result = $model->search($filters, $page);
            $categories = $model->getCategories();
            $genres = $model->getGenresList();
            $authors = $model->getAuthors();
            $activeFilters = $this->activeFilters($filters, $categories, $genres, $authors);
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể tải danh sách truyện. Vui lòng thử lại sau.';
        }

        $hasKeyword = $filters['q'] !== '';
        $heading = $hasKeyword ? 'Kết quả cho “' . $filters['q'] . '”' : 'Tất cả truyện tranh';
        $subheading = $hasKeyword
            ? 'Tìm theo tên truyện, tác giả, nhà xuất bản hoặc nội dung.'
            : 'Tìm câu chuyện phù hợp với bạn.';
        $title = $hasKeyword ? 'Tìm kiếm: ' . $filters['q'] : 'Tất cả truyện tranh';
        $view = 'products/index';
        require PATH_VIEW . 'main.php';
    }

    public function suggest()
    {
        $q = limit_text(trim(request_string($_GET, 'q')), 100);
        $items = [];

        if ($q !== '') {
            try {
                $items = (new ProductModel())->suggest($q, 8);
            } catch (PDOException | RuntimeException $exception) {
                error_log($exception->getMessage());
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'items' => array_map(static function ($item) {
                return [
                    'id' => (int) $item['id'],
                    'name' => (string) $item['name'],
                    'author' => (string) ($item['author_name'] ?? ''),
                    'price' => (float) $item['sale_price'],
                    'original_price' => $item['original_price'] !== null ? (float) $item['original_price'] : null,
                    'cover' => !empty($item['cover_image']) ? product_image_url($item['cover_image']) : null,
                    'url' => product_url($item),
                ];
            }, $items),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function detail()
    {
        // Router gán id/slug vào $_GET, filter_input() không đọc được giá trị này.
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $slug = trim(request_string($_GET, 'slug'));
        $product = null;
        $genres = [];
        $images = [];
        $reviews = [];
        $userReview = null;
        $related = [];
        $recentlyViewed = [];
        $databaseError = null;

        try {
            $model = new ProductModel();
            if ($id) {
                $product = $model->find($id);
            } elseif ($slug !== '') {
                $product = $model->findBySlugOrId($slug);
                $id = $product ? (int) $product['id'] : 0;
            }
            if ($product) {
                $genres = $model->getGenres($id);
                $images = $model->getImages($id);
                $related = $model->getRelated($id, $product['category_id'], $product['author_id']);
                $reviewModel = new ReviewModel();
                $reviews = $reviewModel->getApprovedForProduct($id);
                if (!empty($_SESSION['user']['id'])) {
                    $userReview = $reviewModel->getForUserProduct((int) $_SESSION['user']['id'], $id);
                }
                $this->recordRecentlyViewed((int) $product['id']);
                $recentIds = array_values(array_filter(
                    $_SESSION['recently_viewed'] ?? [],
                    static fn($recentId) => (int) $recentId !== (int) $product['id']
                ));
                $recentlyViewed = $recentIds ? $model->getByIds(array_slice($recentIds, 0, 8)) : [];
            }
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể tải thông tin sản phẩm. Vui lòng thử lại sau.';
        }

        if (!$product && !$databaseError) {
            http_response_code(404);
        }

        $title = $product ? $product['name'] : 'Không tìm thấy truyện';
        $view = 'products/detail';
        require PATH_VIEW . 'main.php';
    }

    public function clearRecentlyViewed()
    {
        $_SESSION['recently_viewed'] = [];
        flash('success', 'Đã xóa lịch sử đã xem.');
        redirect('');
    }

    private function recordRecentlyViewed($productId)
    {
        $productId = (int) $productId;
        if ($productId <= 0) {
            return;
        }

        $items = array_values(array_filter(
            array_map('intval', $_SESSION['recently_viewed'] ?? []),
            static fn($id) => $id > 0 && $id !== $productId
        ));
        array_unshift($items, $productId);
        $_SESSION['recently_viewed'] = array_slice($items, 0, 12);
    }

    private function activeFilters(array $filters, array $categories, array $genres, array $authors)
    {
        $categoryNames = $this->nameMap($categories);
        $genreNames = $this->nameMap($genres);
        $authorNames = $this->nameMap($authors);
        $chips = [];

        if ($filters['q'] !== '') {
            $chips[] = $this->filterChip('Từ khóa: “' . $filters['q'] . '”', $this->filterUrl($filters, 'q'));
        }
        if (!empty($filters['category']) && isset($categoryNames[(int) $filters['category']])) {
            $chips[] = $this->filterChip(
                'Danh mục: ' . $categoryNames[(int) $filters['category']],
                $this->filterUrl($filters, 'category')
            );
        }
        if (!empty($filters['genre']) && isset($genreNames[(int) $filters['genre']])) {
            $chips[] = $this->filterChip(
                'Thể loại: ' . $genreNames[(int) $filters['genre']],
                $this->filterUrl($filters, 'genre')
            );
        }
        if (!empty($filters['author']) && isset($authorNames[(int) $filters['author']])) {
            $chips[] = $this->filterChip(
                'Tác giả: ' . $authorNames[(int) $filters['author']],
                $this->filterUrl($filters, 'author')
            );
        }
        if ($filters['min_price'] !== '') {
            $chips[] = $this->filterChip(
                'Giá từ ' . number_format((float) $filters['min_price'], 0, ',', '.') . '₫',
                $this->filterUrl($filters, 'min_price')
            );
        }
        if ($filters['max_price'] !== '') {
            $chips[] = $this->filterChip(
                'Giá đến ' . number_format((float) $filters['max_price'], 0, ',', '.') . '₫',
                $this->filterUrl($filters, 'max_price')
            );
        }
        if ($filters['in_stock']) {
            $chips[] = $this->filterChip('Chỉ còn hàng', $this->filterUrl($filters, 'in_stock'));
        }
        $sortLabels = [
            'best_selling' => 'Bán chạy',
            'rating' => 'Đánh giá cao',
            'price_asc' => 'Giá tăng dần',
            'price_desc' => 'Giá giảm dần',
        ];
        if (isset($sortLabels[$filters['sort']])) {
            $chips[] = $this->filterChip('Sắp xếp: ' . $sortLabels[$filters['sort']], $this->filterUrl($filters, 'sort'));
        }

        return $chips;
    }

    private function filterChip($label, $removeUrl)
    {
        return ['label' => $label, 'url' => $removeUrl];
    }

    private function nameMap(array $rows)
    {
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id']] = $row['name'];
        }

        return $map;
    }

    private function filterUrl(array $filters, $unsetKey)
    {
        $query = [];
        foreach ($filters as $key => $value) {
            if ($key === $unsetKey || $value === '' || $value === false) {
                continue;
            }
            if ($key === 'sort' && $value === 'newest') {
                continue;
            }
            $query[$key] = $value;
        }

        return 'products' . ($query ? '?' . http_build_query($query) : '');
    }

    private function priceFilter($value)
    {
        if ($value === '' || !is_numeric($value)) {
            return '';
        }

        return max(0, (float) $value);
    }
}
