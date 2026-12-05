<?php
$pageTitle = ($title ?? 'TruyenThuVi') . ' | TruyenThuVi';
$ogImage = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . PATH_ASSETS . 'images/og-image.png';
$ogDescription = 'TruyenThuVi - truyện hay mỗi ngày. Khám phá truyện tranh tuyển chọn, giao hàng toàn quốc.';
$canonical = absolute_url('');

// Trang chi tiết sản phẩm có canonical/OG/JSON-LD riêng để chia sẻ và SEO tốt hơn.
$seoProduct = isset($product) && is_array($product) && !empty($product['id']) ? $product : null;
if ($seoProduct) {
    $canonical = product_url($seoProduct);
    $pageTitle = $seoProduct['name'] . ' | TruyenThuVi';
    $ogDescription = limit_text(trim((string) ($seoProduct['short_description'] ?? '')), 180)
        ?: ('Mua ' . $seoProduct['name'] . ' chính hãng tại TruyenThuVi.');
    if (!empty($seoProduct['cover_image'])) {
        $ogImage = product_image_url($seoProduct['cover_image']);
    }
} else {
    $canonical = absolute_url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
}

$structuredData = null;
if ($seoProduct) {
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $seoProduct['name'],
        'image' => [$ogImage],
        'description' => $ogDescription,
        'sku' => (string) $seoProduct['id'],
        'brand' => ['@type' => 'Brand', 'name' => $seoProduct['publisher_name'] ?? 'TruyenThuVi'],
        'offers' => [
            '@type' => 'Offer',
            'url' => $canonical,
            'priceCurrency' => 'VND',
            'price' => (float) $seoProduct['sale_price'],
            'availability' => (int) ($seoProduct['stock_quantity'] ?? 0) > 0
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ((int) ($seoProduct['review_count'] ?? 0) > 0) {
        $structuredData['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) $seoProduct['avg_rating'], 1),
            'reviewCount' => (int) $seoProduct['review_count'],
        ];
    }
}

$cssVersion = is_file(PATH_ROOT . 'assets/css/app.css') ? (string) filemtime(PATH_ROOT . 'assets/css/app.css') : '1';
$uiCssVersion = is_file(PATH_ROOT . 'assets/css/ui-polish.css') ? (string) filemtime(PATH_ROOT . 'assets/css/ui-polish.css') : '1';
$chatbotCssVersion = is_file(PATH_ROOT . 'assets/css/chatbot.css') ? (string) filemtime(PATH_ROOT . 'assets/css/chatbot.css') : '1';
$jsVersion = is_file(PATH_ROOT . 'assets/js/app.js') ? (string) filemtime(PATH_ROOT . 'assets/js/app.js') : '1';
$chatbotJsVersion = is_file(PATH_ROOT . 'assets/js/chatbot.js') ? (string) filemtime(PATH_ROOT . 'assets/js/chatbot.js') : '1';
$heroJsVersion = is_file(PATH_ROOT . 'assets/js/hero-carousel.js') ? (string) filemtime(PATH_ROOT . 'assets/js/hero-carousel.js') : '1';
$addressJsVersion = is_file(PATH_ROOT . 'assets/js/vietnam-addresses.js') ? (string) filemtime(PATH_ROOT . 'assets/js/vietnam-addresses.js') : '1';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <meta name="theme-color" content="#f05a35">
    <title><?= e($pageTitle) ?></title>
    <script>
        function showCoverFallback(img) {
            if (!img || img.dataset.fallbackApplied) {
                return;
            }
            img.dataset.fallbackApplied = '1';
            var placeholder = document.createElement('span');
            var inDetail = img.closest('.detail-cover');
            var inCart = img.closest('.cart-thumb');
            placeholder.className = 'cover-placeholder' + (inDetail ? ' detail-placeholder' : '');
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.innerHTML = inCart ? '<span>✦</span>' : '<span>✦</span><small>TRUYENTHUVI</small>';
            img.replaceWith(placeholder);
        }

        document.addEventListener('click', async function (event) {
            var btn = event.target.closest('[data-copy-text]');
            if (!btn) return;
            var text = btn.getAttribute('data-copy-text') || '';
            var feedback = btn.closest('.bank-transfer-card') ? btn.closest('.bank-transfer-card').querySelector('[data-copy-feedback]') : null;
            try {
                await navigator.clipboard.writeText(text);
                if (feedback) feedback.textContent = 'Đã sao chép: ' + text;
            } catch (e) {
                var ta = document.createElement('textarea');
                ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select();
                try { document.execCommand('copy'); if (feedback) feedback.textContent = 'Đã sao chép: ' + text; }
                catch (err) { if (feedback) feedback.textContent = 'Không thể sao chép, vui lòng copy thủ công.'; }
                document.body.removeChild(ta);
            }
            if (feedback) setTimeout(function(){ feedback.textContent = ''; }, 2500);
        });

        document.addEventListener('error', function (event) {
            var img = event.target;
            if (!img || img.tagName !== 'IMG' || img.dataset.fallbackApplied) {
                return;
            }
            if (img.closest('.product-cover, .detail-cover, .cart-thumb, .promo-cover, .loved-cover, .story-art')) {
                showCoverFallback(img);
                return;
            }
            img.dataset.fallbackApplied = '1';
            img.classList.add('img-load-failed');
            img.style.display = 'none';
            img.alt = '';
        }, true);
    </script>
    <meta name="description" content="<?= e($ogDescription) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="<?= $seoProduct ? 'product' : 'website' ?>">
    <meta property="og:site_name" content="TruyenThuVi">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($ogDescription) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($ogDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(PATH_ASSETS . 'images/favicon.svg') ?>">
    <link rel="apple-touch-icon" href="<?= e(PATH_ASSETS . 'images/logo-512.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(PATH_CSS) ?>app.css?v=<?= e($cssVersion) ?>" rel="stylesheet">
    <link href="<?= e(PATH_CSS) ?>ui-polish.css?v=<?= e($uiCssVersion) ?>" rel="stylesheet">
    <link href="<?= e(PATH_CSS) ?>chatbot.css?v=<?= e($chatbotCssVersion) ?>" rel="stylesheet">
    <?php if ($structuredData): ?>
        <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>
</head>
<body>
    <?php require PATH_VIEW . 'components/header.php'; ?>
    <main>
        <div class="container">
        </div>
        <?php require PATH_VIEW . $view . '.php'; ?>
    </main>
    <?php require PATH_VIEW . 'components/footer.php'; ?>
    <?php require PATH_VIEW . 'components/chatbot.php'; ?>
    <?php
    $flashToasts = take_flash_messages();
    if (!empty($databaseError)) {
        $flashToasts[] = ['type' => 'warning', 'message' => $databaseError];
    }
    ?>
    <script>
        window.__siteToasts = <?= json_encode(array_values($flashToasts), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(PATH_JS) ?>app.js?v=<?= e($jsVersion) ?>"></script>
    <script src="<?= e(PATH_JS) ?>chatbot.js?v=<?= e($chatbotJsVersion) ?>"></script>
    <script src="<?= e(PATH_JS) ?>hero-carousel.js?v=<?= e($heroJsVersion) ?>"></script>
</body>
</html>
