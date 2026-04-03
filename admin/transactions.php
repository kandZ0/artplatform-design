<?php
// admin/transactions.php

require_once '../includes/bootstrap.php';
requireAdmin();

$transaction = new Transaction($mysqli);

// Фильтры
$filters = [];
if (isset($_GET['type'])) $filters['type'] = $_GET['type'];
if (isset($_GET['status'])) $filters['status'] = $_GET['status'];
if (isset($_GET['user_id'])) $filters['user_id'] = $_GET['user_id'];

// Дата
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Получение транзакций
$transactions = $transaction->getTransactions($filters, $limit, $offset);

// Общая статистика
$stats_query = "
    SELECT 
        COUNT(*) as total_count,
        SUM(amount) as total_amount,
        SUM(platform_fee) as total_fees,
        AVG(amount) as avg_amount
    FROM transactions
    WHERE created_at BETWEEN ? AND ?
";

$stats_params = [$date_from, $date_to . ' 23:59:59'];
$stats_types = "ss";

if (isset($filters['type'])) {
    $stats_query .= " AND type = ?";
    $stats_params[] = $filters['type'];
    $stats_types .= "s";
}

if (isset($filters['status'])) {
    $stats_query .= " AND status = ?";
    $stats_params[] = $filters['status'];
    $stats_types .= "s";
}

$stats_stmt = $mysqli->prepare($stats_query);
$stats_stmt->bind_param($stats_types, ...$stats_params);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();

