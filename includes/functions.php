<?php
// includes/functions.php

/**
 * Получение пути баннера для отображения
 */
function getBannerDisplayPath($banner_path) {
    if (!$banner_path) {
        return null;
    }
    
    // Если путь уже для отображения (начинается с uploads/), возвращаем как есть
    if (strpos($banner_path, '../uploads/') === 0) {
        return $banner_path;
    }
    
    // Если путь для БД (начинается с ../uploads/), убираем ../
    if (strpos($banner_path, '../uploads/') === 0) {
        return substr($banner_path, 3);
    }
    
    // Если это относительный путь без uploads/, добавляем префикс
    if (strpos($banner_path, '/') !== 0) {
        return 'uploads/banners/' . $banner_path;
    }
    
    return $banner_path;
}

/**
 * Проверка, является ли файл баннера дефолтным
 */
function isDefaultBanner($banner_path) {
    if (!$banner_path) {
        return true;
    }
    
    $filename = basename($banner_path);
    return strpos($filename, 'default') === 0;
}

/**
 * Получение HTML для отображения баннера
 */
function displayBanner($user, $class = '') {
    if (!empty($user['banner']) && !isDefaultBanner($user['banner'])) {
        $banner_path = getBannerDisplayPath($user['banner']);
        return '<img src="' . e($banner_path) . '" alt="Баннер профиля" class="' . e($class) . '">';
    }
    
    // Дефолтный баннер
    return '<div class="default-banner ' . e($class) . '">
                <i class="fas fa-image"></i>
                <span>Баннер профиля</span>
            </div>';
}

// includes/functions.php
/**
 * Обработка баннера
 */
function processBannerUpload($banner_file, $user_id) {
    // Валидация файла
    $validation = validateUploadedFile($banner_file);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Дополнительная валидация для баннера
    $image_info = getimagesize($banner_file['tmp_name']);
    if (!$image_info) {
        return ['success' => false, 'message' => 'Файл не является изображением'];
    }
    
    // Проверка размеров (рекомендуемый размер 1500×500)
    list($width, $height) = $image_info;
    $ratio = $width / $height;
    
    // Предупреждение (но не ошибка) если пропорции далеки от 3:1
    if ($ratio < 2 || $ratio > 4) {
        // Можно добавить предупреждение, но не блокировать загрузку
        // return ['success' => false, 'message' => 'Рекомендуемое соотношение сторон баннера 3:1 (например, 1500×500)'];
    }
    
    // Генерируем уникальное имя файла
    $extension = pathinfo($banner_file['name'], PATHINFO_EXTENSION);
    $filename = 'banner_' . $user_id . '_' . uniqid() . '.' . $extension;
    
    // Полный путь для сохранения на сервере
    $upload_path = UPLOAD_DIR . 'banners/' . $filename;
    
    // Создаем миниатюру/оптимизируем баннер
    $optimized = optimizeBannerImage($banner_file['tmp_name'], $upload_path);
    if (!$optimized) {
        // Если оптимизация не удалась, просто перемещаем оригинал
        if (!move_uploaded_file($banner_file['tmp_name'], $upload_path)) {
            return ['success' => false, 'message' => 'Ошибка при сохранении файла'];
        }
    }
    
    // Возвращаем пути
    return [
        'success' => true,
        'filename' => $filename,
        'db_path' => BANNER_DB_PATH . $filename,        // '../uploads/banners/filename.jpg'
        'display_path' => BANNER_DISPLAY_PATH . $filename // '/uploads/banners/filename.jpg'
    ];
}

/**
 * Оптимизация баннера
 */
function optimizeBannerImage($source_path, $dest_path, $max_width = 1920, $quality = 85) {
    if (!function_exists('imagecreatefromjpeg')) {
        return false; // GD не установлен
    }
    
    $image_info = getimagesize($source_path);
    if (!$image_info) {
        return false;
    }
    
    list($width, $height, $type) = $image_info;
    
    // Создаем изображение в зависимости от типа
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($source_path);
            break;
        case IMAGETYPE_WEBP:
            $source = imagecreatefromwebp($source_path);
            break;
        default:
            return false;
    }
    
    if (!$source) {
        return false;
    }
    
    // Если изображение слишком большое, уменьшаем его
    if ($width > $max_width) {
        $new_width = $max_width;
        $new_height = intval($height * ($max_width / $width));
        
        $resized = imagecreatetruecolor($new_width, $new_height);
        
        // Сохраняем прозрачность для PNG/GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
            imagefilledrectangle($resized, 0, 0, $new_width, $new_height, $transparent);
        }
        
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($source);
        $source = $resized;
        $width = $new_width;
        $height = $new_height;
    }
    
    // Сохраняем изображение
    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($source, $dest_path, $quality);
            break;
        case IMAGETYPE_PNG:
            imagepng($source, $dest_path, 9);
            break;
        case IMAGETYPE_GIF:
            imagegif($source, $dest_path);
            break;
        case IMAGETYPE_WEBP:
            imagewebp($source, $dest_path, $quality);
            break;
    }
    
    imagedestroy($source);
    return true;
}

