<?php
// includes/header.php
// Проверяем активную страницу для подсветки меню
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= isset($page_title) ? e($page_title) . ' | ' : '' ?><?= SITE_NAME ?></title>
    
    <meta name="description" content="ART Platform - Сообщество цифровых художников. Покупайте, продавайте и делитесь цифровым искусством.">
    <meta name="keywords" content="цифровое искусство, арт, художники, NFT, галерея, творчество">
    <meta property="og:title" content="<?= isset($page_title) ? e($page_title) . ' | ' : '' ?><?= SITE_NAME ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] ?>">
    
    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="../assets/favicon/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon/favicon-16x16.png">
    <link rel="manifest" href="../assets/favicon/site.webmanifest">
    
    <!-- Preconnect ПЕРВЫМ для ускорения внешних ресурсов -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    
    <!-- Минифицированный CSS-бандл (все стили в одном файле) -->
    <?php
    // Версионирование по времени изменения файла (кэшируется браузером корректно)
    $css_file = __DIR__ . '/../assets/css/bundle.min.css';
    $css_ver = file_exists($css_file) ? filemtime($css_file) : '1';
    ?>
    <link rel="stylesheet" href="../assets/css/bundle.min.css?v=<?= $css_ver ?>">
    <!-- Font Awesome с preload для иконок -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
