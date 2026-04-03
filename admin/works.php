<?php
// admin/works.php

require_once '../includes/bootstrap.php';
requireAdmin();

// Обработка действий
if (isset($_GET['action'])) {
    $message = '';
    
    switch ($_GET['action']) {
        case 'publish':
            if (isset($_GET['id'])) {
                $stmt = $mysqli->prepare("UPDATE artworks SET is_published = 1 WHERE id = ?");
                $stmt->bind_param("i", $_GET['id']);
                $stmt->execute();
                $message = 'Работа опубликована';
            }
            break;
            
        case 'unpublish':
            if (isset($_GET['id'])) {
                $stmt = $mysqli->prepare("UPDATE artworks SET is_published = 0 WHERE id = ?");
                $stmt->bind_param("i", $_GET['id']);
                $stmt->execute();
                $message = 'Работа снята с публикации';
            }
            break;
            
        case 'delete':
            if (isset($_GET['id'])) {
                // Сначала получаем путь к файлу для удаления
                $stmt = $mysqli->prepare("SELECT image_url FROM artworks WHERE id = ?");
                $stmt->bind_param("i", $_GET['id']);
                $stmt->execute();
                $result = $stmt->get_result();
                $work = $result->fetch_assoc();
                
                // Удаляем файл
                if ($work && file_exists(dirname(__DIR__) . $work['image_url'])) {
                    unlink(dirname(__DIR__) . $work['image_url']);
                }
                
                // Удаляем запись из БД
                $stmt = $mysqli->prepare("DELETE FROM artworks WHERE id = ?");
                $stmt->bind_param("i", $_GET['id']);
                $stmt->execute();
                $message = 'Работа удалена';
            }
            break;
    }
    
    if ($message) {
        $_SESSION['admin_message'] = ['type' => 'success', 'text' => $message];
    }
    
    header("Location: works.php");
    exit();
}

// Фильтры и поиск
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$user_filter = $_GET['user_id'] ?? '';

// Построение запроса
$where = ["1=1"];
$params = [];
$types = "";

if ($search) {
    $where[] = "(a.title LIKE ? OR a.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if ($category_filter) {
    $where[] = "a.category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

if ($status_filter == 'published') {
    $where[] = "a.is_published = 1";
} elseif ($status_filter == 'unpublished') {
    $where[] = "a.is_published = 0";
}

if ($user_filter) {
    $where[] = "a.user_id = ?";
    $params[] = $user_filter;
    $types .= "i";
}

$where_clause = implode(" AND ", $where);

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Получение работ
$query = "
    SELECT a.*, 
           u.username as author_name,
           u.avatar as author_avatar,
           COUNT(DISTINCT l.id) as likes_count,
           COUNT(DISTINCT c.id) as comments_count
    FROM artworks a
    JOIN users u ON a.user_id = u.id
    LEFT JOIN likes l ON a.id = l.artwork_id
    LEFT JOIN comments c ON a.id = c.artwork_id
    WHERE $where_clause
    GROUP BY a.id
    ORDER BY a.created_at DESC
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $mysqli->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$works = [];
while ($row = $result->fetch_assoc()) {
    $works[] = $row;
}

// Общее количество для пагинации
$count_query = "SELECT COUNT(*) as total FROM artworks a WHERE $where_clause";
$count_params = array_slice($params, 0, -2);
$count_types = substr($types, 0, -2);

$count_stmt = $mysqli->prepare($count_query);
if (!empty($count_params)) {
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_works = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_works / $limit);

// Получение категорий для фильтра
$categories_stmt = $mysqli->query("SELECT DISTINCT category FROM artworks WHERE category IS NOT NULL ORDER BY category");
$categories = [];
while ($row = $categories_stmt->fetch_assoc()) {
    $categories[] = $row;
}

// Получение пользователей для фильтра
$users_stmt = $mysqli->query("SELECT id, username FROM users WHERE role = 'user' ORDER BY username");
$users = [];
while ($row = $users_stmt->fetch_assoc()) {
    $users[] = $row;
}

// Добавляем CSS
$css = '
<link rel="stylesheet" href="../assets/css/pages/_admin-styles.css">
<style>
.work-thumb {
    width: 64px;
    height: 64px;
    object-fit: cover;
    border-radius: var(--radius-lg);
    border: 2px solid rgba(255, 255, 255, 0.1);
    transition: var(--transition-smooth);
    background: var(--space-card);
}

.work-thumb:hover {
    transform: scale(1.05);
    border-color: var(--panel-accent);
    box-shadow: var(--panel-glow);
}

.work-stats {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 0.75rem;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--panel-text-secondary);
}

