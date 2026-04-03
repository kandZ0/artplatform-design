<?php
// public/index.php

require_once '../includes/bootstrap.php';

$page_title = 'Главная | ART Platform - Космическая платформа для творцов';

// Подключаем внешний класс из bootstrap
$artwork = new Artwork($mysqli);
// Получаем ровно 10 работ для сетки 5x2
$featured_works = $artwork->getGallery([], 10, 0);

include '../includes/header.php';
?>

<main class="home-page">
    <!-- Космический фон -->
    <div class="home-cosmic-bg">
        <div class="home-stars"></div>
    </div>
    
    <!-- Герой-секция -->
    <section class="home-hero-section">
        <div class="home-hero-content">
            <h1 class="home-hero-title">Космическая Платформа для Творцов</h1>
            <p class="home-hero-subtitle">Ваше искусство выходит за пределы воображения. Создавайте, делитесь и монетизируйте ваше творчество в первом космическом арт-сообществе.</p>
            <div class="home-hero-actions">
                <a href="gallery.php" class="home-hero-btn home-hero-btn-primary">
                    <i class="fas fa-rocket"></i> Исследовать Галерею
                </a>
                <a href="register.php" class="home-hero-btn home-hero-btn-secondary">
                    <i class="fas fa-user-astronaut"></i> Присоединиться к Космосу
                </a>
            </div>
        </div>
        <div class="home-floating-elements">
            <div class="home-floating-element"></div>
            <div class="home-floating-element"></div>
            <div class="home-floating-element"></div>
        </div>
    </section>

    <!-- Популярные работы -->
    <section class="home-popular-works">
        <div class="home-section-container">
            <h2 class="home-section-title">Популярные работы</h2>
            <div class="home-gallery-grid">
                <?php if (!empty($featured_works)): ?>
                    <?php foreach ($featured_works as $index => $work): 
                        $work_title = e($work['title']);
                        $artist_name = e($work['username']);
                        $likes_count = e($work['likes_count']);
                        $price = e($work['price']);
                        $avatar_url = $work['avatar'] ?? '../assets/images/default-avatar.png';
                    ?>
                    <!-- Карточка работы -->
                        <div class="home-artwork-card" data-animate>
                            <!-- Изображение работы -->
                            <a href="artwork.php?id=<?= e($work['id']) ?>" class="home-artwork-link">
                                <div class="home-artwork-image">
                                    <?php
                                    $image_url = !empty($work['image_url']) ? htmlspecialchars($work['image_url']) : '../assets/images/default-artwork.jpg';
                                    ?>
                                    <img src="<?= $image_url ?>"
                                         alt="<?= $work_title ?>"
                                         loading="lazy"
                                         width="280"
                                         height="210"
                                         decoding="async">
                                </div>
                            </a>
                            <!-- Информация о работе -->
                            <div class="home-artwork-info">
                                <!-- Название работы -->
                                <h3 class="home-artwork-title">
                                    <a href="artwork.php?id=<?= e($work['id']) ?>"><?= $work_title ?></a>
                                </h3>
                                <!-- Автор работы (avatar + username) -->
                                <div class="home-artist-info">
                                    <img src="<?= e($avatar_url) ?>" 
                                         alt="<?= $artist_name ?>" 
                                         class="home-artist-avatar"
                                         loading="lazy"
                                         width="30"
                                         height="30">
                                    <a href="profile.php?id=<?= e($work['user_id']) ?>" class="home-artist-name">
                                        <?= $artist_name ?>
                                    </a>
                                </div>
                                <!-- Доп инфа -->
                                <div class="home-artwork-meta">
                                    <!-- Кол-во лайков -->
                                    <span class="home-artwork-likes">
                                        <i class="fas fa-heart"></i> <?= $likes_count ?>
                                    </span>
                                    <!-- Цена работы... P.s если цены нет, вывод 0р. то есть Бесплатно -->
                                    <?php if ($price && $price > 0): ?>
                                        <span class="home-price-tag">
                                            <?= number_format($price, 0, ',', ' ') ?> ₽
                                        </span>
                                    <?php elseif ($work['is_free'] ?? false): ?>
                                        <span class="home-price-tag" style="background: var(--cosmic-blue);">
                                            Бесплатно
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="home-no-works">
                        <i class="fas fa-paint-brush"></i>
                        <p>Пока нет работ. Станьте первым!</p>
                        <a href="register.php" class="home-view-all-btn" style="margin-top: var(--space-4);">
                            <i class="fas fa-plus"></i> Создать первую работу
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="home-view-all">
                <a href="gallery.php" class="home-view-all-btn">
                    <span>Смотреть все работы</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Возможности платформы -->
    <section class="home-platform-features">
        <div class="home-section-container">
            <h2 class="home-section-title">Возможности платформы</h2>
            <div class="home-features-grid">
                <div class="home-feature-card" data-animate>
                    <i class="home-feature-icon fas fa-palette"></i>
                    <h3>Профессиональное портфолио</h3>
                    <p>Создайте современное портфолио с продвинутой галереей, статистикой и аналитикой просмотров</p>
                </div>
                <div class="home-feature-card" data-animate>
                    <i class="home-feature-icon fas fa-shopping-cart"></i>
                    <h3>Монетизация работ</h3>
                    <p>Продавайте цифровые работы с защитой авторских прав и безопасными транзакциями</p>
                </div>
                <div class="home-feature-card" data-animate>
                    <i class="home-feature-icon fas fa-users"></i>
                    <h3>Космическое сообщество</h3>
                    <p>Общайтесь с художниками со всего мира, получайте отзывы и находите вдохновение</p>
                </div>
                <div class="home-feature-card" data-animate>
                    <i class="home-feature-icon fas fa-crown"></i>
                    <h3>Премиум возможности</h3>
                    <p>Подписка PRO с увеличенными лимитами, персональной поддержкой и эксклюзивными функциями</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Статистика -->
    <section class="home-statistics">
        <div class="home-section-container">
            <div class="stats-grid">
                <div class="stat-item" data-animate>
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Работ в галерее</div>
                </div>
                <div class="stat-item" data-animate>
                    <div class="stat-number">2K+</div>
                    <div class="stat-label">Художников</div>
                </div>
                <div class="stat-item" data-animate>
                    <div class="stat-number">50K+</div>
                    <div class="stat-label">Продаж</div>
                </div>
                <div class="stat-item" data-animate>
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Безопасность</div>
                </div>
            </div>
        </div>
    </section>