</head>
<body <?php echo isLoggedIn() ? 'class="user-logged-in"' : ''; ?>>
    
    <!-- Анимация загрузки -->
    <div class="page-loader">
        <div class="loader-cosmic">
            <div class="cosmic-ring"></div>
            <div class="cosmic-center"></div>
            <div class="cosmic-particles"></div>
        </div>
        <div class="loader-text">Загрузка ART Platform...</div>
    </div>
    
    <!-- Кнопка прокрутки наверх -->
    <button class="scroll-to-top" aria-label="Прокрутить наверх">
        <i class="fas fa-chevron-up"></i>
    </button>
    
    <!-- Уведомления (будет заполняться JavaScript) -->
    <div id="notification-center"></div>
    
    <!-- Основная навигация -->
    <nav class="navbar cosmic-nav">
        <div class="cosmic-bg"></div>
        <div class="nav-shooting-stars"></div>
        
        <div class="container navbar-container">
        <!-- Логотип -->
        <a href="../public/index.php" class="navbar-brand">
            <div class="brand-wrapper">
                <div class="logo-image-wrapper">
                    <img src="../assets/favicon/favicon-96x96.png" 
                        alt="ART Platform"
                        class="header-logo-image"
                        width="40"
                        height="40"
                        loading="eager">
                    
                    <!-- Тонкое свечение -->
                    <div class="logo-glow"></div>
                </div>
                
                <span class="brand-text">
                    <span class="brand-main">ART</span>
                    <span class="brand-sub">Platform</span>
                </span>
            </div>
        </a>
            
            <!-- Мобильное меню -->
            <button class="menu-toggle cosmic-toggle" aria-label="Toggle menu" aria-expanded="false">
                <div class="menu-icon">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </button>
            
            <!-- Меню -->
            <ul class="navbar-menu" role="menubar">
                
                <!-- Галерея -->
                <li class="navbar-item">
                    <a href="../public/gallery.php" class="<?= $current_page == 'gallery.php' ? 'active cosmic-active' : '' ?>">
                        <i class="fas fa-images"></i>
                        <span>Галерея</span>
                    </a>
                </li>

                <!-- Поиск (улучшенный) -->
                <li class="navbar-item search-item">
                    <form class="navbar-search cosmic-search" action="../public/artwork.php" method="GET" role="search">
                        <div class="search-wrapper">
                            <i class="fas fa-search search-icon"></i>
                            <input
                                type="text"
                                class="navbar-search-input"
                                placeholder="Искать работы, художников..."
                                name="q"
                                value="<?= e($_GET['q'] ?? '') ?>"
                                aria-label="Поиск по сайту"
                                autocomplete="off"
                            >
                            <button type="button" class="search-clear" aria-label="Очистить поиск">
                                <i class="fas fa-times"></i>
                            </button>
                            <div class="search-suggestions"></div>
                        </div>
                    </form>
                </li>
                
                <?php if (isLoggedIn()): ?>
                    <?php 
                    $current_user = getCurrentUser();
                    $avatar_url = $current_user && $current_user['avatar'] 
                        ? BASE_URL . ltrim($current_user['avatar'], '/')
                        : '../assets/images/default-avatar.png';
                    ?>

                    <!-- Иконки для авторизованных -->
                    <!-- Подписка -->
                    <li class="navbar-item icon-item">
                        <a href="../dashboard/subscription.php" 
                           class="navbar-icon-link cosmic-icon" 
                           title="Подписка"
                           data-badge="<?= $current_user['subscription_tier'] != 'free' ? 'PRO' : '' ?>">
                            <i class="fas fa-crown <?= $current_user['subscription_tier'] != 'free' ? 'premium' : '' ?>"></i>
                            <span class="icon-label">Подписка</span>
                        </a>
                    </li>

                    <!-- Загрузка -->
                    <li class="navbar-item icon-item">
                        <a href="../dashboard/add_work.php" 
                           class="navbar-icon-link cosmic-icon" 
                           title="Добавить работу">
                            <i class="fas fa-upload"></i>
                            <span class="icon-label">Загрузить</span>
                        </a>
                    </li>

                    <!-- Сообщения -->
                    <li class="navbar-item icon-item">
                        <a href="../dashboard/messages.php" 
                           class="navbar-icon-link cosmic-icon" 
                           title="Сообщения"
                           data-badge="12">
                            <i class="fas fa-paper-plane"></i>
                            <span class="icon-label">Сообщения</span>
                            <span class="msg-badge">12</span>
                        </a>
                    </li>

                    <!-- Админ-панель -->
                    <?php if (isAdmin()): ?>
                        <li class="navbar-item admin-item">
                            <a href="../admin/dashboard.php" 
                               class="admin-link cosmic-admin" 
                               title="Админ-панель">
                                <i class="fas fa-shield-alt"></i>
                                <span class="icon-label">Админ</span>
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Меню пользователя -->
                    <li class="navbar-item user-menu">
                        <div class="dropdown cosmic-dropdown">
                            <button class="dropdown-toggle user-toggle cosmic-user-toggle" type="button" aria-expanded="false">
                                <div class="user-avatar-container cosmic-avatar">
                                    <div class="avatar-wrapper">
                                        <?php if ($avatar_url): ?>
                                            <img src="<?= e($avatar_url) ?>" 
                                                 alt="Аватар <?= e($_SESSION['username']) ?>" 
                                                 class="avatar-small"
                                                 loading="lazy">
                                        <?php else: ?>
                                            <span class="avatar-placeholder-small cosmic-initials">
                                                <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($current_user['subscription_tier'] != 'free'): ?>
                                            <div class="avatar-premium-badge" title="Премиум пользователь">
                                                <i class="fas fa-crown"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-info">
                                        <span class="username"><?= e($_SESSION['username']) ?></span>
                                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                                    </div>
                                </div>
                            </button>
                            
                            <!-- Выпадающее меню с баннером -->
                            <div class="dropdown-menu cosmic-dropdown-menu" role="menu">
                                <!-- Баннер профиля -->
                                <div class="dropdown-profile-header" style="background: linear-gradient(135deg, var(--cosmic-blue), var(--nebula-purple));">
                                    <?php if (!empty($current_user['banner'])): ?>
                                        <div class="profile-banner-mini">
                                            <img src="<?= e(getBannerDisplayPath($current_user['banner'])) ?>" 
                                                 alt="Баннер профиля" 
                                                 class="banner-mini-img">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="profile-avatar-large">
                                        <?php if ($avatar_url): ?>
                                            <img src="<?= e($avatar_url) ?>" 
                                                 class="avatar-large cosmic-avatar-large"
                                                 alt="<?= e($_SESSION['username']) ?>">
                                        <?php else: ?>
                                            <span class="avatar-placeholder-large">
                                                <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
                                            </span>
                                        <?php endif; ?>
                                        <div class="avatar-glow"></div>
                                    </div>
                                    
                                    <div class="profile-details">
                                        <strong class="profile-name"><?= e($_SESSION['username']) ?></strong>
                                        <div class="profile-subscription-tier">
                                            <i class="fas fa-crown <?= $current_user['subscription_tier'] != 'free' ? 'premium' : '' ?>"></i>
                                            <span>Подписка: <?= e(ucfirst($current_user['subscription_tier'])) ?></span>
                                        </div>
                                        <div class="profile-balance">
                                            <i class="fas fa-wallet"></i>
                                            <span>Баланс: <?= e($current_user['balance'] ?? 0) ?> ₽</span>
                                        </div>
                                        <?php if (isAdmin()): ?>
                                            <span class="admin-badge cosmic-badge">
                                                <i class="fas fa-shield-alt"></i> Admin
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="dropdown-divider"></div>
                                
                                <!-- Основное меню -->
                                <a href="../dashboard/dashboard.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-tachometer-alt"></i>
                                    <span>Личный кабинет</span>
                                </a>
                                <a href="../public/profile.php?id=<?= e($current_user['id'] ?? '') ?>" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-user"></i>
                                    <span>Мой профиль</span>
                                </a>
                                <a href="../dashboard/my_works.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-images"></i>
                                    <span>Мои работы</span>
                                </a>
                                
                                <div class="dropdown-divider"></div>
                                
                                <!-- Настройки -->
                                <a href="../dashboard/profile_settings.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-user-edit"></i>
                                    <span>Редактировать профиль</span>
                                </a>
                                <a href="../dashboard/purchases.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-shopping-bag"></i>
                                    <span>Мои покупки</span>
                                </a>
                                <a href="../dashboard/favorites.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-heart"></i>
                                    <span>Избранное</span>
                                </a>
                                
                                <div class="dropdown-divider"></div>
                                
                                <!-- Админ-меню -->
                                <?php if (isAdmin()): ?>
                                    <div class="dropdown-section">
                                        <a href="../admin/dashboard.php" class="dropdown-item admin-item" role="menuitem">
                                            <i class="fas fa-cogs"></i>
                                            <span>Панель-Администратора</span>
                                        </a>
                                    </div>
                                    <div class="dropdown-divider"></div>
                                <?php endif; ?>
                                
                                <!-- Выход -->
                                <a href="../public/logout.php" class="dropdown-item logout-item" role="menuitem">
                                    <i class="fas fa-sign-out-alt"></i>
                                    <span>Выйти</span>
                                </a>
                            </div>
                        </div>
                    </li>

                <?php else: ?>
                    <!-- ДЛЯ НЕАВТОРИЗОВАННЫХ -->
                    <li class="navbar-item auth-item">
                        <a href="../public/login.php" class="btn btn-outline-primary cosmic-btn">
                            <i class="fas fa-sign-in-alt"></i>
                            <span>Войти</span>
                        </a>
                    </li>
                    <li class="navbar-item auth-item">
                        <a href="../public/register.php" class="btn btn-primary cosmic-btn cosmic-gradient">
                            <i class="fas fa-user-plus"></i>
                            <span>Регистрация</span>
                            <div class="btn-glow"></div>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Прогресс скролла -->
        <div class="nav-scroll-progress">
            <div class="scroll-progress-bar"></div>
        </div>
    </nav>
    
    <!-- Всплывающие сообщения -->
    <?php if (isset($_SESSION['flash_message'])): ?>
        <?php
        // Определяем иконку для типа сообщения
        $icon = 'info-circle';
        if (isset($_SESSION['flash_type'])) {
            if ($_SESSION['flash_type'] == 'success') {
                $icon = 'check-circle';
            } elseif ($_SESSION['flash_type'] == 'error') {
                $icon = 'exclamation-circle';
            }
        }
        ?>
        
        <div class="container">
            <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> cosmic-alert" role="alert">
                <button class="alert-close" aria-label="Закрыть">
                    <i class="fas fa-times"></i>
                </button>
                <div class="alert-content">
                    <i class="fas fa-<?= $icon ?>"></i>
                    <span><?= e($_SESSION['flash_message'] ?? '') ?></span>
                </div>
            </div>
        </div>
        <?php 
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        ?>
    <?php endif; ?>

   <script>
