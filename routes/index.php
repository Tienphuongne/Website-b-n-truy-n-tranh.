<?php

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '/';
$basePath = rtrim($basePath, '/');
if ($basePath !== '' && strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}
$path = '/' . trim($path, '/');
$requestedAction = $_GET['action'] ?? ($path === '/' ? 'home' : trim($path, '/'));
$action = is_string($requestedAction) ? $requestedAction : '';

$routes = [
    'home' => [HomeController::class, 'index'],
    '/' => [HomeController::class, 'index'],
    'products' => [ProductsController::class, 'index'],
    'products/suggest' => [ProductsController::class, 'suggest'],
    'product' => [ProductsController::class, 'detail'],
    'product/review' => [ReviewController::class, 'create'],
    'product/question' => [ProductQuestionController::class, 'store'],
    'stock/notify' => [StockNotificationController::class, 'subscribe'],
    'wishlist/toggle' => [WishlistController::class, 'toggle'],
    'wishlist/remove' => [WishlistController::class, 'remove'],
    'recently-viewed/clear' => [ProductsController::class, 'clearRecentlyViewed'],
    'cart' => [CartController::class, 'index'],
    'cart/add' => [CartController::class, 'add'],
    'cart/update' => [CartController::class, 'update'],
    'cart/remove' => [CartController::class, 'remove'],
    'checkout' => [CheckoutController::class, 'index'],
    'payment/start' => [PaymentController::class, 'start'],
    'payment/gateway' => [PaymentController::class, 'gateway'],
    'payment/demo' => [PaymentController::class, 'completeDemo'],
    'payment/sepay' => [PaymentController::class, 'sepayCheckout'],
    'payment/sepay-return' => [PaymentController::class, 'sepayReturn'],
    'payment/sepay-ipn' => [PaymentController::class, 'sepayIpn'],
    'sitemap.xml' => [SitemapController::class, 'sitemap'],
    'robots.txt' => [SitemapController::class, 'robots'],
    'login' => [AuthController::class, 'login'],
    'forgot-password' => [AuthController::class, 'forgot'],
    'reset-password' => [AuthController::class, 'reset'],
    'register' => [AuthController::class, 'register'],
    'logout' => [AuthController::class, 'logout'],
    'account' => [AccountController::class, 'index'],
    'my-orders' => [OrderHistoryController::class, 'index'],
    'account/address/save' => [AccountController::class, 'saveAddress'],
    'account/address/delete' => [AccountController::class, 'deleteAddress'],
    'account/invoice' => [AccountController::class, 'invoice'],
    'account/order/confirm-received' => [AccountController::class, 'confirmReceived'],
    'about' => [PageController::class, 'about'],
    'contact' => [PageController::class, 'contact'],
    'order-lookup' => [OrderLookupController::class, 'index'],
    'order-lookup/invoice' => [OrderLookupController::class, 'invoice'],
    'chatbot/message' => [ChatbotController::class, 'message'],
    'chatbot/escalate' => [ChatbotController::class, 'escalate'],
    'admin/orders/confirm-payment' => [AdminController::class, 'confirmPayment'],
    'admin/reviews' => [AdminController::class, 'reviews'],
    'admin/reviews/moderate' => [AdminController::class, 'moderateReview'],
    'admin/returns/review' => [AdminController::class, 'reviewReturnRequest'],
    'admin/cancellations/review' => [AdminController::class, 'reviewCancellationRequest'],
    'admin/mail-log' => [AdminController::class, 'mailLog'],
    'admin/questions' => [ProductQuestionController::class, 'adminIndex'],
    'admin/questions/answer' => [ProductQuestionController::class, 'adminAnswer'],
    'admin' => [AdminController::class, 'dashboard'],
];

if (preg_match('#^product/detail/(\d+)$#', $action, $matches)) {
    $_GET['id'] = $matches[1];
    $handler = [ProductsController::class, 'detail'];
} elseif (preg_match('#^truyen/([a-z0-9-]+)$#i', $action, $matches)) {
    $_GET['slug'] = $matches[1];
    $handler = [ProductsController::class, 'detail'];
} elseif (!isset($routes[$action]) && preg_match('#^admin/([a-z-]+)(?:/(create|edit|delete|detail))?$#', $action, $matches)) {
    $_GET['resource'] = $matches[1];
    $_GET['task'] = $matches[2] ?? '';
    $handler = [AdminController::class, 'resource'];
} else {
    $handler = $routes[$action] ?? null;
}

if ($handler === null) {
    http_response_code(404);
    $title = 'Không tìm thấy trang';
    $message = 'Trang bạn đang tìm không tồn tại hoặc đã được di chuyển.';
    $view = 'errors/404';
    require PATH_VIEW . 'main.php';
    return;
}

[$controllerClass, $method] = $handler;
(new $controllerClass())->$method();