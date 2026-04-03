<?php
// dashboard/my_works.php

require_once '../includes/bootstrap.php';
requireLogin();

$artwork = new Artwork($mysqli);
$works = $artwork->getUserArtworks($_SESSION['user_id']);

// Получаем информацию о подписке
$current_user = getCurrentUser();
$subscription_tier = $current_user['subscription_tier'] ?? 'free';
$limit = $subscription_tier == 'free' ? 10 : 1000;
$remaining = max(0, $limit - count($works));

// Статистика
$total_views = 0;
$total_likes = 0;
$total_comments = 0;
$for_sale = 0;
$total_price = 0;

foreach ($works as $work) {
    $total_views += $work['views'] ?? 0;
    $total_likes += $work['likes_count'] ?? 0;
    $total_comments += $work['comments_count'] ?? 0;
    if ($work['is_for_sale']) {
        $for_sale++;
        $total_price += $work['price'] ?? 0;
    }
}

// Обработка удаления
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    $stmt = $mysqli->prepare("SELECT user_id FROM artworks WHERE id = ?");
    $stmt->bind_param("i", $_POST['delete_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $work = $result->fetch_assoc();
    
    if ($work && ($work['user_id'] == $_SESSION['user_id'] || isAdmin())) {
        $stmt = $mysqli->prepare("DELETE FROM artworks WHERE id = ?");
        $stmt->bind_param("i", $_POST['delete_id']);
        $stmt->execute();
        
        $_SESSION['flash_message'] = 'Работа успешно удалена';
        $_SESSION['flash_type'] = 'success';
        header("Location: my_works.php");
        exit();
    }
}

include '../includes/header.php';
?>

<main class="container dashboard-page" id="my_works">
    <div class="my-works-page-header">
        <div class="header-content">
            <h1><i class="fas fa-palette"></i> Мои работы</h1>
            <p class="header-subtitle">Управляйте своим портфолио</p>
        </div>
        <div class="header-actions">
            <a href="add_work.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Добавить работу
            </a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> animate-fade-in">
            <i class="fas fa-<?= $_SESSION['flash_type'] == 'success' ? 'check-circle' : 'info-circle' ?>"></i>
            <?= e($_SESSION['flash_message']) ?>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php 
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        ?>
    <?php endif; ?>
    
    <div class="my-works-page-content">
        <!-- Статистика -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?= count($works) ?></div>
                    <div class="stat-label">Всего работ</div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= min(100, (count($works) / $limit) * 100) ?>%"></div>
                        </div>
                        <div class="progress-text">
                            <?= $remaining ?> из <?= $limit ?> доступно
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?= number_format($total_views) ?></div>
                    <div class="stat-label">Всего просмотров</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?= number_format($total_likes) ?></div>
                    <div class="stat-label">Всего лайков</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?= $for_sale ?></div>
                    <div class="stat-label">На продаже</div>
                    <?php if ($total_price > 0): ?>
                        <div class="stat-subtext"><?= number_format($total_price, 2, '.', ' ') ?> ₽</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Контент -->
        <div class="content-card">
            <div class="content-header">
                <h3><i class="fas fa-table"></i> Список работ</h3>
                <div class="content-actions">
                    <div class="view-toggle">
                        <button class="view-btn active" data-view="grid" title="Сетка">
                            <i class="fas fa-th-large"></i>
                        </button>
                        <button class="view-btn" data-view="list" title="Список">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Поиск работ..." id="searchInput">
                    </div>
                </div>
            </div>
            
            <?php if (empty($works)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-paint-brush"></i>
                    </div>
                    <h4>Портфолио пусто</h4>
                    <p>Добавьте свою первую работу и начните делиться творчеством с миром</p>
                    <a href="add_work.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Добавить первую работу
                    </a>
                </div>
            <?php else: ?>
                <!-- Сетка -->
                <div class="works-grid active" id="gridView">
                    <?php foreach ($works as $work): ?>
                        <div class="work-card" data-id="<?= e($work['id']) ?>">
                            <div class="work-image">
                                <img src="<?= e($work['image_url']) ?>" alt="<?= e($work['title']) ?>"
                                     onerror="this.src='../assets/images/default-artwork.jpg'">
                                <div class="work-overlay">
                                    <div class="work-actions">
                                        <a href="edit_work.php?id=<?= e($work['id']) ?>" 
                                           class="btn-action btn-edit"
                                           title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../public/artwork.php?id=<?= e($work['id']) ?>" 
                                           class="btn-action btn-view"
                                           target="_blank"
                                           title="Просмотреть">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" 
                                              class="delete-form"
                                              onsubmit="return confirmDelete(this, '<?= e(addslashes($work['title'])) ?>')">
                                            <input type="hidden" name="delete_id" value="<?= e($work['id']) ?>">
                                            <button type="submit" class="btn-action btn-delete" title="Удалить">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="work-stats-overlay">
                                    <span class="stat">
                                        <i class="fas fa-eye"></i> <?= e($work['views'] ?? 0) ?>
                                    </span>
                                    <span class="stat">
                                        <i class="fas fa-heart"></i> <?= e($work['likes_count'] ?? 0) ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="work-content">
                                <h4 class="work-title">
                                    <a href="../public/artwork.php?id=<?= e($work['id']) ?>" target="_blank">
                                        <?= e($work['title']) ?>
                                    </a>
                                </h4>
                                
                                <div class="work-meta">
                                    <span class="category">
                                        <i class="fas fa-tag"></i> <?= e($work['category'] ?: 'Без категории') ?>
                                    </span>
                                    <span class="date">
                                        <i class="fas fa-calendar"></i> <?= date('d.m.Y', strtotime($work['created_at'])) ?>
                                    </span>
                                </div>
                                
                                <div class="work-status">
                                    <?php if (!$work['is_published']): ?>
                                        <span class="status-badge status-draft">
                                            <i class="fas fa-file-alt"></i> Черновик
                                        </span>
                                    <?php elseif ($work['is_for_sale']): ?>
                                        <span class="status-badge status-sale">
                                            <i class="fas fa-shopping-cart"></i> На продаже
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-published">
                                            <i class="fas fa-globe"></i> Опубликовано
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($work['is_for_exchange']): ?>
                                        <span class="status-badge status-exchange">
                                            <i class="fas fa-exchange-alt"></i> Обмен
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($work['is_for_sale'] && $work['price']): ?>
                                        <div class="work-price"><?= number_format($work['price'], 2, '.', ' ') ?> ₽</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Таблица -->
                <div class="works-table" id="listView">
                    <table>
                        <thead>
                            <tr>
                                <th>Изображение</th>
                                <th>Название</th>
                                <th>Категория</th>
                                <th>Статистика</th>
                                <th>Статус</th>
                                <th>Дата</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($works as $work): ?>
                                <tr>
                                    <td class="work-image-cell">
                                        <img src="<?= e($work['image_url']) ?>" alt="<?= e($work['title']) ?>"
                                             onerror="this.src='../assets/images/default-artwork.jpg'">
                                    </td>
                                    <td class="work-title-cell">
                                        <a href="../public/artwork.php?id=<?= e($work['id']) ?>" target="_blank">
                                            <?= e($work['title']) ?>
                                        </a>
                                    </td>
                                    <td class="work-category-cell">
                                        <?= e($work['category'] ?: 'Без категории') ?>
                                    </td>
                                    <td class="work-stats-cell">
                                        <div class="mini-stats">
                                            <span class="mini-stat" title="Просмотры">
                                                <i class="fas fa-eye"></i> <?= e($work['views'] ?? 0) ?>
                                            </span>
                                            <span class="mini-stat" title="Лайки">
                                                <i class="fas fa-heart"></i> <?= e($work['likes_count'] ?? 0) ?>
                                            </span>
                                            <span class="mini-stat" title="Комментарии">
                                                <i class="fas fa-comment"></i> <?= e($work['comments_count'] ?? 0) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="work-status-cell">
                                        <div class="status-badges">
                                            <?php if (!$work['is_published']): ?>
                                                <span class="status-badge status-draft">Черновик</span>
                                            <?php elseif ($work['is_for_sale']): ?>
                                                <span class="status-badge status-sale">На продаже</span>
                                            <?php else: ?>
                                                <span class="status-badge status-published">Опубликовано</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="work-date-cell">
                                        <?= date('d.m.Y', strtotime($work['created_at'])) ?>
                                    </td>
                                    <td class="work-actions-cell">
                                        <div class="action-buttons">
                                            <a href="edit_work.php?id=<?= e($work['id']) ?>" 
                                               class="btn-action btn-edit"
                                               title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="../public/artwork.php?id=<?= e($work['id']) ?>" 
                                               class="btn-action btn-view"
                                               target="_blank"
                                               title="Просмотреть">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <form method="POST" 
                                                  class="delete-form"
                                                  onsubmit="return confirmDelete(this, '<?= e(addslashes($work['title'])) ?>')">
                                                <input type="hidden" name="delete_id" value="<?= e($work['id']) ?>">
                                                <button type="submit" class="btn-action btn-delete" title="Удалить">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Пагинация -->
                <div class="pagination">
                    <div class="pagination-info">
                        Показано <?= count($works) ?> из <?= count($works) ?> работ
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
// Переключение видов
document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const view = this.dataset.view;
        
        // Обновляем активную кнопку
        document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        // Переключаем виды
        document.getElementById('gridView').classList.remove('active');
        document.getElementById('listView').classList.remove('active');
        document.getElementById(view === 'grid' ? 'gridView' : 'listView').classList.add('active');
    });
});

