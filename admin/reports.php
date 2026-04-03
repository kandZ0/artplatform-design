<?php
// admin/reports.php

require_once '../includes/bootstrap.php';
requireAdmin();

// Фильтры по дате
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$report_type = $_GET['report'] ?? 'daily';

// Подготовка отчетов
$reports = [];
$report_title = '';
$columns = [];

switch ($report_type) {
    case 'daily':
        $report_title = 'Ежедневные продажи';
        $columns = ['Дата', 'Количество транзакций', 'Общая сумма', 'Комиссия'];
        
        $query = "
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as transaction_count,
                SUM(amount) as total_amount,
                SUM(platform_fee) as total_fees
            FROM transactions
            WHERE created_at BETWEEN ? AND ? AND status = 'completed'
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ";
        $stmt = $mysqli->prepare($query);
        if ($stmt) {
            $date_to_full = $date_to . ' 23:59:59';
            $stmt->bind_param("ss", $date_from, $date_to_full);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $reports[] = $row;
            }
        }
        break;
        
    case 'users':
        $report_title = 'Регистрация пользователей';
        $columns = ['Дата', 'Новые пользователи', 'Премиум', '% Премиум'];
        
        $query = "
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as user_count,
                SUM(CASE WHEN subscription_tier != 'free' THEN 1 ELSE 0 END) as premium_count
            FROM users
            WHERE created_at BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ";
        $stmt = $mysqli->prepare($query);
        if ($stmt) {
            $date_to_full = $date_to . ' 23:59:59';
            $stmt->bind_param("ss", $date_from, $date_to_full);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $reports[] = $row;
            }
        }
        break;
        
    case 'works':
        $report_title = 'Статистика работ';
        $columns = ['Категория', 'Количество работ', 'Просмотры', 'На продаже'];
        
        $query = "
            SELECT 
                category,
                COUNT(*) as work_count,
                SUM(views) as total_views,
                SUM(CASE WHEN is_for_sale = 1 THEN 1 ELSE 0 END) as for_sale_count
            FROM artworks
            WHERE created_at BETWEEN ? AND ? AND is_published = 1
            GROUP BY category
            ORDER BY work_count DESC
        ";
        $stmt = $mysqli->prepare($query);
        if ($stmt) {
            $date_to_full = $date_to . ' 23:59:59';
            $stmt->bind_param("ss", $date_from, $date_to_full);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $reports[] = $row;
            }
        }
        break;
        
    case 'finances':
        $report_title = 'Финансовый отчет';
        $columns = ['Тип транзакции', 'Количество', 'Общая сумма', 'Средний чек'];
        
        $query = "
            SELECT 
                type,
                COUNT(*) as count,
                SUM(amount) as total_amount,
                AVG(amount) as avg_amount
            FROM transactions
            WHERE created_at BETWEEN ? AND ? AND status = 'completed'
            GROUP BY type
            ORDER BY total_amount DESC
        ";
        $stmt = $mysqli->prepare($query);
        if ($stmt) {
            $date_to_full = $date_to . ' 23:59:59';
            $stmt->bind_param("ss", $date_from, $date_to_full);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $reports[] = $row;
            }
        }
        break;
}

// Подсчет итогов
$totals = [];
if (!empty($reports)) {
    switch ($report_type) {
        case 'daily':
            $totals = [
                'transaction_count' => array_sum(array_column($reports, 'transaction_count')),
                'total_amount' => array_sum(array_column($reports, 'total_amount')),
                'total_fees' => array_sum(array_column($reports, 'total_fees'))
            ];
            break;
        case 'users':
            $totals = [
                'user_count' => array_sum(array_column($reports, 'user_count')),
                'premium_count' => array_sum(array_column($reports, 'premium_count'))
            ];
            break;
        case 'works':
            $totals = [
                'work_count' => array_sum(array_column($reports, 'work_count')),
                'total_views' => array_sum(array_column($reports, 'total_views')),
                'for_sale_count' => array_sum(array_column($reports, 'for_sale_count'))
            ];
            break;
        case 'finances':
            $totals = [
                'count' => array_sum(array_column($reports, 'count')),
                'total_amount' => array_sum(array_column($reports, 'total_amount'))
            ];
            break;
    }
}

