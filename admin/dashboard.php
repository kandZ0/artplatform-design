<?php
// admin/dashboard.php

require_once '../includes/bootstrap.php';
requireAdmin();

// Функция безопасного выполнения запросов
function safeQuery($mysqli, $query, $default = []) {
    $result = $mysqli->query($query);
    if (!$result) {
        error_log("Query failed: " . $mysqli->error . " | Query: " . $query);
        return false;
    }
    return $result;
}

// Вспомогательная функция для безопасного получения данных
function getSafeData($stmt, $default = []) {
    if (!$stmt) return $default;
    $data = $stmt->fetch_assoc();
    return $data ?: $default;
}

// Вспомогательная функция для безопасного получения списка
function getSafeList($stmt, $default = []) {
    if (!$stmt) return $default;
    $list = [];
    while ($row = $stmt->fetch_assoc()) {
        $list[] = $row;
    }
    return $list;
}

// Статистика для панели
$stats = [];

// Общая статистика пользователей
$usersQuery = "
    SELECT 
        COUNT(*) as total_users,
        COALESCE(SUM(CASE WHEN subscription_tier != 'free' THEN 1 ELSE 0 END), 0) as premium_users,
        COALESCE(SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END), 0) as admin_users,
        COALESCE(SUM(balance), 0) as total_balance,
        COALESCE(COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END), 0) as new_users_today,
        COALESCE(COUNT(CASE WHEN created_at >= CURDATE() - INTERVAL 7 DAY THEN 1 END), 0) as new_users_week
    FROM users
";
$stmt = safeQuery($mysqli, $usersQuery);
$stats['users'] = getSafeData($stmt, [
    'total_users' => 0,
    'premium_users' => 0,
    'admin_users' => 0,
    'total_balance' => 0,
    'new_users_today' => 0,
    'new_users_week' => 0
]);

// Статистика работ
$worksQuery = "
    SELECT 
        COALESCE(COUNT(*), 0) as total_works,
        COALESCE(SUM(views), 0) as total_views,
        COALESCE(SUM(likes_count), 0) as total_likes,
        COALESCE(SUM(comments_count), 0) as total_comments,
        COALESCE(SUM(CASE WHEN is_for_sale = 1 THEN 1 ELSE 0 END), 0) as works_for_sale,
        COALESCE(SUM(CASE WHEN is_for_exchange = 1 THEN 1 ELSE 0 END), 0) as works_for_exchange,
        COALESCE(COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END), 0) as new_works_today,
        COALESCE(COUNT(CASE WHEN is_published = 0 THEN 1 END), 0) as pending_moderation
    FROM artworks
";
$stmt = safeQuery($mysqli, $worksQuery);
$stats['works'] = getSafeData($stmt, [
    'total_works' => 0,
    'total_views' => 0,
    'total_likes' => 0,
    'total_comments' => 0,
    'works_for_sale' => 0,
    'works_for_exchange' => 0,
    'new_works_today' => 0,
    'pending_moderation' => 0
]);

// Статистика транзакций
$transactionsQuery = "
    SELECT 
        COALESCE(COUNT(*), 0) as total_transactions,
        COALESCE(SUM(amount), 0) as total_volume,
        COALESCE(SUM(platform_fee), 0) as total_fees,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END), 0) as completed_volume,
        COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_volume,
        COALESCE(COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END), 0) as transactions_today,
        COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN amount ELSE 0 END), 0) as volume_today
    FROM transactions
";
$stmt = safeQuery($mysqli, $transactionsQuery);
$stats['transactions'] = getSafeData($stmt, [
    'total_transactions' => 0,
    'total_volume' => 0,
    'total_fees' => 0,
    'completed_volume' => 0,
    'pending_volume' => 0,
    'transactions_today' => 0,
    'volume_today' => 0
]);

// Системная статистика
$systemQuery = "
    SELECT 
        COALESCE((SELECT COUNT(*) FROM messages WHERE DATE(created_at) = CURDATE()), 0) as messages_today,
        COALESCE((SELECT COUNT(*) FROM comments WHERE DATE(created_at) = CURDATE()), 0) as comments_today,
        COALESCE((SELECT COUNT(*) FROM likes WHERE DATE(created_at) = CURDATE()), 0) as likes_today,
        COALESCE((SELECT COUNT(*) FROM reports WHERE status = 'open'), 0) as open_reports
