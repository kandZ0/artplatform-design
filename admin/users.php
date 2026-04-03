<?php
// admin/users.php

require_once '../includes/bootstrap.php';
requireAdmin();

$user = new User($mysqli);

// Обработка действий
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'delete':
            if (isset($_GET['id']) && $_GET['id'] != $_SESSION['user_id']) {
                $stmt = $mysqli->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $_GET['id']);
                $stmt->execute();
                $_SESSION['admin_message'] = ['type' => 'success', 'text' => 'Пользователь удален'];
            }
            break;

        case 'toggle_role':
            if (isset($_GET['id']) && isset($_GET['role'])) {
                $stmt = $mysqli->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->bind_param("si", $_GET['role'], $_GET['id']);
                $stmt->execute();
                $_SESSION['admin_message'] = ['type' => 'success', 'text' => 'Роль пользователя изменена'];
            }
            break;

        case 'update_subscription':
            if (isset($_POST['user_id']) && isset($_POST['subscription_tier'])) {
                $ends_at = null;
                if ($_POST['subscription_tier'] != 'free' && !empty($_POST['subscription_ends'])) {
                    $ends_at = $_POST['subscription_ends'];
                }

                $stmt = $mysqli->prepare("
                    UPDATE users 
                    SET subscription_tier = ?, subscription_ends_at = ? 
                    WHERE id = ?
                ");
                $stmt->bind_param("ssi", $_POST['subscription_tier'], $ends_at, $_POST['user_id']);
                $stmt->execute();
                $_SESSION['admin_message'] = ['type' => 'success', 'text' => 'Подписка обновлена'];
            }
            break;
    }

    header("Location: users.php");
    exit();
}

// Фильтры и поиск
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$subscription_filter = $_GET['subscription'] ?? '';

// Построение WHERE
$where = ["u.role != 'admin'"];
$params = [];
$types = "";

if ($search) {
    $where[] = "(u.username LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if ($role_filter) {
    $where[] = "u.role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

if ($subscription_filter) {
    $where[] = "u.subscription_tier = ?";
    $params[] = $subscription_filter;
    $types .= "s";
}

$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Получение пользователей
$query = "
    SELECT u.*, 
           COUNT(DISTINCT a.id) AS artwork_count,
           COUNT(DISTINCT t.id) AS transaction_count
    FROM users u
    LEFT JOIN artworks a ON u.id = a.user_id
    LEFT JOIN transactions t ON u.id = t.buyer_id OR u.id = t.seller_id
    $where_clause
    GROUP BY u.id
    ORDER BY u.created_at DESC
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

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Общее количество для пагинации
$count_query = "SELECT COUNT(*) as total FROM users u $where_clause";
$count_params = array_slice($params, 0, -2);
$count_types = substr($types, 0, -2);

$count_stmt = $mysqli->prepare($count_query);
if (!empty($count_params)) {
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);

// Добавляем CSS
$css = '
<link rel="stylesheet" href="../assets/css/pages/_admin-styles.css">
<style>
.user-avatar {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-circle);
    object-fit: cover;
    border: 2px solid var(--panel-accent);
    background: var(--space-card);
    transition: var(--transition-smooth);
}

.user-avatar:hover {
    border-color: var(--panel-success);
    transform: scale(1.05);
}

.user-info {
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.user-link {
    color: var(--panel-text);
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition-smooth);
}

.user-link:hover {
    color: var(--panel-accent);
}

