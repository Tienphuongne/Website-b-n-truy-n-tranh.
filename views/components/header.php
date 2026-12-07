<?php
$cartCount = cart_total_quantity();
$headerNotifications = [];
$unreadUserNotifications = 0;
if (!empty($_SESSION['user'])) {
    try {
        $headerNotifications = (new NotificationModel())->listActive();
    } catch (PDOException | RuntimeException $exception) {
        error_log($exception->getMessage());
    }
    try {
        $unreadUserNotifications = (new UserNotificationModel())->unreadCount((int) $_SESSION['user']['id']);
    } catch (PDOException | RuntimeException $exception) {
        error_log($exception->getMessage());
    }
}
$notificationBadge = $unreadUserNotifications > 0 ? $unreadUserNotifications : count($headerNotifications);
?>
<header class="site-header">
    <div class="container header-main">
        <a class="brand" href="<?= e(url('')) ?>" aria-label="TruyenThuVi - trang chủ">
            <img class="brand-mark" src="<?= e(PATH_ASSETS . 'images/logo-mark.svg') ?>" alt="" width="38" height="38"><span>Truyen<span class="brand-accent">ThuVi</span></span>
        </a>
        <form class="header-search" action="<?= e(url('products')) ?>" method="get" role="search" data-search-form data-suggest-url="<?= e(url('products/suggest')) ?>">
            <label class="visually-hidden" for="site-search">Tìm truyện tranh</label>
            <input id="site-search" type="search" name="q" placeholder="Tìm tên truyện, tác giả..." value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" data-search-input>
            <button type="submit" aria-label="Tìm kiếm">⌕</button>
            <div class="search-suggest" data-search-suggest hidden></div>
        </form>
        <div class="header-actions">
            <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                <a class="account-link" href="<?= e(url('admin')) ?>"><span>Quản trị</span></a>
            <?php endif; ?>
            <?php if (!empty($_SESSION['user'])): ?>
                <a class="account-link notification-link" href="<?= e(url('account?tab=notifications')) ?>" title="Thông báo đơn hàng" aria-label="Thông báo đơn hàng">
                    <span class="header-icon">🔔</span>
                    <?php if ($notificationBadge > 0): ?><b class="notification-count"><?= (int) $notificationBadge ?></b><?php endif; ?>
                </a>
                <a class="account-link wishlist-link" href="<?= e(url('account?tab=wishlist')) ?>" title="Truyện yêu thích"><span class="header-icon">♥</span><b class="wishlist-count"><?= count(wishlist_ids()) ?></b></a>
                <a class="account-link" href="<?= e(url('account')) ?>"><span class="header-icon">♙</span><span><?= e($_SESSION['user']['name']) ?></span></a>
            <?php else: ?>
                <a class="account-link" href="<?= e(url('login')) ?>"><span class="header-icon">♙</span><span>Tài khoản</span></a>
            <?php endif; ?>
            <a class="cart-link" href="<?= e(url('cart')) ?>"><span class="header-icon">▱</span><span>Giỏ hàng</span><b class="cart-count"><?= (int) $cartCount ?></b></a>
        </div>
    </div>
    <nav class="navbar navbar-expand-lg site-nav">
        <div class="container">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavigation">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('')) ?>">Trang chủ</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('products')) ?>">Truyện tranh</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('order-lookup')) ?>">Tra cứu đơn</a></li>
                    <?php if (!empty($_SESSION['user'])): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('my-orders')) ?>">Đơn của tôi</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('about')) ?>">Giới thiệu</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('contact')) ?>">Liên hệ</a></li>
                </ul>
                <span class="nav-note">Đọc thế giới qua từng trang truyện</span>
            </div>
        </div>
    </nav>
</header>
