<?php
// includes/db.php — Оптимизированное подключение к БД

$host     = 'localhost';
$dbname   = 'database';
$username = 'root';
$password = '';

// Persistent connection ('p:') снижает overhead при каждом PHP-запросе
$mysqli = new mysqli('p:' . $host, $username, $password, $dbname);

if ($mysqli->connect_error) {
    error_log('DB Connection error: ' . $mysqli->connect_error);
    die('Ошибка подключения к базе данных. Попробуйте позже.');
}

$mysqli->set_charset("utf8mb4");

// Отключаем ONLY_FULL_GROUP_BY
$mysqli->query("SET SESSION sql_mode = ''");

// ---- Вспомогательные функции ----

function db_query(string $sql) {
    global $mysqli;
    $result = $mysqli->query($sql);
    if ($result === false) {
        error_log('DB Query error: ' . $mysqli->error . ' | SQL: ' . $sql);
        die('Ошибка базы данных.');
    }
    return $result;
}

/**
 * Подготовленный запрос — безопасно против SQL-инъекций.
 * Пример: db_prepared("SELECT * FROM users WHERE id=?", "i", [$id])
 */
function db_prepared(string $sql, string $types = '', array $params = []) {
    global $mysqli;
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) { error_log('Prepare error: ' . $mysqli->error); return false; }
    if ($types && $params) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    return $stmt;
}

function db_fetch_all($result): array {
    if ($result instanceof mysqli_stmt) { $result = $result->get_result(); }
    $data = [];
    while ($row = $result->fetch_assoc()) { $data[] = $row; }
    return $data;
}

function db_fetch_row($result): ?array {
    if ($result instanceof mysqli_stmt) { $result = $result->get_result(); }
    return $result->fetch_assoc() ?: null;
}

function db_escape(string $value): string {
    global $mysqli;
    return $mysqli->real_escape_string($value);
}

// In-memory кэш запросов (в рамках одного HTTP-запроса)
$_query_cache = [];
function db_query_cached(string $sql): array {
    global $_query_cache;
    if (isset($_query_cache[$sql])) return $_query_cache[$sql];
    $data = db_fetch_all(db_query($sql));
    $_query_cache[$sql] = $data;
    return $data;
}