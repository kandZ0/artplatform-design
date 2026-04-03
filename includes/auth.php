<?php
// includes/auth.php

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
        redirect('/public/login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect('/public/404.php');
    }
}

function getCurrentUser(bool $force_refresh = false) {
    if (!isLoggedIn()) {
        return null;
    }

    // In-memory кэш: не делаем повторный SQL-запрос в рамках одного HTTP-запроса
    static $cached_user = null;
    if ($cached_user !== null && !$force_refresh) {
        return $cached_user;
    }

    global $mysqli;
    $stmt = $mysqli->prepare("
        SELECT id, username, email, role, avatar, banner, bio,
               subscription_tier, subscription_ends_at, balance
        FROM users 
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
        if (isset($user['avatar']) && strpos($user['avatar'], '/uploads/') === 0) {
            $user['avatar'] = substr($user['avatar'], 3);
        }
        if (!empty($user['banner']) && strpos($user['banner'], '/uploads/') === 0) {
            $user['banner'] = substr($user['banner'], 3);
        }
    }

    $cached_user = $user;
    return $cached_user;
}
?>
