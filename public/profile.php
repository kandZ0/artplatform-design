<?php
// public/profile.php

require_once '../includes/bootstrap.php';

if (!isset($_GET['id'])) {
    redirect('404.php');
}

$user = new User($mysqli);
$artwork = new Artwork($mysqli);

$profile = $user->getUserById($_GET['id']);
$current_user = getCurrentUser();

if (!$profile) {
    redirect('404.php');
}

// Получаем все работы для карусели
$artworks = $artwork->getGallery(['user_id' => $profile['id']], 50, 0);

// Предполагаем, что соцсети хранятся в JSON поле social_links
$social_links = [];
if (!empty($profile['social_links'])) {
    $social_links = json_decode($profile['social_links'], true);
} elseif (!empty($profile['social_media'])) {
    $social_links = json_decode($profile['social_media'], true);
}

// Определяем статус пользователя
$user_status = 'Пользователь';
if ($profile['role'] == 'admin') {
    $user_status = 'Администратор';
} elseif ($profile['role'] == 'moderator') {
    $user_status = 'Модератор';
}

// Определяем цвет статуса подписки
$subscription_colors = [
    'free' => '#777',
    'basic' => '#00a8ff',
    'pro' => '#9b59b6',
    'premium' => '#ff9f43'
];

$subscription_names = [
    'free' => 'Бесплатный',
    'basic' => 'Базовый',
    'pro' => 'PRO',
    'premium' => 'Премиум'
];

// Функция для получения правильного пути к баннеру
function getProfileBannerPath($banner) {
    if (empty($banner)) {
        return '../assets/images/default-banner.jpg';
    }
    
    if (strpos($banner, '../') === 0) {
        return $banner;
    }
    
    if (strpos($banner, 'uploads/') === 0) {
        return '../' . $banner;
    }
    
    return '..' . $banner;
}

// Получаем корректный путь к баннеру
$banner_path = getProfileBannerPath($profile['banner'] ?? '');

// Получаем и применяем кастомизации
$customizations = [];
$customization_classes = [];
$customization_styles = '';