/**
 * Проверка, является ли файл дефолтным
 */
function isDefaultFile($file_path) {
    if (!$file_path) {
        return false;
    }
    
    $filename = basename($file_path);
    return strpos($filename, 'default') === 0;
}

/**
 * Получение пути для отображения баннера
 */
function getBannerPath($user) {
    if (!empty($user['banner']) && $user['banner'] != 'NULL') {
        // Если путь в БД начинается с '../uploads/', конвертируем
        if (strpos($user['banner'], '../uploads/') === 0) {
            return substr($user['banner'], 3); // Убираем '../'
        }
        return $user['banner'];
    }
    
    // Дефолтный баннер или null
    return null;
}

/**
 * Безопасный вывод данных
 */

/**
 * Конвертирует путь БД в путь для отображения
 */
function getDisplayPath($db_path) {
    if (!$db_path) {
        return null;
    }
    
    // Если путь уже для отображения, возвращаем как есть
    if (strpos($db_path, '../uploads/') === 0) {
        return $db_path;
    }
    
    // Если путь начинается с ../uploads/, убираем ../
    if (strpos($db_path, '../uploads/') === 0) {
        return substr($db_path, 3); // Убираем '../'
    }
    
    return $db_path;
}

/**
 * Обработка аватара
 */
function processAvatarUpload($avatar_file, $user_id) {
    // Валидация файла
    $validation = validateUploadedFile($avatar_file);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Генерируем имя файла
    $extension = pathinfo($avatar_file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    
    // Полный путь для сохранения на сервере
    $upload_path = UPLOAD_DIR . 'avatars/' . $filename;
    
    // Перемещаем файл
    if (!move_uploaded_file($avatar_file['tmp_name'], $upload_path)) {
        return ['success' => false, 'message' => 'Ошибка при сохранении файла'];
    }
    
    // Возвращаем путь для БД (с ../) и для отображения (без ../)
    return [
        'success' => true,
        'filename' => $filename,
        'db_path' => AVATAR_DB_PATH . $filename,        // '../uploads/avatars/filename.jpg'
        'display_path' => AVATAR_DISPLAY_PATH . $filename // 'uploads/avatars/filename.jpg'
    ];
}

/**
 * Обработка работы
 */
function processArtworkUpload($artwork_file) {
    $validation = validateUploadedFile($artwork_file);
    if (!$validation['success']) {
        return $validation;
    }
    
    $extension = pathinfo($artwork_file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $upload_path = UPLOAD_DIR . 'artworks/' . $filename;
    
    if (!move_uploaded_file($artwork_file['tmp_name'], $upload_path)) {
        return ['success' => false, 'message' => 'Ошибка при сохранении файла'];
    }
    
    return [
        'success' => true,
        'filename' => $filename,
        'db_path' => ARTWORK_DB_PATH . $filename,        // '../uploads/artworks/filename.jpg'
        'display_path' => ARTWORK_DISPLAY_PATH . $filename // 'uploads/artworks/filename.jpg'
    ];
}

/**
 * Удаление старого файла
 */
function deleteOldFile($file_path) {
    if (!$file_path) {
        return;
    }
    
    // Получаем имя файла
    $filename = basename($file_path);
    
    // Если путь с ../, убираем его
    $relative_path = str_replace('../', '', $file_path);
    
    // Полный путь к файлу
    $full_path = BASE_PATH . '/' . $relative_path;
    
    if (file_exists($full_path) && is_file($full_path)) {
        // Не удаляем если это дефолтный аватар
        if (strpos($filename, 'default') === false) {
            unlink($full_path);
        }
    }
}

function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Редирект
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Проверка загрузки файла
 */
function validateUploadedFile($file, $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'Размер файла превышает лимит сервера',
            UPLOAD_ERR_FORM_SIZE => 'Размер файла превышает лимит формы',
            UPLOAD_ERR_PARTIAL => 'Файл загружен частично',
            UPLOAD_ERR_NO_FILE => 'Файл не выбран',
            UPLOAD_ERR_NO_TMP_DIR => 'Отсутствует временная директория',
            UPLOAD_ERR_CANT_WRITE => 'Ошибка записи файла',
            UPLOAD_ERR_EXTENSION => 'Расширение PHP остановило загрузку'
        ];
        
        return [
            'success' => false, 
            'message' => $error_messages[$file['error']] ?? 'Неизвестная ошибка загрузки'
        ];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Файл слишком большой (макс. ' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB)'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed_types)) {
        return ['success' => false, 'message' => 'Недопустимый тип файла. Разрешены: JPEG, PNG, GIF, WebP'];
    }
    
    // Проверяем, является ли файл действительным изображением
    $image_info = getimagesize($file['tmp_name']);
    if (!$image_info) {
        return ['success' => false, 'message' => 'Файл не является изображением'];
    }
    
    return ['success' => true, 'mime' => $mime];
}

