<?php
// dashboard/edit_work.php

require_once '../includes/bootstrap.php';
requireLogin();

// Включим отладку
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Проверяем параметр ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('my_works.php');
}

$artwork = new Artwork($mysqli);
$current_user = getCurrentUser();

// Упрощенный запрос для получения работы
$work = null;
try {
    // Сначала получаем основную информацию о работе
    $stmt = $mysqli->prepare("SELECT * FROM artworks WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса: " . $mysqli->error);
    }
    
    $stmt->bind_param("i", $_GET['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $work = $result->fetch_assoc();
    
    if (!$work) {
        $_SESSION['flash_message'] = 'Работа не найдена';
        $_SESSION['flash_type'] = 'error';
        redirect('my_works.php');
    }
    
    // Затем отдельно получаем статистику
    $work['likes_count'] = 0;
    $work['comments_count'] = 0;
    $work['views'] = 0;
    
    // Лайки
    $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM likes WHERE artwork_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $likes = $result->fetch_assoc();
        $work['likes_count'] = $likes['count'] ?? 0;
    }
    
    // Комментарии
    $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM comments WHERE artwork_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $comments = $result->fetch_assoc();
        $work['comments_count'] = $comments['count'] ?? 0;
    }
    
    // Просмотры
    $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM views WHERE artwork_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $views = $result->fetch_assoc();
        $work['views'] = $views['count'] ?? 0;
    }
    
} catch (Exception $e) {
    error_log("Ошибка при получении работы: " . $e->getMessage());
    $_SESSION['flash_message'] = 'Ошибка при загрузке работы';
    $_SESSION['flash_type'] = 'error';
    redirect('my_works.php');
}

// Проверка прав
if (!$work) {
    $_SESSION['flash_message'] = 'Работа не найдена';
    $_SESSION['flash_type'] = 'error';
    redirect('my_works.php');
}

if ($work['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    $_SESSION['flash_message'] = 'Нет прав для редактирования этой работы';
    $_SESSION['flash_type'] = 'error';
    redirect('my_works.php');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    error_log("POST запрос получен для работы ID: {$_GET['id']}");
    
    // Собираем данные
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    $is_for_sale = isset($_POST['is_for_sale']) ? 1 : 0;
    $price = $is_for_sale ? floatval($_POST['price'] ?? 0) : 0;
    $is_for_exchange = isset($_POST['is_for_exchange']) ? 1 : 0;
    $tags = trim($_POST['tags'] ?? '');
    
    // Валидация
    if (empty($title)) {
        $error = 'Название работы обязательно';
    } else {
        try {
            // Преобразуем теги в JSON
            $tags_json = '[]';
            if (!empty($tags)) {
                $tags_array = array_map('trim', explode(',', $tags));
                $tags_array = array_filter($tags_array);
                $tags_json = json_encode($tags_array);
            }
            
            // Проверяем наличие поля is_published в таблице
            $check_stmt = $mysqli->query("SHOW COLUMNS FROM artworks LIKE 'is_published'");
            $has_is_published = $check_stmt->num_rows > 0;
            
            // Формируем SQL запрос
            if ($has_is_published) {
                $sql = "UPDATE artworks SET 
                        title = ?,
                        description = ?,
                        category = ?,
                        is_published = ?,
                        is_for_sale = ?,
                        price = ?,
                        is_for_exchange = ?,
                        tags = ?,
                        updated_at = NOW()
                        WHERE id = ?";
                
                $stmt = $mysqli->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Ошибка подготовки запроса: " . $mysqli->error);
                }
                
                $stmt->bind_param("sssiiddsi",
                    $title,
                    $description,
                    $category,
                    $is_published,
                    $is_for_sale,
                    $price,
                    $is_for_exchange,
                    $tags_json,
                    $_GET['id']
                );
            } else {
                // Если поля is_published нет
                $sql = "UPDATE artworks SET 
                        title = ?,
                        description = ?,
                        category = ?,
                        is_for_sale = ?,
                        price = ?,
                        is_for_exchange = ?,
                        tags = ?,
                        updated_at = NOW()
                        WHERE id = ?";
                
                $stmt = $mysqli->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Ошибка подготовки запроса: " . $mysqli->error);
                }
                
                $stmt->bind_param("sssiddsi",
                    $title,
                    $description,
                    $category,
                    $is_for_sale,
                    $price,
                    $is_for_exchange,
                    $tags_json,
                    $_GET['id']
                );
            }
            
            if ($stmt->execute()) {
                $success = true;
                // Обновляем локальные данные
                $work['title'] = $title;
                $work['description'] = $description;
                $work['category'] = $category;
                if ($has_is_published) {
                    $work['is_published'] = $is_published;
                }
                $work['is_for_sale'] = $is_for_sale;
                $work['price'] = $price;
                $work['is_for_exchange'] = $is_for_exchange;
                $work['tags'] = $tags_json;
                
                $_SESSION['flash_message'] = 'Изменения сохранены успешно!';
                $_SESSION['flash_type'] = 'success';
                
                // Перезагружаем страницу для обновления данных
                header("Location: edit_work.php?id=" . $_GET['id']);
                exit();
            } else {
                $error = 'Ошибка при сохранении: ' . $stmt->error;
                error_log("Ошибка выполнения запроса: " . $stmt->error);
            }
        } catch (Exception $e) {
            $error = 'Ошибка: ' . $e->getMessage();
            error_log("Исключение при обновлении: " . $e->getMessage());
        }
    }
}