";
$stmt = safeQuery($mysqli, $systemQuery);
$stats['system'] = getSafeData($stmt, [
    'messages_today' => 0,
    'comments_today' => 0,
    'likes_today' => 0,
    'open_reports' => 0
]);

// Последние 5 пользователей
$recentUsersQuery = "
    SELECT id, username, email, subscription_tier, created_at, avatar_url 
    FROM users 
    WHERE role != 'admin'
    ORDER BY created_at DESC 
    LIMIT 5
";
$stmt = safeQuery($mysqli, $recentUsersQuery);
$recent_users = getSafeList($stmt);

// Последние 5 работ на модерацию
$moderationQuery = "
    SELECT a.*, u.username, u.avatar_url 
    FROM artworks a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.is_published = 0 
    ORDER BY a.created_at DESC 
    LIMIT 5
";
$stmt = safeQuery($mysqli, $moderationQuery);
$moderation_queue = getSafeList($stmt);

// Последние 5 транзакций
$transactionsQuery = "
    SELECT t.*, 
           b.username as buyer_name,
           b.avatar_url as buyer_avatar,
           s.username as seller_name,
           s.avatar_url as seller_avatar
    FROM transactions t
    LEFT JOIN users b ON t.buyer_id = b.id
    LEFT JOIN users s ON t.seller_id = s.id
    ORDER BY t.created_at DESC 
    LIMIT 5
";
$stmt = safeQuery($mysqli, $transactionsQuery);
$recent_transactions = getSafeList($stmt);

// Последние активности
$activitiesQuery = "
    (SELECT 'like' as type, l.created_at, u.username, u.avatar_url, a.title, a.image_url, NULL as reason
     FROM likes l
     JOIN users u ON l.user_id = u.id
     JOIN artworks a ON l.artwork_id = a.id
     ORDER BY l.created_at DESC LIMIT 3)
    UNION ALL
    (SELECT 'comment' as type, c.created_at, u.username, u.avatar_url, a.title, a.image_url, NULL as reason
     FROM comments c
     JOIN users u ON c.user_id = u.id
     JOIN artworks a ON c.artwork_id = a.id
     ORDER BY c.created_at DESC LIMIT 3)
    UNION ALL
    (SELECT 'report' as type, r.created_at, u.username, u.avatar_url, NULL as title, NULL as image_url, r.reason
     FROM reports r
     JOIN users u ON r.reporter_id = u.id
     WHERE r.status = 'open'
     ORDER BY r.created_at DESC LIMIT 2)
    ORDER BY created_at DESC LIMIT 8
";
$stmt = safeQuery($mysqli, $activitiesQuery);
$recent_activities = getSafeList($stmt);

include '../includes/header.php';
?>

<style>
/* Panel Dashboard - Ultra Modern Design */
:root {
    --panel-bg: #0a0a1a;
    --panel-card: rgba(20, 20, 40, 0.95);
    --panel-border: rgba(100, 255, 218, 0.15);
    --panel-glow: rgba(74, 111, 255, 0.4);
    --panel-accent: #4a6fff;
    --panel-success: #00ff9d;
    --panel-warning: #ff6b35;
    --panel-danger: #ff4757;
}

.panel-page {
    background: 
        radial-gradient(circle at 20% 50%, rgba(74, 111, 255, 0.15) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(100, 255, 218, 0.1) 0%, transparent 50%),
        linear-gradient(135deg, #0a0a1a 0%, #1a1a2e 100%);
    padding: 0;
    position: relative;
    overflow-x: hidden;
}

.container-fluid {
    padding: 0;
}

/* Анимированный фон */
.panel-page::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 10% 90%, rgba(255, 51, 102, 0.05) 0%, transparent 50%),
        radial-gradient(circle at 90% 10%, rgba(255, 154, 0, 0.05) 0%, transparent 50%);
    z-index: -1;
    animation: pulseBackground 20s ease-in-out infinite alternate;
}

@keyframes pulseBackground {
    0% { opacity: 0.3; }
    100% { opacity: 0.7; }
}

/* Header Styles */
.panel-header {
    background: linear-gradient(135deg, 
        rgba(20, 20, 40, 0.95) 0%,
        rgba(20, 20, 40, 0.85) 100%);
    backdrop-filter: blur(25px);
    -webkit-backdrop-filter: blur(25px);
    border-bottom: 1px solid var(--panel-border);
    padding: var(--space-6) var(--space-8);
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
}

.panel-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 100%;
    z-index: 0;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.panel-header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 1;
}