/**
 * Форматирование даты
 */
function formatDate($date_string) {
    $date = new DateTime($date_string);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->days == 0) {
        return 'Сегодня в ' . $date->format('H:i');
    } elseif ($diff->days == 1) {
        return 'Вчера в ' . $date->format('H:i');
    } elseif ($diff->days < 7) {
        return $diff->days . ' дня назад';
    } else {
        return $date->format('d.m.Y в H:i');
    }
}

/**
 * Применяет активные кастомизации профиля
 */
function applyProfileCustomizations($profile_data) {
    if (empty($profile_data['customizations'])) {
        return '';
    }
    
    $customizations = json_decode($profile_data['customizations'], true);
    if (empty($customizations['active'])) {
        return '';
    }
    
    $css = '';
    $active = $customizations['active'];
    
    // Применяем фон профиля
    if (isset($active['background'])) {
        switch ($active['background']) {
            case 'cosmic':
                $css .= '
                    .profile-header {
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
                        background-image: none !important;
                    }
                ';
                break;
            case 'nebula':
                $css .= '
                    .profile-header {
                        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important;
                        background-image: none !important;
                    }
                ';
                break;
            case 'galaxy':
                $css .= '
                    .profile-header {
                        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important;
                        background-image: none !important;
                    }
                ';
                break;
            default:
                // Для default оставляем как есть
                break;
        }
    }
    
    // Применяем эффекты для аватарки
    if (isset($active['avatar'])) {
        switch ($active['avatar']) {
            case 'frame1':
                $css .= '
                    .avatar-frame {
                        border: 5px solid #00a8ff !important;
                        box-shadow: 0 0 20px rgba(0, 168, 255, 0.5) !important;
                    }
                ';
                break;
            case 'frame2':
                $css .= '
                    .avatar-frame {
                        border: 5px solid #ff9f43 !important;
                        border-radius: 30% !important;
                        box-shadow: 0 0 25px rgba(255, 159, 67, 0.6) !important;
                    }
                ';
                break;
        }
    }
    
    // Применяем эффекты
    if (isset($active['effect'])) {
        switch ($active['effect']) {
            case 'particles':
                // Для частиц можно добавить анимацию
                $css .= '
                    .profile-header::before {
                        content: "";
                        position: absolute;
                        top: 0;
                        left: 0;
                        right: 0;
                        bottom: 0;
                        background: 
                            radial-gradient(circle at 20% 30%, rgba(100, 255, 218, 0.1) 0%, transparent 50%),
                            radial-gradient(circle at 80% 70%, rgba(74, 111, 255, 0.1) 0%, transparent 50%),
                            radial-gradient(circle at 40% 90%, rgba(255, 154, 0, 0.1) 0%, transparent 50%);
                        pointer-events: none;
                        z-index: 1;
                        animation: float 20s ease-in-out infinite;
                    }
                    
                    @keyframes float {
                        0%, 100% { 
                            background-position: 0% 0%, 0% 0%, 0% 0%; 
                        }
                        25% { 
                            background-position: 10% 10%, 5% 20%, 15% 5%; 
                        }
                        50% { 
                            background-position: 20% 5%, 10% 10%, 5% 15%; 
                        }
                        75% { 
                            background-position: 5% 15%, 15% 5%, 10% 10%; 
                        }
                    }
                ';
                break;
            case 'glow':
                $css .= '
                    .profile-header {
                        box-shadow: 0 0 50px rgba(0, 168, 255, 0.3) !important;
                    }
                    .avatar-glow {
                        animation: pulse-glow 2s ease-in-out infinite;
                    }
                    .avatar-frame {
                        box-shadow: 0 0 30px rgba(255, 154, 0, 0.4) !important;
                    }
                    @keyframes pulse-glow {
                        0%, 100% { 
                            opacity: 0.7; 
                            transform: scale(1);
                        }
                        50% { 
                            opacity: 1; 
                            transform: scale(1.1);
                        }
                    }
                ';
                break;
        }
    }
    
    return $css;
}



/**
 * Проверка доступа к премиум-функциям
 */
function hasPremiumAccess($user) {
    if ($user['subscription_tier'] == 'free') {
        return false;
    }
    
    if ($user['subscription_ends_at'] && new DateTime($user['subscription_ends_at']) < new DateTime()) {
        return false;
    }
    
    return true;
}


?>