// Отложенная загрузка
document.addEventListener('DOMContentLoaded', function() {
    // Скрываем лоадер
    const loader = document.querySelector('.page-loader');
    if (loader) {
        setTimeout(() => {
            loader.style.opacity = '0';
            loader.style.visibility = 'hidden';
        }, 300);
    }
    
    // Мобильное меню с анимацией
    const menuToggle = document.querySelector('.menu-toggle');
    const navbarMenu = document.querySelector('.navbar-menu');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            const isActive = navbarMenu.classList.toggle('active');
            menuToggle.classList.toggle('active');
            menuToggle.setAttribute('aria-expanded', isActive);
            
            // Блокируем скролл тела при открытом меню
            document.body.style.overflow = isActive ? 'hidden' : '';
        });
        
        // Закрытие меню при клике на ссылку
        document.querySelectorAll('.navbar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                navbarMenu.classList.remove('active');
                menuToggle.classList.remove('active');
                menuToggle.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            });
        });
        
        // Закрытие при клике вне меню
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.navbar-menu') && !e.target.closest('.menu-toggle')) {
                navbarMenu.classList.remove('active');
                menuToggle.classList.remove('active');
                menuToggle.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }
        });
    }
    
    // Параллакс и скролл эффекты
    let lastScrollTop = 0;
    const navbar = document.querySelector('.navbar');
    const scrollProgress = document.querySelector('.scroll-progress-bar');
    const scrollToTop = document.querySelector('.scroll-to-top');
    
    window.addEventListener('scroll', () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        // Эффект при скролле
        if (scrollTop > 100) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
        
        // Прогресс скролла
        if (scrollProgress) {
            const windowHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (scrollTop / windowHeight) * 100;
            scrollProgress.style.width = scrolled + '%';
        }
        
        // Кнопка "наверх"
        if (scrollToTop) {
            if (scrollTop > 300) {
                scrollToTop.classList.add('visible');
            } else {
                scrollToTop.classList.remove('visible');
            }
        }
        
        // Параллакс для фона
        const parallaxElements = document.querySelectorAll('.cosmic-bg');
        parallaxElements.forEach(el => {
            const speed = 0.3;
            el.style.transform = `translateY(${scrollTop * speed}px)`;
        });
        
        lastScrollTop = scrollTop;
    });
    
    // Кнопка "наверх"
    if (scrollToTop) {
        scrollToTop.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // Улучшенное выпадающее меню пользователя
    const dropdownToggle = document.querySelector('.user-toggle');
    const dropdowns = document.querySelectorAll('.dropdown');
    
    if (dropdownToggle) {
        dropdownToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = this.closest('.dropdown');
            const isActive = dropdown.classList.toggle('active');
            
            // Поворот стрелочки
            const chevron = this.querySelector('.dropdown-arrow');
            if (chevron) {
                chevron.style.transform = isActive ? 'rotate(180deg)' : 'rotate(0deg)';
            }
            
            // Закрытие других открытых дропдаунов
            dropdowns.forEach(otherDropdown => {
                if (otherDropdown !== dropdown) {
                    otherDropdown.classList.remove('active');
                    const otherChevron = otherDropdown.querySelector('.dropdown-arrow');
                    if (otherChevron) {
                        otherChevron.style.transform = 'rotate(0deg)';
                    }
                }
            });
            
            this.setAttribute('aria-expanded', isActive);
        });
        
        // Закрытие при клике вне меню
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown')) {
                dropdowns.forEach(dropdown => {
                    dropdown.classList.remove('active');
                    const chevron = dropdown.querySelector('.dropdown-arrow');
                    if (chevron) {
                        chevron.style.transform = 'rotate(0deg)';
                    }
                });
            }
        });
        
        // Закрытие по Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                dropdowns.forEach(dropdown => {
                    dropdown.classList.remove('active');
                    const chevron = dropdown.querySelector('.dropdown-arrow');
                    if (chevron) {
                        chevron.style.transform = 'rotate(0deg)';
                    }
                });
            }
        });
    }
    
    // Улучшенный поиск с автодополнением
    const searchInput = document.querySelector('.navbar-search-input');
    const searchClear = document.querySelector('.search-clear');
    const searchSuggestions = document.querySelector('.search-suggestions');
    
    if (searchInput) {
        let searchTimeout;
        let searchAbortController;
        
        // Очистка поиска
        if (searchClear) {
            searchClear.addEventListener('click', () => {
                searchInput.value = '';
                searchInput.focus();
                searchClear.style.opacity = '0';
                hideSuggestions();
            });
            
            searchInput.addEventListener('input', () => {
                searchClear.style.opacity = searchInput.value ? '1' : '0';
            });
        }
        
        // Автодополнение
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            
            if (searchAbortController) {
                searchAbortController.abort();
            }
            
            const query = this.value.trim();
            
            if (query.length < 2) {
                hideSuggestions();
                return;
            }
            
            searchTimeout = setTimeout(() => {
                fetchSearchSuggestions(query);
            }, 300);
        });
        
        // Фокус на поле поиска
        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                fetchSearchSuggestions(this.value.trim());
            }
        });
        
        // Закрытие при клике вне поля
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.navbar-search')) {
                hideSuggestions();
            }
        });
        
        // Закрытие по Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                hideSuggestions();
            }
        });
        
        async function fetchSearchSuggestions(query) {
            searchAbortController = new AbortController();
            
            try {
                const response = await fetch(`../api/search/suggestions.php?q=${encodeURIComponent(query)}`, {
                    signal: searchAbortController.signal
                });
                
                if (!response.ok) throw new Error('Network response was not ok');
                
                const data = await response.json();
                showSuggestions(data);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Search suggestions error:', error);
                }
            }
        }
        
        function showSuggestions(data) {
            if (!searchSuggestions) return;
            
            // Очистка предыдущих результатов
            searchSuggestions.innerHTML = '';
            
            if (data.length === 0) {
                searchSuggestions.innerHTML = '<div class="suggestion-item"><span>Ничего не найдено</span></div>';
                searchSuggestions.classList.add('active');
                return;
            }
            
            // Группировка по типу
            const grouped = {
                artworks: [],
                users: [],
                tags: []
            };
            
            data.forEach(item => {
                if (item.type === 'artwork') grouped.artworks.push(item);
                else if (item.type === 'user') grouped.users.push(item);
                else if (item.type === 'tag') grouped.tags.push(item);
            });
            
            // Создание HTML
            let html = '';
            
            // Работы
            if (grouped.artworks.length > 0) {
                html += '<div class="suggestion-section"><span class="section-title">Работы</span>';
                grouped.artworks.forEach(item => {
                    html += `
                        <div class="suggestion-item" data-type="artwork" data-id="${item.id}">
                            <i class="fas fa-image"></i>
                            <span class="suggestion-text">${escapeHtml(item.title)}</span>
                            <span class="suggestion-type">Работа</span>
                        </div>
                    `;
                });
                html += '</div>';
            }
            
            // Пользователи
            if (grouped.users.length > 0) {
                html += '<div class="suggestion-section"><span class="section-title">Художники</span>';
                grouped.users.forEach(item => {
                    html += `
                        <div class="suggestion-item" data-type="user" data-id="${item.id}">
                            <i class="fas fa-user"></i>
                            <span class="suggestion-text">${escapeHtml(item.username)}</span>
                            <span class="suggestion-type">Художник</span>
                        </div>
                    `;
                });
                html += '</div>';
            }
            
            // Теги
            if (grouped.tags.length > 0) {
                html += '<div class="suggestion-section"><span class="section-title">Теги</span>';
                grouped.tags.forEach(item => {
                    html += `
                        <div class="suggestion-item" data-type="tag" data-id="${item.id}">
                            <i class="fas fa-tag"></i>
                            <span class="suggestion-text">${escapeHtml(item.name)}</span>
                            <span class="suggestion-type">Тег</span>
                        </div>
                    `;
                });
                html += '</div>';
            }
            
            searchSuggestions.innerHTML = html;
            searchSuggestions.classList.add('active');
            
            // Обработка кликов по предложениям
            searchSuggestions.querySelectorAll('.suggestion-item').forEach(item => {
                item.addEventListener('click', () => {
                    const type = item.dataset.type;
                    const id = item.dataset.id;
                    
                    switch(type) {
                        case 'artwork':
                            window.location.href = `../public/artwork.php?id=${id}`;
                            break;
                        case 'user':
                            window.location.href = `../public/profile.php?id=${id}`;
                            break;
                        case 'tag':
                            window.location.href = `../public/gallery.php?tag=${encodeURIComponent(item.querySelector('.suggestion-text').textContent)}`;
                            break;
                    }
                    
                    hideSuggestions();
                });
            });
        }
        
        function hideSuggestions() {
            if (searchSuggestions) {
                searchSuggestions.classList.remove('active');
            }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    }
    
    // Алерты с анимацией
    const alerts = document.querySelectorAll('.cosmic-alert');
    alerts.forEach(alert => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.style.animation = 'slideOutRight 0.3s ease forwards';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            });
        }
        
        // Автоматическое скрытие через 5 секунд
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.animation = 'slideOutRight 0.3s ease forwards';
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 300);
            }
        }, 5000);
    });
    
    // Переключение темы
    const themeSwitches = document.querySelectorAll('.theme-switch');
    const currentTheme = localStorage.getItem('theme') || 'dark';
    
    // Применение сохраненной темы
    document.documentElement.setAttribute('data-theme', currentTheme);
    
    themeSwitches.forEach(switchBtn => {
        // Помечаем активную тему
        if (switchBtn.dataset.theme === currentTheme) {
            switchBtn.classList.add('active');
        }
        
        switchBtn.addEventListener('click', () => {
            const theme = switchBtn.dataset.theme;
            
            // Обновление активной кнопки
            themeSwitches.forEach(btn => btn.classList.remove('active'));
            switchBtn.classList.add('active');
            
            // Применение темы
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            
            // Анимация перехода
            document.body.style.transition = 'background-color 0.3s ease';
            setTimeout(() => {
                document.body.style.transition = '';
            }, 300);
        });
    });
    
    // Система уведомлений
    window.showNotification = function(message, type = 'info', duration = 5000) {
        const notificationCenter = document.getElementById('notification-center');
        if (!notificationCenter) return;
        
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 
                              type === 'error' ? 'exclamation-circle' : 
                              type === 'warning' ? 'exclamation-triangle' : 
                              'info-circle'}"></i>
            <span>${message}</span>
        `;
        
        notificationCenter.appendChild(notification);
        
        // Показ с анимацией
        requestAnimationFrame(() => {
            notification.classList.add('show');
        });
        
        // Автоматическое скрытие
        const autoHide = setTimeout(() => {
            notification.classList.remove('show');
            notification.classList.add('hide');
            
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }, duration);
        
        // Ручное скрытие при клике
        notification.addEventListener('click', () => {
            clearTimeout(autoHide);
            notification.classList.remove('show');
            notification.classList.add('hide');
            
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        });
    };
    
    
    async function loadMessages() {
        try {
            const response = await fetch('../api/messages/unread_count.php');
            const data = await response.json();
            
            if (data.success) {
                const badge = document.querySelector('.msg-badge');
                if (badge && data.count > 0) {
                    badge.textContent = data.count > 99 ? '99+' : data.count;
                    badge.style.display = 'flex';
                }
            }
        } catch (error) {
            console.error('Error loading messages:', error);
        }
    }
    
    // Анимация для иконок при наведении
    const iconLinks = document.querySelectorAll('.cosmic-icon');
    iconLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        link.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Добавление активного класса к текущей странице
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.navbar-item > a');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.classList.add('active');
        }
    });
    
    // (дублированный scroll-listener удалён для экономии ресурсов)
    
    // Предзагрузка важных страниц
    if (isLoggedIn()) {
        const importantPages = [
            '../dashboard/dashboard.php',
            '../dashboard/add_work.php',
            '../dashboard/profile_settings.php'
        ];
        
        // Используем requestIdleCallback для фоновой загрузки
        if ('requestIdleCallback' in window) {
            requestIdleCallback(() => {
                importantPages.forEach(page => {
                    const link = document.createElement('link');
                    link.rel = 'prefetch';
                    link.href = page;
                    document.head.appendChild(link);
                });
            });
        }
    }
});

// Глобальные функции
function isLoggedIn() {
    return document.body.classList.contains('user-logged-in');
}

// Ресайз окна с троттлингом
let resizeTimeout;
window.addEventListener('resize', () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        // Обновление мобильного меню при изменении размера
        const navbarMenu = document.querySelector('.navbar-menu');
        const menuToggle = document.querySelector('.menu-toggle');
        
        if (window.innerWidth > 992) {
            navbarMenu.classList.remove('active');
            if (menuToggle) {
                menuToggle.classList.remove('active');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
            document.body.style.overflow = '';
        }
    }, 250);
});

// Интеграция с Service Worker (если используется)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(error => {
            console.log('ServiceWorker registration failed:', error);
        });
    });
}

// Обработка офлайн/онлайн статуса
window.addEventListener('online', () => {
    showNotification('Соединение восстановлено', 'success');
});

window.addEventListener('offline', () => {
    showNotification('Потеряно соединение с интернетом', 'error');
});

// Сохранение позиции скролла
window.addEventListener('beforeunload', () => {
    sessionStorage.setItem('scrollPosition', window.pageYOffset);
});

// Восстановление позиции скролла
window.addEventListener('load', () => {
    const savedPosition = sessionStorage.getItem('scrollPosition');
    if (savedPosition) {
        window.scrollTo(0, parseInt(savedPosition));
        sessionStorage.removeItem('scrollPosition');
    }
});


</script>