.panel-header-left {
    flex: 1;
}

.panel-title {
    display: flex;
    align-items: center;
    gap: var(--space-6);
    margin-bottom: var(--space-3);
    position: relative;
}

.panel-gradient-text {
    font-size: 2.8rem;
    font-weight: 900;
    background: linear-gradient(135deg, 
        var(--panel-accent) 0%,
        var(--panel-success) 50%,
        var(--panel-warning) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    position: relative;
    text-shadow: 0 0 30px rgba(74, 111, 255, 0.3);
    animation: textGlow 2s ease-in-out infinite alternate;
}

@keyframes textGlow {
    from { text-shadow: 0 0 20px rgba(74, 111, 255, 0.3); }
    to { text-shadow: 0 0 40px rgba(100, 255, 218, 0.5); }
}

.panel-badge {
    background: linear-gradient(135deg, #ff3366, #ff6b6b);
    color: white;
    font-size: 0.8rem;
    font-weight: 800;
    padding: 6px 16px;
    border-radius: 50px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    box-shadow: 0 5px 15px rgba(255, 51, 102, 0.3);
    animation: badgePulse 2s infinite;
}

@keyframes badgePulse {
    0%, 100% { box-shadow: 0 5px 15px rgba(255, 51, 102, 0.3); }
    50% { box-shadow: 0 5px 25px rgba(255, 51, 102, 0.5); }
}

.panel-subtitle {
    color: var(--panel-success);
    font-size: 1.1rem;
    margin: 0;
    opacity: 0.9;
    font-weight: 500;
}

/* Header Stats */
.panel-header-stats {
    display: flex;
    gap: var(--space-4);
    margin-top: var(--space-6);
    position: relative;
    z-index: 1;
}

.panel-stat-badge {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    background: rgba(255, 255, 255, 0.05);
    padding: var(--space-4) var(--space-6);
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    transition: all 0.3s;
    min-width: 220px;
}

.panel-stat-badge:hover {
    transform: translateY(-3px);
    background: rgba(74, 111, 255, 0.12);
    border-color: rgba(74, 111, 255, 0.4);
    box-shadow: 0 10px 30px rgba(74, 111, 255, 0.25);
}

.panel-stat-badge i {
    font-size: 1.5rem;
    background: linear-gradient(135deg, var(--panel-accent), var(--panel-success));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.panel-stat-info {
    display: flex;
    flex-direction: column;
}

.panel-stat-label {
    font-size: 0.85rem;
    color: var(--comet-gray);
    font-weight: 500;
    margin-bottom: 2px;
}

.panel-stat-value {
    font-weight: 800;
    color: white;
    font-size: 1.4rem;
    letter-spacing: -0.5px;
}

/* Main Content Sections */
.panel-main-content {
    padding: var(--space-8);
}

.panel-section-title {
    font-size: 1.8rem;
    font-weight: 800;
    color: white;
    margin-bottom: var(--space-8);
    position: relative;
    display: inline-block;
}

.panel-section-title::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, var(--panel-accent), var(--panel-success));
    border-radius: 2px;
}

/* Объединенный блок быстрых действий */
.panel-quick-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--space-8);
    margin-bottom: var(--space-10);
}

.panel-action-card {
    background: rgba(30, 30, 50, 0.7);
    backdrop-filter: blur(25px);
    -webkit-backdrop-filter: blur(25px);
    border-radius: 24px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    padding: var(--space-8);
    text-decoration: none;
    color: inherit;
    display: block;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.panel-action-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, 
        rgba(74, 111, 255, 0.15),
        rgba(100, 255, 218, 0.08));
    opacity: 0;
    transition: opacity 0.3s;
}

.panel-action-card:hover {
    transform: translateY(-8px) scale(1.02);
    border-color: var(--panel-accent);
    box-shadow: 
        0 20px 60px rgba(74, 111, 255, 0.35),
        0 0 0 1px rgba(74, 111, 255, 0.25);
}

.panel-action-card:hover::before {
    opacity: 1;
}

