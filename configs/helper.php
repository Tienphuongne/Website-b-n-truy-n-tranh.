<?php

if (!function_exists('debug')) {
    function debug($data)
    {
        echo '<pre>';
        print_r($data);
        die;
    }
}

if (!function_exists('upload_file')) {
    function upload_file($folder, $file)
    {
        $targetFile = $folder . '/' . time() . '-' . $file["name"];

        if (move_uploaded_file($file["tmp_name"], PATH_ASSETS_UPLOADS . $targetFile)) {
            return $targetFile;
        }

        throw new Exception('Upload file không thành công!');
    }
}

if (!function_exists('save_uploaded_image')) {
    /**
     * Lưu một ảnh tải lên vào assets/uploads/{folder} và trả về đường dẫn tương đối.
     * Chỉ chấp nhận các định dạng ảnh phổ biến, tối đa 5MB.
     */
    function save_uploaded_image(array $file, $folder = 'products')
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new DomainException('Tải ảnh lên không thành công. Vui lòng thử lại.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new DomainException('Tệp ảnh tải lên không hợp lệ.');
        }
        if ($size < 1024 || $size > 5 * 1024 * 1024) {
            throw new DomainException('Ảnh phải có dung lượng từ 1KB đến 5MB.');
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $mime = null;
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpName) ?: null;
        }
        if ($mime === null) {
            $info = @getimagesize($tmpName);
            $mime = $info['mime'] ?? null;
        }
        if (!is_string($mime) || !isset($extensions[$mime])) {
            throw new DomainException('Chỉ hỗ trợ ảnh JPG, PNG, WEBP hoặc GIF.');
        }

        $folder = trim(str_replace('\\', '/', (string) $folder), '/');
        if ($folder === '' || strpos($folder, '..') !== false) {
            throw new DomainException('Thư mục lưu ảnh không hợp lệ.');
        }

        $directory = PATH_ASSETS_UPLOADS . $folder . '/';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new DomainException('Không thể tạo thư mục lưu ảnh. Vui lòng kiểm tra quyền ghi.');
        }

        $fileName = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($tmpName, $directory . $fileName)) {
            throw new DomainException('Không thể lưu ảnh tải lên. Vui lòng thử lại.');
        }

        return $folder . '/' . $fileName;
    }
}

if (!function_exists('delete_upload_file')) {
    function delete_upload_file($relativePath)
    {
        $relativePath = ltrim(str_replace(['\\', '..'], ['/', ''], (string) $relativePath), '/');
        if ($relativePath === '') {
            return;
        }

        $base = realpath(PATH_ASSETS_UPLOADS);
        $path = realpath(PATH_ASSETS_UPLOADS . $relativePath);
        if ($base && $path && strpos($path, $base . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
            @unlink($path);
        }
    }
}

if (!function_exists('e')) {
    function e($value)
    {
        if (!is_scalar($value) && $value !== null) {
            $value = '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('request_string')) {
    function request_string(array $source, $key, $default = '')
    {
        $value = $source[$key] ?? $default;

        return is_scalar($value) ? (string) $value : (string) $default;
    }
}

if (!function_exists('limit_text')) {
    /**
     * Cắt chuỗi theo số ký tự (không cắt giữa một ký tự UTF-8).
     */
    function limit_text($value, $maxLength)
    {
        $value = (string) $value;
        $maxLength = max(0, (int) $maxLength);

        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $maxLength, 'UTF-8');
        }

        return substr($value, 0, $maxLength);
    }
}

if (!function_exists('url')) {
    function url($path = '')
    {
        return BASE_URL . ltrim($path, '/');
    }
}

if (!function_exists('current_path')) {
    /**
     * Đường dẫn hiện tại (không có BASE_URL), dùng làm đích quay lại sau khi gửi form.
     */
    function current_path()
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '/';
        $basePath = rtrim($basePath, '/');
        if ($basePath !== '' && strpos($path, $basePath) === 0) {
            $path = substr($path, strlen($basePath));
        }
        $path = '/' . trim($path, '/');
        $query = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?? '');

        return ltrim($path, '/') . ($query !== '' ? '?' . $query : '');
    }
}

