<?php

define('PATH_ROOT',         __DIR__ . '/../');

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Ho_Chi_Minh');

// Nạp biến từ file .env. Biến đã có trong môi trường (vd. SetEnv của Apache)
// luôn được ưu tiên, nên cấu hình hosting không bị ghi đè.
$dotenvPath = PATH_ROOT . '.env';
if (is_readable($dotenvPath)) {
    foreach (file($dotenvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $dotenvLine) {
        $dotenvLine = trim($dotenvLine);
        if ($dotenvLine === '' || str_starts_with($dotenvLine, '#') || !str_contains($dotenvLine, '=')) {
            continue;
        }

        [$dotenvName, $dotenvValue] = explode('=', $dotenvLine, 2);
        $dotenvName = trim($dotenvName);
        $dotenvValue = trim($dotenvValue);
        if ($dotenvName === '' || getenv($dotenvName) !== false) {
            continue;
        }

        if (strlen($dotenvValue) >= 2) {
            $firstChar = $dotenvValue[0];
            $lastChar = substr($dotenvValue, -1);
            if (($firstChar === '"' && $lastChar === '"') || ($firstChar === "'" && $lastChar === "'")) {
                $dotenvValue = substr($dotenvValue, 1, -1);
            }
        }

        putenv($dotenvName . '=' . $dotenvValue);
        $_ENV[$dotenvName] = $dotenvValue;
    }
    unset($dotenvLine, $dotenvName, $dotenvValue, $dotenvPath);
}

$configuredBaseUrl = getenv('APP_BASE_URL');
if ($configuredBaseUrl === false || $configuredBaseUrl === '') {
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $configuredBaseUrl = ($scriptDirectory === '/' ? '' : rtrim($scriptDirectory, '/')) . '/';
}
define('BASE_URL', rtrim($configuredBaseUrl, '/') . '/');

define('PATH_VIEW',         PATH_ROOT . 'views/');

define('PATH_VIEW_MAIN',    PATH_ROOT . 'views/main.php');

define('BASE_ASSETS_UPLOADS',   BASE_URL . 'assets/uploads/');

define('PATH_ASSETS_UPLOADS',   PATH_ROOT . 'assets/uploads/');

define('PATH_CONTROLLER',       PATH_ROOT . 'controllers/');

define('PATH_MODEL',            PATH_ROOT . 'models/');
define('PATH_SERVICE',          PATH_ROOT . 'services/');
define('PATH_DATA',             PATH_ROOT . 'data/');
define('PATH_ASSETS',            BASE_URL . 'assets/');
define('PATH_CSS',               PATH_ASSETS . 'css/');
define('PATH_JS',                PATH_ASSETS . 'js/');

define('DB_HOST',     getenv('DB_HOST') ?: 'localhost');
define('DB_PORT',     getenv('DB_PORT') ?: '3306');
define('DB_USERNAME', getenv('DB_USERNAME') ?: 'root');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');
define('DB_NAME',     getenv('DB_NAME') ?: '');
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// Chatbot AI: key chỉ nằm ở server, không bao giờ đẩy ra trình duyệt.
define('AI_API_KEY', getenv('AI_API_KEY') ?: '');
define('AI_MODEL', getenv('AI_MODEL') ?: 'gemini-3.5-flash-lite');
$fallbackModels = getenv('AI_MODEL_FALLBACKS');
if ($fallbackModels === false || $fallbackModels === '') {
    $fallbackModels = 'gemini-3.1-flash-lite,gemini-flash-latest';
}
define('AI_MODEL_FALLBACKS', array_values(array_filter(array_map('trim', explode(',', $fallbackModels)))));
unset($fallbackModels);

// Môi trường chạy: đặt APP_ENV=local để hiển thị link đặt lại mật khẩu trên màn hình
// khi chưa cấu hình email. Production luôn gửi link qua email.
define('APP_ENV', strtolower(getenv('APP_ENV') ?: 'production'));
// Debug bật mặc định ở môi trường local (không phải production), có thể ghi đè bằng APP_DEBUG=0/1.
$appDebug = getenv('APP_DEBUG');
if ($appDebug === false || $appDebug === '') {
    $appDebug = APP_ENV !== 'production';
} else {
    $appDebug = !in_array(strtolower((string) $appDebug), ['0', 'off', 'false', 'no', 'disabled'], true);
}
define('APP_DEBUG', (bool) $appDebug);
unset($appDebug);
define('MAIL_FROM', getenv('MAIL_FROM') ?: '');
// Email nhận thông báo khi khách thanh toán thành công. Có thể nhập nhiều địa chỉ
// cách nhau bằng dấu phẩy. Để trống sẽ dùng MAIL_FROM, hoặc chỉ lưu vào Hộp thư demo.
define('SHOP_NOTIFY_EMAIL', getenv('SHOP_NOTIFY_EMAIL') ?: '');

// Thông tin nhận chuyển khoản. Mặc định là tài khoản demo để thử luồng QR;
// cập nhật các biến BANK_TRANSFER_* trong .env khi có tài khoản thật.
define('BANK_TRANSFER_BANK_CODE', getenv('BANK_TRANSFER_BANK_CODE') ?: 'MB');
define('BANK_TRANSFER_BANK_NAME', getenv('BANK_TRANSFER_BANK_NAME') ?: 'MB Bank (demo)');
define('BANK_TRANSFER_ACCOUNT', getenv('BANK_TRANSFER_ACCOUNT') ?: '0000000000');
define('BANK_TRANSFER_ACCOUNT_NAME', getenv('BANK_TRANSFER_ACCOUNT_NAME') ?: 'TRUYENTHUVI DEMO');
// Dán URL/đường dẫn ảnh QR thật vào đây để thay QR tự tạo. Để trống để tự tạo từ thông tin trên.
define('BANK_TRANSFER_QR_IMAGE', getenv('BANK_TRANSFER_QR_IMAGE') ?: '');
// Đặt 0 khi đã dùng thông tin thật để ẩn nhãn "MÃ DEMO".
$bankTransferDemo = getenv('BANK_TRANSFER_DEMO');
define('BANK_TRANSFER_DEMO', strtolower($bankTransferDemo !== false ? $bankTransferDemo : '1'));
unset($bankTransferDemo);

// Thanh toán demo: auto (chỉ bật khi cổng thật chưa cấu hình), 1 (bật), 0 (tắt).
$paymentDemoMode = getenv('PAYMENT_DEMO_MODE');
define('PAYMENT_DEMO_MODE', strtolower($paymentDemoMode !== false ? $paymentDemoMode : 'auto'));
unset($paymentDemoMode);

// Cổng thanh toán SePay (SDK chính thức sepay/sepay-pg).
// Để trống hai biến đầu để giữ phương thức SePay ở chế độ demo local.
define('SEPAY_MERCHANT_ID', getenv('SEPAY_MERCHANT_ID') ?: '');
define('SEPAY_SECRET_KEY', getenv('SEPAY_SECRET_KEY') ?: '');
// sandbox (mặc định) hoặc production.
define('SEPAY_ENVIRONMENT', strtolower(getenv('SEPAY_ENVIRONMENT') ?: 'sandbox') === 'production' ? 'production' : 'sandbox');
// Phương thức SePay hiển thị trên cổng: để trống = tất cả, hoặc CARD / BANK_TRANSFER / NAPAS_BANK_TRANSFER.
define('SEPAY_PAYMENT_METHOD', strtoupper(trim(getenv('SEPAY_PAYMENT_METHOD') ?: '')));
// Khóa xác thực IPN (header X-Secret-Key). Để trống sẽ dùng SEPAY_SECRET_KEY.
define('SEPAY_IPN_SECRET', getenv('SEPAY_IPN_SECRET') ?: (getenv('SEPAY_SECRET_KEY') ?: ''));