.panel-action-header {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.panel-action-icon {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: white;
    position: relative;
    z-index: 1;
    flex-shrink: 0;
}

.panel-action-card:nth-child(1) .panel-action-icon {
    background: linear-gradient(135deg, 
        rgba(74, 111, 255, 0.4),
        rgba(74, 111, 255, 0.15));
}

.panel-action-card:nth-child(2) .panel-action-icon {
    background: linear-gradient(135deg, 
        rgba(100, 255, 218, 0.4),
        rgba(100, 255, 218, 0.15));
}

.panel-action-card:nth-child(3) .panel-action-icon {
    background: linear-gradient(135deg, 
        rgba(255, 154, 0, 0.4),
        rgba(255, 154, 0, 0.15));
}

.panel-action-card:nth-child(4) .panel-action-icon {
    background: linear-gradient(135deg, 
        rgba(255, 71, 87, 0.4),
        rgba(255, 71, 87, 0.15));
}

.panel-action-title {
    font-size: 1.3rem;
    font-weight: 800;
    color: white;
    margin: 0;
    flex: 1;
}

.panel-action-content {
    position: relative;
    z-index: 1;
}

.panel-stat-value-large {
    font-size: 3rem;
    font-weight: 900;
    color: white;
    margin-bottom: var(--space-2);
    line-height: 1;
    text-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    background: linear-gradient(135deg, white, var(--panel-success));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.panel-stat-label-large {
    font-size: 1rem;
    color: rgba(255, 255, 255, 0.7);
    margin-bottom: var(--space-6);
    font-weight: 500;
}

.panel-stats-details {
    display: flex;
    justify-content: space-between;
    margin-top: var(--space-6);
    padding-top: var(--space-4);
    border-top: 1px solid rgba(255, 255, 255, 0.12);
}

.panel-detail-item {
    text-align: center;
}

.panel-detail-label {
    display: block;
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 4px;
}

.panel-detail-value {
    display: block;
    font-size: 1.2rem;
    font-weight: 700;
    color: white;
}

.panel-detail-value.premium {
    color: var(--panel-warning);
}

.panel-action-meta {
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
    margin-top: var(--space-6);
}

.panel-meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    padding: 8px 12px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 12px;
    color: var(--panel-success);
}

.panel-meta-item.alert {
    color: var(--panel-warning);
    background: rgba(255, 154, 0, 0.15);
}

.panel-action-arrow {
    color: rgba(255, 255, 255, 0.3);
    font-size: 1.5rem;
    transition: all 0.3s;
    position: absolute;
    bottom: var(--space-8);
    right: var(--space-8);
}

.panel-action-card:hover .panel-action-arrow {
    color: var(--panel-accent);
    transform: translateX(8px);
}

/* Панель Grid */
.panel-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
    gap: var(--space-8);
    margin-bottom: var(--space-10);
}

.panel-card {
    background: rgba(30, 30, 50, 0.7);
    backdrop-filter: blur(25px);
    -webkit-backdrop-filter: blur(25px);
    border-radius: 24px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    overflow: hidden;
    transition: all 0.3s;
}

.panel-card:hover {
    border-color: rgba(100, 255, 218, 0.25);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
}

.panel-card.priority {
    border-color: var(--panel-warning);
    box-shadow: 0 0 0 1px rgba(255, 154, 0, 0.3),
                0 20px 60px rgba(255, 154, 0, 0.2);
}

.panel-card-header {
    padding: var(--space-8);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: rgba(255, 255, 255, 0.03);
}