if (!empty($profile['customizations'])) {
    $customizations = json_decode($profile['customizations'], true);
    
    if (isset($customizations['active'])) {
        $active_customizations = $customizations['active'];
        
        // Фон профиля
        if (isset($active_customizations['background'])) {
            switch ($active_customizations['background']) {
                case 'cosmic':
                    $customization_classes[] = 'bg-cosmic';
                    break;
                case 'nebula':
                    $customization_classes[] = 'bg-nebula';
                    break;
                case 'galaxy':
                    $customization_classes[] = 'bg-galaxy';
                    break;
                default:
                    $customization_classes[] = 'bg-default';
            }
        } else {
            $customization_classes[] = 'bg-default';
        }
        
        // Рамка аватара
        if (isset($active_customizations['frame'])) {
            switch ($active_customizations['frame']) {
                case 'gold':
                    $customization_classes[] = 'avatar-frame-gold';
                    break;
                case 'fire':
                    $customization_classes[] = 'avatar-frame-fire';
                    break;
                default:
                    $customization_classes[] = 'avatar-frame-default';
            }
        } else {
            $customization_classes[] = 'avatar-frame-default';
        }
        
        // Эффекты (частицы)
        if (isset($active_customizations['effect'])) {
            switch ($active_customizations['effect']) {
                case 'particles':
                    $customization_classes[] = 'particles-effect';
                    break;
                case 'snow':
                    $customization_classes[] = 'snow-effect';
                    break;
                case 'sparks':
                    $customization_classes[] = 'sparks-effect';
                    break;
                case 'glow':
                    $customization_classes[] = 'avatar-glow-effect';
                    break;
            }
        }
        
        // Фон баннера (если пользовательский)
        if (isset($active_customizations['banner_style'])) {
            $customization_styles .= ".banner-wrapper {";
            
            switch ($active_customizations['banner_style']) {
                case 'gradient':
                    $customization_styles .= "background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;";
                    break;
                case 'pattern':
                    $customization_styles .= "
                        background: 
                            radial-gradient(circle at 25% 25%, rgba(255,255,255,0.1) 0%, transparent 50%),
                            radial-gradient(circle at 75% 75%, rgba(255,255,255,0.1) 0%, transparent 50%),
                            linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
                    ";
                    break;
                case 'animated':
                    $customization_styles .= "
                        background: linear-gradient(45deg, #ff6b6b, #ff9f43, #ffd93d, #6bcf7f, #4d96ff);
                        background-size: 400% 400%;
                        animation: gradientAnimation 15s ease infinite;
                    ";
                    break;
            }
            
            $customization_styles .= "}";
        }
    }
}

// Создаем строку CSS для применения кастомизаций
if (!empty($customization_styles)) {
    echo "<style>" . $customization_styles . "</style>";
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($profile['username']) ?> - <?= SITE_NAME ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="profile-page-container">
        <!-- Шапка профиля с кастомизациями -->
        <div class="profile-header-section <?= implode(' ', $customization_classes) ?>">
            <!-- Баннер с градиентным наложением -->
            <div class="profile-banner-wrapper custom-background">
                <?php if (!empty($profile['banner'])): ?>
                    <img src="<?= e($banner_path) ?>" alt="Баннер профиля" class="profile-banner-image">
                <?php else: ?>
                    <div class="profile-banner-placeholder">
                        <i class="fas fa-mountain"></i>
                        <span>Установите баннер для вашего профиля</span>
                    </div>
                <?php endif; ?>
                
                <!-- Градиентный оверлей для лучшей читаемости -->
                <div class="profile-banner-gradient"></div>
                
                <?php if (isLoggedIn() && $_SESSION['user_id'] == $profile['id']): ?>
                    <label for="banner-upload" class="profile-banner-upload-btn">
                        <i class="fas fa-camera"></i>
                        <span><?= empty($profile['banner']) ? 'Добавить баннер' : 'Сменить баннер' ?></span>
                        <input type="file" id="banner-upload" accept="image/*" style="display: none;">
                    </label>
                <?php endif; ?>
            </div>
            
            <!-- Основная информация профиля -->
            <div class="profile-content-section">
                <!-- Аватарка с эффектом свечения -->
                <div class="profile-avatar-container">
                    <div class="profile-avatar-wrapper">
                        <div class="profile-avatar-frame">
                            <?php if (!empty($profile['avatar'])): ?>
                                <img src="<?= e($profile['avatar']) ?>" 
                                     alt="<?= e($profile['username']) ?>" 
                                     class="profile-avatar-img"
                                     id="current-avatar">
                            <?php else: ?>
                                <div class="profile-avatar-initials" id="avatar-initials">
                                    <?= strtoupper(mb_substr($profile['username'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Эффект наведения для смены аватарки -->
                            <?php if (isLoggedIn() && $_SESSION['user_id'] == $profile['id']): ?>
                                <div class="profile-avatar-hover-overlay" id="avatar-hover-overlay">
                                    <div class="profile-avatar-hover-content">
                                        <i class="fas fa-camera"></i>
                                        <span>Сменить аватарку</span>
                                    </div>
                                </div>
                                
                                <!-- Скрытый инпут для загрузки аватарки -->
                                <input type="file" id="avatar-upload" accept="image/*" style="display: none;">
                            <?php endif; ?>
                        </div>
                        
                        <!-- Эффект свечения вокруг аватарки -->
                        <div class="profile-avatar-glow"></div>
                        
                        <!-- Бейджи статусов -->
                        <div class="profile-status-badges">
                            <?php if ($profile['subscription_tier'] != 'free'): ?>
                                <div class="profile-subscription-badge" style="background: <?= $subscription_colors[$profile['subscription_tier']] ?>;">
                                    <i class="fas fa-crown"></i>
                                    <span><?= $subscription_names[$profile['subscription_tier']] ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Информация пользователя -->
                <div class="profile-user-info">
                    <div class="profile-user-main-info">
                        <h1 class="profile-username">
                            <?= e($profile['username']) ?>
                        </h1>
                        
                        <?php if (!empty($profile['title'])): ?>
                            <div class="profile-user-title"><?= e($profile['title']) ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($profile['location'])): ?>
                            <div class="profile-user-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?= e($profile['location']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Дополнительная информация -->
                        <div class="profile-user-meta">
                            <span class="profile-meta-item">
                                <i class="far fa-calendar"></i>
                                На сайте с <?= date('d.m.Y', strtotime($profile['created_at'])) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Левая колонка - работы -->
        <div class="profile-portfolio-section">
            <div class="profile-section-title">
                <span>Портфолио (<?= e($profile['artwork_count']) ?>)</span>
                <?php if ($profile['artwork_count'] > 0): ?>
                    <a href="gallery.php?user_id=<?= e($profile['id']) ?>" class="profile-view-all-link">
                        <i class="fas fa-external-link-alt"></i> Открыть галерею
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($artworks)): ?>
                <div class="profile-empty-state">
                    <i class="fas fa-paint-brush"></i>
                    <h3>У этого автора пока нет работ</h3>
                    <?php if (isLoggedIn() && $_SESSION['user_id'] == $profile['id']): ?>
                        <a href="../dashboard/add_work.php" class="profile-action-btn primary" style="display: inline-flex; width: auto; padding: 12px 24px;">
                            <i class="fas fa-upload"></i> Загрузить первую работу
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="profile-artworks-container">
                    <!-- Контейнер с работами (ограниченный просмотр) -->
                    <div class="profile-artworks-preview" id="artworks-preview">
                        <?php foreach ($artworks as $work): ?>
                            <a href="artwork.php?id=<?= e($work['id']) ?>" class="profile-artwork-card">
                                <div class="profile-artwork-image">
                                    <img src="<?= htmlspecialchars($work['image_url']) ?>" 
                                        alt="<?= e($work['title']) ?>"
                                        loading="lazy">
                                </div>
                                <div class="profile-artwork-info">
                                    <h3 class="profile-artwork-title" title="<?= e($work['title']) ?>">
                                        <?= e($work['title']) ?>
                                    </h3>
                                    <?php if (!empty($work['description'])): ?>
                                        <div class="profile-artwork-description">
                                            <?= e(substr($work['description'], 0, 80)) ?>
                                            <?php if (strlen($work['description']) > 80): ?>...<?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="profile-artwork-footer">
                                        <div class="profile-artwork-likes">
                                            <i class="fas fa-heart"></i> 
                                            <?= e($work['likes_count']) ?>
                                        </div>
                                        <?php if ($work['price']): ?>
                                            <div class="profile-artwork-price"><?= e($work['price']) ?> ₽</div>
                                        <?php else: ?>
                                            <div class="profile-artwork-price free">Бесплатно</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Кнопка "Смотреть все работы" -->
                    <?php if (count($artworks) > 12): ?>
                        <div class="profile-view-all-container">
                            <button class="profile-view-all-btn" id="view-all-btn">
                                <i class="fas fa-chevron-down"></i>
                                <span>Смотреть все работы (<?= count($artworks) ?>)</span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Правая колонка - информация -->
        <div class="profile-info-sidebar">
            <!-- Статистика -->
            <div class="profile-stats-section">
                <div class="profile-stats-grid">
                    <div class="profile-stat-item">
                        <div class="profile-sidebar-stat-number"><?= e($profile['artwork_count']) ?></div>
                        <div class="profile-sidebar-stat-label">Работ</div>
                    </div>
                    <div class="profile-stat-item">
                        <div class="profile-sidebar-stat-number"><?= e($profile['total_likes']) ?></div>
                        <div class="profile-sidebar-stat-label">Лайков</div>
                    </div>
                </div>
            </div>
            
            <!-- Информация о пользователе -->
            <div class="profile-user-info-section">
                <div class="profile-info-grid">
                    <div class="profile-info-item">
                        <div class="profile-info-label">
                            <i class="fas fa-user-tag"></i> Статус:
                        </div>
                        <div class="profile-info-value profile-role-info"><?= $user_status ?></div>
                    </div>
                    <div class="profile-info-item">
                        <div class="profile-info-label">
                            <i class="fas fa-crown"></i> Подписка:
                        </div>
                        <div class="profile-info-value profile-subscription-info">
                            <?= $subscription_names[$profile['subscription_tier']] ?>
                        </div>
                    </div>
                    <?php if (!empty($profile['email'])): ?>
                        <div class="profile-info-item">
                            <div class="profile-info-label">
                                <i class="fas fa-envelope"></i> Email:
                            </div>
                            <div class="profile-info-value">
                                <?php if (isLoggedIn() && ($_SESSION['user_id'] == $profile['id'] || $current_user['role'] == 'admin')): ?>
                                    <?= e($profile['email']) ?>
                                <?php else: ?>
                                    <span style="color: #777;">Скрыто</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="profile-info-item">
                        <div class="profile-info-label">
                            <i class="fas fa-calendar-alt"></i> На сайте:
                        </div>
                        <div class="profile-info-value">
                            <?= date('d.m.Y', strtotime($profile['created_at'])) ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Админские действия -->
            <?php if (isLoggedIn() && $current_user['role'] == 'admin' && $_SESSION['user_id'] != $profile['id']): ?>
                <div class="profile-admin-actions">
                    <div class="profile-admin-title">
                        <i class="fas fa-shield-alt"></i> Админ-панель
                    </div>
                    <div class="profile-action-buttons">
                        <button class="profile-action-btn secondary" onclick="changeUserRole(<?= $profile['id'] ?>)">
                            <i class="fas fa-user-cog"></i> Изменить роль
                        </button>
                        <?php if ($profile['subscription_tier'] != 'premium'): ?>
                            <button class="profile-action-btn primary" onclick="upgradeSubscription(<?= $profile['id'] ?>)">
                                <i class="fas fa-crown"></i> Повысить подписку
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- О себе -->
            <?php if (!empty($profile['bio'])): ?>
                <div class="profile-bio-section">
                    <div class="profile-bio-header" onclick="toggleBio()">
                        <div class="profile-bio-title">
                            <i class="fas fa-user-circle"></i> О себе
                        </div>
                        <button class="profile-bio-toggle" id="bio-toggle" aria-label="Развернуть/свернуть">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                    <div class="profile-bio-content" id="bio-content">
                        <?= nl2br(e($profile['bio'])) ?>
                    </div>
                    <?php if (strlen($profile['bio']) > 200): ?>
                        <div class="profile-bio-preview" id="bio-preview">
                            <?= nl2br(e(substr($profile['bio'], 0, 200))) ?>...
                            <span style="color: #00a8ff; cursor: pointer;" onclick="toggleBio()">Читать далее</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Социальные сети -->
            <?php if (!empty($social_links)): ?>
                <div class="profile-social-section">
                    <div class="profile-social-title">
                        <i class="fas fa-share-alt"></i> Социальные сети
                    </div>
                    <div class="profile-social-links">
                        <?php foreach ($social_links as $platform => $url): ?>
                            <?php if (!empty($url) && in_array($platform, ['twitter', 'instagram', 'artstation', 'behance', 'deviantart'])): ?>
                                <a href="<?= e($url) ?>" target="_blank" 
                                   class="profile-social-link <?= e($platform) ?>" 
                                   title="<?= ucfirst($platform) ?>">
                                    <i class="fab fa-<?= e($platform) ?>"></i>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Кнопки действий -->
            <div class="profile-actions-section">
                <div class="profile-action-buttons">
                    <?php if (isLoggedIn() && $_SESSION['user_id'] == $profile['id']): ?>
                        <a href="../dashboard/profile_settings.php" class="profile-action-btn secondary">
                            <i class="fas fa-edit"></i> Редактировать профиль
                        </a>
                        <a href="../dashboard/add_work.php" class="profile-action-btn primary">
                            <i class="fas fa-upload"></i> Загрузить работу
                        </a>
                        <?php if ($current_user['subscription_tier'] == 'free'): ?>
                            <a href="../dashboard/subscription.php" class="profile-action-btn primary" style="background: #9b59b6;">
                                <i class="fas fa-crown"></i> Перейти на PRO
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="profile-action-btn primary" id="send-message-btn">
                            <i class="fas fa-paper-plane"></i> Написать сообщение
                        </button>
                        <button class="profile-action-btn secondary" id="follow-btn">
                            <i class="fas fa-plus"></i> Подписаться
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Форма сообщения -->
        <?php if (isLoggedIn() && $_SESSION['user_id'] != $profile['id']): ?>
            <div class="profile-message-form" id="message-form">
                <h2 class="profile-form-title">Отправить сообщение</h2>
                <form action="../dashboard/messages.php" method="POST">
                    <input type="hidden" name="receiver_id" value="<?= e($profile['id']) ?>">
                    <div class="profile-form-group">
                        <textarea name="content" class="profile-form-control" 
                                  placeholder="Напишите ваше сообщение..." 
                                  rows="5" required></textarea>
                    </div>
                    <div class="profile-action-buttons" style="flex-direction: row;">
                        <button type="submit" name="send_message" class="profile-action-btn primary" style="flex: 1;">
                            <i class="fas fa-paper-plane"></i> Отправить
                        </button>
                        <button type="button" id="cancel-message-btn" class="profile-action-btn secondary" style="flex: 1;">
                            <i class="fas fa-times"></i> Отмена
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>


    <script>
    // Анимация чисел статистики
    function animateStats() {
        const stats = document.querySelectorAll('.stat-number');
        stats.forEach(stat => {
            const text = stat.textContent;
            const isDate = text.includes('.') || text.includes('-');
            
            if (!isDate && !isNaN(text) && parseInt(text) > 0) {
                const finalValue = parseInt(text);
                let startValue = 0;
                const duration = 1500;
                const increment = finalValue / (duration / 16);
                
                const timer = setInterval(() => {
                    startValue += increment;
                    if (startValue >= finalValue) {
                        stat.textContent = finalValue;
                        clearInterval(timer);
                    } else {
                        stat.textContent = Math.floor(startValue);
                    }
                }, 16);
            }
        });
    }

    // Функция для выпадающего блока "О себе"
    function toggleBio() {
        const bioContent = document.getElementById('bio-content');
        const bioToggle = document.getElementById('bio-toggle');
        
        if (bioContent && bioToggle) {
            bioContent.classList.toggle('expanded');
            bioToggle.classList.toggle('rotated');
            
            const isExpanded = bioContent.classList.contains('expanded');
            bioContent.setAttribute('aria-expanded', isExpanded);
            bioToggle.setAttribute('aria-label', isExpanded ? 'Свернуть' : 'Развернуть');
        }
    }

    // Управление кнопкой "Смотреть все работы"
    document.addEventListener('DOMContentLoaded', function() {
        const viewAllBtn = document.getElementById('view-all-btn');
        const artworksPreview = document.getElementById('artworks-preview');
        
        if (viewAllBtn && artworksPreview) {
            viewAllBtn.addEventListener('click', function() {
                const isExpanded = artworksPreview.classList.contains('expanded');
                
                if (isExpanded) {
                    // Сворачиваем
                    artworksPreview.classList.remove('expanded');
                    viewAllBtn.classList.remove('expanded');
                    viewAllBtn.innerHTML = '<i class="fas fa-chevron-down"></i><span>Смотреть все работы (<?= count($artworks) ?>)</span>';
                    
                    // Плавная прокрутка вверх
                    artworksPreview.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                } else {
                    // Разворачиваем
                    artworksPreview.classList.add('expanded');
                    viewAllBtn.classList.add('expanded');
                    viewAllBtn.innerHTML = '<i class="fas fa-chevron-up"></i><span>Свернуть работы</span>';
                    
                    // Плавная прокрутка к верху контейнера
                    artworksPreview.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        }
    });

    // Управление формой сообщения
    <?php if (isLoggedIn() && $_SESSION['user_id'] != $profile['id']): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const sendBtn = document.getElementById('send-message-btn');
            const cancelBtn = document.getElementById('cancel-message-btn');
            const messageForm = document.getElementById('message-form');
            const followBtn = document.getElementById('follow-btn');
            
            // Форма сообщения
            if (sendBtn && messageForm) {
                sendBtn.addEventListener('click', function() {
                    messageForm.style.display = 'block';
                    sendBtn.style.display = 'none';
                    
                    messageForm.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    
                    const textarea = messageForm.querySelector('textarea');
                    if (textarea) textarea.focus();
                });
            }
            
            if (cancelBtn && messageForm) {
                cancelBtn.addEventListener('click', function() {
                    messageForm.style.display = 'none';
                    if (sendBtn) sendBtn.style.display = 'flex';
                });
            }
            
            // Кнопка подписки
            if (followBtn) {
                let isFollowing = false;
                followBtn.addEventListener('click', function() {
                    isFollowing = !isFollowing;
                    if (isFollowing) {
                        followBtn.innerHTML = '<i class="fas fa-check"></i> Вы подписаны';
                        followBtn.classList.remove('secondary');
                        followBtn.classList.add('primary');
                        showNotification('Вы подписались на автора!', 'success');
                    } else {
                        followBtn.innerHTML = '<i class="fas fa-plus"></i> Подписаться';
                        followBtn.classList.remove('primary');
                        followBtn.classList.add('secondary');
                        showNotification('Вы отписались от автора', 'info');
                    }
                });
            }
        });
    <?php endif; ?>

    // Админские функции
    <?php if (isLoggedIn() && $current_user['role'] == 'admin' && $_SESSION['user_id'] != $profile['id']): ?>
        function changeUserRole(userId) {
            const roles = {
                'user': 'Пользователь',
                'moderator': 'Модератор',
                'admin': 'Администратор'
            };
            
            let roleOptions = '';
            for (const [key, value] of Object.entries(roles)) {
                const selected = '<?= $profile['role'] ?>' === key ? 'selected' : '';
                roleOptions += `<option value="${key}" ${selected}>${value}</option>`;
            }
            
            const newRole = prompt(`Выберите новую роль для пользователя:\n\n${Object.entries(roles).map(([key, value]) => `${key}: ${value}`).join('\n')}`, '<?= $profile['role'] ?>');
            
            if (newRole && roles[newRole]) {
                if (confirm(`Вы уверены, что хотите изменить роль на "${roles[newRole]}"?`)) {
                    fetch('../admin/change_role.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            user_id: userId,
                            new_role: newRole
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Роль успешно изменена!', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showNotification(data.message || 'Ошибка при изменении роли', 'error');
                        }
                    })
                    .catch(error => {
                        showNotification('Ошибка сети', 'error');
                    });
                }
            }
        }

        function upgradeSubscription(userId) {
            const tiers = {
                'free': 'Бесплатный',
                'basic': 'Базовый',
                'pro': 'PRO',
                'premium': 'Премиум'
            };
            
            let tierOptions = '';
            for (const [key, value] of Object.entries(tiers)) {
                const selected = '<?= $profile['subscription_tier'] ?>' === key ? 'selected' : '';
                tierOptions += `<option value="${key}" ${selected}>${value}</option>`;
            }
            
            const newTier = prompt(`Выберите новый уровень подписки:\n\n${Object.entries(tiers).map(([key, value]) => `${key}: ${value}`).join('\n')}`, '<?= $profile['subscription_tier'] ?>');
            
            if (newTier && tiers[newTier]) {
                if (confirm(`Вы уверены, что хотите изменить подписку на "${tiers[newTier]}"?`)) {
                    fetch('../admin/upgrade_subscription.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            user_id: userId,
                            new_tier: newTier
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Подписка успешно обновлена!', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showNotification(data.message || 'Ошибка при обновлении подписки', 'error');
                        }
                    })
                    .catch(error => {
                        showNotification('Ошибка сети', 'error');
                    });
                }
            }
        }

        function banUser(userId) {
            const reason = prompt('Введите причину блокировки:', 'Нарушение правил сообщества');
            
            if (reason !== null) {
                if (confirm(`Вы уверены, что хотите заблокировать пользователя?\nПричина: ${reason}`)) {
                    fetch('../admin/ban_user.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            user_id: userId,
                            reason: reason
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Пользователь заблокирован!', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showNotification(data.message || 'Ошибка при блокировке', 'error');
                        }
                    })
                    .catch(error => {
                        showNotification('Ошибка сети', 'error');
                    });
                }
            }
        }

        function unbanUser(userId) {
            if (confirm('Вы уверены, что хотите разблокировать пользователя?')) {
                fetch('../admin/unban_user.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Пользователь разблокирован!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(data.message || 'Ошибка при разблокировке', 'error');
                    }
                })
                .catch(error => {
                    showNotification('Ошибка сети', 'error');
                });
            }
        }
    <?php endif; ?>

    // Загрузка баннера
    <?php if (isLoggedIn() && $_SESSION['user_id'] == $profile['id']): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const bannerUpload = document.getElementById('banner-upload');
        const bannerImage = document.querySelector('.banner-image');
        const bannerPlaceholder = document.querySelector('.banner-placeholder');
        
        if (bannerUpload) {
            bannerUpload.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;
                
                // Проверка типа файла
                if (!file.type.startsWith('image/')) {
                    showNotification('Пожалуйста, выберите изображение', 'error');
                    this.value = '';
                    return;
                }
                
                // Проверка размера (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    showNotification('Файл слишком большой. Максимальный размер: 5MB', 'error');
                    this.value = '';
                    return;
                }
                
                // Показываем предпросмотр
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Если есть placeholder, заменяем его на изображение
                    if (bannerPlaceholder) {
                        bannerPlaceholder.style.display = 'none';
                        
                        // Создаем изображение, если его еще нет
                        if (!bannerImage) {
                            const newBanner = document.createElement('img');
                            newBanner.className = 'banner-image';
                            newBanner.src = e.target.result;
                            document.querySelector('.banner-wrapper').prepend(newBanner);
                        } else {
                            bannerImage.src = e.target.result;
                        }
                    } else if (bannerImage) {
                        bannerImage.src = e.target.result;
                    }
                    
                    // Загружаем на сервер
                    uploadBanner(file);
                };
                reader.onerror = function() {
                    showNotification('Ошибка чтения файла', 'error');
                    bannerUpload.value = '';
                };
                reader.readAsDataURL(file);
            });
        }
        
        function uploadBanner(file) {
            showNotification('Загрузка баннера...', 'info');
            
            const formData = new FormData();
            formData.append('banner', file);
            
            fetch('../includes/update_banner.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Баннер успешно обновлен!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    showNotification(data.message || 'Ошибка при загрузке', 'error');
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                showNotification('Ошибка сети', 'error');
            })
            .finally(() => {
                if (bannerUpload) bannerUpload.value = '';
            });
        }
    });
    <?php endif; ?>

    // Загрузка аватарки при наведении и клике
