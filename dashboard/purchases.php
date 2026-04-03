<?php
// dashboard/purchases.php

require_once '../includes/bootstrap.php';

if (!isLoggedIn()) {
    redirect('../public/login.php');
}

$current_user = getCurrentUser();
$transaction = new Transaction($mysqli);
$artwork = new Artwork($mysqli);

// Получаем только покупки работ (исключаем подписки)
$filters = [
    'user_id' => $current_user['id'],
    'type' => 'sale'
];

$transactions = $transaction->getTransactions($filters, 50, 0);

// Получаем информацию о работах для каждой транзакции
$purchased_artworks = [];
foreach ($transactions as $transaction_item) {
    if ($transaction_item['artwork_id']) {
        $artwork_data = $artwork->getArtwork($transaction_item['artwork_id']);
        if ($artwork_data) {
            $purchased_artworks[] = [
                'transaction' => $transaction_item,
                'artwork' => $artwork_data,
                'seller' => [
                    'username' => $transaction_item['seller_username'],
                    'id' => $transaction_item['seller_id']
                ]
            ];
        }
    }
}

$page_title = 'Мои покупки';
include '../includes/header.php';
?>

<main class="purchases-main">
    <div class="purchases-container container">
        <!-- Заголовок -->
        <div class="purchases-header">
            <div class="purchases-header-content">
                <h1 class="purchases-title gradient-text">
                    <i class="fas fa-shopping-bag purchases-title-icon"></i>
                    Мои покупки
                </h1>
                <p class="purchases-subtitle text-muted">
                    Все приобретенные вами работы на платформе
                </p>
            </div>
            
            <!-- Статистика -->
            <div class="purchases-stats">
                <div class="purchases-stat-card purchases-stat-total">
                    <div class="purchases-stat-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="purchases-stat-info">
                        <span class="purchases-stat-label">Всего покупок</span>
                        <span class="purchases-stat-value"><?= count($purchased_artworks) ?></span>
                    </div>
                </div>
                
                <div class="purchases-stat-card purchases-stat-spent">
                    <div class="purchases-stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="purchases-stat-info">
                        <span class="purchases-stat-label">Общая сумма</span>
                        <span class="purchases-stat-value">
                            <?= number_format(array_sum(array_map(function($item) {
                                return $item['transaction']['amount'];
                            }, $purchased_artworks)), 0, ',', ' ') ?> ₽
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Контент -->
        <div class="purchases-content">
            <?php if (empty($purchased_artworks)): ?>
                <!-- Пустое состояние -->
                <div class="purchases-empty-state">
                    <div class="purchases-empty-icon">
                        <i class="fas fa-shopping-bag fa-3x"></i>
                        <div class="purchases-empty-glow"></div>
                    </div>
                    <h3 class="purchases-empty-title">У вас еще нет покупок</h3>
                    <p class="purchases-empty-text text-muted">
                        Начните исследовать галерею и найдите работы, которые вас вдохновляют
                    </p>
                    <a href="../public/gallery.php" class="btn btn-primary purchases-empty-btn cosmic-gradient">
                        <i class="fas fa-images me-2"></i>
                        Перейти в галерею
                    </a>
                </div>
            <?php else: ?>
                <!-- Список покупок -->
                <div class="purchases-list">
                    <?php foreach ($purchased_artworks as $purchase): 
                        $transaction = $purchase['transaction'];
                        $artwork = $purchase['artwork'];
                        $seller = $purchase['seller'];
                    ?>
                        <div class="purchases-item purchases-item-animate">
                            <!-- Карточка покупки -->
                            <div class="purchases-card">
                                <!-- Изображение работы -->
                                <div class="purchases-item-image">
                                    <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                       class="purchases-image-link">
                                        <img src="<?= e(getDisplayPath($artwork['image_url'])) ?>" 
                                             alt="<?= e($artwork['title']) ?>" 
                                             class="purchases-img">
                                        <div class="purchases-image-overlay">
                                            <i class="fas fa-expand"></i>
                                        </div>
                                    </a>
                                </div>
                                
                                <!-- Информация о покупке -->
                                <div class="purchases-item-info">
                                    <div class="purchases-item-header">
                                        <h3 class="purchases-item-title">
                                            <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                               class="purchases-item-title-link">
                                                <?= e($artwork['title']) ?>
                                            </a>
                                        </h3>
                                        
                                        <div class="purchases-item-price">
                                            <span class="purchases-price-amount"><?= number_format($transaction['amount'], 0, ',', ' ') ?></span>
                                            <span class="purchases-price-currency">₽</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Информация о продавце -->
                                    <div class="purchases-item-seller">
                                        <div class="purchases-seller-info">
                                            <span class="purchases-seller-label">Продавец:</span>
                                            <a href="../public/profile.php?id=<?= e($seller['id']) ?>" 
                                               class="purchases-seller-link">
                                                <?= e($seller['username']) ?>
                                            </a>
                                        </div>
                                        
                                        <div class="purchases-item-date">
                                            <i class="fas fa-calendar-alt purchases-date-icon"></i>
                                            <span class="purchases-date-text">
                                                <?= formatDate($transaction['created_at']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Детали транзакции -->
                                    <div class="purchases-item-details">
                                        <div class="purchases-detail-item">
                                            <span class="purchases-detail-label">ID транзакции:</span>
                                            <span class="purchases-detail-value">#<?= e($transaction['id']) ?></span>
                                        </div>
                                        <div class="purchases-detail-item">
                                            <span class="purchases-detail-label">Комиссия платформы:</span>
                                            <span class="purchases-detail-value text-danger">
                                                <?= number_format($transaction['platform_fee'], 0, ',', ' ') ?> ₽
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Действия -->
                                    <div class="purchases-item-actions">
                                        <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                           class="btn btn-outline-space purchases-action-btn">
                                            <i class="fas fa-eye me-2"></i>
                                            Посмотреть работу
                                        </a>
                                        
                                        <a href="../dashboard/messages.php?user_id=<?= e($seller['id']) ?>" 
                                           class="btn btn-primary purchases-action-btn">
                                            <i class="fas fa-paper-plane me-2"></i>
                                            Написать продавцу
                                        </a>
                                        
                                        <button class="btn btn-outline-danger purchases-action-btn purchases-download-btn" 
                                                data-artwork-id="<?= e($artwork['id']) ?>">
                                            <i class="fas fa-download me-2"></i>
                                            Скачать
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Статус -->
                            <div class="purchases-item-status">
                                <span class="purchases-status-badge purchases-status-completed">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Оплачено
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Пагинация -->
                <div class="purchases-pagination">
                    <button class="purchases-pagination-btn purchases-pagination-prev" disabled>
                        <i class="fas fa-chevron-left"></i>
                        Назад
                    </button>
                    
                    <div class="purchases-pagination-pages">
                        <span class="purchases-page-active">1</span>
                        <span class="purchases-page">2</span>
                        <span class="purchases-page">3</span>
                    </div>
                    
                    <button class="purchases-pagination-btn purchases-pagination-next">
                        Вперед
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Сайдбар фильтров (для будущего расширения) -->
        <div class="purchases-sidebar">
            <div class="purchases-filter-card">
                <h4 class="purchases-filter-title">
                    <i class="fas fa-filter me-2"></i>
                    Фильтры
                </h4>
                
                <div class="purchases-filter-group">
                    <label class="purchases-filter-label">Сортировка</label>
                    <select class="purchases-filter-select">
                        <option value="date_desc">По дате (новые)</option>
                        <option value="date_asc">По дате (старые)</option>
                        <option value="price_desc">По цене (дорогие)</option>
                        <option value="price_asc">По цене (дешевые)</option>
                    </select>
                </div>
                
                <div class="purchases-filter-group">
                    <label class="purchases-filter-label">Год</label>
                    <select class="purchases-filter-select">
                        <option value="">Все годы</option>
                        <option value="2024">2024</option>
                        <option value="2023">2023</option>
                        <option value="2022">2022</option>
                    </select>
                </div>
                
                <button class="purchases-filter-apply btn btn-primary w-100">
                    Применить фильтры
                </button>
                
                <button class="purchases-filter-reset btn btn-outline-space w-100 mt-2">
                    Сбросить фильтры
                </button>
            </div>
        </div>
    </div>
</main>


<script>
document.addEventListener('DOMContentLoaded', function() {
    // Кнопка скачивания
    document.querySelectorAll('.purchases-download-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const artworkId = this.dataset.artworkId;
            
            // Здесь будет запрос на скачивание
            fetch(`../api/download_purchase.php?id=${artworkId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Файл готов к скачиванию', 'success');
                        
                        // Создаем временную ссылку для скачивания
                        if (data.download_url) {
                            const link = document.createElement('a');
                            link.href = data.download_url;
                            link.download = data.filename;
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                    } else {
                        showNotification(data.message || 'Ошибка скачивания', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Ошибка сети', 'error');
                });
        });
    });
    
    // Функция показа уведомлений
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `purchases-notification purchases-notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 
                              type === 'error' ? 'exclamation-circle' : 
                              'info-circle'}"></i>
            <span>${message}</span>
        `;
        
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--space-card);
            color: var(--starlight);
            padding: 15px 20px;
            border-radius: var(--radius-md);
            border: 1px solid ${type === 'success' ? 'var(--plasma-green)' : 
                              type === 'error' ? 'var(--danger)' : 
                              'var(--cosmic-blue)'};
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            animation: purchases-notification-slide-in 0.3s ease forwards;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'purchases-notification-slide-out 0.3s ease forwards';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }, 3000);
    }
    
    // Стили для анимации уведомлений
    const style = document.createElement('style');
    style.textContent = `
        @keyframes purchases-notification-slide-in {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes purchases-notification-slide-out {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(100px);
            }
        }
    `;
    document.head.appendChild(style);
    
    // Фильтрация
    const filterSelect = document.querySelector('.purchases-filter-select');
    const filterApply = document.querySelector('.purchases-filter-apply');
    const filterReset = document.querySelector('.purchases-filter-reset');
    
    if (filterApply) {
        filterApply.addEventListener('click', function() {
            const sortValue = document.querySelector('.purchases-filter-select').value;
            // Здесь будет логика фильтрации
            showNotification('Фильтры применены', 'info');
        });
    }
    
    if (filterReset) {
        filterReset.addEventListener('click', function() {
            document.querySelectorAll('.purchases-filter-select').forEach(select => {
                select.value = '';
            });
            showNotification('Фильтры сброшены', 'info');
        });
    }
});
</script>