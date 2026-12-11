<?php

if (session_status() === PHP_SESSION_NONE) {
    $sessionSecure = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

$root = __DIR__ . DIRECTORY_SEPARATOR;
require_once $root . 'configs/env.php';
require_once $root . 'configs/helper.php';

// Thư viện Composer (SePay SDK, Guzzle...). Chạy `composer install` trước khi dùng SePay.
$vendorAutoload = $root . 'vendor/autoload.php';
if (is_readable($vendorAutoload)) {
    require_once $vendorAutoload;
}

spl_autoload_register(function ($class) {
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $class)) {
        return;
    }

    $fileName = "$class.php";

    $fileModel              = PATH_MODEL . $fileName;
    $fileController         = PATH_CONTROLLER . $fileName;
    $fileService            = PATH_SERVICE . $fileName;

    if (is_readable($fileModel)) {
        require_once $fileModel;
    } elseif (is_readable($fileService)) {
        require_once $fileService;
    } elseif (is_readable($fileController)) {
        require_once $fileController;
    }
});

if (
    empty($_SESSION['user'])
    && isset($_COOKIE['manga_house_remember'])
    && is_string($_COOKIE['manga_house_remember'])
    && preg_match('/^[a-f0-9]{64}$/', $_COOKIE['manga_house_remember'])
) {
    try {
        $users = new UserModel();
        $rememberedUser = $users->findByRememberToken(hash('sha256', $_COOKIE['manga_house_remember']));
        if ($rememberedUser) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $rememberedUser['id'],
                'name' => $rememberedUser['full_name'],
                'email' => $rememberedUser['email'],
                'phone' => $rememberedUser['phone'],
                'role' => $rememberedUser['role'],
            ];
            cart_merge_guest_to_user();
            $token = bin2hex(random_bytes(32));
            $expiresAt = time() + 30 * 24 * 60 * 60;
            $users->saveRememberToken(
                (int) $rememberedUser['id'],
                hash('sha256', $token),
                date('Y-m-d H:i:s', $expiresAt)
            );
            set_remember_cookie($token, $expiresAt);
        } else {
            clear_remember_cookie();
        }
    } catch (PDOException | RuntimeException $exception) {
        error_log($exception->getMessage());
        clear_remember_cookie();
    }
}

require_once PATH_ROOT . 'routes/index.php';