<?php if (isLoggedIn() && $_SESSION['user_id'] == $profile['id']): ?>
document.addEventListener('DOMContentLoaded', function() {
    const avatarUpload = document.getElementById('avatar-upload');
    const avatarHoverOverlay = document.getElementById('avatar-hover-overlay');
    const avatarImg = document.getElementById('current-avatar');
    const avatarInitials = document.getElementById('avatar-initials');
    const avatarFrame = document.querySelector('.avatar-frame');
    
    if (!avatarUpload) {
        console.log('avatarUpload not found');
        return;
    }
    
    console.log('Avatar upload initialized');
    
    // При клике на оверлей или аватарку
    function handleAvatarClick(e) {
        e.stopPropagation();
        console.log('Avatar clicked, triggering file input');
        avatarUpload.click();
    }
    
    // Настройка обработчиков событий
    if (avatarHoverOverlay) {
        console.log('Setting up hover overlay click handler');
        avatarHoverOverlay.addEventListener('click', handleAvatarClick);
    }
    
    if (avatarFrame) {
        console.log('Setting up avatar frame click handler');
        avatarFrame.addEventListener('click', function(e) {
            if (e.target === avatarImg || e.target === avatarInitials || 
                e.target.closest('.avatar-hover-overlay')) {
                handleAvatarClick(e);
            }
        });
    }
    
    // Обработка выбора файла
    avatarUpload.addEventListener('change', function(e) {
        console.log('File selected');
        const file = e.target.files[0];
        if (!file) {
            console.log('No file selected');
            return;
        }
        
        console.log('File details:', {
            name: file.name,
            size: file.size,
            type: file.type
        });
        
        // Проверка типа файла
        if (!file.type.startsWith('image/')) {
            console.log('Invalid file type');
            showNotification('Пожалуйста, выберите изображение', 'error');
            this.value = '';
            return;
        }
        
        // Проверка размера (3MB для аватарки)
        if (file.size > 3 * 1024 * 1024) {
            console.log('File too large');
            showNotification('Файл слишком большой. Максимальный размер: 3MB', 'error');
            this.value = '';
            return;
        }
        
        // Показываем прелоадер
        showAvatarLoader();
        
        // Показываем предпросмотр
        const reader = new FileReader();
        reader.onload = function(e) {
            console.log('File preview loaded');
            
            // Сохраняем старую аватарку для возможного отката
            const oldAvatarSrc = avatarImg ? avatarImg.src : null;
            
            // Создаем временное изображение для предпросмотра
            const tempImg = new Image();
            tempImg.onload = function() {
                console.log('Temporary image loaded');
                
                // Заменяем текущую аватарку
                if (avatarImg) {
                    console.log('Replacing existing avatar image');
                    avatarImg.style.opacity = '0';
                    avatarImg.style.transition = 'opacity 0.3s ease';
                    
                    setTimeout(() => {
                        avatarImg.src = e.target.result;
                        avatarImg.style.opacity = '1';
                        
                        // Загружаем на сервер
                        uploadAvatar(file, oldAvatarSrc);
                    }, 300);
                } else if (avatarInitials) {
                    console.log('Replacing initials with image');
                    avatarInitials.style.opacity = '0';
                    avatarInitials.style.transition = 'opacity 0.3s ease';
                    
                    setTimeout(() => {
                        // Создаем изображение вместо инициалов
                        const newAvatarImg = document.createElement('img');
                        newAvatarImg.src = e.target.result;
                        newAvatarImg.className = 'avatar-img';
                        newAvatarImg.alt = '<?= e($profile['username']) ?>';
                        newAvatarImg.id = 'current-avatar';
                        newAvatarImg.style.width = '100%';
                        newAvatarImg.style.height = '100%';
                        newAvatarImg.style.objectFit = 'cover';
                        newAvatarImg.style.opacity = '0';
                        newAvatarImg.style.transition = 'opacity 0.3s ease';
                        
                        avatarInitials.parentNode.replaceChild(newAvatarImg, avatarInitials);
                        
                        setTimeout(() => {
                            newAvatarImg.style.opacity = '1';
                        }, 50);
                        
                        // Загружаем на сервер
                        uploadAvatar(file, oldAvatarSrc);
                    }, 300);
                }
            };
            tempImg.onerror = function() {
                console.error('Error loading temp image');
                hideAvatarLoader();
                showNotification('Ошибка загрузки изображения', 'error');
            };
            tempImg.src = e.target.result;
        };
        
        reader.onerror = function() {
            console.error('Error reading file');
            hideAvatarLoader();
            showNotification('Ошибка чтения файла', 'error');
            avatarUpload.value = '';
        };
        
        reader.readAsDataURL(file);
    });
    
    function showAvatarLoader() {
        console.log('Showing avatar loader');
        const loader = document.createElement('div');
        loader.className = 'avatar-loader';
        loader.id = 'avatar-loader';
        
        // Создаем и добавляем элемент для анимации
        const spinner = document.createElement('div');
        spinner.style.cssText = `
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255, 255, 255, 0.2);
            border-top-color: #00a8ff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        `;
        loader.appendChild(spinner);
        
        if (avatarFrame) {
            avatarFrame.appendChild(loader);
        }
    }
    
    function hideAvatarLoader() {
        console.log('Hiding avatar loader');
        const loader = document.getElementById('avatar-loader');
        if (loader) {
            loader.remove();
        }
    }
    
    function uploadAvatar(file, oldAvatarSrc) {
        console.log('Uploading avatar to server');
        showNotification('Загрузка аватарки...', 'info');
        
        const formData = new FormData();
        formData.append('avatar', file);
        
        // Используем тот же endpoint, что и в профиле
        fetch('../includes/update_avatar.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin' // Отправляем куки
        })
        .then(response => {
            console.log('Server response status:', response.status);
            
            // Сначала получаем текст для отладки
            return response.text().then(text => {
                console.log('Server response text:', text.substring(0, 200));
                
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed JSON response:', data);
                    return data;
                } catch (e) {
                    console.error('Failed to parse JSON:', e);
                    console.error('Response text:', text);
                    throw new Error('Сервер вернул некорректный ответ. Пожалуйста, попробуйте позже.');
                }
            });
        })
        .then(data => {
            console.log('Server data:', data);
            hideAvatarLoader();
            
            if (data.success) {
                showNotification('Аватарка успешно обновлена!', 'success');
                
                // Обновляем страницу после небольшой задержки
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showNotification(data.message || 'Ошибка при загрузке аватарки', 'error');
                // Восстанавливаем старую аватарку при ошибке
                restoreOldAvatar(oldAvatarSrc);
            }
        })
        .catch(error => {
            console.error('Upload error:', error);
            hideAvatarLoader();
            showNotification('Ошибка загрузки: ' + error.message, 'error');
            restoreOldAvatar(oldAvatarSrc);
        })
        .finally(() => {
            if (avatarUpload) avatarUpload.value = '';
        });
    }
    
    function restoreOldAvatar(oldAvatarSrc) {
        console.log('Restoring old avatar');
        if (oldAvatarSrc) {
            if (avatarImg) {
                avatarImg.style.opacity = '0';
                setTimeout(() => {
                    avatarImg.src = oldAvatarSrc;
                    avatarImg.style.opacity = '1';
                }, 300);
            }
        }
    }
    
    // Анимация при наведении на аватарку
    function setupAvatarHoverEffects() {
        console.log('Setting up hover effects');
        const avatarElements = [avatarImg, avatarInitials, avatarHoverOverlay, avatarFrame];
        
        avatarElements.forEach(element => {
            if (element) {
                element.addEventListener('mouseenter', function() {
                    if (avatarFrame) {
                        avatarFrame.style.transform = 'scale(1.05)';
                        avatarFrame.style.boxShadow = '0 25px 60px rgba(0, 168, 255, 0.5)';
                    }
                });
                
                element.addEventListener('mouseleave', function() {
                    if (avatarFrame) {
                        avatarFrame.style.transform = 'scale(1)';
                        avatarFrame.style.boxShadow = '0 15px 40px rgba(0, 0, 0, 0.8)';
                    }
                });
            }
        });
    }
    
    setupAvatarHoverEffects();
});
<?php endif; ?>
    // Уведомления
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 
                              type === 'error' ? 'exclamation-circle' : 
                              'info-circle'}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }

    // Инициализация
    document.addEventListener('DOMContentLoaded', function() {
        animateStats();
        
        // Инициализируем выпадающий блок "О себе"
        const bioContent = document.getElementById('bio-content');
        if (bioContent && bioContent.textContent.trim().length > 200) {
            bioContent.classList.remove('expanded');
        }
    });


