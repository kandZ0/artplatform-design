<?php
// dashboard/dashboard.php

require_once '../includes/bootstrap.php';
requireLogin();

$user = getCurrentUser();
$artwork = new Artwork($mysqli);
$message = new Message($mysqli);
$transaction = new Transaction($mysqli);

// Статистика
$stmt = $mysqli->prepare("
    SELECT 
        COUNT(*) as total_works,
        SUM(views) as total_views,
        SUM(CASE WHEN is_for_sale = 1 THEN 1 ELSE 0 END) as works_for_sale,
        COALESCE(SUM(l.likes_count), 0) as total_likes
    FROM artworks a
    LEFT JOIN (
        SELECT artwork_id, COUNT(*) as likes_count 
        FROM likes 
        GROUP BY artwork_id
    ) l ON a.id = l.artwork_id
    WHERE a.user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();

// Дополнительная статистика
$stmt = $mysqli->prepare("
    SELECT 
        COUNT(DISTINCT l.user_id) as followers_count
    FROM artworks a
    LEFT JOIN likes l ON a.id = l.artwork_id
    WHERE a.user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$social_stats = $result->fetch_assoc();

// Последние работы
$recent_works = $artwork->getUserArtworks($_SESSION['user_id']);
$recent_works = array_slice($recent_works, 0, 4);

// Последние сообщения
$conversations = $message->getConversations($_SESSION['user_id']);
$recent_conversations = array_slice($conversations, 0, 3);

// Последние транзакции
$transactions = $transaction->getTransactions(
    ['user_id' => $_SESSION['user_id']],
    4,
    0
);

// Достижения
$achievements = [
    ['icon' => 'fas fa-star', 'title' => 'Первая публикация', 'progress' => 100, 'color' => '#FFD700'],
    ['icon' => 'fas fa-heart', 'title' => '100 лайков', 'progress' => min(($stats['total_likes'] ?? 0) / 100 * 100, 100), 'color' => '#FF4757'],
    ['icon' => 'fas fa-eye', 'title' => '10K просмотров', 'progress' => min(($stats['total_views'] ?? 0) / 10000 * 100, 100), 'color' => '#00D4FF'],
    ['icon' => 'fas fa-shopping-cart', 'title' => 'Первая продажа', 'progress' => 0, 'color' => '#00FF9D'],
];

include '../includes/header.php';
?>

<main class="cabinet-dashboard-page">
    <!-- Анимированный фон -->
    <div class="cabinet-dashboard-bg-stars"></div>
    <div class="cabinet-dashboard-bg-glow"></div>
    
    <!-- Заголовок -->
    <div class="cabinet-dashboard-header">
        <div class="cabinet-dashboard-user-card">
            <div class="cabinet-user-avatar-wrapper">
                <?php if (!empty($user['avatar'])): ?>
                    <img src="<?= e($user['avatar']) ?>" 
                         alt="<?= e($user['username']) ?>" 
                         class="cabinet-user-avatar-image">
                <?php else: ?>
                    <div class="cabinet-user-avatar-placeholder">
                        <?= strtoupper(substr($user['username'], 0, 2)) ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="cabinet-user-info-main">
                <div class="cabinet-user-info-header">
                    <h1 class="cabinet-user-greeting">Привет, <span class="cabinet-user-name-highlight"><?= e($user['username']) ?></span>! 👋</h1>
                    <div class="cabinet-user-badges">
                        <?php if ($user['subscription_tier'] == 'premium'): ?>
                            <span class="cabinet-badge badge-premium">
                                <i class="fas fa-crown"></i> PREMIUM
                            </span>
                        <?php endif; ?>
                        <span class="cabinet-badge badge-level">Уровень <?= min(floor(($stats['total_works'] ?? 0) / 5) + 1, 10) ?></span>
                    </div>
                </div>
                
                <p class="cabinet-user-welcome-message">Рады видеть вас в космической мастерской!</p>
                
                <div class="cabinet-user-meta-info">
                    <div class="cabinet-meta-item">
                        <i class="cabinet-fas fa-calendar-alt"></i>
                        <span>Присоединился: <?= date('d.m.Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <div class="cabinet-meta-item">
                        <i class="cabinet-fas fa-chart-line"></i>
                        <span>Рейтинг: <?= e($user['rating'] ?? 'Новичок') ?></span>
                    </div>
                </div>
            </div>
            
            <div class="cabinet-user-actions-panel">
                <a href="add_work.php" class="cabinet-btn-action btn-action-primary">
                    <i class="cabinet-fas fa-plus-circle"></i>
                    <span>Новая работа</span>
                </a>
                <a href="profile_settings.php" class="cabinet-btn-action btn-action-secondary">
                    <i class="cabinet-fas fa-user-cog"></i>
                    <span>Настройки</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Основная статистика -->
    <div class="cabinet-dashboard-main-stats">
        <div class="cabinet-stats-grid">
            <div class="cabinet-stat-card stat-card-gradient-1">
                <div class="cabinet-stat-card-glow"></div>
                <div class="cabinet-stat-card-content">
                    <div class="cabinet-stat-icon-wrapper">
                        <i class="cabinet-fas fa-palette"></i>
                    </div>
                    <div class="cabinet-stat-info">
                        <div class="cabinet-stat-value" data-count="<?= e($stats['total_works'] ?? 0) ?>">0</div>
                        <div class="cabinet-stat-label">Всего работ</div>
                    </div>
                    <div class="cabinet-stat-trend">
                        <i class="cabinet-fas fa-arrow-up"></i> 
                        <span>+<?= floor(($stats['total_works'] ?? 0) / 10) ?> за месяц</span>
                    </div>
                </div>
            </div>
            
            <div class="cabinet-stat-card stat-card-gradient-2">
                <div class="cabinet-stat-card-glow"></div>
                <div class="cabinet-stat-card-content">
                    <div class="cabinet-stat-icon-wrapper">
                        <i class="cabinet-fas fa-eye"></i>
                    </div>
                    <div class="cabinet-stat-info">
                        <div class="cabinet-stat-value" data-count="<?= e($stats['total_views'] ?? 0) ?>">0</div>
                        <div class="cabinet-stat-label">Всего просмотров</div>
                    </div>
                    <div class="cabinet-stat-trend">
                        <i class="cabinet-fas fa-chart-line"></i>
                        <span>Активность</span>
                    </div>
                </div>
            </div>
            
            <div class="cabinet-stat-card stat-card-gradient-3">
                <div class="cabinet-stat-card-glow"></div>
                <div class="cabinet-stat-card-content">
                    <div class="cabinet-stat-icon-wrapper">
                        <i class="cabinet-fas fa-heart"></i>
                    </div>
                    <div class="cabinet-stat-info">
                        <div class="cabinet-stat-value" data-count="<?= e($stats['total_likes'] ?? 0) ?>">0</div>
                        <div class="cabinet-stat-label">Лайков получено</div>
                    </div>
                    <div class="cabinet-stat-trend">
                        <i class="cabinet-fas fa-users"></i>
                        <span><?= e($social_stats['followers_count'] ?? 0) ?> подписчиков</span>
                    </div>
                </div>
            </div>
            
            <div class="cabinet-stat-card stat-card-gradient-4">
                <div class="cabinet-stat-card-glow"></div>
                <div class="cabinet-stat-card-content">
                    <div class="cabinet-stat-icon-wrapper">
                        <i class="cabinet-fas fa-wallet"></i>
                    </div>
                    <div class="cabinet-stat-info">
                        <div class="cabinet-stat-value"><?= number_format($user['balance'], 2) ?> ₽</div>
                        <div class="cabinet-stat-label">Текущий баланс</div>
                    </div>
                    <div class="cabinet-stat-actions">
                        <a href="withdraw.php" class="cabinet-btn-stat-action">
                            <i class="cabinet-fas fa-arrow-up"></i> Вывести
                        </a>
                        <a href="deposit.php" class="cabinet-btn-stat-action">
                            <i class="cabinet-fas fa-plus"></i> Пополнить
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Основной контент -->
    <div class="cabinet-dashboard-main-content">
        <!-- Левая колонка -->
        <div class="cabinet-dashboard-column-left">
            <!-- Подписка -->
            <div class="cabinet-dashboard-section">
                <div class="cabinet-section-header">
                    <h2 class="cabinet-section-title">
                        <i class="fas fa-crown"></i>
                        <span>Ваша подписка</span>
                        <div class="cabinet-section-title-glow"></div>
                    </h2>
                    <a href="subscription.php" class="cabinet-section-action">
                        <i class="cabinet-fas fa-cog"></i> Управлять
                    </a>
                </div>
                
                <div class="cabinet-subscription-card <?= $user['subscription_tier'] ?>">
                    <div class="cabinet-subscription-header">
                        <div class="cabinet-subscription-tier">
                            <span class="cabinet-tier-name">Подписка</span>
                            <?php if ($user['subscription_tier'] == 'free'): ?>
                                <span class="cabinet-tier-badge free">Бесплатно</span>
                            <?php else: ?>
                                <span class="cabinet-tier-badge premium"><?= strtoupper($user['subscription_tier']) ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="cabinet-subscription-progress">
                            <div class="cabinet-progress-bar">
                                <div class="cabinet-progress-fill" style="width: <?= $user['subscription_tier'] == 'premium' ? '100' : '30' ?>%"></div>
                            </div>
                            <div class="cabinet-progress-label">
                                <?php if ($user['subscription_tier'] == 'free'): ?>
                                    <span>3 из 10 работ доступно</span>
                                <?php else: ?>
                                    <span>Неограниченно работ</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="cabinet-subscription-body">
                        <?php if ($user['subscription_tier'] == 'free'): ?>
                            <div class="cabinet-upgrade-offer">
                                <h3>Обновитесь до Премиум</h3>
                                <p class="cabinet-offer-description">Получите полный доступ ко всем возможностям платформы</p>
                                
                                <div class="cabinet-premium-features-list">
                                    <div class="cabinet-feature-item">
                                        <i class="cabinet-fas fa-check-circle"></i>
                                        <span>Безлимитное количество работ</span>
                                    </div>
                                    <div class="cabinet-feature-item">
                                        <i class="cabinet-fas fa-check-circle"></i>
                                        <span>Расширенная аналитика</span>
                                    </div>
                                    <div class="cabinet-feature-item">
                                        <i class="cabinet-fas fa-check-circle"></i>
                                        <span>Приоритетная поддержка</span>
                                    </div>
                                    <div class="cabinet-feature-item">
                                        <i class="cabinet-fas fa-check-circle"></i>
                                        <span>Продвижение в галерее</span>
                                    </div>
                                </div>
                                
                                <a href="subscription.php" class="cabinet-btn-upgrade">
                                    <i class="cabinet-fas fa-rocket"></i>
                                    <span>Обновить за 999 ₽/мес</span>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="cabinet-current-subscription">
                                <div class="cabinet-subscription-status">
                                    <i class="cabinet-fas fa-check-circle status-active"></i>
                                    <div class="cabinet-status-info">
                                        <h4>Подписка активна</h4>
                                        <?php if ($user['subscription_ends_at']): ?>
                                            <p>Действует до <?= date('d.m.Y', strtotime($user['subscription_ends_at'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="cabinet-premium-benefits">
                                    <h4>Ваши преимущества:</h4>
                                    <div class="cabinet-benefits-grid">
                                        <div class="cabinet-benefit">
                                            <i class="cabinet-fas fa-bolt"></i>
                                            <span>Приоритет</span>
                                        </div>
                                        <div class="cabinet-benefit">
                                            <i class="cabinet-fas fa-chart-bar"></i>
                                            <span>Аналитика</span>
                                        </div>
                                        <div class="cabinet-benefit">
                                            <i class="cabinet-fas fa-star"></i>
                                            <span>Продвижение</span>
                                        </div>
                                        <div class="cabinet-benefit">
                                            <i class="cabinet-fas fa-shield-alt"></i>
                                            <span>Защита</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Быстрые действия -->
            <div class="cabinet-dashboard-section">
                <div class="cabinet-section-header">
                    <h2 class="cabinet-section-title">
                        <i class="cabinet-fas fa-bolt"></i>
                        <span>Быстрые действия</span>
                    </h2>
                </div>
                
                <div class="cabinet-quick-actions-grid">
                    <a href="add_work.php" class="cabinet-action-card action-add">
                        <div class="cabinet-action-icon">
                            <i class="cabinet-fas fa-plus"></i>
                        </div>
                        <div class="cabinet-action-content">
                            <h3>Добавить работу</h3>
                            <p>Опубликовать новое произведение</p>
                        </div>
                        <div class="cabinet-action-arrow">
                            <i class="cabinet-fas fa-arrow-right"></i>
                        </div>
                        <div class="cabinet-action-glow"></div>
                    </a>
                    
                    <a href="my_works.php" class="cabinet-action-card action-works">
                        <div class="cabinet-action-icon">
                            <i class="cabinet-fas fa-palette"></i>
                        </div>
                        <div class="cabinet-action-content">
                            <h3>Мои работы</h3>
                            <p>Управление коллекцией</p>
                        </div>
                        <div class="cabinet-action-arrow">
                            <i class="cabinet-fas fa-arrow-right"></i>
                        </div>
                        <div class="cabinet-action-glow"></div>
                    </a>
                    
                    <a href="messages.php" class="cabinet-action-card action-messages">
                        <div class="cabinet-action-icon">
                            <i class="cabinet-fas fa-comments"></i>
                        </div>
                        <div class="cabinet-action-content">
                            <h3>Сообщения</h3>
                            <p>Общение и заказы</p>
                        </div>
                        <div class="cabinet-action-arrow">
                            <i class="cabinet-fas fa-arrow-right"></i>
                        </div>
                        <div class="cabinet-action-glow"></div>
                    </a>
                    
                    <a href="analytics.php" class="cabinet-action-card action-analytics">
                        <div class="cabinet-action-icon">
                            <i class="cabinet-fas fa-chart-line"></i>
                        </div>
                        <div class="cabinet-action-content">
                            <h3>Аналитика</h3>
                            <p>Статистика и отчеты</p>
                        </div>
                        <div class="cabinet-action-arrow">
                            <i class="cabinet-fas fa-arrow-right"></i>
                        </div>
                        <div class="cabinet-action-glow"></div>
                    </a>
                </div>
            </div>

            <!-- Достижения -->
            <div class="cabinet-dashboard-section">
                <div class="cabinet-section-header">
                    <h2 class="cabinet-section-title">
                        <i class="cabinet-fas fa-trophy"></i>
                        <span>Достижения</span>
                    </h2>
                </div>
                
                <div class="cabinet-achievements-grid">
                    <?php foreach ($achievements as $achievement): ?>
                    <div class="cabinet-achievement-card">
                        <div class="cabinet-achievement-icon" style="color: <?= e($achievement['color']) ?>">
                            <i class="cabinet-<?= e($achievement['icon']) ?>"></i>
                        </div>
                        <div class="cabinet-achievement-info">
                            <h4><?= e($achievement['title']) ?></h4>
                            <div class="cabinet-achievement-progress">
                                <div class="cabinet-progress-bar">
                                    <div class="cabinet-progress-fill" style="width: <?= e($achievement['progress']) ?>%"></div>
                                </div>
                                <span class="cabinet-progress-text"><?= floor($achievement['progress']) ?>%</span>
                            </div>
                        </div>
                        <?php if ($achievement['progress'] == 100): ?>
                            <div class="cabinet-achievement-badge">
                                <i class="cabinet-fas fa-check"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Правая колонка -->
        <div class="cabinet-dashboard-column-right">
            <!-- Последние работы -->
            <div class="cabinet-dashboard-section">
                <div class="cabinet-section-header">
                    <h2 class="cabinet-section-title">
                        <i class="cabinet-fas fa-history"></i>
                        <span>Недавние работы</span>
                    </h2>
                    <a href="my_works.php" class="cabinet-section-action">
                        Все работы <i class="cabinet-fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="cabinet-recent-works">
                    <?php if (empty($recent_works)): ?>
                        <div class="cabinet-empty-state">
                            <div class="cabinet-empty-icon">
                                <i class="cabinet-fas fa-palette"></i>
                            </div>
                            <h3>Галерея пуста</h3>
                            <p>Начните добавлять свои произведения искусства</p>
                            <a href="add_work.php" class="cabinet-btn btn-primary">
                                <i class="cabinet-fas fa-plus"></i> Добавить первую работу
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="cabinet-works-grid-2x2">
                            <?php foreach ($recent_works as $work): ?>
                            <div class="cabinet-work-card" data-work-id="<?= e($work['id']) ?>">
                                <a href="../public/artwork.php?id=<?= e($work['id']) ?>" class="cabinet-work-link">
                                    <div class="cabinet-work-image-container">
                                        <img src="<?= e($work['image_url']) ?>" 
                                            alt="<?= e($work['title']) ?>"
                                            class="cabinet-work-image"
                                            loading="lazy">
                                        <?php if ($work['is_for_sale']): ?>
                                            <div class="cabinet-work-sale-badge">
                                                <i class="cabinet-fas fa-tag"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="cabinet-work-overlay">
                                            <div class="cabinet-work-overlay-content">
                                                <i class="cabinet-fas fa-expand-alt"></i>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="cabinet-work-info">
                                        <h4 class="cabinet-work-title"><?= e($work['title']) ?></h4>
                                        
                                        <div class="cabinet-work-stats">
                                            <div class="cabinet-stat">
                                                <i class="cabinet-fas fa-eye"></i>
                                                <span><?= e($work['views']) ?></span>
                                            </div>
                                            <div class="cabinet-stat">
                                                <i class="cabinet-fas fa-heart"></i>
                                                <span><?= e($work['likes_count']) ?></span>
                                            </div>
                                            <div class="cabinet-stat">
                                                <i class="cabinet-fas fa-comment"></i>
                                                <span><?= e($work['comments_count']) ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="cabinet-work-meta">
                                            <span class="cabinet-work-date">
                                                <i class="cabinet-far fa-clock"></i>
                                                <?= formatDate($work['created_at']) ?>
                                            </span>
                                            <?php if ($work['price']): ?>
                                                <span class="cabinet-work-price">
                                                    <?= number_format($work['price'], 2, '.', ' ') ?> ₽
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                                <div class="cabinet-work-glow"></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Активность -->
            <div class="cabinet-dashboard-activity">
                <div class="cabinet-dashboard-section">
                    <div class="cabinet-section-header">
                        <h2 class="cabinet-section-title">
                            <i class="cabinet-fas fa-bell"></i>
                            <span>Последняя активность</span>
                        </h2>
                    </div>
                    
                    <div class="cabinet-activity-tabs">
                        <div class="cabinet-tab-buttons">
                            <button class="cabinet-tab-button active" data-tab="messages">Сообщения</button>
                            <button class="cabinet-tab-button" data-tab="transactions">Транзакции</button>
                        </div>
                        
                        <div class="cabinet-tab-content active" id="tab-messages">
                            <?php if (empty($recent_conversations)): ?>
                                <div class="cabinet-tab-empty">
                                    <i class="cabinet-fas fa-comments"></i>
                                    <p>Сообщений пока нет</p>
                                </div>
                            <?php else: ?>
                                <div class="cabinet-messages-list">
                                    <?php foreach ($recent_conversations as $conv): ?>
                                    <a href="messages.php?conversation=<?= e($conv['last_message_id']) ?>" 
                                       class="cabinet-message-item <?= $conv['unread_count'] > 0 ? 'unread' : '' ?>">
                                        <div class="cabinet-message-avatar">
                                            <?php if (!empty($conv['contact_avatar'])): ?>
                                                <img src="<?= e($conv['contact_avatar']) ?>" 
                                                     alt="<?= e($conv['contact_username']) ?>">
                                            <?php else: ?>
                                                <div class="cabinet-avatar-placeholder">
                                                    <?= strtoupper(substr($conv['contact_username'], 0, 2)) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($conv['unread_count'] > 0): ?>
                                                <span class="cabinet-unread-dot"></span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="cabinet-message-content">
                                            <div class="cabinet-message-header">
                                                <span class="cabinet-message-sender"><?= e($conv['contact_username']) ?></span>
                                                <span class="cabinet-message-time"><?= formatDate($conv['last_message_time'], true) ?></span>
                                            </div>
                                            <p class="cabinet-message-preview">
                                                <?= e($conv['last_message']) ?>
                                            </p>
                                        </div>
                                        
                                        <?php if ($conv['unread_count'] > 0): ?>
                                            <span class="cabinet-unread-count"><?= e($conv['unread_count']) ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="cabinet-tab-content" id="tab-transactions">
                            <?php if (empty($transactions)): ?>
                                <div class="cabinet-tab-empty">
                                    <i class="cabinet-fas fa-receipt"></i>
                                    <p>Транзакций пока нет</p>
                                </div>
                            <?php else: ?>
                                <div class="cabinet-transactions-list">
                                    <?php foreach ($transactions as $trans): ?>
                                    <div class="cabinet-transaction-item">
                                        <div class="cabinet-transaction-icon">
                                            <?php if ($trans['type'] == 'deposit'): ?>
                                                <i class="cabinet-fas fa-arrow-down text-success"></i>
                                            <?php elseif ($trans['type'] == 'withdrawal'): ?>
                                                <i class="cabinet-fas fa-arrow-up text-warning"></i>
                                            <?php else: ?>
                                                <i class="cabinet-fas fa-shopping-cart text-info"></i>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="cabinet-transaction-info">
                                            <div class="cabinet-transaction-header">
                                                <span class="cabinet-transaction-title">
                                                    <?= e(ucfirst($trans['type'])) ?>
                                                    <?php if ($trans['artwork_title']): ?>
                                                        <span class="cabinet-transaction-artwork">- <?= e($trans['artwork_title']) ?></span>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="cabinet-transaction-amount <?= $trans['amount'] > 0 ? 'positive' : 'negative' ?>">
                                                    <?= $trans['amount'] > 0 ? '+' : '' ?><?= number_format($trans['amount'], 2) ?> ₽
                                                </span>
                                            </div>
                                            
                                            <div class="cabinet-transaction-footer">
                                                <span class="cabinet-transaction-date">
                                                    <?= formatDate($trans['created_at'], true) ?>
                                                </span>
                                                <span class="cabinet-transaction-status status-<?= e($trans['status']) ?>">
                                                    <?= e(ucfirst($trans['status'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Советы и рекомендации -->
    <div class="cabinet-dashboard-tips">
        <div class="cabinet-tips-header">
            <i class="cabinet-fas fa-lightbulb"></i>
            <h3>Советы дня</h3>
        </div>
        <div class="cabinet-tips-slider">
            <div class="cabinet-tip-item">
                <p>✨ Добавьте описание к работе - это увеличит просмотры на 40%</p>
            </div>
            <div class="cabinet-tip-item">
                <p>🎨 Используйте теги для лучшей видимости в поиске</p>
            </div>
            <div class="cabinet-tip-item">
                <p>💎 Премиум подписка открывает доступ к продвинутой аналитике</p>
            </div>
        </div>
    </div>
</main>

<script>
// ДАШБОРД - ИНТЕРАКТИВНЫЕ ЭФФЕКТЫ
document.addEventListener('DOMContentLoaded', function() {
    // ===== АНИМАЦИЯ СЧЕТЧИКОВ СТАТИСТИКИ =====
    const statValues = document.querySelectorAll('.stat-value[data-count]');
    statValues.forEach(stat => {
        const target = parseInt(stat.dataset.count);
        const duration = 1500;
        const start = 0;
        const increment = target / (duration / 16);
        let current = start;
        
        const updateCounter = () => {
            current += increment;
            if (current < target) {
                stat.textContent = Math.floor(current).toLocaleString();
                requestAnimationFrame(updateCounter);
            } else {
                stat.textContent = target.toLocaleString();
            }
        };
        
        // Запускаем при появлении
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    updateCounter();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(stat);
    });
    
    // ===== ПЕРЕКЛЮЧЕНИЕ ВКЛАДОК АКТИВНОСТИ =====
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const tabId = button.dataset.tab;
            
            // Убираем активные классы
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Добавляем активные классы
            button.classList.add('active');
            document.getElementById(`tab-${tabId}`).classList.add('active');
        });
    });
    
    // ===== 3D ЭФФЕКТЫ ДЛЯ КАРТОЧЕК =====
    const statCards = document.querySelectorAll('.cabinet-stat-card');
    statCards.forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            
            const rotateY = (x - centerX) / 25;
            const rotateX = (centerY - y) / 25;
            
            card.style.transform = `
                perspective(1000px)
                rotateX(${rotateX}deg)
                rotateY(${rotateY}deg)
                translateZ(10px)
            `;
            
            // Анимируем свечение
            const glow = card.querySelector('.cabinet-stat-card-glow');
            if (glow) {
                const glowX = (x / rect.width) * 100;
                const glowY = (y / rect.height) * 100;
                glow.style.background = `radial-gradient(circle at ${glowX}% ${glowY}%, rgba(255, 255, 255, 0.2), transparent 70%)`;
            }
        });
        
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) translateZ(0)';
        });
    });
    
    // ===== АНИМАЦИЯ КНОПОК ДЕЙСТВИЙ =====
    const actionCards = document.querySelectorAll('.cabinet-action-card');
    actionCards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            const arrow = card.querySelector('.action-arrow i');
            if (arrow) {
                arrow.style.transform = 'translateX(5px)';
            }
        });
        
        card.addEventListener('mouseleave', () => {
            const arrow = card.querySelector('.action-arrow i');
            if (arrow) {
                arrow.style.transform = 'translateX(0)';
            }
        });
    });
    
    // ===== СЛАЙДЕР СОВЕТОВ =====
    const tipItems = document.querySelectorAll('.tip-item');
    let currentTip = 0;
    
    function showNextTip() {
        // Скрываем все советы
        tipItems.forEach(tip => tip.style.opacity = '0');
        
        // Показываем текущий
        tipItems[currentTip].style.opacity = '1';
        
        // Переходим к следующему
        currentTip = (currentTip + 1) % tipItems.length;
    }
    
    // Инициализация
    showNextTip();
    setInterval(showNextTip, 5000);
    
    // ===== ЭФФЕКТ ПАРАЛЛАКСА ПРИ ПРОКРУТКЕ =====
    const bgStars = document.querySelector('.dashboard-bg-stars');
    const bgGlow = document.querySelector('.dashboard-bg-glow');
    
    window.addEventListener('scroll', () => {
        const scrolled = window.pageYOffset;
        
        if (bgStars) {
            bgStars.style.transform = `translateY(${scrolled * 0.5}px)`;
        }
        
        if (bgGlow) {
            bgGlow.style.transform = `translateY(${scrolled * 0.3}px)`;
        }
    });
    
    // ===== АНИМАЦИЯ ПОЯВЛЕНИЯ ЭЛЕМЕНТОВ =====
    const animatedElements = document.querySelectorAll(
        '.cabinet-stat-card, .action-card, .cabinet-work-card, .achievement-card, .message-item, .transaction-item'
    );
    
    const appearObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('appear');
                appearObserver.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    animatedElements.forEach(element => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(20px)';
        appearObserver.observe(element);
    });
    
    // ===== ИНТЕРАКТИВНЫЕ КАРТОЧКИ РАБОТ =====
    const workCards = document.querySelectorAll('.cabinet-work-card');
    workCards.forEach(card => {
        const glow = card.querySelector('.work-glow');
        
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            if (glow) {
                glow.style.opacity = '1';
                glow.style.background = `radial-gradient(circle at ${x}px ${y}px, rgba(74, 111, 255, 0.3), transparent 70%)`;
            }
        });
        
        card.addEventListener('mouseleave', () => {
            if (glow) {
                glow.style.opacity = '0';
            }
        });
    });
});

// Добавляем CSS для анимаций
const dashboardStyles = document.createElement('style');
dashboardStyles.textContent = `
    @keyframes dashboard-fade-in-up {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes dashboard-glow-pulse {
        0%, 100% {
            opacity: 0.3;
        }
        50% {
            opacity: 0.6;
        }
    }
    
    @keyframes dashboard-float {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-10px);
        }
    }
    
    .appear {
        animation: dashboard-fade-in-up 0.6s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }
    
    .cabinet-stat-card:hover .cabinet-stat-card-glow {
        animation: dashboard-glow-pulse 2s ease-in-out infinite;
    }
    
    .user-avatar-placeholder {
        animation: dashboard-float 4s ease-in-out infinite;
    }
    
    /* Эффект для активных вкладок */
    .tab-button.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, var(--cosmic-blue), var(--plasma-green));
        border-radius: 1px;
        animation: dashboard-slide-in 0.3s ease-out;
    }
    
    @keyframes dashboard-slide-in {
        from {
            transform: scaleX(0);
        }
        to {
            transform: scaleX(1);
        }
    }
`;
document.head.appendChild(dashboardStyles);
</script>
