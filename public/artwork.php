<?php
// public/artwork.php

require_once '../includes/bootstrap.php';

if (!isset($_GET['id'])) {
    redirect('404.php');
}

$artwork = new Artwork($mysqli);
$comment = new Comment($mysqli);
$message = new Message($mysqli);

$artwork_data = $artwork->getArtwork($_GET['id']);
$current_user = getCurrentUser();

if (!$artwork_data) {
    redirect('404.php');
}

// Обработка лайков
if (isset($_POST['like']) && isLoggedIn()) {
    $result = $artwork->toggleLike($_GET['id'], $_SESSION['user_id']);
    if ($result['success']) {
        redirect("artwork.php?id=" . $_GET['id']);
    }
}

// Обработка комментариев
if (isset($_POST['add_comment']) && isLoggedIn()) {
    $result = $comment->create(
        $_GET['id'],
        $_SESSION['user_id'],
        $_POST['content'],
        $_POST['parent_id'] ?? null
    );
    
    if ($result['success']) {
        redirect("artwork.php?id=" . $_GET['id']);
    }
}

// Обработка сообщения автору
if (isset($_POST['send_message']) && isLoggedIn()) {
    $result = $message->send(
        $_SESSION['user_id'],
        $artwork_data['user_id'],
        $_POST['message_content'],
        $_GET['id']
    );
    
    if ($result['success']) {
        $_SESSION['message_success'] = 'Сообщение отправлено';
        redirect("artwork.php?id=" . $_GET['id']);
    }
}

// Обработка покупки
if (isset($_POST['purchase']) && isLoggedIn()) {
    $transaction = new Transaction($mysqli);
    $result = $transaction->createSale($_SESSION['user_id'], $_GET['id']);
    
    if ($result['success']) {
        $_SESSION['purchase_success'] = 'Покупка успешно завершена!';
        redirect("dashboard/transactions.php");
    } else {
        $purchase_error = $result['message'];
    }
}

$comments = $comment->getComments($_GET['id']);

include '../includes/header.php';
?>