// Преобразуем JSON теги в строку
$tags_display = '';
if (!empty($work['tags']) && $work['tags'] != '[]' && $work['tags'] != 'null') {
    try {
        $tags_array = json_decode($work['tags'], true);
        if (is_array($tags_array)) {
            $tags_display = implode(', ', $tags_array);
        }
    } catch (Exception $e) {
        $tags_display = '';
    }
}

// Проверяем, есть ли поле is_published
$has_is_published = isset($work['is_published']);

include '../includes/header.php';
?>

<main class="container dashboard-page" id="edit_work">
    <div class="edit-work-page-header">
        <div class="header-content">
            <h1><i class="fas fa-edit"></i> Редактировать работу</h1>
            <p class="header-subtitle">ID: <?= e($work['id']) ?> • Создано: <?= date('d.m.Y', strtotime($work['created_at'])) ?></p>
        </div>
        <div class="header-actions">
            <a href="my_works.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Назад
            </a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> animate-fade-in">
            <i class="fas fa-<?= $_SESSION['flash_type'] == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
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
    
    <div class="edit-work-page-content">
        <?php if ($error): ?>
            <div class="alert alert-danger animate-shake">
                <i class="fas fa-exclamation-triangle"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success animate-scale-in">
                <i class="fas fa-check-circle"></i> Изменения сохранены успешно!
            </div>
        <?php endif; ?>
        
        <div class="edit-layout">
            <!-- Левая колонка - форма -->
            <div class="edit-form-section">
                <div class="form-card">
                    <div class="form-card-header">
                        <h3><i class="fas fa-pencil-alt"></i> Редактирование</h3>
                        <div class="form-stats">
                            <span class="stat">
                                <i class="fas fa-eye"></i> <?= e($work['views'] ?? 0) ?>
                            </span>
                            <span class="stat">
                                <i class="fas fa-heart"></i> <?= e($work['likes_count'] ?? 0) ?>
                            </span>
                            <span class="stat">
                                <i class="fas fa-comment"></i> <?= e($work['comments_count'] ?? 0) ?>
                            </span>
                        </div>
                    </div>
                    
                    <form method="POST" class="edit-form" id="editForm">
                        <div class="form-section">
                            <h4 class="form-section-title">
                                <i class="fas fa-info-circle"></i> Основная информация
                            </h4>
                            
                            <div class="form-group">
                                <label for="title" class="form-label">
                                    <span class="required">*</span> Название работы
                                </label>
                                <input type="text" 
                                       id="title" 
                                       name="title" 
                                       class="form-control"
                                       value="<?= e($work['title']) ?>"
                                       required
                                       maxlength="200"
                                       placeholder="Введите название работы">
                                <div class="form-hint">Максимум 200 символов</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="category" class="form-label">Категория</label>
                                <select id="category" name="category" class="form-control">
                                    <option value="">Выберите категорию</option>
                                    <option value="Цифровая живопись" <?= ($work['category'] ?? '') == 'Цифровая живопись' ? 'selected' : '' ?>>Цифровая живопись</option>
                                    <option value="Векторная графика" <?= ($work['category'] ?? '') == 'Векторная графика' ? 'selected' : '' ?>>Векторная графика</option>
                                    <option value="3D-графика" <?= ($work['category'] ?? '') == '3D-графика' ? 'selected' : '' ?>>3D-графика</option>
                                    <option value="Фотография" <?= ($work['category'] ?? '') == 'Фотография' ? 'selected' : '' ?>>Фотография</option>
                                    <option value="Иллюстрация" <?= ($work['category'] ?? '') == 'Иллюстрация' ? 'selected' : '' ?>>Иллюстрация</option>
                                    <option value="Дизайн" <?= ($work['category'] ?? '') == 'Дизайн' ? 'selected' : '' ?>>Дизайн</option>
                                    <option value="Другое" <?= ($work['category'] ?? '') == 'Другое' ? 'selected' : '' ?>>Другое</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h4 class="form-section-title">
                                <i class="fas fa-align-left"></i> Описание
                            </h4>
                            
                            <div class="form-group">
                                <label for="description" class="form-label">Описание работы</label>
                                <textarea id="description" 
                                          name="description" 
                                          class="form-control"
                                          rows="6"
                                          maxlength="2000"
                                          placeholder="Опишите вашу работу..."><?= e($work['description'] ?? '') ?></textarea>
                                <div class="form-hint">
                                    <span id="charCount"><?= strlen($work['description'] ?? '') ?></span>/2000 символов
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="tags" class="form-label">
                                    <i class="fas fa-hashtag"></i> Теги
                                </label>
                                <input type="text" 
                                       id="tags" 
                                       name="tags" 
                                       class="form-control"
                                       value="<?= e($tags_display) ?>"
                                       placeholder="тег1, тег2, тег3">
                                <div class="form-hint">Перечисляйте теги через запятую</div>
                                <div class="tags-preview" id="tagsPreview"></div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h4 class="form-section-title">
                                <i class="fas fa-cog"></i> Настройки публикации
                            </h4>
                            
                            <div class="toggle-group">
                                <?php if ($has_is_published): ?>
                                <div class="toggle-item">
                                    <div class="toggle-label">
                                        <input type="checkbox" 
                                               id="is_published" 
                                               name="is_published"
                                               value="1"
                                               <?= ($work['is_published'] ?? 0) ? 'checked' : '' ?>
                                               class="toggle-checkbox">
                                        <label for="is_published" class="toggle-custom">
                                            <span class="toggle-switch"></span>
                                            <span class="toggle-text">
                                                <i class="fas fa-globe"></i> Опубликовать работу
                                            </span>
                                        </label>
                                    </div>
                                    <div class="toggle-description">
                                        Работа будет видна другим пользователям
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="toggle-item">
                                    <div class="toggle-label">
                                        <input type="checkbox" 
                                               id="is_for_sale" 
                                               name="is_for_sale"
                                               value="1"
                                               <?= ($work['is_for_sale'] ?? 0) ? 'checked' : '' ?>
                                               class="toggle-checkbox"
                                               data-toggle="price-field">
                                        <label for="is_for_sale" class="toggle-custom">
                                            <span class="toggle-switch"></span>
                                            <span class="toggle-text">
                                                <i class="fas fa-shopping-cart"></i> Выставить на продажу
                                            </span>
                                        </label>
                                    </div>
                                    <div class="toggle-description">
                                        Разрешить покупку этой работы
                                    </div>
                                    
                                    <div class="toggle-content <?= ($work['is_for_sale'] ?? 0) ? 'active' : '' ?>" id="price-field">
                                        <div class="form-group">
                                            <label for="price" class="form-label">Цена (₽)</label>
                                            <div class="input-with-icon">
                                                <input type="number" 
                                                       id="price" 
                                                       name="price" 
                                                       class="form-control"
                                                       value="<?= e($work['price'] ?? 0) ?>"
                                                       min="0"
                                                       step="0.01"
                                                       placeholder="0.00">
                                                <span class="input-icon">₽</span>
                                            </div>
                                            <div class="form-hint">
                                                Комиссия платформы: <strong><?= (PLATFORM_COMMISSION * 100) ?>%</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="toggle-item">
                                    <div class="toggle-label">
                                        <input type="checkbox" 
                                               id="is_for_exchange" 
                                               name="is_for_exchange"
                                               value="1"
                                               <?= ($work['is_for_exchange'] ?? 0) ? 'checked' : '' ?>
                                               class="toggle-checkbox">
                                        <label for="is_for_exchange" class="toggle-custom">
                                            <span class="toggle-switch"></span>
                                            <span class="toggle-text">
                                                <i class="fas fa-exchange-alt"></i> Доступно для обмена
                                            </span>
                                        </label>
                                    </div>
                                    <div class="toggle-description">
                                        Предложить обмен на другие работы
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg btn-save">
                                <i class="fas fa-save"></i> Сохранить изменения
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="window.history.back()">
                                Отмена
                            </button>
                            
                            <div class="danger-actions">
                                <button type="button" 
                                        class="btn btn-danger btn-outline"
                                        onclick="showDeleteModal()">
                                    <i class="fas fa-trash-alt"></i> Удалить работу
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Правая колонка - предпросмотр -->
            <div class="preview-section">
                <div class="preview-card">
                    <div class="preview-header">
                        <h3><i class="fas fa-eye"></i> Предпросмотр</h3>
                        <div class="preview-status">
                            <?php if ($has_is_published && !($work['is_published'] ?? 0)): ?>
                                <span class="status-badge status-draft">
                                    <i class="fas fa-file-alt"></i> Черновик
                                </span>
                            <?php elseif ($work['is_for_sale'] ?? 0): ?>
                                <span class="status-badge status-sale">
                                    <i class="fas fa-shopping-cart"></i> На продаже
                                </span>
                            <?php elseif ($has_is_published && ($work['is_published'] ?? 0)): ?>
                                <span class="status-badge status-published">
                                    <i class="fas fa-globe"></i> Опубликовано
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="preview-image-container">
                        <img src="<?= e($work['image_url'] ?? '../assets/images/default-artwork.jpg') ?>" 
                             alt="<?= e($work['title'] ?? '') ?>"
                             class="preview-image"
                             onerror="this.src='../assets/images/default-artwork.jpg'">
                        <div class="image-overlay">
                            <div class="image-stats">
                                <div class="stat">
                                    <i class="fas fa-eye"></i>
                                    <span><?= e($work['views'] ?? 0) ?> просмотров</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-heart"></i>
                                    <span><?= e($work['likes_count'] ?? 0) ?> лайков</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="preview-content">
                        <h4 class="preview-title"><?= e($work['title'] ?? '') ?></h4>
                        <div class="preview-category">
                            <i class="fas fa-tag"></i> <?= e($work['category'] ?? 'Без категории') ?>
                        </div>
                        
                        <div class="preview-description">
                            <?php if (!empty($work['description'])): ?>
                                <?= nl2br(e(substr($work['description'], 0, 200))) ?>
                                <?php if (strlen($work['description']) > 200): ?>...<?php endif; ?>
                            <?php else: ?>
                                <span style="color: #888; font-style: italic;">Описание отсутствует</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (($work['is_for_sale'] ?? 0) && ($work['price'] ?? 0) > 0): ?>
                            <div class="preview-price">
                                <div class="price-label">Цена:</div>
                                <div class="price-value"><?= number_format($work['price'], 2, '.', ' ') ?> ₽</div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($tags_display): ?>
                            <div class="preview-tags">
                                <div class="tags-label">
                                    <i class="fas fa-hashtag"></i> Теги:
                                </div>
                                <div class="tags-list">
                                    <?php foreach (explode(', ', $tags_display) as $tag): ?>
                                        <span class="tag"><?= e(trim($tag)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="preview-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <span>Создано: <?= date('d.m.Y', strtotime($work['created_at'] ?? 'now')) ?></span>
                            </div>
                            <?php if (!empty($work['updated_at']) && $work['updated_at'] != $work['created_at']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-history"></i>
                                    <span>Обновлено: <?= date('d.m.Y', strtotime($work['updated_at'])) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="preview-actions">
                            <a href="../public/artwork.php?id=<?= e($work['id']) ?>" 
                               class="btn btn-outline-primary"
                               target="_blank">
                                <i class="fas fa-external-link-alt"></i> Посмотреть на сайте
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Модальное окно удаления -->
<div class="modal-overlay" id="deleteModal" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle text-danger"></i> Подтверждение удаления</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="delete-confirmation">
                <div class="delete-icon">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h4>Вы уверены, что хотите удалить эту работу?</h4>
                <p>Работа "<strong><?= e($work['title'] ?? '') ?></strong>" будет удалена безвозвратно.</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-circle"></i>
                    Это действие нельзя отменить!
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i> Отмена
            </button>
            <form method="POST" class="delete-form">
                <input type="hidden" name="delete_id" value="<?= e($work['id']) ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash-alt"></i> Удалить навсегда
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Счетчик символов
const description = document.getElementById('description');
const charCount = document.getElementById('charCount');

description.addEventListener('input', function() {
    const length = this.value.length;
    charCount.textContent = length;
    
    if (length > 1800) {
        charCount.style.color = '#ff3366';
    } else if (length > 1500) {
        charCount.style.color = '#ff9900';
    } else {
        charCount.style.color = '#666';
    }
});

// Обработка тегов
const tagsInput = document.getElementById('tags');
const tagsPreview = document.getElementById('tagsPreview');

function updateTagsPreview() {
    const tags = tagsInput.value.split(',').map(tag => tag.trim()).filter(tag => tag);
    tagsPreview.innerHTML = tags.map(tag => 
        `<span class="tag-preview-item">${tag}</span>`
    ).join('');
}

tagsInput.addEventListener('input', updateTagsPreview);
updateTagsPreview();

// Переключение поля цены
const isForSaleCheckbox = document.getElementById('is_for_sale');
const priceField = document.getElementById('price-field');

if (isForSaleCheckbox) {
    function updatePriceField() {
        if (isForSaleCheckbox.checked) {
            priceField.classList.add('active');
        } else {
            priceField.classList.remove('active');
        }
    }
    
    isForSaleCheckbox.addEventListener('change', updatePriceField);
    updatePriceField();
}

// Подтверждение отправки формы
document.getElementById('editForm').addEventListener('submit', function(e) {
    const submitBtn = this.querySelector('.btn-save');
    const originalHTML = submitBtn.innerHTML;
    
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Сохранение...';
    submitBtn.disabled = true;
    
    // Восстанавливаем через 5 секунд (на случай ошибки)
    setTimeout(() => {
        submitBtn.innerHTML = originalHTML;
        submitBtn.disabled = false;
    }, 5000);
});

// Модальное окно удаления
function showDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.style.display = 'flex';
    
    setTimeout(() => {
        modal.classList.add('active');
    }, 10);
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.classList.remove('active');
    
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}

// Закрытие модального окна при клике вне его
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});

// Автоматическое закрытие алертов
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(alert => {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    });
}, 5000);
</script>