.work-actions {
    display: flex;
    gap: 8px;
}

.price-badge {
    padding: 6px 12px;
    border-radius: var(--radius-pill);
    font-size: 0.75rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--panel-accent), rgba(74, 111, 255, 0.2));
    border: 1px solid rgba(74, 111, 255, 0.3);
    color: white;
}

.exchange-badge {
    padding: 6px 12px;
    border-radius: var(--radius-pill);
    font-size: 0.75rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--panel-info), rgba(14, 165, 233, 0.2));
    border: 1px solid rgba(14, 165, 233, 0.3);
    color: white;
}
</style>
';

include '../includes/header.php';
echo $css;
?>

<main class="admin-page">
    <div class="admin-container">
        <div class="admin-header">
            <h1>Управление работами</h1>
            <p>Модерация и управление художественными работами на платформе</p>
        </div>
        
        <!-- Сообщения -->
        <?php if (isset($_SESSION['admin_message'])): ?>
            <div class="admin-alert">
                <?= e($_SESSION['admin_message']['text']) ?>
            </div>
            <?php unset($_SESSION['admin_message']); ?>
        <?php endif; ?>
        
        <!-- Фильтры и поиск -->
        <div class="admin-filters">
            <form method="GET" class="admin-filter-form">
                <div class="admin-filter-row">
                    <div class="admin-form-group">
                        <label>Поиск</label>
                        <input type="text" name="search" class="admin-form-control" 
                               placeholder="Поиск по названию или описанию" value="<?= e($search) ?>">
                    </div>
                    
                    <div class="admin-form-group">
                        <label>Категория</label>
                        <select name="category" class="admin-form-control">
                            <option value="">Все категории</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat['category']) ?>" 
                                        <?= $category_filter == $cat['category'] ? 'selected' : '' ?>>
                                    <?= e($cat['category']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="admin-form-group">
                        <label>Статус</label>
                        <select name="status" class="admin-form-control">
                            <option value="">Все статусы</option>
                            <option value="published" <?= $status_filter == 'published' ? 'selected' : '' ?>>Опубликованные</option>
                            <option value="unpublished" <?= $status_filter == 'unpublished' ? 'selected' : '' ?>>На модерации</option>
                        </select>
                    </div>
                    
                    <div class="admin-form-group">
                        <label>Автор</label>
                        <select name="user_id" class="admin-form-control">
                            <option value="">Все авторы</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= e($user['id']) ?>" 
                                        <?= $user_filter == $user['id'] ? 'selected' : '' ?>>
                                    <?= e($user['username']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="admin-form-group admin-d-flex admin-align-items-end">
                        <button type="submit" class="admin-btn admin-btn-primary">
                            <span>🔍</span> Найти
                        </button>
                        <a href="works.php" class="admin-btn admin-btn-secondary admin-gap-2">
                            <span>🔄</span> Сбросить
                        </a>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Статистика -->
        <div class="admin-stats-grid">
            <div class="admin-stat-card">
                <div class="admin-stat-title">Всего работ</div>
                <div class="admin-stat-value"><?= e($total_works) ?></div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">На модерации</div>
                <div class="admin-stat-value">
                    <?php 
                    $moderation_stmt = $mysqli->query("SELECT COUNT(*) as count FROM artworks WHERE is_published = 0");
                    echo e($moderation_stmt->fetch_assoc()['count']);
                    ?>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">На продаже</div>
                <div class="admin-stat-value">
                    <?php 
                    $for_sale_stmt = $mysqli->query("SELECT COUNT(*) as count FROM artworks WHERE is_for_sale = 1");
                    echo e($for_sale_stmt->fetch_assoc()['count']);
                    ?>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Обмен</div>
                <div class="admin-stat-value">
                    <?php 
                    $exchange_stmt = $mysqli->query("SELECT COUNT(*) as count FROM artworks WHERE is_for_exchange = 1");
                    echo e($exchange_stmt->fetch_assoc()['count']);
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Таблица работ -->
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Изображение</th>
                        <th>Название</th>
                        <th>Автор</th>
                        <th>Категория</th>
                        <th>Статистика</th>
                        <th>Статус</th>
                        <th>Продажа</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($works)): ?>
                        <tr>
                            <td colspan="10" class="admin-empty-state">
                                <p>Работы не найдены</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($works as $work): ?>
                            <tr>
                                <td><strong>#<?= e($work['id']) ?></strong></td>
                                <td>
                                    <img src="<?= e($work['image_url']) ?>" 
                                         alt="<?= e($work['title']) ?>" 
                                         class="work-thumb"
                                         onerror="this.src='../images/default-artwork.jpg'">
                                </td>
                                <td>
                                    <a href="../public/artwork.php?id=<?= e($work['id']) ?>" class="user-link">
                                        <?= e($work['title']) ?>
                                    </a>
                                </td>
                                <td>
                                    <a href="../public/profile.php?id=<?= e($work['user_id']) ?>" class="user-link">
                                        <?= e($work['author_name']) ?>
                                    </a>
                                </td>
                                <td><?= e($work['category']) ?></td>
                                <td>
                                    <div class="work-stats">
                                        <div class="stat-item" title="Просмотры">
                                            👁️ <?= e($work['views']) ?>
                                        </div>
                                        <div class="stat-item" title="Лайки">
                                            ❤️ <?= e($work['likes_count']) ?>
                                        </div>
                                        <div class="stat-item" title="Комментарии">
                                            💬 <?= e($work['comments_count']) ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($work['is_published']): ?>
                                        <span class="admin-badge admin-badge-success">Опубликовано</span>
                                    <?php else: ?>
                                        <span class="admin-badge admin-badge-warning">На модерации</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($work['is_for_sale'] && $work['price']): ?>
                                        <span class="price-badge"><?= e(number_format($work['price'], 2)) ?> ₽</span>
                                    <?php elseif ($work['is_for_exchange']): ?>
                                        <span class="exchange-badge">Обмен</span>
                                    <?php else: ?>
                                        <span class="admin-text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= formatDate($work['created_at']) ?></td>
                                <td>
                                    <div class="work-actions">
                                        <a href="../public/artwork.php?id=<?= e($work['id']) ?>" 
                                           class="admin-action-btn admin-action-btn-info"
                                           target="_blank"
                                           title="Просмотр">
                                            👁️
                                        </a>
                                        
                                        <?php if ($work['is_published']): ?>
                                            <a href="?action=unpublish&id=<?= e($work['id']) ?>" 
                                               class="admin-action-btn admin-btn-warning"
                                               title="Снять с публикации">
                                                📝
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=publish&id=<?= e($work['id']) ?>" 
                                               class="admin-action-btn admin-btn-success"
                                               title="Опубликовать">
                                                ✓
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?action=delete&id=<?= e($work['id']) ?>" 
                                           class="admin-action-btn admin-btn-danger"
                                           onclick="return confirm('Удалить работу? Это действие нельзя отменить.')"
                                           title="Удалить">
                                            🗑️
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Пагинация -->
        <?php if ($total_pages > 1): ?>
            <div class="admin-pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="admin-page-link">
                        ← Назад
                    </a>
                <?php endif; ?>
                
                <span class="admin-current-page">
                    Страница <?= e($page) ?> из <?= e($total_pages) ?>
                </span>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="admin-page-link">
                        Вперед →
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

