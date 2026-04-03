<?php
// public/gallery.php

require_once '../includes/bootstrap.php';

$page_title = 'Галерея работ | ART Platform';  // Добавляем title

$artwork = new Artwork($mysqli);

// Фильтры
$filters = [];
if (isset($_GET['category'])) $filters['category'] = $_GET['category'];
if (isset($_GET['for_sale'])) $filters['is_for_sale'] = true;
if (isset($_GET['search'])) $filters['search'] = $_GET['search'];

// Получаем общее количество работ для статистики
$total_works = $artwork->getGalleryCount($filters);
$total_for_sale = $artwork->getGalleryCount(array_merge($filters, ['is_for_sale' => true]));

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 24;  // Увеличили до 24 работ на страницу
$offset = ($page - 1) * $limit;

$works = $artwork->getGallery($filters, $limit, $offset);

// Получаем категории для фильтра
$stmt = $mysqli->query("SELECT DISTINCT category FROM artworks WHERE category IS NOT NULL ORDER BY category");
$categories = [];
while ($row = $stmt->fetch_assoc()) {
    $categories[] = $row;
}

include '../includes/header.php';
?>

<main class="gallery-page">
    <div class="gallery-page-container">

        <!-- Статистика -->
        <div class="gallery-page-stats">
            <div class="gallery-page-stat">
                <span class="gallery-page-stat-number"><?= e($total_works) ?></span>
                <span class="gallery-page-stat-label">Всего работ</span>
            </div>
            <div class="gallery-page-stat">
                <span class="gallery-page-stat-number"><?= e($total_for_sale) ?></span>
                <span class="gallery-page-stat-label">На продаже</span>
            </div>
            <div class="gallery-page-stat">
                <span class="gallery-page-stat-number"><?= e(count($categories)) ?></span>
                <span class="gallery-page-stat-label">Категорий</span>
            </div>
        </div>

        <!-- Фильтры -->
        <div class="gallery-page-filters">
            <form method="GET" class="gallery-page-filter-form" id="galleryFilterForm">
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" name="search" class="form-control" 
                               placeholder="🔍 Поиск по названию или тегам..."
                               value="<?= e($_GET['search'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <select name="category" class="form-control">
                            <option value="">🌌 Все категории</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['category']) ?>" 
                                    <?= isset($_GET['category']) && $_GET['category'] == $cat['category'] ? 'selected' : '' ?>>
                                <?= e($cat['category']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="gallery-page-checkbox-label">
                            <input type="checkbox" name="for_sale" value="1" 
                                   <?= isset($_GET['for_sale']) ? 'checked' : '' ?>>
                            <span>💰 Только для продажи</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="gallery-page-filter-btn" id="filterButton">
                        <i class="fas fa-filter"></i> Применить фильтры
                    </button>
                    <a href="gallery.php" class="gallery-page-reset-btn">
                        <i class="fas fa-redo"></i> Сбросить
                    </a>
                </div>
            </form>
        </div>

        <!-- Галерея -->
        <div class="gallery-page-grid" id="galleryGrid">
            <?php if (empty($works)): ?>
                <div class="gallery-page-no-results">
                    <i class="fas fa-search"></i>
                    <p>Работы не найдены. Попробуйте изменить фильтры.</p>
                </div>
            <?php else: ?>
                <?php foreach ($works as $index => $work): ?>
                <div class="gallery-page-artwork-card gallery-page-card-stagger" 
                     style="--index: <?= e($index) ?>;"
                     data-id="<?= e($work['id']) ?>"
                     data-category="<?= e($work['category'] ?? '') ?>"
                     data-price="<?= e($work['price'] ?? '0') ?>"
                     data-likes="<?= e($work['likes_count']) ?>">
                    
                    <!-- Картинка -->
                    <a href="artwork.php?id=<?= e($work['id']) ?>" class="gallery-page-artwork-link">
                        <div class="gallery-page-artwork-image">
                            <img src="<?= e($work['image_url']) ?>" 
                                 alt="<?= e($work['title']) ?>"
                                 loading="lazy"
                                 onerror="this.src='../assets/images/default-artwork.jpg'">
                        </div>
                    </a>

                    <!-- Информация -->
                    <div class="gallery-page-artwork-info">
                        <h3 class="gallery-page-artwork-title">
                            <a href="artwork.php?id=<?= e($work['id']) ?>">
                                <?= e($work['title']) ?>
                            </a>
                        </h3>
                        
                        <div class="gallery-page-artist-info">
                            <img src="<?= e($work['avatar'] ?? '../assets/images/default-avatar.png') ?>" 
                                 alt="<?= e($work['username']) ?>" 
                                 class="gallery-page-artist-avatar"
                                 onerror="this.src='../assets/images/default-avatar.png'">
                            <a href="profile.php?id=<?= e($work['user_id']) ?>" 
                               class="gallery-page-artist-name"
                               title="Профиль автора">
                                <?= e($work['username']) ?>
                            </a>
                        </div>

                        <div class="gallery-page-artwork-meta">
                            <span class="gallery-page-likes-count" title="Количество лайков">
                                <i class="fas fa-heart"></i> <?= e($work['likes_count']) ?>
                            </span>
                            
                            <?php if ($work['price']): ?>
                                <span class="gallery-page-price" title="Цена">
                                    <?= number_format($work['price'], 2, '.', ' ') ?> ₽
                                </span>
                            <?php else: ?>
                                <span class="gallery-page-free" style="color: var(--comet-gray); font-size: 0.9rem;">
                                    <i class="fas fa-gift"></i> Бесплатно
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Эффект свечения -->
                    <div class="gallery-page-card-glow"></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Пагинация -->
        <?php if (!empty($works) && ($total_works > $limit)): ?>
        <div class="gallery-page-pagination">
            <?php if ($page > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
               class="gallery-page-page-link">
                <i class="fas fa-chevron-left"></i> Предыдущая
            </a>
            <?php endif; ?>
            
            <span class="gallery-page-current-page"><?= e($page) ?></span>
            
            <?php if (count($works) == $limit): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
               class="gallery-page-page-link">
                Следующая <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
// ПРЕМИУМ-ЭФФЕКТЫ ДЛЯ ГАЛЕРЕИ
document.addEventListener('DOMContentLoaded', function() {
    const galleryGrid = document.getElementById('galleryGrid');
    const filterForm = document.getElementById('galleryFilterForm');
    const filterButton = document.getElementById('filterButton');
    const cards = document.querySelectorAll('.gallery-page-artwork-card');
    
    // ===== ЭФФЕКТ ПАРАЛЛАКСА И СВЕЧЕНИЯ =====
    cards.forEach(card => {
        // Эффект движения при наведении
        card.addEventListener('mousemove', function(e) {
            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            // Обновляем позицию свечения
            const glow = this.querySelector('.gallery-page-card-glow');
            if (glow) {
                glow.style.setProperty('--mouse-x', `${x}px`);
                glow.style.setProperty('--mouse-y', `${y}px`);
            }
            
            // Легкий эффект параллакса
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateY = (x - centerX) / 40;
            const rotateX = (centerY - y) / 40;
            
            this.style.transform = `translateY(-15px) scale(1.02) perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = '';
            
            const glow = this.querySelector('.gallery-page-card-glow');
            if (glow) {
                glow.style.opacity = '0';
            }
        });
        
        card.addEventListener('mouseenter', function() {
            const glow = this.querySelector('.gallery-page-card-glow');
            if (glow) {
                glow.style.opacity = '1';
            }
        });
    });
    
    // ===== ЛЕНИВАЯ ЗАГРУЗКА ИЗОБРАЖЕНИЙ =====
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                
                // Эффект появления изображения
                img.style.opacity = '0';
                img.style.filter = 'blur(20px)';
                img.style.transform = 'scale(1.1)';
                
                // Имитация загрузки
                setTimeout(() => {
                    img.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
                    img.style.opacity = '1';
                    img.style.filter = 'blur(0)';
                    img.style.transform = 'scale(1)';
                }, 100);
                
                observer.unobserve(img);
            }
        });
    }, {
        rootMargin: '100px',
        threshold: 0.1
    });
    
    // Наблюдаем за всеми изображениями
    document.querySelectorAll('.gallery-page-artwork-image img').forEach(img => {
        imageObserver.observe(img);
    });
    
    // ===== АНИМАЦИЯ ФИЛЬТРОВ =====
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Эффект нажатия кнопки
            if (filterButton) {
                filterButton.innerHTML = '<span class="gallery-spinner"></span> Поиск...';
                filterButton.disabled = true;
                
                // Эффект частиц
                createParticles(filterButton, 15);
            }
            
            // Анимация загрузки галереи
            if (galleryGrid) {
                galleryGrid.style.opacity = '0.5';
                galleryGrid.style.transform = 'scale(0.98)';
                galleryGrid.style.filter = 'blur(10px)';
            }
            
            // Имитация загрузки
            setTimeout(() => {
                this.submit();
            }, 800);
        });
    }
    
    // Можно добавить сортировку в фильтры
    const filterRow = document.querySelector('.gallery-page-filter-form .form-row');
    if (filterRow) {
        const sortGroup = document.createElement('div');
        sortGroup.className = 'form-group';
        sortGroup.appendChild(sortSelect);
        filterRow.appendChild(sortGroup);
    }
    
    // ===== БЫСТРЫЙ ПРОСМОТР РАБОТЫ =====
    cards.forEach(card => {
        const quickViewBtn = card.querySelector('.gallery-page-action-btn:nth-child(3)');
        if (quickViewBtn) {
            quickViewBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const card = this.closest('.gallery-page-artwork-card');
                const artworkId = card.dataset.id;
                
                // Показываем модальное окно с быстрым просмотром
                showQuickView(artworkId);
            });
        }
        
        // Добавление в избранное
        const favoriteBtn = card.querySelector('.gallery-page-action-btn:nth-child(1)');
        if (favoriteBtn) {
            favoriteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                this.classList.toggle('active');
                this.innerHTML = this.classList.contains('active') 
                    ? '<i class="fas fa-heart" style="color: #ff4757;"></i>'
                    : '<i class="fas fa-heart"></i>';
                
                // Эффект пульсации
                this.style.animation = 'none';
                setTimeout(() => {
                    this.style.animation = 'gallery-heart-pulse 0.6s ease';
                }, 10);
            });
        }
    });
    
    // ===== БЕСКОНЕЧНАЯ ПРОКРУТКА =====
    let isLoading = false;
    let currentPage = <?= e($page) ?>;
    let hasMore = <?= count($works) == $limit ? 'true' : 'false' ?>;
    
    window.addEventListener('scroll', () => {
        if (isLoading || !hasMore) return;
        
        const scrollPosition = window.innerHeight + window.scrollY;
        const pageHeight = document.documentElement.scrollHeight - 500;
        
        if (scrollPosition >= pageHeight) {
            loadMoreWorks();
        }
    });
    
    async function loadMoreWorks() {
        isLoading = true;
        
        // Показать индикатор загрузки
        const loader = document.createElement('div');
        loader.className = 'gallery-page-loading';
        loader.innerHTML = '<div class="gallery-spinner"></div>';
        galleryGrid.appendChild(loader);
        
        try {
            currentPage++;
            const response = await fetch(`?<?= http_build_query($_GET) ?>&page=${currentPage}&ajax=1`);
            const html = await response.text();
            
            // Удалить индикатор
            loader.remove();
            
            // Добавить новые работы
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;
            const newCards = tempDiv.querySelectorAll('.gallery-page-artwork-card');
            
            newCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(50px)';
                card.style.setProperty('--index', index);
                galleryGrid.appendChild(card);
                
                // Анимация появления
                setTimeout(() => {
                    card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100);
            });
            
            hasMore = newCards.length === <?= e($limit) ?>;
            
        } catch (error) {
            console.error('Ошибка загрузки:', error);
            loader.remove();
        }
        
        isLoading = false;
    }
    
    // ===== ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ =====
    function createParticles(element, count) {
        const rect = element.getBoundingClientRect();
        
        for (let i = 0; i < count; i++) {
            const particle = document.createElement('div');
            particle.className = 'gallery-particle';
            
            const colors = ['#00d4ff', '#8a2be2', '#00ff9d', '#ff3366'];
            const color = colors[Math.floor(Math.random() * colors.length)];
            
            const size = Math.random() * 6 + 3;
            const x = Math.random() * rect.width;
            const y = Math.random() * rect.height;
            
            particle.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                background: ${color};
                border-radius: 50%;
                pointer-events: none;
                z-index: 9999;
                left: ${x + rect.left}px;
                top: ${y + rect.top}px;
                transform: translate(-50%, -50%);
                box-shadow: 0 0 10px ${color};
            `;
            
            document.body.appendChild(particle);
            
            // Анимация частицы
            const angle = Math.random() * Math.PI * 2;
            const velocity = Math.random() * 4 + 2;
            const vx = Math.cos(angle) * velocity;
            const vy = Math.sin(angle) * velocity;
            
            let posX = 0;
            let posY = 0;
            let opacity = 1;
            
            function animate() {
                posX += vx;
                posY += vy;
                opacity -= 0.02;
                
                particle.style.transform = `translate(${posX}px, ${posY}px)`;
                particle.style.opacity = opacity;
                
                if (opacity > 0) {
                    requestAnimationFrame(animate);
                } else {
                    particle.remove();
                }
            }
            
            animate();
        }
    }
    
    function showQuickView(artworkId) {
        // Создание модального окна
        const modal = document.createElement('div');
        modal.className = 'gallery-quick-view-modal';
        modal.innerHTML = `
            <div class="quick-view-content">
                <div class="quick-view-header">
                    <h3>Быстрый просмотр</h3>
                    <button class="quick-view-close">&times;</button>
                </div>
                <div class="quick-view-body">
                    <div class="quick-view-loading">
                        <div class="gallery-spinner"></div>
                        <p>Загрузка...</p>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Анимация появления
        setTimeout(() => {
            modal.classList.add('active');
        }, 10);
        
        // Загрузка данных
        fetch(`../api/artwork_quick.php?id=${artworkId}`)
            .then(response => response.json())
            .then(data => {
                // Заполнение модального окна данными
                const body = modal.querySelector('.quick-view-body');
                body.innerHTML = `
                    <div class="quick-view-image">
                        <img src="${data.image}" alt="${data.title}">
                    </div>
                    <div class="quick-view-info">
                        <h4>${data.title}</h4>
                        <p class="quick-view-description">${data.description.substring(0, 200)}...</p>
                        <div class="quick-view-actions">
                            <a href="artwork.php?id=${data.id}" class="btn btn-primary">Подробнее</a>
                            <button class="btn btn-secondary">В избранное</button>
                        </div>
                    </div>
                `;
            })
            .catch(error => {
                console.error('Ошибка загрузки:', error);
            });
        
        // Закрытие модального окна
        modal.querySelector('.quick-view-close').addEventListener('click', () => {
            modal.classList.remove('active');
            setTimeout(() => modal.remove(), 300);
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
                setTimeout(() => modal.remove(), 300);
            }
        });
    }
});

// Добавляем CSS для анимаций
const style = document.createElement('style');
style.textContent = `
    @keyframes gallery-heart-pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.3); }
        100% { transform: scale(1); }
    }
    
    .gallery-quick-view-modal {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.95);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        backdrop-filter: blur(20px);
    }
    
    .gallery-quick-view-modal.active {
        opacity: 1;
        visibility: visible;
    }
    
    .quick-view-content {
        background: linear-gradient(145deg, 
            rgba(30, 30, 45, 0.98),
            rgba(25, 25, 40, 0.95)
        );
        border-radius: 24px;
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.15);
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }
    
    .gallery-quick-view-modal.active .quick-view-content {
        transform: scale(1);
    }
    
    .quick-view-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .quick-view-close {
        background: none;
        border: none;
        color: white;
        font-size: 28px;
        cursor: pointer;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }
    
    .quick-view-close:hover {
        background: rgba(255, 255, 255, 0.1);
        transform: rotate(90deg);
    }
    
    .gallery-page-loading {
        grid-column: 1 / -1;
        text-align: center;
        padding: 40px;
    }
`;
document.head.appendChild(style);
</script>

<?php include '../includes/footer.php'; ?>