// Переменные для хранения выбранных кастомизаций
let selectedCustomizations = {
    background: '<?= $active_customizations['background'] ?? 'default' ?>',
    frame: '<?= $active_customizations['frame'] ?? 'default' ?>',
    effect: '<?= $active_customizations['effect'] ?? 'none' ?>',
    banner_style: '<?= $active_customizations['banner_style'] ?? 'default' ?>'
};

const userTier = "<?= $profile['subscription_tier'] ?>";

// Открытие модального окна кастомизации
function openCustomizationModal() {
    const modal = document.getElementById('customization-modal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Плавное появление
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
    }
}

// Закрытие модального окна
function closeCustomizationModal() {
    const modal = document.getElementById('customization-modal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }, 300);
    }
}

// Выбор кастомизации
function selectCustomization(type, value, requiredTier = 'free') {
    // Проверка доступа
    if (!hasAccess(requiredTier)) {
        showNotification('Эта функция доступна только для ' + getTierName(requiredTier) + ' подписки', 'error');
        return;
    }
    
    // Сброс выбранного класса у всех опций этого типа
    document.querySelectorAll(`[onclick*="${type}"]`).forEach(option => {
        option.classList.remove('selected');
    });
    
    // Добавление класса выбранной опции
    const currentOption = document.querySelector(`[onclick*="${type}, '${value}'"]`);
    if (currentOption) {
        currentOption.classList.add('selected');
    }
    
    // Сохранение выбора
    selectedCustomizations[type] = value;
    
    // Предпросмотр в реальном времени
    applyPreview(type, value);
}