// Добавляем CSS
$css = '
<link rel="stylesheet" href="../assets/css/pages/_admin-styles.css">
<style>
.report-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-6);
    padding-bottom: var(--space-4);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.report-title {
    color: var(--panel-text);
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0;
}

.report-period {
    color: var(--panel-text-secondary);
    font-size: 0.875rem;
}

.report-totals {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.report-total-card {
    background: linear-gradient(145deg, rgba(26, 26, 46, 0.8), rgba(30, 30, 50, 0.6));
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: var(--radius-lg);
    padding: var(--space-4);
    text-align: center;
}

.report-total-label {
    color: var(--panel-text-secondary);
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: var(--space-2);
}

.report-total-value {
    color: var(--panel-text);
    font-size: 1.5rem;
    font-weight: 700;
}

.report-actions {
    display: flex;
    gap: var(--space-3);
    margin-top: var(--space-4);
    justify-content: center;
}

.report-chart {
    height: 300px;
    background: rgba(255, 255, 255, 0.02);
    border-radius: var(--radius-lg);
    margin-bottom: var(--space-6);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--panel-text-secondary);
    font-style: italic;
}

.chart-placeholder {
    text-align: center;
}

.chart-placeholder i {
    font-size: 3rem;
    opacity: 0.2;
    margin-bottom: var(--space-3);
}
</style>
';

include '../includes/header.php';
echo $css;
?>