</main>
</body>
</html>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // === ПАРАЛЛАКС ЭФФЕКТ ===
    let isParallaxEnabled = window.innerWidth > 768;
    let ticking = false;
    let mouseX = 0;
    let mouseY = 0;
    
    function updateParallax() {
        if (!isParallaxEnabled) return;
        
        const heroContent = document.querySelector('.home-hero-content');
        if (heroContent) {
            heroContent.style.transform = `translate(${mouseX * 0.5}px, ${mouseY * 0.5}px)`;
        }
        
        const planets = document.querySelectorAll('.home-floating-element');
        planets.forEach((planet, index) => {
            const speed = (index + 1) * 0.1;
            planet.style.transform = `translate(${mouseX * speed}px, ${mouseY * speed}px)`;
        });
    }
    
    document.addEventListener('mousemove', function(e) {
        if (!isParallaxEnabled) return;
        
        mouseX = (e.clientX / window.innerWidth - 0.5) * 10;
        mouseY = (e.clientY / window.innerHeight - 0.5) * 10;
        
        if (!ticking) {
            requestAnimationFrame(function() {
                updateParallax();
                ticking = false;
            });
            ticking = true;
        }
    });
    
    window.addEventListener('resize', function() {
        isParallaxEnabled = window.innerWidth > 768;
    });
    
    // === АНИМАЦИЯ ПРИ СКРОЛЛЕ ===
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
                observer.unobserve(entry.target);
            }
        });
    }, { 
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    document.querySelectorAll('[data-animate]').forEach(el => {
        observer.observe(el);
    });
    
    // === АНИМАЦИЯ СЧЕТЧИКОВ ===
    const statsObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const stats = entry.target.querySelectorAll('.stat-number');
                const values = [10000, 2000, 50000];
                
                stats.forEach((stat, index) => {
                    if (index < 3) {
                        setTimeout(() => {
                            animateCounter(stat, 0, values[index], 1500);
                        }, index * 200);
                    }
                });
                
                statsObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.3 });
    
    const statsSection = document.querySelector('.home-statistics');
    if (statsSection) statsObserver.observe(statsSection);
    
    function animateCounter(element, start, end, duration) {
        const startTime = performance.now();
        
        function step(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Easing function для плавности
            const easedProgress = progress < 0.5 
                ? 2 * progress * progress 
                : 1 - Math.pow(-2 * progress + 2, 2) / 2;
            
            const value = Math.floor(easedProgress * (end - start) + start);
            element.textContent = value.toLocaleString('ru-RU') + '+';
            
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        }
        
        requestAnimationFrame(step);
    }
    
    // === ПРЕДЗАГРУЗКА ИЗОБРАЖЕНИЙ ===
    function preloadImages() {
        const images = document.querySelectorAll('.home-artwork-image img[loading="lazy"]');
        images.forEach(img => {
            const src = img.getAttribute('src');
            if (src) {
                const image = new Image();
                image.src = src;
            }
        });
    }
    
    if (document.readyState === 'complete') {
        setTimeout(preloadImages, 100);
    } else {
        window.addEventListener('load', preloadImages);
    }
});

// Глобальные функции
window.HomePage = {
    init: function() {
        console.log('ART Platform - Главная страница инициализирована');
    },
    
    scrollToSection: function(sectionId) {
        const element = document.getElementById(sectionId);
        if (element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
};

// Инициализация
window.HomePage.init();
</script>

<?php include '../includes/footer.php'; ?>