// Проверка доступа к функции
function hasAccess(requiredTier) {
    if (requiredTier === 'free') return true;
    if (requiredTier === 'premium' && (userTier === 'premium' || userTier === 'pro')) return true;
    if (requiredTier === 'pro' && userTier === 'pro') return true;
    return false;
}

// Получение названия уровня подписки
function getTierName(tier) {
    const names = {
        'free': 'Бесплатной',
        'premium': 'Премиум',
        'pro': 'PRO'
    };
    return names[tier] || tier;
}

// Применение предпросмотра
function applyPreview(type, value) {
    const profileHeader = document.querySelector('.profile-header');
    const avatarFrame = document.querySelector('.avatar-frame');
    
    if (!profileHeader) return;
    
    // Временное применение стилей для предпросмотра
    switch(type) {
        case 'background':
            // Удаляем старые классы фона
            profileHeader.classList.remove('bg-default', 'bg-cosmic', 'bg-nebula', 'bg-galaxy');
            // Добавляем новый
            profileHeader.classList.add('bg-' + value);
            break;
            
        case 'frame':
            if (avatarFrame) {
                avatarFrame.classList.remove('avatar-frame-default', 'avatar-frame-gold', 'avatar-frame-fire');
                avatarFrame.classList.add('avatar-frame-' + value);
            }
            break;
            
        case 'effect':
            // Удаляем старые эффекты
            profileHeader.classList.remove('particles-effect', 'snow-effect', 'sparks-effect', 'avatar-glow-effect');
            if (value !== 'none') {
                profileHeader.classList.add(value + '-effect');
            }
            break;
            
        case 'banner_style':
            // Для баннера потребуется обновление через CSS переменные
            break;
    }
}

// Сохранение кастомизаций
function saveCustomizations() {
    showNotification('Сохранение кастомизаций...', 'info');
    
    // Подготовка данных
    const data = {
        customizations: selectedCustomizations
    };
    
    // Отправка на сервер
    fetch('../includes/save_customization.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data),
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showNotification('Кастомизации успешно сохранены!', 'success');
            
            // Обновляем страницу через 1.5 секунды
            setTimeout(() => {
                window.location.reload();
            }, 1500);
            
            closeCustomizationModal();
        } else {
            showNotification(result.message || 'Ошибка при сохранении', 'error');
        }
    })
    .catch(error => {
        console.error('Ошибка:', error);
        showNotification('Ошибка сети при сохранении', 'error');
    });
}

// Привязка событий
document.addEventListener('DOMContentLoaded', function() {
    // Закрытие модального окна при клике вне его
    const modal = document.getElementById('customization-modal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeCustomizationModal();
            }
        });
    }
    
    // Закрытие по Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
            closeCustomizationModal();
        }
    });
});
    </script>

    


</body>
</html>