.subscription-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.subscription-date {
    font-size: 0.75rem;
    color: var(--panel-text-secondary);
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.edit-form .admin-form-group {
    margin-bottom: var(--space-4);
}

.edit-form label {
    display: block;
    color: var(--panel-text-secondary);
    font-size: 0.875rem;
    font-weight: 600;
    margin-bottom: var(--space-2);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.edit-form input:disabled {
    background: rgba(255, 255, 255, 0.05);
    color: var(--panel-text-secondary);
    cursor: not-allowed;
}
</style>
';

include '../includes/header.php';
echo $css;
?>

<main class="admin-page">
    <div class="admin-container">
        <div class="admin-header">
            <h1>Управление пользователями</h1>
            <p>Управление пользователями, подписками и ролями на платформе</p>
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
                               placeholder="Поиск по имени или email" value="<?= e($search) ?>">
                    </div>

                    <div class="admin-form-group">
                        <label>Роль</label>
                        <select name="role" class="admin-form-control">
                            <option value="">Все роли</option>
                            <option value="user" <?= $role_filter == 'user' ? 'selected' : '' ?>>Пользователь</option>
                            <option value="guest" <?= $role_filter == 'guest' ? 'selected' : '' ?>>Гость</option>
                        </select>
                    </div>

                    <div class="admin-form-group">
                        <label>Подписка</label>
                        <select name="subscription" class="admin-form-control">
                            <option value="">Все подписки</option>
                            <option value="free" <?= $subscription_filter == 'free' ? 'selected' : '' ?>>Free</option>
                            <option value="premium" <?= $subscription_filter == 'premium' ? 'selected' : '' ?>>Premium</option>
                            <option value="pro" <?= $subscription_filter == 'pro' ? 'selected' : '' ?>>Pro</option>
                        </select>
                    </div>

                    <div class="admin-form-group admin-d-flex admin-align-items-end">
                        <button type="submit" class="admin-btn admin-btn-primary">
                            <span>🔍</span> Найти
                        </button>
                        <a href="users.php" class="admin-btn admin-btn-secondary admin-gap-2">
                            <span>🔄</span> Сбросить
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Статистика -->
        <div class="admin-stats-grid">
            <div class="admin-stat-card">
                <div class="admin-stat-title">Всего пользователей</div>
                <div class="admin-stat-value"><?= e($total_users) ?></div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Активных подписок</div>
                <div class="admin-stat-value">
                    <?php 
                    $premium_stmt = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE subscription_tier != 'free'");
                    echo e($premium_stmt->fetch_assoc()['count']);
                    ?>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Новых сегодня</div>
                <div class="admin-stat-value">
                    <?php 
                    $today_stmt = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
                    echo e($today_stmt->fetch_assoc()['count']);
                    ?>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Средняя активность</div>
                <div class="admin-stat-value">
                    <?php 
                    $avg_stmt = $mysqli->query("SELECT AVG(artwork_count) as avg_works FROM (SELECT COUNT(*) as artwork_count FROM artworks GROUP BY user_id) as stats");
                    echo e(round($avg_stmt->fetch_assoc()['avg_works'] ?? 0, 1));
                    ?>
                </div>
            </div>
        </div>

        <!-- Таблица пользователей -->
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пользователь</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Подписка</th>
                        <th>Работы</th>
                        <th>Транзакции</th>
                        <th>Баланс</th>
                        <th>Регистрация</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="10" class="admin-empty-state">
                                <p>Пользователи не найдены</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user_item): ?>
                            <tr>
                                <td><strong>#<?= e($user_item['id']) ?></strong></td>
                                <td>
                                    <div class="user-info">
                                        <?php if ($user_item['avatar']): ?>
                                            <img src="<?= e($user_item['avatar']) ?>" 
                                                 alt="<?= e($user_item['username']) ?>" 
                                                 class="user-avatar">
                                        <?php else: ?>
                                            <div class="user-avatar" style="background: var(--panel-accent); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                <?= strtoupper(substr($user_item['username'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                        <a href="../public/profile.php?id=<?= e($user_item['id']) ?>" class="user-link">
                                            <?= e($user_item['username']) ?>
                                        </a>
                                    </div>
                                </td>
                                <td><?= e($user_item['email']) ?></td>
                                <td>
                                    <span class="admin-badge <?= $user_item['role'] == 'user' ? 'admin-badge-primary' : 'admin-badge-secondary' ?>">
                                        <?= e($user_item['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="subscription-info">
                                        <span class="admin-badge <?= $user_item['subscription_tier'] == 'free' ? 'admin-badge-secondary' : 'admin-badge-success' ?>">
                                            <?= e($user_item['subscription_tier']) ?>
                                        </span>
                                        <?php if ($user_item['subscription_ends_at']): ?>
                                            <small class="subscription-date">
                                                до <?= date('d.m.Y', strtotime($user_item['subscription_ends_at'])) ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= e($user_item['artwork_count']) ?></td>
                                <td><?= e($user_item['transaction_count']) ?></td>
                                <td><strong><?= e(number_format($user_item['balance'], 2)) ?> ₽</strong></td>
                                <td><?= formatDate($user_item['created_at']) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="admin-action-btn admin-action-btn-info" 
                                                onclick="adminEditUser(<?= e($user_item['id']) ?>)"
                                                title="Редактировать">
                                            ✏️
                                        </button>

                                        <?php if ($user_item['id'] != $_SESSION['user_id']): ?>
                                            <a href="?action=delete&id=<?= e($user_item['id']) ?>" 
                                               class="admin-action-btn admin-btn-danger"
                                               onclick="return confirm('Удалить пользователя? Это действие нельзя отменить.')"
                                               title="Удалить">
                                                🗑️
                                            </a>
                                        <?php endif; ?>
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
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                       class="admin-page-link">
                        ← Назад
                    </a>
                <?php endif; ?>

                <span class="admin-current-page">
                    Страница <?= e($page) ?> из <?= e($total_pages) ?>
                </span>

                <?php if ($page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                       class="admin-page-link">
                        Вперед →
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Модальное окно редактирования -->
        <div class="admin-modal" id="adminEditUserModal">
            <div class="admin-modal-content">
                <div class="admin-modal-header">
                    <h3>Редактировать пользователя</h3>
                    <button type="button" class="admin-modal-close" onclick="adminCloseUserModal()">×</button>
                </div>
                <div class="admin-modal-body">
                    <form id="admin-editUserForm" method="POST" action="?action=update_subscription" class="edit-form">
                        <input type="hidden" name="user_id" id="edit_user_id">

                        <div class="admin-form-group">
                            <label>Имя пользователя</label>
                            <input type="text" id="edit_username" class="admin-form-control" disabled>
                        </div>

                        <div class="admin-form-group">
                            <label>Email</label>
                            <input type="email" id="edit_email" class="admin-form-control" disabled>
                        </div>

                        <div class="admin-form-group">
                            <label>Роль</label>
                            <select name="role" id="edit_role" class="admin-form-control">
                                <option value="user">Пользователь</option>
                                <option value="guest">Гость</option>
                            </select>
                        </div>

                        <div class="admin-form-group">
                            <label>Тип подписки</label>
                            <select name="subscription_tier" id="edit_subscription" class="admin-form-control">
                                <option value="free">Free</option>
                                <option value="premium">Premium</option>
                                <option value="pro">Pro</option>
                            </select>
                        </div>

                        <div class="admin-form-group" id="subscription_ends_group" style="display: none;">
                            <label>Подписка действует до</label>
                            <input type="date" name="subscription_ends" id="edit_subscription_ends" class="admin-form-control">
                        </div>

                        <div class="admin-form-group">
                            <label>Баланс</label>
                            <input type="text" id="edit_balance" class="admin-form-control" disabled>
                        </div>

                        <div class="admin-modal-footer">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                💾 Сохранить
                            </button>
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="adminCloseUserModal()">
                                Отмена
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Открытие модального окна редактирования
function adminEditUser(userId) {
    fetch(`get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(user => {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_subscription').value = user.subscription_tier;
            document.getElementById('edit_balance').value = parseFloat(user.balance).toFixed(2) + ' ₽';

            const endsGroup = document.getElementById('subscription_ends_group');
            if (user.subscription_ends_at) {
                document.getElementById('edit_subscription_ends').value = user.subscription_ends_at.split(' ')[0];
                endsGroup.style.display = 'block';
            } else {
                endsGroup.style.display = 'none';
            }

            document.getElementById('adminEditUserModal').style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Ошибка при загрузке данных пользователя');
        });
}

// Закрытие модального окна
function adminCloseUserModal() {
    document.getElementById('adminEditUserModal').style.display = 'none';
}

// Показ/скрытие поля даты окончания подписки
document.getElementById('edit_subscription').addEventListener('change', function() {
    const endsGroup = document.getElementById('subscription_ends_group');
    endsGroup.style.display = this.value != 'free' ? 'block' : 'none';
    
    if (this.value == 'free') {
        document.getElementById('edit_subscription_ends').value = '';
    }
});

// Закрытие модального окна при клике вне его
window.addEventListener('click', function(event) {
    const modal = document.getElementById('adminEditUserModal');
    if (event.target === modal) {
        adminCloseUserModal();
    }
});

// Закрытие модального окна при нажатии ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        adminCloseUserModal();
    }
});
</script>