.panel-card-header h3 {
    font-size: 1.4rem;
    font-weight: 800;
    color: white;
    margin: 0;
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.panel-card-header h3 i {
    color: var(--panel-accent);
    font-size: 1.2rem;
}

.panel-card-header .btn {
    background: rgba(74, 111, 255, 0.15);
    color: var(--panel-accent);
    border: 1px solid rgba(74, 111, 255, 0.4);
    padding: 8px 20px;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
}

.panel-card-header .btn:hover {
    background: rgba(74, 111, 255, 0.25);
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(74, 111, 255, 0.35);
}

.panel-card-body {
    padding: var(--space-8);
}

/* Lists */
.panel-users-list, .panel-activities-list, .panel-transactions-list {
    display: flex;
    flex-direction: column;
    gap: var(--space-4);
}

.panel-user-item, .panel-activity-item, .panel-transaction-item {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    padding: var(--space-4);
    background: rgba(255, 255, 255, 0.05);
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    transition: all 0.3s;
    cursor: pointer;
}

.panel-user-item:hover, .panel-activity-item:hover, .panel-transaction-item:hover {
    background: rgba(74, 111, 255, 0.12);
    border-color: rgba(74, 111, 255, 0.4);
    transform: translateX(5px);
}

.panel-user-info, .panel-activity-info, .panel-transaction-info {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    flex: 1;
}

.panel-user-details, .panel-activity-details, .panel-transaction-details {
    flex: 1;
}

.panel-user-name, .panel-activity-user, .panel-transaction-type {
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}

.panel-user-email, .panel-activity-content, .panel-transaction-parties {
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 2px;
}

.panel-user-date, .panel-activity-time, .panel-transaction-date {
    font-size: 0.8rem;
    color: rgba(255, 255, 255, 0.4);
}

.panel-user-actions, .panel-activity-actions, .panel-transaction-actions {
    display: flex;
    gap: var(--space-2);
}

.panel-badge {
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.panel-badge.premium {
    background: linear-gradient(135deg, var(--panel-warning), #ffcc00);
    color: var(--space-black);
}

.panel-badge.free {
    background: rgba(255, 255, 255, 0.12);
    color: rgba(255, 255, 255, 0.9);
}

.panel-badge.success {
    background: rgba(100, 255, 218, 0.25);
    color: var(--panel-success);
    border: 1px solid rgba(100, 255, 218, 0.4);
}

.panel-badge.warning {
    background: rgba(255, 154, 0, 0.25);
    color: var(--panel-warning);
    border: 1px solid rgba(255, 154, 0, 0.4);
}

/* Очередь модерации */
.panel-moderation-queue {
    display: flex;
    flex-direction: column;
    gap: var(--space-4);
}

.panel-moderation-item {
    background: linear-gradient(135deg, 
        rgba(255, 154, 0, 0.15),
        rgba(255, 154, 0, 0.08));
    border: 1px solid rgba(255, 154, 0, 0.25);
    border-radius: 16px;
    padding: var(--space-6);
    transition: all 0.3s;
}

.panel-moderation-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(255, 154, 0, 0.25);
}

.panel-moderation-info {
    display: flex;
    gap: var(--space-6);
    margin-bottom: var(--space-6);
}

.panel-work-preview {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    overflow: hidden;
    flex-shrink: 0;
    border: 2px solid rgba(255, 154, 0, 0.4);
}

.panel-work-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.panel-work-info {
    flex: 1;
}

.panel-work-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
    margin-bottom: var(--space-2);
}

.panel-work-meta {
    display: flex;
    gap: var(--space-4);
    flex-wrap: wrap;
}

.panel-work-meta .meta-item {
    background: rgba(255, 255, 255, 0.08);
    color: rgba(255, 255, 255, 0.7);
}

.panel-moderation-actions {
    display: flex;
    gap: var(--space-3);
    justify-content: flex-end;
}

.panel-moderation-actions .btn {
    padding: 10px 24px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.panel-moderation-actions .btn-success {
    background: linear-gradient(135deg, var(--panel-success), #00cc88);
    color: var(--space-black);
    border: none;
}

.panel-moderation-actions .btn-danger {
    background: linear-gradient(135deg, var(--panel-danger), #ff3366);
    color: white;
    border: none;
}

.panel-moderation-actions .btn-outline-primary {
    background: rgba(74, 111, 255, 0.15);
    color: var(--panel-accent);
    border: 1px solid rgba(74, 111, 255, 0.4);
}

.panel-moderation-actions .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
}

/* Empty State */
.panel-empty-state {
    text-align: center;
    padding: var(--space-12) var(--space-6);
    color: rgba(255, 255, 255, 0.5);
}

.panel-empty-state i {
    font-size: 3rem;
    margin-bottom: var(--space-4);
    opacity: 0.5;
}

.panel-empty-state p {
    font-size: 1.1rem;
    margin: 0;
}

/* Responsive */
@media (max-width: 1200px) {
    .panel-grid {
        grid-template-columns: 1fr;
    }
    
    .panel-quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .panel-header {
        padding: var(--space-4);
    }
    
    .panel-header-content {
        flex-direction: column;
        gap: var(--space-6);
        text-align: center;
    }
    
    .panel-title {
        flex-direction: column;
        gap: var(--space-3);
    }
    
    .panel-header-stats {
        flex-direction: column;
    }
    
    .panel-stat-badge {
        width: 100%;
    }
    
    .panel-main-content {
        padding: var(--space-4);
    }
    
    .panel-quick-actions {
        grid-template-columns: 1fr;
    }
    
    .panel-moderation-info {
        flex-direction: column;
        text-align: center;
    }
    
    .panel-work-preview {
        align-self: center;
    }
    
    .panel-moderation-actions {
        flex-direction: column;
    }
    
    .panel-moderation-actions .btn {
        width: 100%;
        justify-content: center;
    }
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.panel-action-card, .panel-card {
    animation: fadeInUp 0.6s ease-out;
}

.panel-action-card:nth-child(1) { animation-delay: 0.1s; }
.panel-action-card:nth-child(2) { animation-delay: 0.2s; }
.panel-action-card:nth-child(3) { animation-delay: 0.3s; }
.panel-action-card:nth-child(4) { animation-delay: 0.4s; }

.panel-card:nth-child(1) { animation-delay: 0.5s; }
.panel-card:nth-child(2) { animation-delay: 0.6s; }
.panel-card:nth-child(3) { animation-delay: 0.7s; }
.panel-card:nth-child(4) { animation-delay: 0.8s; }

/* Scrollbar Styling */
::-webkit-scrollbar {
    width: 10px;
}

::-webkit-scrollbar-track {
    background: rgba(20, 20, 40, 0.6);
    border-radius: 5px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--panel-accent), var(--panel-success));
    border-radius: 5px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--panel-success), var(--panel-accent));
}