<main class="artwork-page">
    <div class="artwork-page-container">
        <!-- Уведомления -->
        <?php if (isset($_SESSION['message_success'])): ?>
            <div class="artwork-page-alert alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?= e($_SESSION['message_success']) ?>
            </div>
            <?php unset($_SESSION['message_success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['purchase_success'])): ?>
            <div class="artwork-page-alert alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?= e($_SESSION['purchase_success']) ?>
            </div>
            <?php unset($_SESSION['purchase_success']); ?>
        <?php endif; ?>
        
        <?php if (isset($purchase_error)): ?>
            <div class="artwork-page-alert alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= e($purchase_error) ?>
            </div>
        <?php endif; ?>
        
        <!-- Заголовок и мета-информация -->
        <div class="artwork-page-header">
            <div class="artwork-page-meta">
                <div class="artist-info">
                    <a href="profile.php?id=<?= e($artwork_data['user_id']) ?>" class="artist-link">
                        <?php if ($artwork_data['avatar']): ?>
                            <img src="<?= e($artwork_data['avatar']) ?>" 
                                 alt="<?= e($artwork_data['username']) ?>" 
                                 class="artist-avatar">
                        <?php else: ?>
                            <div class="artist-avatar placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="artist-details">
                            <span class="artist-name"><?= e($artwork_data['username']) ?></span>
                            <?php if ($artwork_data['subscription_tier'] != 'free'): ?>
                                <span class="badge bg-gradient-blue mt-2">PRO</span>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
                
                <div class="artwork-page-stats">
                    <div class="stat-item">
                        <span class="stat-number"><?= e($artwork_data['views']) ?></span>
                        <span class="stat-label">Просмотров</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?= e($artwork_data['likes_count']) ?></span>
                        <span class="stat-label">Лайков</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?= e($artwork_data['comments_count']) ?></span>
                        <span class="stat-label">Комментариев</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Основной контент -->
        <div class="artwork-page-content">
            <!-- Изображение -->
            <div class="artwork-page-image-container">
<img src="<?= e($artwork_data['image_url']) ?>" 
                     alt="<?= e($artwork_data['title']) ?>" 
                     class="img-fluid rounded-lg shadow-lg w-100"
                     style="max-height: 70vh; object-fit: contain;">
                <button class="artwork-page-image-zoom" id="zoomImage">
                    <i class="fas fa-search-plus"></i>
                </button>
            </div>
            
            <!-- Сайдбар -->
            <div class="artwork-page-sidebar">
                <!-- Информация о работе -->
                <div class="artwork-page-info-card">
                    <div class="info-section">
                        <h3>Информация</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Название</span>
                                <span class="info-value"><?= e($artwork_data['title']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Дата создания</span>
                                <span class="info-value"><?= formatDate($artwork_data['created_at']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Категория</span>
                                <span class="info-value"><?= e($artwork_data['category']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Разрешение</span>
                                <span class="info-value"><?= e($artwork_data['resolution'] ?? 'Не указано') ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Формат</span>
                                <span class="info-value"><?= e($artwork_data['format'] ?? 'Не указан') ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Теги -->
                    <?php if ($artwork_data['tags']): 
                        $tags = json_decode($artwork_data['tags']);
                    ?>
                        <div class="info-section">
                            <h3>Теги</h3>
                            <div class="artwork-page-tags">
                                <?php foreach ($tags as $tag): ?>
                                    <a href="gallery.php?search=<?= urlencode($tag) ?>" 
                                       class="artwork-page-tag">
                                        <?= e($tag) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Цена и покупка -->
                <?php if ($artwork_data['is_for_sale'] && $artwork_data['price']): ?>
                    <div class="price-section">
                        <div class="price-display">
                            <span class="price-amount"><?= number_format($artwork_data['price'], 0, ',', ' ') ?></span>
                            <span class="price-currency">₽</span>
                        </div>
                        
                        <p class="price-info">
                            <i class="fas fa-shield-alt me-1"></i>
                            Безопасная сделка с защитой покупателя
                        </p>
                        
                        <div class="price-actions">
                            <?php if (isLoggedIn() && $_SESSION['user_id'] != $artwork_data['user_id']): ?>
                                <form method="POST" class="w-100">
                                    <button type="submit" name="purchase" 
                                            class="btn btn-success w-100">
                                        <i class="fas fa-shopping-cart me-2"></i>
                                        Купить сейчас
                                    </button>
                                </form>
                            <?php elseif (!isLoggedIn()): ?>
                                <a href="login.php" class="btn btn-success w-100">
                                    <i class="fas fa-shopping-cart me-2"></i>
                                    Купить сейчас
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Действия -->
                <div class="actions-card">
                    <div class="actions-grid">
                        <!-- Лайк -->
                        <form method="POST" class="action-form">
                            <button type="submit" name="like" 
                                    class="action-btn <?= $artwork_data['is_liked'] ? 'liked' : '' ?>">
                                <i class="fas fa-heart"></i>
                                <span><?= e($artwork_data['likes_count']) ?></span>
                            </button>
                        </form>
                    </div>
                    
                    <!-- Обмен -->
                    <?php if ($artwork_data['is_for_exchange']): ?>
                        <div class="exchange-notice mt-3">
                            <i class="fas fa-exchange-alt me-2"></i>
                            <span>Доступно для обмена</span>
                        </div>
                    <?php endif; ?>
                </div>
                
            </div>
        </div>
        
        <!-- Описание -->
        <div class="description-section">
            <h2>Описание работы</h2>
            <?php if ($artwork_data['description']): ?>
                <div class="description-content">
                    <?= nl2br(e($artwork_data['description'])) ?>
                </div>
            <?php else: ?>
                <div class="description-empty">
                    <i class="fas fa-comment-slash fa-2x mb-3"></i>
                    <p>Автор не добавил описание к этой работе</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Комментарии -->
        <div class="comments-section">
            <div class="comments-header">
                <h2>Комментарии <span class="comments-count">(<?= e($artwork_data['comments_count']) ?>)</span></h2>
                <?php if (!empty($comments)): ?>
                <button class="btn btn-outline-space" id="sortComments">
                    <i class="fas fa-sort-amount-down me-2"></i>
                    Сортировать
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Форма комментария -->
            <?php if (isLoggedIn()): ?>
                <div class="add-comment-form">
                    <form method="POST">
                        <div class="comment-form-group">
                            <textarea name="content" 
                                      class="comment-form-control" 
                                      placeholder="Напишите ваш комментарий..." 
                                      rows="3" 
                                      required></textarea>
                        </div>
                        <div class="comment-form-actions">
                            <button type="button" class="btn btn-outline-space" onclick="toggleEmojiPicker()">
                                <i class="fas fa-smile"></i>
                            </button>
                            <button type="submit" name="add_comment" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>
                                Отправить
                            </button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="auth-notice">
                    <i class="fas fa-lock fa-2x mb-3 text-muted"></i>
                    <h4 class="text-light mb-3">Войдите, чтобы комментировать</h4>
                    <a href="login.php" class="btn btn-primary me-3">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Войти
                    </a>
                    <a href="register.php" class="btn btn-outline-space">
                        <i class="fas fa-user-plus me-2"></i>
                        Зарегистрироваться
                    </a>
                </div>
            <?php endif; ?>
            
            <!-- Список комментариев -->
            <div class="comments-list" id="commentsList">
                <?php if (empty($comments)): ?>
                    <div class="comments-empty">
                        <div class="comments-empty-icon">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <h3 class="comments-empty-text">Комментариев пока нет</h3>
                        <p class="text-muted">Будьте первым, кто оставит комментарий!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($comments as $comment_item): ?>
                        <div class="comment-item" data-id="<?= e($comment_item['id']) ?>">
                            <div class="comment-header">
                                <!-- Аватар -->
                                <div class="comment-avatar-container">
                                    <?php if ($comment_item['avatar']): ?>
                                        <img src="<?= e($comment_item['avatar']) ?>" 
                                             alt="<?= e($comment_item['username']) ?>" 
                                             class="comment-avatar">
                                    <?php else: ?>
                                        <div class="comment-avatar placeholder">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Автор -->
                                <div class="comment-author">
                                    <div class="comment-author-top">
                                        <a href="profile.php?id=<?= e($comment_item['user_id']) ?>" 
                                        class="comment-author-name">
                                            <?= e($comment_item['username']) ?>
                                        </a>
                                        <?php if (isset($comment_item['subscription_tier']) && $comment_item['subscription_tier'] != 'free'): ?>
                                            <span class="pro-badge">PRO</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="comment-author-bottom">
                                        <span class="comment-time">
                                            <i class="far fa-clock me-1"></i>
                                            <?= formatDate($comment_item['created_at']) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Действия -->
                                <div class="comment-actions">
                                    <?php if (isLoggedIn() && $_SESSION['user_id'] == $comment_item['user_id']): ?>
                                        <button class="comment-action-btn" onclick="editComment(this)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="comment-action-btn" onclick="deleteComment(this)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if (isLoggedIn()): ?>
                                        <button class="comment-action-btn btn-reply" 
                                                data-id="<?= e($comment_item['id']) ?>">
                                            <i class="fas fa-reply"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="comment-action-btn" onclick="likeComment(this)">
                                        <i class="far fa-thumbs-up"></i>
                                        <span class="ms-1"><?= e($comment_item['likes'] ?? 0) ?></span>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Текст комментария -->
                            <div class="comment-content">
                                <?= nl2br(e($comment_item['content'])) ?>
                            </div>
                            
                            <!-- Форма ответа -->
                            <?php if (isLoggedIn()): ?>
                                <div class="comment-reply-form" id="replyForm-<?= e($comment_item['id']) ?>" style="display: none;">
                                    <form method="POST">
                                        <input type="hidden" name="parent_id" value="<?= e($comment_item['id']) ?>">
                                        <div class="comment-form-group">
                                            <textarea name="content" 
                                                      class="comment-form-control" 
                                                      placeholder="Напишите ответ..." 
                                                      rows="2" 
                                                      required></textarea>
                                        </div>
                                        <div class="comment-form-actions">
                                            <button type="button" class="btn btn-outline-space cancel-reply">
                                                Отмена
                                            </button>
                                            <button type="submit" name="add_comment" class="btn btn-primary">
                                                Ответить
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Ответы -->
                            <?php if (!empty($comment_item['replies'])): ?>
                                <div class="comment-replies">
                                    <?php foreach ($comment_item['replies'] as $reply): ?>
                                        <div class="comment-item reply-item">
                                            <div class="comment-header">
                                                <div class="comment-avatar-container">
                                                    <?php if ($reply['avatar']): ?>
                                                        <img src="<?= e($reply['avatar']) ?>" 
                                                             alt="<?= e($reply['username']) ?>" 
                                                             class="comment-avatar">
                                                    <?php else: ?>
                                                        <div class="comment-avatar placeholder small">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="comment-author">
                                                    <a href="profile.php?id=<?= e($reply['user_id']) ?>" 
                                                       class="comment-author-name">
                                                        <?= e($reply['username']) ?>
                                                    </a>
                                                    <span class="comment-time">
                                                        <i class="far fa-clock me-1"></i>
                                                        <?= formatDate($reply['created_at']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="comment-content">
                                                <?= nl2br(e($reply['content'])) ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
    </div>
    
    <!-- Модальное окно для увеличения изображения -->
    <div class="image-zoom-modal" id="imageZoomModal">
        <div class="zoom-container">
            <img src="<?= e($artwork_data['image_url']) ?>" 
                 alt="<?= e($artwork_data['title']) ?>" 
                 class="zoom-image">
            <button class="zoom-close" id="closeZoom">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</main>

<script>
// Увеличение изображения
document.getElementById('zoomImage')?.addEventListener('click', function() {
    document.getElementById('imageZoomModal').classList.add('active');
});

document.getElementById('closeZoom')?.addEventListener('click', function() {
    document.getElementById('imageZoomModal').classList.remove('active');
});

// Закрытие по клику вне изображения
document.getElementById('imageZoomModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.remove('active');
    }
});

// Ответ на комментарий
document.querySelectorAll('.btn-reply').forEach(button => {
    button.addEventListener('click', function() {
        const commentId = this.dataset.id;
        const replyForm = document.getElementById('replyForm-' + commentId);
        
        // Закрыть все другие открытые формы
        document.querySelectorAll('.comment-reply-form').forEach(form => {
            if (form.id !== 'replyForm-' + commentId) {
                form.style.display = 'none';
            }
        });
        
        // Показать/скрыть текущую форму
        if (replyForm.style.display === 'none') {
            replyForm.style.display = 'block';
            replyForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            replyForm.style.display = 'none';
        }
    });
});

// Отмена ответа
document.querySelectorAll('.cancel-reply').forEach(button => {
    button.addEventListener('click', function() {
        this.closest('.comment-reply-form').style.display = 'none';
    });
});

// Поделиться работой
function shareArtwork() {
    const url = window.location.href;
    const title = document.querySelector('.artwork-title').textContent;
    
    if (navigator.share) {
        navigator.share({
            title: title,
            text: 'Посмотрите на эту работу!',
            url: url
        });
    } else {
        // Копирование в буфер обмена для старых браузеров
        navigator.clipboard.writeText(url).then(() => {
            showNotification('Ссылка скопирована в буфер обмена!');
        });
    }
}

// Сохранить работу
function saveArtwork() {
    // Здесь будет логика сохранения работы
    showNotification('Работа сохранена в вашу коллекцию!');
}

// Пожаловаться на работу
function reportArtwork() {
    // Здесь будет логика жалобы на работу
    const reason = prompt('Укажите причину жалобы:');
    if (reason) {
        showNotification('Жалоба отправлена на модерацию.');
    }
}

// Показать уведомление
function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: var(--cosmic-blue);
        color: white;
        padding: 15px 25px;
        border-radius: 8px;
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Сортировка комментариев
document.getElementById('sortComments')?.addEventListener('click', function() {
    const commentsList = document.getElementById('commentsList');
    const comments = Array.from(commentsList.querySelectorAll('.comment-item'));
    
    // Пример: сортировка по количеству лайков
    comments.sort((a, b) => {
        const aLikes = parseInt(a.querySelector('.fa-thumbs-up')?.nextElementSibling?.textContent || 0);
        const bLikes = parseInt(b.querySelector('.fa-thumbs-up')?.nextElementSibling?.textContent || 0);
        return bLikes - aLikes;
    });
    
    // Перезаписать комментарии в новом порядке
    comments.forEach(comment => commentsList.appendChild(comment));
    
    showNotification('Комментарии отсортированы по популярности');
});

// Эмоджи пикер
function toggleEmojiPicker() {
    const picker = document.getElementById('emojiPicker');
    const textarea = document.querySelector('.comment-form-control');
    
    if (picker.style.display === 'none') {
        // Показать пикер
        const rect = textarea.getBoundingClientRect();
        picker.style.display = 'block';
        picker.style.top = rect.bottom + 'px';
        picker.style.left = rect.left + 'px';
        
        // Добавить эмоджи в текст
        picker.querySelectorAll('span').forEach(emoji => {
            emoji.onclick = function() {
                textarea.value += this.textContent;
                textarea.focus();
                picker.style.display = 'none';
            };
        });
        
        // Закрыть при клике вне
        setTimeout(() => {
            document.addEventListener('click', closeEmojiPicker);
        }, 100);
    } else {
        picker.style.display = 'none';
        document.removeEventListener('click', closeEmojiPicker);
    }
}

function closeEmojiPicker(e) {
    const picker = document.getElementById('emojiPicker');
    const textarea = document.querySelector('.comment-form-control');
    
    if (!picker.contains(e.target) && e.target !== textarea) {
        picker.style.display = 'none';
        document.removeEventListener('click', closeEmojiPicker);
    }
}

// Динамическое обновление лайков комментариев
async function likeComment(button) {
    const commentId = button.closest('.comment-item').dataset.id;
    const likesSpan = button.querySelector('span');
    const icon = button.querySelector('i');
    
    try {
        const response = await fetch('/api/like-comment', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ comment_id: commentId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            likesSpan.textContent = data.likes;
            
            if (data.liked) {
                icon.className = 'fas fa-thumbs-up';
                button.classList.add('liked');
            } else {
                icon.className = 'far fa-thumbs-up';
                button.classList.remove('liked');
            }
            
            // Анимация
            button.style.animation = 'pulse 0.5s';
            setTimeout(() => {
                button.style.animation = '';
            }, 500);
        }
    } catch (error) {
        console.error('Ошибка:', error);
    }
}

// Анимация появления элементов
const observerOptions = {
    threshold: 0.1,
    rootMargin: '50px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

// Наблюдаем за элементами для анимации
document.querySelectorAll('.comment-item').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(el);
});

// Подсветка при наведении на кнопки действий
document.querySelectorAll('.action-btn').forEach(button => {
    button.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-2px) scale(1.05)';
    });
    
    button.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
    });
});
</script>