// Поиск
const searchInput = document.getElementById('searchInput');
searchInput.addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const activeView = document.querySelector('.view-btn.active').dataset.view;
    const container = activeView === 'grid' ? 
        document.getElementById('gridView') : 
        document.getElementById('listView');
    
    if (activeView === 'grid') {
        // Поиск в сетке
        const cards = container.querySelectorAll('.work-card');
        cards.forEach(card => {
            const title = card.querySelector('.work-title a').textContent.toLowerCase();
            const category = card.querySelector('.category').textContent.toLowerCase();
            
            if (title.includes(searchTerm) || category.includes(searchTerm)) {
                card.style.display = 'block';
                setTimeout(() => card.classList.add('visible'), 10);
            } else {
                card.style.display = 'none';
                card.classList.remove('visible');
            }
        });
    } else {
        // Поиск в таблице
        const rows = container.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const title = row.querySelector('.work-title-cell a').textContent.toLowerCase();
            const category = row.querySelector('.work-category-cell').textContent.toLowerCase();
            
            if (title.includes(searchTerm) || category.includes(searchTerm)) {
                row.style.display = '';
                setTimeout(() => row.classList.add('visible'), 10);
            } else {
                row.style.display = 'none';
                row.classList.remove('visible');
            }
        });
    }
});

// Подтверждение удаления
function confirmDelete(form, title) {
    if (confirm(`Вы уверены, что хотите удалить работу "${title}"?`)) {
        // Показываем индикатор загрузки
        const deleteBtn = form.querySelector('.btn-delete');
        const originalHTML = deleteBtn.innerHTML;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        deleteBtn.disabled = true;
        
        setTimeout(() => {
            deleteBtn.innerHTML = originalHTML;
            deleteBtn.disabled = false;
        }, 3000);
        
        return true;
    }
    return false;
}

// Сортировка карточек (опционально)
document.querySelectorAll('.work-card').forEach(card => {
    card.addEventListener('click', function(e) {
        if (!e.target.closest('.work-actions') && !e.target.closest('a')) {
            this.classList.toggle('selected');
        }
    });
});

// Анимация появления
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.work-card, .stat-card');
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.classList.add('visible');
        }, index * 50);
    });
});
</script>