/* Панель управления */
.panel-controls {
    display: flex;
    gap: var(--space-4);
    align-items: center;
    background: rgba(20, 20, 40, 0.8);
    padding: var(--space-3) var(--space-6);
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    margin-left: auto;
}

.panel-control-btn {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: rgba(255, 255, 255, 0.8);
    padding: 8px 16px;
    border-radius: 12px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.panel-control-btn:hover {
    background: rgba(74, 111, 255, 0.2);
    color: white;
    border-color: var(--panel-accent);
}

.panel-time-display {
    color: var(--panel-success);
    font-size: 0.9rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>

<script>
// Add smooth animations and interactions
document.addEventListener('DOMContentLoaded', function() {
    // Animate counters for panel action cards
    const counters = document.querySelectorAll('.panel-stat-value-large, .panel-detail-value');
    counters.forEach(counter => {
        const text = counter.textContent;
        const value = parseInt(text.replace(/\D/g, ''));
        const suffix = text.replace(/[0-9]/g, '');
        
        if (!isNaN(value) && value > 0) {
            let start = 0;
            const duration = 2000;
            const increment = value / (duration / 16);
            
            const updateCounter = () => {
                start += increment;
                if (start < value) {
                    counter.textContent = Math.floor(start).toLocaleString() + suffix;
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.textContent = value.toLocaleString() + suffix;
                }
            };
            
            // Start animation when element is in viewport
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        updateCounter();
                        observer.unobserve(entry.target);
                    }
                });
            });
            
            observer.observe(counter);
        }
    });
    
    // Add click effects
    const cards = document.querySelectorAll('.panel-action-card, .panel-card');
    cards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Create ripple effect
            const ripple = document.createElement('div');
            ripple.className = 'panel-ripple';
            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.3);
                transform: scale(0);
                animation: panelRipple 0.6s linear;
                pointer-events: none;
            `;
            
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            
            this.style.position = 'relative';
            this.style.overflow = 'hidden';
            this.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        });
    });
    
    // Add CSS for ripple effect
    const style = document.createElement('style');
    style.textContent = `
        @keyframes panelRipple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);

    // Update time display
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('ru-RU', { 
            hour: '2-digit', 
            minute: '2-digit',
            second: '2-digit'
        });
        const dateString = now.toLocaleDateString('ru-RU', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        
        const timeElement = document.getElementById('panel-current-time');
        const dateElement = document.getElementById('panel-current-date');
        
        if (timeElement) timeElement.textContent = timeString;
        if (dateElement) dateElement.textContent = dateString;
    }
    
    setInterval(updateTime, 1000);
    updateTime();

    // Add refresh functionality
    const refreshBtn = document.getElementById('panel-refresh-btn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            this.disabled = true;
            
            setTimeout(() => {
                location.reload();
            }, 500);
        });
    }
});

// AJAX модерация работ
async function moderateWork(workId, action) {
    if (action === 'reject' && !confirm('Вы уверены, что хотите отклонить эту работу?')) {
        return;
    }
    
    try {
        const response = await fetch('moderate_work.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: workId,
                action: action
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showPanelNotification(`Работа успешно ${action === 'approve' ? 'одобрена' : 'отклонена'}`, 'success');
            
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showPanelNotification(data.message || 'Произошла ошибка', 'warning');
        }
    } catch (error) {
        console.error('Error:', error);
        showPanelNotification('Ошибка сети', 'warning');
    }
}

function showPanelNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `panel-notification ${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: rgba(30, 30, 50, 0.98);
        backdrop-filter: blur(25px);
        border: 1px solid ${type === 'success' ? 'rgba(100, 255, 218, 0.4)' : type === 'warning' ? 'rgba(255, 154, 0, 0.4)' : 'rgba(74, 111, 255, 0.4)'};
        color: white;
        padding: 16px 24px;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
        z-index: 9999;
        animation: panelSlideIn 0.3s ease-out;
        display: flex;
        align-items: center;
        gap: 12px;
    `;
    
    const icon = document.createElement('i');
    icon.className = type === 'success' ? 'fas fa-check-circle' : 
                    type === 'warning' ? 'fas fa-exclamation-triangle' : 
                    'fas fa-info-circle';
    icon.style.color = type === 'success' ? '#00ff9d' : 
                      type === 'warning' ? '#ff6b35' : 
                      '#4a6fff';
    
    notification.prepend(icon);
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'panelSlideOut 0.3s ease-out';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
    
    // Add notification styles
    if (!document.querySelector('#panel-notification-styles')) {
        const notificationStyle = document.createElement('style');
        notificationStyle.id = 'panel-notification-styles';
        notificationStyle.textContent = `
            @keyframes panelSlideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            @keyframes panelSlideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(notificationStyle);
    }
}

// Export data function
function exportPanelData() {
    const format = prompt('Выберите формат экспорта (csv, json, excel):', 'excel');
    if (format) {
        window.location.href = `export_panel.php?format=${format}`;
    }
}

// Quick search function
function quickPanelSearch() {
    const query = prompt('Введите поисковый запрос:');
    if (query) {
        window.location.href = `search.php?q=${encodeURIComponent(query)}&scope=admin`;
    }
}
</script>

<main class="container-fluid panel-page">
    <!-- Header -->
    <div class="panel-header">
        <div class="panel-header-content">
            <div class="panel-header-left">
                <h1 class="panel-title">
                    <span class="panel-gradient-text">Панель управления</span>
                    <span class="panel-badge">Pro</span>
                </h1>
                <p class="panel-subtitle">Реальный мониторинг и управление ART Platform</p>
            </div>
            
            <div class="panel-controls">
                <div class="panel-time-display">
                    <i class="fas fa-clock"></i>
                    <span id="panel-current-time"></span>
                </div>
                <button class="panel-control-btn" id="panel-refresh-btn" title="Обновить">
                    <i class="fas fa-sync-alt"></i>
                </button>
                <button class="panel-control-btn" onclick="exportPanelData()" title="Экспорт">
                    <i class="fas fa-download"></i>
                </button>
                <button class="panel-control-btn" onclick="quickPanelSearch()" title="Поиск">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
        
        <div class="panel-header-stats">
            <div class="panel-stat-badge">
                <i class="fas fa-user-plus"></i>
                <div class="panel-stat-info">
                    <span class="panel-stat-label">Новых пользователей</span>
                    <span class="panel-stat-value">+<?= $stats['users']['new_users_today'] ?></span>
                </div>
            </div>
            <div class="panel-stat-badge">
                <i class="fas fa-palette"></i>
                <div class="panel-stat-info">
                    <span class="panel-stat-label">Новых работ</span>
                    <span class="panel-stat-value">+<?= $stats['works']['new_works_today'] ?></span>
                </div>
            </div>
            <div class="panel-stat-badge">
                <i class="fas fa-chart-line"></i>
                <div class="panel-stat-info">
                    <span class="panel-stat-label">Оборот за день</span>
                    <span class="panel-stat-value"><?= number_format($stats['transactions']['volume_today']) ?> ₽</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="panel-main-content">
        <!-- Объединенные быстрые действия -->
        <h2 class="panel-section-title">Быстрые действия</h2>
        <div class="panel-quick-actions">
            <!-- Пользователи -->
            <a href="users.php" class="panel-action-card">
                <div class="panel-action-header">
                    <div class="panel-action-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="panel-action-title">Пользователи</h3>
                </div>
                <div class="panel-action-content">
                    <div class="panel-stat-value-large"><?= number_format($stats['users']['total_users']) ?></div>
                    <p class="panel-stat-label-large">Всего зарегистрировано</p>
                    <div class="panel-stats-details">
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Премиум</span>
                            <span class="panel-detail-value premium"><?= $stats['users']['premium_users'] ?></span>
                        </div>
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Новых за неделю</span>
                            <span class="panel-detail-value">+<?= $stats['users']['new_users_week'] ?></span>
                        </div>
                    </div>
                    <div class="panel-action-meta">
                        <span class="panel-meta-item">
                            <i class="fas fa-user-plus"></i>
                            Управление пользователями и ролями
                        </span>
                        <span class="panel-meta-item">
                            <i class="fas fa-chart-line"></i>
                            +<?= $stats['users']['new_users_week'] ?> за неделю
                        </span>
                    </div>
                    <div class="panel-action-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
            
            <!-- Работы -->
            <a href="works.php?filter=unpublished" class="panel-action-card">
                <div class="panel-action-header">
                    <div class="panel-action-icon">
                        <i class="fas fa-palette"></i>
                    </div>
                    <h3 class="panel-action-title">Контент</h3>
                </div>
                <div class="panel-action-content">
                    <div class="panel-stat-value-large"><?= number_format($stats['works']['total_works']) ?></div>
                    <p class="panel-stat-label-large">Всего опубликовано</p>
                    <div class="panel-stats-details">
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">На модерации</span>
                            <span class="panel-detail-value"><?= $stats['works']['pending_moderation'] ?></span>
                        </div>
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Просмотры</span>
                            <span class="panel-detail-value"><?= number_format($stats['works']['total_views']) ?></span>
                        </div>
                    </div>
                    <div class="panel-action-meta">
                        <span class="panel-meta-item alert">
                            <i class="fas fa-exclamation-circle"></i>
                            <?= count($moderation_queue) ?> в очереди модерации
                        </span>
                        <span class="panel-meta-item">
                            <i class="fas fa-flag"></i>
                            <?= $stats['system']['open_reports'] ?> активных жалоб
                        </span>
                    </div>
                    <div class="panel-action-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
            
            <!-- Финансы -->
            <a href="transactions.php" class="panel-action-card">
                <div class="panel-action-header">
                    <div class="panel-action-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3 class="panel-action-title">Финансы</h3>
                </div>
                <div class="panel-action-content">
                    <div class="panel-stat-value-large"><?= number_format($stats['transactions']['total_volume']) ?> ₽</div>
                    <p class="panel-stat-label-large">Общий оборот</p>
                    <div class="panel-stats-details">
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Комиссия</span>
                            <span class="panel-detail-value"><?= number_format($stats['transactions']['total_fees']) ?> ₽</span>
                        </div>
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Сегодня</span>
                            <span class="panel-detail-value"><?= $stats['transactions']['transactions_today'] ?></span>
                        </div>
                    </div>
                    <div class="panel-action-meta">
                        <span class="panel-meta-item">
                            <i class="fas fa-chart-bar"></i>
                            <?= number_format($stats['transactions']['volume_today']) ?> ₽ оборот сегодня
                        </span>
                        <span class="panel-meta-item">
                            <i class="fas fa-wallet"></i>
                            <?= number_format($stats['users']['total_balance']) ?> ₽ на счетах
                        </span>
                    </div>
                    <div class="panel-action-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
            
            <!-- Аналитика -->
            <a href="reports.php" class="panel-action-card">
                <div class="panel-action-header">
                    <div class="panel-action-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3 class="panel-action-title">Аналитика</h3>
                </div>
                <div class="panel-action-content">
                    <div class="panel-stat-value-large"><?= number_format($stats['system']['messages_today'] + $stats['system']['comments_today'] + $stats['system']['likes_today']) ?></div>
                    <p class="panel-stat-label-large">Активность сегодня</p>
                    <div class="panel-stats-details">
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Лайки</span>
                            <span class="panel-detail-value"><?= $stats['system']['likes_today'] ?></span>
                        </div>
                        <div class="panel-detail-item">
                            <span class="panel-detail-label">Комментарии</span>
                            <span class="panel-detail-value"><?= $stats['system']['comments_today'] ?></span>
                        </div>
                    </div>
                    <div class="panel-action-meta">
                        <span class="panel-meta-item">
                            <i class="fas fa-database"></i>
                            <?= number_format($stats['users']['total_users'] + $stats['works']['total_works'] + $stats['transactions']['total_transactions']) ?> записей
                        </span>
                        <span class="panel-meta-item">
                            <i class="fas fa-bolt"></i>
                            Активность в реальном времени
                        </span>
                    </div>
                    <div class="panel-action-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>
</main>

