<?php
// dashboard/favorites.php

require_once '../includes/bootstrap.php';

if (!isLoggedIn()) {
    redirect('../public/login.php');
}

$current_user = getCurrentUser();
$artwork = new Artwork($mysqli);

// Получаем лайкнутые работы пользователя
$stmt = $mysqli->prepare("
    SELECT a.*, u.username, u.avatar, u.subscription_tier,
           COUNT(DISTINCT l2.id) as likes_count,
           COUNT(DISTINCT c.id) as comments_count
    FROM likes l
    JOIN artworks a ON l.artwork_id = a.id
    JOIN users u ON a.user_id = u.id
    LEFT JOIN likes l2 ON a.id = l2.artwork_id
    LEFT JOIN comments c ON a.id = c.artwork_id
    WHERE l.user_id = ? AND a.is_published = 1
    GROUP BY a.id
    ORDER BY l.created_at DESC
");

$stmt->bind_param("i", $current_user['id']);
$stmt->execute();
$result = $stmt->get_result();

$favorite_artworks = [];
while ($row = $result->fetch_assoc()) {
    $favorite_artworks[] = $row;
}

$page_title = 'Избранное';
include '../includes/header.php';
?>

<main class="favorite-main">
    <div class="favorite-container container">
        <!-- Заголовок -->
        <div class="favorite-header">
            <div class="favorite-header-content">
                <h1 class="favorite-title gradient-text">
                    <i class="fas fa-heart favorite-title-icon"></i>
                    Избранное
                </h1>
                <p class="favorite-subtitle text-muted">
                    Работы, которые вам понравились
                </p>
            </div>
            
            <!-- Статистика -->
            <div class="favorite-stats">
                <div class="favorite-stat-card favorite-stat-total">
                    <div class="favorite-stat-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="favorite-stat-info">
                        <span class="favorite-stat-label">Всего в избранном</span>
                        <span class="favorite-stat-value"><?= count($favorite_artworks) ?></span>
                    </div>
                </div>
                
                <div class="favorite-stat-card favorite-stat-artists">
                    <div class="favorite-stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="favorite-stat-info">
                        <span class="favorite-stat-label">Уникальных авторов</span>
                        <span class="favorite-stat-value">
                            <?= count(array_unique(array_column($favorite_artworks, 'user_id'))) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Контент -->
        <div class="favorite-content">
            <?php if (empty($favorite_artworks)): ?>
                <!-- Пустое состояние -->
                <div class="favorite-empty-state">
                    <div class="favorite-empty-icon">
                        <i class="fas fa-heart fa-3x"></i>
                        <div class="favorite-empty-glow"></div>
                    </div>
                    <h3 class="favorite-empty-title">Избранное пусто</h3>
                    <p class="favorite-empty-text text-muted">
                        Добавляйте работы в избранное, чтобы не потерять их
                    </p>
                    <a href="../public/gallery.php" class="btn btn-primary favorite-empty-btn cosmic-gradient">
                        <i class="fas fa-images me-2"></i>
                        Исследовать галерею
                    </a>
                </div>
            <?php else: ?>
                <!-- Фильтры -->
                <div class="favorite-filters">
                    <div class="favorite-filter-group">
                        <button class="favorite-filter-btn active" data-filter="all">
                            Все работы
                        </button>
                        <button class="favorite-filter-btn" data-filter="for_sale">
                            В продаже
                        </button>
                        <button class="favorite-filter-btn" data-filter="digital_art">
                            Цифровое искусство
                        </button>
                        <button class="favorite-filter-btn" data-filter="illustration">
                            Иллюстрации
                        </button>
                    </div>
                    
                    <div class="favorite-sort">
                        <select class="favorite-sort-select">
                            <option value="recent">Сначала новые</option>
                            <option value="oldest">Сначала старые</option>
                            <option value="popular">По популярности</option>
                            <option value="price_high">Дорогие</option>
                            <option value="price_low">Дешевые</option>
                        </select>
                    </div>
                </div>
                
                <!-- Список избранного -->
                <div class="favorite-grid">
                    <?php foreach ($favorite_artworks as $artwork): ?>
                        <div class="favorite-card favorite-card-animate" 
                             data-category="<?= e($artwork['category'] ?? 'other') ?>"
                             data-for-sale="<?= $artwork['is_for_sale'] ?>">
                            <!-- Карточка работы -->
                            <div class="favorite-card-inner">
                                <!-- Изображение -->
                                <div class="favorite-card-image">
                                    <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                       class="favorite-image-link">
                                        <img src="<?= e(getDisplayPath($artwork['image_url'])) ?>" 
                                             alt="<?= e($artwork['title']) ?>" 
                                             class="favorite-img">
                                        <div class="favorite-image-overlay">
                                            <i class="fas fa-expand"></i>
                                        </div>
                                    </a>
                                    
                                    <!-- Кнопка удаления из избранного -->
                                    <button class="favorite-remove-btn" 
                                            data-artwork-id="<?= e($artwork['id']) ?>"
                                            title="Удалить из избранного">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    
                                    <!-- Продается -->
                                    <?php if ($artwork['is_for_sale'] && $artwork['price']): ?>
                                        <div class="favorite-price-badge">
                                            <span class="favorite-price-amount"><?= number_format($artwork['price'], 0, ',', ' ') ?></span>
                                            <span class="favorite-price-currency">₽</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Информация -->
                                <div class="favorite-card-info">
                                    <h3 class="favorite-card-title">
                                        <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                           class="favorite-title-link">
                                            <?= e($artwork['title']) ?>
                                        </a>
                                    </h3>
                                    
                                    <!-- Автор -->
                                    <div class="favorite-card-author">
                                        <a href="../public/profile.php?id=<?= e($artwork['user_id']) ?>" 
                                           class="favorite-author-link">
                                            <?php if ($artwork['avatar']): ?>
                                                <img src="<?= e(getDisplayPath($artwork['avatar'])) ?>" 
                                                     alt="<?= e($artwork['username']) ?>" 
                                                     class="favorite-author-avatar">
                                            <?php else: ?>
                                                <div class="favorite-author-avatar favorite-author-avatar-placeholder">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <span class="favorite-author-name"><?= e($artwork['username']) ?></span>
                                            
                                            <?php if ($artwork['subscription_tier'] != 'free'): ?>
                                                <span class="favorite-author-badge">PRO</span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    
                                    <!-- Статистика -->
                                    <div class="favorite-card-stats">
                                        <div class="favorite-stat-item">
                                            <i class="fas fa-heart"></i>
                                            <span class="favorite-stat-count"><?= e($artwork['likes_count']) ?></span>
                                        </div>
                                        <div class="favorite-stat-item">
                                            <i class="fas fa-comment"></i>
                                            <span class="favorite-stat-count"><?= e($artwork['comments_count']) ?></span>
                                        </div>
                                        <div class="favorite-stat-item">
                                            <i class="fas fa-eye"></i>
                                            <span class="favorite-stat-count"><?= e($artwork['views']) ?></span>
                                        </div>
                                    </div>
                                    
                                    <!-- Теги -->
                                    <?php if ($artwork['tags']): 
                                        $tags = json_decode($artwork['tags']);
                                        if ($tags && count($tags) > 0):
                                    ?>
                                        <div class="favorite-card-tags">
                                            <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                                <a href="../public/gallery.php?search=<?= urlencode($tag) ?>" 
                                                   class="favorite-tag">
                                                    <?= e($tag) ?>
                                                </a>
                                            <?php endforeach; ?>
                                            
                                            <?php if (count($tags) > 3): ?>
                                                <span class="favorite-tag-more">+<?= count($tags) - 3 ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; endif; ?>
                                    
                                    <!-- Действия -->
                                    <div class="favorite-card-actions">
                                        <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                           class="favorite-action-btn favorite-action-view">
                                            <i class="fas fa-eye me-1"></i>
                                            Смотреть
                                        </a>
                                        
                                        <?php if ($artwork['is_for_sale']): ?>
                                            <a href="../public/artwork.php?id=<?= e($artwork['id']) ?>" 
                                               class="favorite-action-btn favorite-action-buy">
                                                <i class="fas fa-shopping-cart me-1"></i>
                                                Купить
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Дата добавления в избранное -->
                            <div class="favorite-card-date">
                                <i class="far fa-calendar favorite-date-icon"></i>
                                <span class="favorite-date-text">Добавлено сегодня</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Загрузка еще -->
                <div class="favorite-load-more">
                    <button class="favorite-load-more-btn">
                        <i class="fas fa-spinner favorite-load-more-spinner" style="display: none;"></i>
                        <span class="favorite-load-more-text">Загрузить еще</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Сайдбар коллекций -->
        <div class="favorite-sidebar">
            <div class="favorite-collections-card">
                <h4 class="favorite-collections-title">
                    <i class="fas fa-folder me-2"></i>
                    Мои коллекции
                </h4>
                
                <div class="favorite-collections-list">
                    <a href="#" class="favorite-collection-item active">
                        <i class="fas fa-heart favorite-collection-icon"></i>
                        <span class="favorite-collection-name">Все избранное</span>
                        <span class="favorite-collection-count"><?= count($favorite_artworks) ?></span>
                    </a>
                    
                    <a href="#" class="favorite-collection-item">
                        <i class="fas fa-paint-brush favorite-collection-icon"></i>
                        <span class="favorite-collection-name">Для вдохновения</span>
                        <span class="favorite-collection-count">12</span>
                    </a>
                    
                    <a href="#" class="favorite-collection-item">
                        <i class="fas fa-shopping-cart favorite-collection-icon"></i>
                        <span class="favorite-collection-name">Хочу купить</span>
                        <span class="favorite-collection-count">3</span>
                    </a>
                    
                    <a href="#" class="favorite-collection-item">
                        <i class="fas fa-palette favorite-collection-icon"></i>
                        <span class="favorite-collection-name">Иллюстрации</span>
                        <span class="favorite-collection-count">8</span>
                    </a>
                </div>
                
                <button class="favorite-collection-add-btn">
                    <i class="fas fa-plus me-2"></i>
                    Новая коллекция
                </button>
            </div>
            
            <!-- Рекомендации -->
            <div class="favorite-recommendations">
                <h5 class="favorite-recommendations-title">
                    <i class="fas fa-lightbulb me-2"></i>
                    Вам может понравиться
                </h5>
                
                <div class="favorite-recommendations-list">
                    <!-- Здесь будут рекомендации -->
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Удаление из избранного
    document.querySelectorAll('.favorite-remove-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const artworkId = this.dataset.artworkId;
            const card = this.closest('.favorite-card');
            
            // Анимация удаления
            card.style.animation = 'favorite-remove-animation 0.3s ease forwards';
            
            // Отправка запроса на сервер
            fetch('../api/remove_favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ artwork_id: artworkId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Удаляем карточку после анимации
                    setTimeout(() => {
                        card.remove();
                        updateStats();
                        showNotification('Удалено из избранного', 'success');
                    }, 300);
                } else {
                    card.style.animation = '';
                    showNotification(data.message || 'Ошибка удаления', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                card.style.animation = '';
                showNotification('Ошибка сети', 'error');
            });
        });
    });
    
    // Фильтрация
    const filterButtons = document.querySelectorAll('.favorite-filter-btn');
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Убираем активный класс у всех кнопок
            filterButtons.forEach(b => b.classList.remove('active'));
            // Добавляем активный класс текущей кнопке
            this.classList.add('active');
            
            const filter = this.dataset.filter;
            filterCards(filter);
        });
    });
    
    // Сортировка
    const sortSelect = document.querySelector('.favorite-sort-select');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            sortCards(this.value);
        });
    }
    
    // Загрузка еще
    const loadMoreBtn = document.querySelector('.favorite-load-more-btn');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function() {
            const spinner = this.querySelector('.favorite-load-more-spinner');
            const text = this.querySelector('.favorite-load-more-text');
            
            spinner.style.display = 'inline-block';
            text.textContent = 'Загрузка...';
            this.disabled = true;
            
            // Симуляция загрузки
            setTimeout(() => {
                spinner.style.display = 'none';
                text.textContent = 'Загрузить еще';
                this.disabled = false;
                showNotification('Загружено 5 новых работ', 'info');
            }, 1500);
        });
    }
    
    // Функция фильтрации карточек
    function filterCards(filter) {
        const cards = document.querySelectorAll('.favorite-card');
        let visibleCount = 0;
        
        cards.forEach(card => {
            const category = card.dataset.category;
            const forSale = card.dataset.forSale === '1';
            
            let showCard = true;
            
            switch(filter) {
                case 'all':
                    showCard = true;
                    break;
                case 'for_sale':
                    showCard = forSale;
                    break;
                case 'digital_art':
                    showCard = category === 'Цифровая живопись' || category === 'digital_art';
                    break;
                case 'illustration':
                    showCard = category === 'Иллюстрация' || category === 'illustration';
                    break;
            }
            
            if (showCard) {
                card.style.display = 'block';
                visibleCount++;
                // Анимация появления
                card.style.animation = 'favorite-slide-up 0.6s ease forwards';
            } else {
                card.style.display = 'none';
            }
        });
        
        // Если ничего не найдено
        if (visibleCount === 0) {
            showNotification('Ничего не найдено', 'warning');
        }
    }
    
    // Функция сортировки карточек
    function sortCards(sortBy) {
        const container = document.querySelector('.favorite-grid');
        const cards = Array.from(document.querySelectorAll('.favorite-card'));
        
        cards.sort((a, b) => {
            switch(sortBy) {
                case 'recent':
                    return 0; // В реальном проекте здесь была бы дата добавления
                case 'oldest':
                    return 0;
                case 'popular':
                    const likesA = parseInt(a.querySelector('.favorite-stat-count').textContent);
                    const likesB = parseInt(b.querySelector('.favorite-stat-count').textContent);
                    return likesB - likesA;
                case 'price_high':
                    const priceA = a.querySelector('.favorite-price-amount')?.textContent || '0';
                    const priceB = b.querySelector('.favorite-price-amount')?.textContent || '0';
                    return parseFloat(priceB.replace(/\s/g, '')) - parseFloat(priceA.replace(/\s/g, ''));
                case 'price_low':
                    const priceA2 = a.querySelector('.favorite-price-amount')?.textContent || '0';
                    const priceB2 = b.querySelector('.favorite-price-amount')?.textContent || '0';
                    return parseFloat(priceA2.replace(/\s/g, '')) - parseFloat(priceB2.replace(/\s/g, ''));
                default:
                    return 0;
            }
        });
        
        // Перезаписываем карточки в новом порядке
        cards.forEach(card => container.appendChild(card));
        showNotification('Сортировка применена', 'info');
    }
    
    // Обновление статистики
    function updateStats() {
        const cards = document.querySelectorAll('.favorite-card');
        const totalCount = document.querySelector('.favorite-stat-total .favorite-stat-value');
        const uniqueAuthors = new Set();
        
        cards.forEach(card => {
            const authorName = card.querySelector('.favorite-author-name').textContent;
            uniqueAuthors.add(authorName);
        });
        
        if (totalCount) {
            totalCount.textContent = cards.length;
        }
        
        const artistsCount = document.querySelector('.favorite-stat-artists .favorite-stat-value');
        if (artistsCount) {
            artistsCount.textContent = uniqueAuthors.size;
        }
    }
    
    // Функция показа уведомлений
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `favorite-notification favorite-notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 
                              type === 'error' ? 'exclamation-circle' : 
                              type === 'warning' ? 'exclamation-triangle' : 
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
                              type === 'warning' ? '#ff6b35' : 
                              'var(--cosmic-blue)'};
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            animation: favorite-notification-slide-in 0.3s ease forwards;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'favorite-notification-slide-out 0.3s ease forwards';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }, 3000);
    }
    
    // Стили для анимаций
    const style = document.createElement('style');
    style.textContent = `
        @keyframes favorite-remove-animation {
            from {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            to {
                opacity: 0;
                transform: translateY(-20px) scale(0.8);
            }
        }
        
        @keyframes favorite-notification-slide-in {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes favorite-notification-slide-out {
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
    
    // Добавление в коллекции
    const collectionItems = document.querySelectorAll('.favorite-collection-item');
    collectionItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            collectionItems.forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            showNotification('Коллекция "' + this.querySelector('.favorite-collection-name').textContent + '" выбрана', 'info');
        });
    });
    
    const addCollectionBtn = document.querySelector('.favorite-collection-add-btn');
    if (addCollectionBtn) {
        addCollectionBtn.addEventListener('click', function() {
            const name = prompt('Введите название новой коллекции:');
            if (name && name.trim()) {
                showNotification('Коллекция "' + name + '" создана', 'success');
                // Здесь будет запрос на создание коллекции
            }
        });
    }
});
</script>