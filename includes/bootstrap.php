<?php
// includes/bootstrap.php
session_start();

// Автозагрузка классов
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Конфигурация
define('BASE_URL', ''); // Для относительных путей
define('BASE_PATH', dirname(__DIR__));
define('SITE_NAME', 'ART Platform');
define('PLATFORM_COMMISSION', 0.15); // 15% комиссия

// Пути для загрузки файлов
define('UPLOAD_DIR', BASE_PATH . '/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Относительные пути для сохранения в БД
define('AVATAR_DB_PATH', '../uploads/avatars/');   // Путь для БД
define('ARTWORK_DB_PATH', '../uploads/artworks/'); // Путь для БД
define('BANNER_DB_PATH', '../uploads/banners/');      // Путь для БД

// Пути для отображения в HTML
define('AVATAR_DISPLAY_PATH', '/uploads/avatars/');   // Для img src
define('ARTWORK_DISPLAY_PATH', '/uploads/artworks/'); // Для img src
define('BANNER_DISPLAY_PATH', '/uploads/banners/');   // Для img src

// Размеры файлов
define('MAX_AVATAR_SIZE', 2 * 1024 * 1024);    // 2MB
define('MAX_BANNER_SIZE', 5 * 1024 * 1024);    // 5MB
define('MAX_ARTWORK_SIZE', 10 * 1024 * 1024);  // 10MB

// Создаем директории для загрузок, если они не существуют
$directories = [
    UPLOAD_DIR . 'artworks/',
    UPLOAD_DIR . 'avatars/',
    UPLOAD_DIR . 'banners/',
    UPLOAD_DIR . 'temp/'
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Подключение к БД через mysqli
require_once __DIR__ . '/db.php';

// Вспомогательные функции
require_once __DIR__ . '/functions.php';

// Проверка авторизации
require_once __DIR__ . '/auth.php';

// Инициализируем классы с mysqli
$artwork = new Artwork($mysqli);
$user = new User($mysqli);
$transaction = new Transaction($mysqli);
$subscription = new Subscription($mysqli);
$message = new Message($mysqli);
$comment = new Comment($mysqli);


?>