// Добавляем CSS
$css = '
<link rel="stylesheet" href="../assets/css/pages/_admin-styles.css">
<style>
.transaction-detail-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-4);
    padding: var(--space-4);
    background: rgba(255, 255, 255, 0.02);
    border-radius: var(--radius-lg);
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.transaction-detail-label {
    color: var(--panel-text-secondary);
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.transaction-detail-value {
    color: var(--panel-text);
    font-weight: 500;
    text-align: right;
}

.user-link {
    color: var(--panel-accent);
    text-decoration: none;
    transition: var(--transition-smooth);
}

.user-link:hover {
    color: var(--panel-success);
    text-decoration: underline;
}

.artwork-link {
    color: var(--panel-info);
    text-decoration: none;
    transition: var(--transition-smooth);
}

.artwork-link:hover {
    color: var(--panel-success);
    text-decoration: underline;
}
</style>
';

include '../includes/header.php';
echo $css;
?>

<main class="admin-page">
    <div class="admin-container">
        <div class="admin-header">
            <h1>Управление транзакциями</h1>
            <p>Мониторинг и управление всеми финансовыми операциями платформы</p>
        </div>

        <!-- Фильтры -->
        <div class="admin-filters">
            <form method="GET" class="admin-filter-form">
                <div class="admin-filter-row">
                    <div class="admin-form-group">
                        <label>Тип операции</label>
                        <select name="type" class="admin-form-control">
                            <option value="">Все типы</option>
                            <option value="sale" <?= isset($_GET['type']) && $_GET['type'] == 'sale' ? 'selected' : '' ?>>Продажа</option>
                            <option value="subscription_purchase" <?= isset($_GET['type']) && $_GET['type'] == 'subscription_purchase' ? 'selected' : '' ?>>Подписка</option>
                            <option value="exchange" <?= isset($_GET['type']) && $_GET['type'] == 'exchange' ? 'selected' : '' ?>>Обмен</option>
                        </select>
                    </div>
                    
                    <div class="admin-form-group">
                        <label>Статус</label>
                        <select name="status" class="admin-form-control">
                            <option value="">Все статусы</option>
                            <option value="completed" <?= isset($_GET['status']) && $_GET['status'] == 'completed' ? 'selected' : '' ?>>Завершено</option>
                            <option value="pending" <?= isset($_GET['status']) && $_GET['status'] == 'pending' ? 'selected' : '' ?>>В ожидании</option>
                            <option value="failed" <?= isset($_GET['status']) && $_GET['status'] == 'failed' ? 'selected' : '' ?>>Ошибка</option>
                        </select>
                    </div>
                    
                    <div class="admin-form-group">
                        <label>Дата с</label>
                        <input type="date" name="date_from" class="admin-form-control" value="<?= e($date_from) ?>">
                    </div>
                    
                    <div class="admin-form-group">
                        <label>Дата по</label>
                        <input type="date" name="date_to" class="admin-form-control" value="<?= e($date_to) ?>">
                    </div>
                    
                    <div class="admin-form-group">
                        <label>ID пользователя</label>
                        <input type="number" name="user_id" class="admin-form-control" 
                               value="<?= e($_GET['user_id'] ?? '') ?>" placeholder="ID пользователя">
                    </div>
                    
                    <div class="admin-form-group admin-d-flex admin-align-items-end">
                        <button type="submit" class="admin-btn admin-btn-primary">
                            <span>🔍</span> Применить
                        </button>
                        <a href="transactions.php" class="admin-btn admin-btn-secondary admin-gap-2">
                            <span>🔄</span> Сбросить
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Статистика -->
        <div class="admin-stats-grid">
            <div class="admin-stat-card">
                <div class="admin-stat-title">Всего транзакций</div>
                <div class="admin-stat-value"><?= e($stats['total_count'] ?? 0) ?></div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Общая сумма</div>
                <div class="admin-stat-value"><?= e(number_format($stats['total_amount'] ?? 0, 2)) ?> ₽</div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Комиссия платформы</div>
                <div class="admin-stat-value"><?= e(number_format($stats['total_fees'] ?? 0, 2)) ?> ₽</div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-title">Средний чек</div>
                <div class="admin-stat-value"><?= e(number_format(round($stats['avg_amount'] ?? 0, 2), 2)) ?> ₽</div>
            </div>
        </div>

        <!-- Таблица транзакций -->
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Тип</th>
                        <th>Сумма</th>
                        <th>Комиссия</th>
                        <th>Покупатель</th>
                        <th>Продавец</th>
                        <th>Работа</th>
                        <th>Статус</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="10" class="admin-empty-state">
                                <p>Транзакции не найдены</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $trans): ?>
                            <tr>
                                <td><strong>#<?= e($trans['id']) ?></strong></td>
                                <td>
                                    <span class="admin-badge <?= 
                                        $trans['type'] == 'sale' ? 'admin-badge-primary' : 
                                        ($trans['type'] == 'subscription_purchase' ? 'admin-badge-success' : 'admin-badge-info')
                                    ?>">
                                        <?= e($trans['type']) ?>
                                    </span>
                                </td>
                                <td><strong><?= e(number_format($trans['amount'], 2)) ?> ₽</strong></td>
                                <td><?= e(number_format($trans['platform_fee'], 2)) ?> ₽</td>
                                <td>
                                    <?php if ($trans['buyer_username']): ?>
                                        <a href="../public/profile.php?id=<?= e($trans['buyer_id']) ?>" class="user-link">
                                            <?= e($trans['buyer_username']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="admin-text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($trans['seller_username']): ?>
                                        <a href="../public/profile.php?id=<?= e($trans['seller_id']) ?>" class="user-link">
                                            <?= e($trans['seller_username']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="admin-text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($trans['artwork_title']): ?>
                                        <a href="../public/artwork.php?id=<?= e($trans['artwork_id']) ?>" class="artwork-link">
                                            <?= e($trans['artwork_title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="admin-text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="admin-status-badge admin-status-<?= e($trans['status']) ?>">
                                        <?= e($trans['status']) ?>
                                    </span>
                                </td>
                                <td><?= formatDate($trans['created_at']) ?></td>
                                <td>
                                    <button type="button" class="admin-action-btn admin-action-btn-info" 
                                            onclick="adminViewTransaction(<?= e($trans['id']) ?>)"
                                            title="Просмотр деталей">
                                        👁️
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Модальное окно просмотра транзакции -->
        <div class="admin-modal" id="adminTransactionModal">
            <div class="admin-modal-content">
                <div class="admin-modal-header">
                    <h3>Детали транзакции</h3>
                    <button type="button" class="admin-modal-close" onclick="adminCloseModal()">×</button>
                </div>
                <div class="admin-modal-body" id="adminTransactionDetails">
                    <!-- Детали загрузятся через AJAX -->
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function adminViewTransaction(id) {
    fetch(`get_transaction.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            const details = document.getElementById('adminTransactionDetails');
            let html = `
                <div class="transaction-detail-row">
                    <div class="transaction-detail-label">ID транзакции</div>
                    <div class="transaction-detail-value">#${data.id}</div>
                </div>
                <div class="transaction-detail-row">
                    <div class="transaction-detail-label">Тип операции</div>
                    <div class="transaction-detail-value">
                        <span class="admin-badge ${data.type === 'sale' ? 'admin-badge-primary' : 
                                                      data.type === 'subscription_purchase' ? 'admin-badge-success' : 'admin-badge-info'}">
                            ${data.type}
                        </span>
                    </div>
                </div>
                <div class="transaction-detail-row">
                    <div class="transaction-detail-label">Сумма</div>
                    <div class="transaction-detail-value">${parseFloat(data.amount).toFixed(2)} ₽</div>
                </div>
                <div class="transaction-detail-row">
                    <div class="transaction-detail-label">Комиссия платформы</div>
                    <div class="transaction-detail-value">${parseFloat(data.platform_fee).toFixed(2)} ₽</div>
                </div>
                <div class="transaction-detail-row">
                    <div class="transaction-detail-label">Статус</div>
                    <div class="transaction-detail-value">
                        <span class="admin-status-badge admin-status-${data.status}">${data.status}</span>
                    </div>
                </div>
                <div class="transaction-detail-row">
                    <div class="transaction-detail-label">Дата создания</div>
                    <div class="transaction-detail-value">${new Date(data.created_at).toLocaleString()}</div>
                </div>
            `;
            
            if (data.buyer_username) {
                html += `
                    <div class="transaction-detail-row">
                        <div class="transaction-detail-label">Покупатель</div>
                        <div class="transaction-detail-value">
                            <a href="../public/profile.php?id=${data.buyer_id}" class="user-link">
                                ${data.buyer_username}
                            </a>
                        </div>
                    </div>
                `;
            }
            
            if (data.seller_username) {
                html += `
                    <div class="transaction-detail-row">
                        <div class="transaction-detail-label">Продавец</div>
                        <div class="transaction-detail-value">
                            <a href="../public/profile.php?id=${data.seller_id}" class="user-link">
                                ${data.seller_username}
                            </a>
                        </div>
                    </div>
                `;
            }
            
            if (data.artwork_title) {
                html += `
                    <div class="transaction-detail-row">
                        <div class="transaction-detail-label">Работа</div>
                        <div class="transaction-detail-value">
                            <a href="../public/artwork.php?id=${data.artwork_id}" class="artwork-link">
                                ${data.artwork_title}
                            </a>
                        </div>
                    </div>
                `;
            }
            
            details.innerHTML = html;
            document.getElementById('adminTransactionModal').style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('adminTransactionDetails').innerHTML = `
                <div class="admin-empty-state">
                    <p>Ошибка при загрузке данных</p>
                </div>
            `;
        });
}

function adminCloseModal() {
    document.getElementById('adminTransactionModal').style.display = 'none';
}

// Закрытие модального окна при клике вне его
window.addEventListener('click', function(event) {
    const modal = document.getElementById('adminTransactionModal');
    if (event.target === modal) {
        adminCloseModal();
    }
});

// Закрытие модального окна при нажатии ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        adminCloseModal();
    }
});
</script>