<main class="admin-page">
    <div class="admin-container">
        <div class="admin-header">
            <h1>Аналитика и отчеты</h1>
            <p>Статистика и аналитика по всем аспектам работы платформы</p>
        </div>

        <!-- Фильтры отчетов -->
        <div class="admin-filters">
            <form method="GET" class="admin-filter-form">
                <div class="admin-filter-row">
                    <div class="admin-form-group">
                        <label>Тип отчета</label>
                        <select name="report" class="admin-form-control" onchange="this.form.submit()">
                            <option value="daily" <?= $report_type == 'daily' ? 'selected' : '' ?>>Ежедневные продажи</option>
                            <option value="users" <?= $report_type == 'users' ? 'selected' : '' ?>>Пользователи</option>
                            <option value="works" <?= $report_type == 'works' ? 'selected' : '' ?>>Работы</option>
                            <option value="finances" <?= $report_type == 'finances' ? 'selected' : '' ?>>Финансы</option>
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
                    
                    <div class="admin-form-group admin-d-flex admin-align-items-end">
                        <button type="submit" class="admin-btn admin-btn-primary">
                            <span>📊</span> Сформировать
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Заголовок отчета -->
        <div class="report-header">
            <h2 class="report-title"><?= e($report_title) ?></h2>
            <div class="report-period">
                Период: <?= date('d.m.Y', strtotime($date_from)) ?> - <?= date('d.m.Y', strtotime($date_to)) ?>
            </div>
        </div>

        <!-- Итоги -->
        <?php if (!empty($totals)): ?>
            <div class="report-totals">
                <?php if ($report_type == 'daily'): ?>
                    <div class="report-total-card">
                        <div class="report-total-label">Всего транзакций</div>
                        <div class="report-total-value"><?= e($totals['transaction_count']) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">Общая сумма</div>
                        <div class="report-total-value"><?= e(number_format($totals['total_amount'], 2)) ?> ₽</div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">Комиссия</div>
                        <div class="report-total-value"><?= e(number_format($totals['total_fees'], 2)) ?> ₽</div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">Средний чек</div>
                        <div class="report-total-value">
                            <?= e($totals['transaction_count'] > 0 ? number_format($totals['total_amount'] / $totals['transaction_count'], 2) : 0) ?> ₽
                        </div>
                    </div>
                <?php elseif ($report_type == 'users'): ?>
                    <div class="report-total-card">
                        <div class="report-total-label">Всего пользователей</div>
                        <div class="report-total-value"><?= e($totals['user_count']) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">Премиум</div>
                        <div class="report-total-value"><?= e($totals['premium_count']) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">% Премиум</div>
                        <div class="report-total-value">
                            <?= e($totals['user_count'] > 0 ? round(($totals['premium_count'] / $totals['user_count']) * 100, 2) : 0) ?>%
                        </div>
                    </div>
                <?php elseif ($report_type == 'works'): ?>
                    <div class="report-total-card">
                        <div class="report-total-label">Всего работ</div>
                        <div class="report-total-value"><?= e($totals['work_count']) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">Просмотры</div>
                        <div class="report-total-value"><?= e(number_format($totals['total_views'])) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">На продаже</div>
                        <div class="report-total-value"><?= e($totals['for_sale_count']) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">% на продаже</div>
                        <div class="report-total-value">
                            <?= e($totals['work_count'] > 0 ? round(($totals['for_sale_count'] / $totals['work_count']) * 100, 2) : 0) ?>%
                        </div>
                    </div>
                <?php elseif ($report_type == 'finances'): ?>
                    <div class="report-total-card">
                        <div class="report-total-label">Всего транзакций</div>
                        <div class="report-total-value"><?= e($totals['count']) ?></div>
                    </div>
                    <div class="report-total-card">
                        <div class="report-total-label">Общая сумма</div>
                        <div class="report-total-value"><?= e(number_format($totals['total_amount'], 2)) ?> ₽</div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- График -->
        <div class="report-chart">
            <div class="chart-placeholder">
                <i>📈</i>
                <p>Для отображения графика подключите библиотеку Chart.js</p>
                <small>Пример: &lt;script src="https://cdn.jsdelivr.net/npm/chart.js"&gt;&lt;/script&gt;</small>
            </div>
        </div>

        <!-- Таблица отчета -->
        <div class="admin-table-container">
            <?php if (empty($reports)): ?>
                <div class="admin-empty-state">
                    <p>Нет данных за выбранный период</p>
                </div>
            <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <th><?= e($column) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <?php if ($report_type == 'daily'): ?>
                                    <td><strong><?= date('d.m.Y', strtotime($report['date'])) ?></strong></td>
                                    <td><?= e($report['transaction_count']) ?></td>
                                    <td><strong><?= e(number_format($report['total_amount'], 2)) ?> ₽</strong></td>
                                    <td><?= e(number_format($report['total_fees'], 2)) ?> ₽</td>
                                <?php elseif ($report_type == 'users'): ?>
                                    <td><strong><?= date('d.m.Y', strtotime($report['date'])) ?></strong></td>
                                    <td><?= e($report['user_count']) ?></td>
                                    <td><?= e($report['premium_count']) ?></td>
                                    <td>
                                        <?= e($report['user_count'] > 0 ? round(($report['premium_count'] / $report['user_count']) * 100, 2) : 0) ?>%
                                    </td>
                                <?php elseif ($report_type == 'works'): ?>
                                    <td><strong><?= e($report['category'] ?: 'Без категории') ?></strong></td>
                                    <td><?= e($report['work_count']) ?></td>
                                    <td><?= e(number_format($report['total_views'])) ?></td>
                                    <td><?= e($report['for_sale_count']) ?></td>
                                <?php elseif ($report_type == 'finances'): ?>
                                    <td><strong><?= e(ucfirst($report['type'])) ?></strong></td>
                                    <td><?= e($report['count']) ?></td>
                                    <td><strong><?= e(number_format($report['total_amount'], 2)) ?> ₽</strong></td>
                                    <td><?= e(number_format(round($report['avg_amount'] ?? 0, 2), 2)) ?> ₽</td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Действия с отчетом -->
        <?php if (!empty($reports)): ?>
            <div class="report-actions">
                <button type="button" class="admin-btn admin-btn-secondary" onclick="window.print()">
                    <span>🖨️</span> Печать
                </button>
                <button type="button" class="admin-btn admin-btn-primary" onclick="exportReport()">
                    <span>📥</span> Экспорт CSV
                </button>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function exportReport() {
    // Здесь можно реализовать экспорт в CSV
    alert('Экспорт в CSV будет реализован в следующей версии');
}

// Автоматическое обновление отчета при изменении дат
document.querySelectorAll('input[type="date"]').forEach(input => {
    input.addEventListener('change', function() {
        this.form.submit();
    });
});

// Печать отчета
window.addEventListener('beforeprint', function() {
    // Можно добавить стили для печати
    document.body.classList.add('printing');
});

window.addEventListener('afterprint', function() {
    document.body.classList.remove('printing');
});
</script>