if (!function_exists('wishlist_ids')) {
    /**
     * Cache danh sách sản phẩm yêu thích của người dùng trong session.
     */
    function wishlist_ids()
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId < 1) {
            return [];
        }
        if (!array_key_exists('_wishlist_ids', $_SESSION)) {
            try {
                $_SESSION['_wishlist_ids'] = (new WishlistModel())->idsForUser($userId);
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
                $_SESSION['_wishlist_ids'] = [];
            }
        }

        return $_SESSION['_wishlist_ids'];
    }
}

if (!function_exists('refresh_wishlist_ids')) {
    function refresh_wishlist_ids()
    {
        unset($_SESSION['_wishlist_ids']);
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, $status = 200)
    {
        http_response_code((int) $status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

if (!function_exists('json_request_body')) {
    function json_request_body()
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);

        return is_array($data) ? $data : $_POST;
    }
}

if (!function_exists('product_image_url')) {
    function product_image_url($coverImage)
    {
        if (empty($coverImage)) {
            return '';
        }
        $coverImage = trim((string) $coverImage);
        if ($coverImage === '') {
            return '';
        }
        if (str_starts_with($coverImage, 'http://') || str_starts_with($coverImage, 'https://')) {
            return $coverImage;
        }

        $appendVersion = static function ($url, $filePath = null) {
            $version = ($filePath && is_file($filePath)) ? (string) filemtime($filePath) : '2';
            return str_contains($url, '?') ? $url . '&v=' . $version : $url . '?v=' . $version;
        };
        $encodePath = static function ($path) {
            $path = str_replace('\\', '/', $path);
            $segments = array_map('rawurlencode', array_filter(explode('/', $path), 'strlen'));
            return implode('/', $segments);
        };

        $normalized = ltrim(str_replace('\\', '/', $coverImage), '/');
        if (str_starts_with($normalized, 'assets/')) {
            $localPath = PATH_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            if (is_file($localPath)) {
                return $appendVersion(BASE_URL . $encodePath($normalized), $localPath);
            }
            return '';
        }

        $relative = ltrim($normalized, '/');
        $localPath = PATH_ASSETS_UPLOADS . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($localPath)) {
            return $appendVersion(BASE_ASSETS_UPLOADS . $encodePath($relative), $localPath);
        }

        return '';
    }
}

if (!function_exists('normalize_search')) {
    /**
     * Chuẩn hóa chuỗi tìm kiếm: chữ thường, bỏ dấu tiếng Việt, gọn khoảng trắng.
     * "Đôrêmon" -> "doremon" để khách gõ không dấu vẫn tìm được.
     */
    function normalize_search($value)
    {
        $text = trim((string) $value);
        if ($text === '') {
            return '';
        }

        if (function_exists('mb_strtolower')) {
            $text = mb_strtolower($text, 'UTF-8');
        } else {
            $text = strtolower($text);
        }

        if (class_exists('Normalizer')) {
            $normalized = Normalizer::normalize($text, Normalizer::FORM_D);
            if ($normalized !== false) {
                $text = preg_replace('/\p{Mn}+/u', '', $normalized) ?? $normalized;
            }
        } else {
            $map = [
                'a' => 'áàảãạăắằẳẵặâấầẩẫậäå',
                'e' => 'éèẻẽẹêếềểễệë',
                'i' => 'íìỉĩịîï',
                'o' => 'óòỏõọôốồổỗộơớờởỡợö',
                'u' => 'úùủũụưứừửữựûü',
                'y' => 'ýỳỷỹỵÿ',
                'd' => 'đ',
                'c' => 'ç',
                'n' => 'ñ',
            ];
            foreach ($map as $replacement => $characters) {
                $text = preg_replace('/[' . preg_quote($characters, '/') . ']/u', $replacement, $text) ?? $text;
            }
        }

        $text = str_replace(['đ', 'Đ'], 'd', $text);
        $text = preg_replace('/[^a-z0-9]+/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }
}

if (!function_exists('product_url')) {
    /**
     * URL chi tiết sản phẩm ưu tiên slug SEO, tự lùi về URL theo id nếu thiếu slug.
     *
     * @param array|int|string $product Mảng sản phẩm, id hoặc slug.
     */
    function product_url($product)
    {
        if (is_array($product)) {
            $slug = trim((string) ($product['slug'] ?? ''));
            if ($slug !== '') {
                return url('truyen/' . rawurlencode($slug));
            }
            $product = (int) ($product['id'] ?? 0);
        } elseif (!is_int($product) && !ctype_digit((string) $product)) {
            $slug = trim((string) $product);
            if ($slug !== '') {
                return url('truyen/' . rawurlencode($slug));
            }
        }

        return url('product/detail/' . (int) $product);
    }
}

if (!function_exists('absolute_url')) {
    function absolute_url($path = '')
    {
        $link = url($path);
        if (preg_match('#^https?://#i', $link)) {
            return $link;
        }

        $forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        if ($forwardedProto === 'https') {
            $scheme = 'https';
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        }

        return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $link;
    }
}

if (!function_exists('cart_quantities')) {
    /**
     * Số lượng từng sản phẩm trong giỏ. Khách đã đăng nhập dùng database,
     * khách vãng lai dùng session.
     */
    function cart_quantities()
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId > 0) {
            try {
                return (new CartModel())->quantities($userId);
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
            }
        }

        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) {
            return [];
        }

        $clean = [];
        foreach ($cart as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;
            if ($productId > 0 && $quantity > 0) {
                $clean[$productId] = $quantity;
            }
        }

        return $clean;
    }
}

if (!function_exists('cart_total_quantity')) {
    function cart_total_quantity()
    {
        return array_sum(cart_quantities());
    }
}

if (!function_exists('cart_add_item')) {
    function cart_add_item($productId, $quantity = 1, $max = 99)
    {
        $productId = (int) $productId;
        $quantity = max(1, min(99, (int) $quantity));
        $max = max(1, min(99, (int) $max));
        if ($productId < 1) {
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId > 0) {
            try {
                (new CartModel())->add($userId, $productId, $quantity, $max);
                return;
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
            }
        }

        $cart = cart_quantities();
        $cart[$productId] = min((int) ($cart[$productId] ?? 0) + $quantity, $max);
        $_SESSION['cart'] = $cart;
    }
}

if (!function_exists('cart_set_quantity')) {
    function cart_set_quantity($productId, $quantity, $max = 99)
    {
        $productId = (int) $productId;
        $quantity = max(1, min(99, (int) $quantity));
        $max = max(1, min(99, (int) $max));
        if ($productId < 1) {
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId > 0) {
            try {
                (new CartModel())->setQuantity($userId, $productId, min($quantity, $max));
                return;
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
            }
        }

        $cart = cart_quantities();
        $cart[$productId] = min($quantity, $max);
        $_SESSION['cart'] = $cart;
    }
}

if (!function_exists('cart_remove_item')) {
    function cart_remove_item($productId)
    {
        $productId = (int) $productId;
        if ($productId < 1) {
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId > 0) {
            try {
                (new CartModel())->remove($userId, $productId);
                return;
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
            }
        }

        $cart = cart_quantities();
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
    }
}

if (!function_exists('cart_clear')) {
    function cart_clear()
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId > 0) {
            try {
                (new CartModel())->clear($userId);
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
            }
        }
        $_SESSION['cart'] = [];
    }
}

if (!function_exists('cart_merge_guest_to_user')) {
    /**
     * Gộp giỏ khách vãng lai vào giỏ database sau khi đăng nhập.
     */
    function cart_merge_guest_to_user()
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $guestCart = $_SESSION['cart'] ?? [];
        if ($userId < 1 || !is_array($guestCart) || !$guestCart) {
            return;
        }

        try {
            (new CartModel())->merge($userId, $guestCart);
            $_SESSION['cart'] = [];
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field()
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token()
    {
        // Form dùng hidden input; các request JSON của chatbot dùng header.
        $submitted = $_POST['_csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $saved = $_SESSION['_csrf_token'] ?? '';

        return is_string($submitted) && is_string($saved) && $saved !== ''
            && hash_equals($saved, $submitted);
    }
}

if (!function_exists('flash')) {
    function flash($type, $message)
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('take_flash_messages')) {
    function take_flash_messages()
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $messages;
    }
}

if (!function_exists('redirect')) {
    function redirect($path)
    {
        header('Location: ' . url($path));
        exit;
    }
}

if (!function_exists('set_remember_cookie')) {
    function set_remember_cookie($token, $expiresAt)
    {
        $path = parse_url(BASE_URL, PHP_URL_PATH) ?: '/';
        setcookie('manga_house_remember', $token, [
            'expires' => $expiresAt,
            'path' => $path,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

if (!function_exists('clear_remember_cookie')) {
    function clear_remember_cookie()
    {
        set_remember_cookie('', time() - 3600);
    }
}