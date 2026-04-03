<?php
// dashboard/add_work.php

require_once '../includes/bootstrap.php';
requireLogin();

$artwork = new Artwork($mysqli);
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Проверяем лимиты подписки
    $user = getCurrentUser();
    $subscription_tier = $user['subscription_tier'] ?? 'free';
    $limit = $subscription_tier == 'free' ? 10 : 1000;
    
    $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM artworks WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    if ($count >= $limit) {
        $error = "Лимит работ исчерпан. Максимум $limit работ для вашей подписки. <a href='subscription.php'>Обновите подписку</a>";
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] == UPLOAD_ERR_NO_FILE) {
        $error = 'Выберите изображение для загрузки';
    } else {
        // Проверяем размер файла
        if ($_FILES['image']['size'] > 10 * 1024 * 1024) {
            $error = 'Размер файла превышает 10MB';
        } else {
            $result = $artwork->create(
                $_SESSION['user_id'],
                $_POST,
                $_FILES['image']
            );
            
            if ($result['success']) {
                $success = true;
                $_SESSION['flash_message'] = 'Работа успешно добавлена!';
                $_SESSION['flash_type'] = 'success';
                header("Location: my_works.php");
                exit();
            } else {
                $error = $result['message'];
            }
        }
    }
}

include '../includes/header.php';
?>

<main class="container dashboard-page">
    <div class="add-work-page-header">
        <h1><i class="fas fa-plus-circle"></i> Добавить работу</h1>
    </div>
    
    <div class="add-work-page-content">
        <?php if ($error): ?>
            <div class="alert alert-danger animate-scale-in">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <div class="artwork-upload-container">
            <div class="upload-steps">
                <div class="step active" data-step="1">
                    <div class="step-number">1</div>
                    <div class="step-label">Загрузить</div>
                </div>
                <div class="step" data-step="2">
                    <div class="step-number">2</div>
                    <div class="step-label">Редактировать</div>
                </div>
                <div class="step" data-step="3">
                    <div class="step-number">3</div>
                    <div class="step-label">Опубликовать</div>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data" class="artwork-form" id="artwork-form">
                <!-- Шаг 1: Загрузка -->
                <div class="form-step active" id="step-1">
                    <div class="step-header">
                        <h3><i class="fas fa-cloud-upload-alt"></i> Загрузите вашу работу</h3>
                        <p>Поддерживаемые форматы: JPG, PNG, GIF, WebP. Максимальный размер: 10MB</p>
                    </div>
                    
                    <div class="upload-area" id="upload-area">
                        <div class="upload-placeholder">
                            <i class="fas fa-image fa-3x"></i>
                            <p>Перетащите изображение сюда или нажмите для выбора</p>
                            <span class="upload-hint">Поддерживаются форматы JPG, PNG, GIF</span>
                        </div>
                        <input type="file" id="image" name="image" accept="image/*" required 
                               class="file-input" hidden>
                    </div>
                    
                    <div class="image-preview-container" id="image-preview" style="display: none;">
                        <div class="preview-header">
                            <h4>Предпросмотр</h4>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="resetUpload()">
                                <i class="fas fa-redo"></i> Заменить
                            </button>
                        </div>
                        <div class="preview-content">
                            <div class="image-container">
                                <img id="preview-image" src="" alt="Предпросмотр">
                                <div class="image-overlay">
                                    <button type="button" class="btn btn-sm btn-primary" onclick="openImageEditor()">
                                        <i class="fas fa-crop"></i> Редактировать
                                    </button>
                                </div>
                            </div>
                            <div class="image-info">
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-file-image"></i> Формат:</span>
                                    <span class="info-value" id="image-format">-</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-expand-arrows-alt"></i> Размер:</span>
                                    <span class="info-value" id="image-dimensions">-</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-weight"></i> Вес:</span>
                                    <span class="info-value" id="image-size">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="step-actions">
                        <button type="button" class="btn btn-primary" onclick="nextStep(2)" disabled id="next-step-1">
                            <i class="fas fa-arrow-right"></i> Далее
                        </button>
                    </div>
                </div>
                
                <!-- Шаг 2: Редактирование -->
                <div class="form-step" id="step-2">
                    <div class="step-header">
                        <h3><i class="fas fa-edit"></i> Добавьте информацию о работе</h3>
                        <p>Заполните детали для лучшего представления вашей работы</p>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="title" class="form-label">
                                <i class="fas fa-heading"></i> Название работы *
                            </label>
                            <input type="text" id="title" name="title" class="form-control" 
                                   placeholder="Введите название вашей работы" required>
                            <div class="form-hint">Будет отображаться в галерее</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="category" class="form-label">
                                <i class="fas fa-tag"></i> Категория
                            </label>
                            <select id="category" name="category" class="form-control">
                                <option value="">Выберите категорию</option>
                                <option value="Цифровая живопись">Цифровая живопись</option>
                                <option value="Векторная графика">Векторная графика</option>
                                <option value="3D-графика">3D-графика</option>
                                <option value="Фотография">Фотография</option>
                                <option value="Иллюстрация">Иллюстрация</option>
                                <option value="Фэнтези">Фэнтези</option>
                                <option value="Аниме">Аниме</option>
                                <option value="Другое">Другое</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description" class="form-label">
                                <i class="fas fa-align-left"></i> Описание
                            </label>
                            <textarea id="description" name="description" class="form-control" 
                                      rows="4" placeholder="Расскажите о вашей работе..."></textarea>
                            <div class="form-hint">Можно использовать Markdown для форматирования</div>
                            <div class="text-counter">
                                <span id="char-count">0</span>/2000 символов
                            </div>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="tags" class="form-label">
                                <i class="fas fa-hashtag"></i> Теги
                            </label>
                            <input type="text" id="tags" name="tags" class="form-control" 
                                   placeholder="Укажите теги через запятую">
                            <div class="form-hint">Например: портрет, аниме, фэнтези, лето</div>
                            <div class="tags-preview" id="tags-preview"></div>
                        </div>
                    </div>
                    
                    <div class="step-actions">
                        <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                            <i class="fas fa-arrow-left"></i> Назад
                        </button>
                        <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                            <i class="fas fa-arrow-right"></i> Далее
                        </button>
                    </div>
                </div>
                
                <!-- Шаг 3: Публикация -->
                <div class="form-step" id="step-3">
                    <div class="step-header">
                        <h3><i class="fas fa-paper-plane"></i> Настройки публикации</h3>
                        <p>Определите, как будет отображаться ваша работа</p>
                    </div>
                    
                    <div class="publish-options">
                        <div class="option-card">
                            <div class="option-header">
                                <div class="option-icon">
                                    <i class="fas fa-globe"></i>
                                </div>
                                <div class="option-info">
                                    <h4>Видимость</h4>
                                    <p>Кто сможет видеть вашу работу</p>
                                </div>
                            </div>
                            <div class="option-control">
                                <div class="form-check">
                                    <input type="checkbox" id="is_published" name="is_published" 
                                           class="form-check-input" checked>
                                    <label for="is_published" class="form-check-label">
                                        Опубликовать сразу
                                    </label>
                                </div>
                                <small class="form-text">Если не отмечено, работа будет сохранена как черновик</small>
                            </div>
                        </div>
                        
                        <div class="option-card">
                            <div class="option-header">
                                <div class="option-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="option-info">
                                    <h4>Продажа</h4>
                                    <p>Выставить работу на продажу</p>
                                </div>
                            </div>
                            <div class="option-control">
                                <div class="form-check">
                                    <input type="checkbox" id="is_for_sale" name="is_for_sale" 
                                           class="form-check-input">
                                    <label for="is_for_sale" class="form-check-label">
                                        Выставить на продажу
                                    </label>
                                </div>
                                <div class="price-input" id="price-input" style="display: none; margin-top: 15px;">
                                    <label for="price" class="form-label">Цена (₽)</label>
                                    <div class="input-group">
                                        <input type="number" id="price" name="price" 
                                               class="form-control" min="0" step="0.01" placeholder="0.00">
                                        <span class="input-group-text">₽</span>
                                    </div>
                                    <small class="form-text">
                                        Комиссия платформы: <?= (PLATFORM_COMMISSION * 100) ?>%
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="option-card">
                            <div class="option-header">
                                <div class="option-icon">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                <div class="option-info">
                                    <h4>Обмен</h4>
                                    <p>Предложить обмен на другую работу</p>
                                </div>
                            </div>
                            <div class="option-control">
                                <div class="form-check">
                                    <input type="checkbox" id="is_for_exchange" name="is_for_exchange" 
                                           class="form-check-input">
                                    <label for="is_for_exchange" class="form-check-label">
                                        Доступно для обмена
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="step-actions">
                        <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                            <i class="fas fa-arrow-left"></i> Назад
                        </button>
                        <button type="submit" class="btn btn-success btn-publish">
                            <i class="fas fa-rocket"></i> Опубликовать работу
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>

<!-- Модальное окно редактора изображений -->
<div class="modal" id="image-editor-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-crop-alt"></i> Редактировать изображение</h3>
            <button type="button" class="modal-close" onclick="closeImageEditor()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="editor-container">
                <div class="editor-tools">
                    <div class="tool-group">
                        <button type="button" class="tool-btn active" data-tool="crop">
                            <i class="fas fa-crop"></i> Обрезать
                        </button>
                        <button type="button" class="tool-btn" data-tool="rotate">
                            <i class="fas fa-sync-alt"></i> Повернуть
                        </button>
                        <button type="button" class="tool-btn" data-tool="scale">
                            <i class="fas fa-expand-alt"></i> Масштаб
                        </button>
                    </div>
                    
                    <div class="tool-controls" id="crop-controls">
                        <label>Соотношение:</label>
                        <select id="aspect-ratio">
                            <option value="free">Свободное</option>
                            <option value="1:1">Квадрат (1:1)</option>
                            <option value="4:3">Пейзаж (4:3)</option>
                            <option value="3:4">Портрет (3:4)</option>
                            <option value="16:9">Широкоэкранный (16:9)</option>
                        </select>
                    </div>
                    
                    <div class="tool-controls" id="scale-controls" style="display: none;">
                        <label>Масштаб:</label>
                        <input type="range" id="scale-slider" min="50" max="200" value="100">
                        <span id="scale-value">100%</span>
                    </div>
                    
                    <div class="tool-controls" id="rotate-controls" style="display: none;">
                        <label>Угол:</label>
                        <input type="range" id="rotate-slider" min="-180" max="180" value="0">
                        <span id="rotate-value">0°</span>
                    </div>
                </div>
                
                <div class="editor-canvas">
                    <div class="canvas-container">
                        <img id="editor-image" src="" alt="Редактируемое изображение">
                        <canvas id="editor-canvas" style="display: none;"></canvas>
                    </div>
                </div>
                
                <div class="editor-preview">
                    <h4>Предпросмотр</h4>
                    <div class="preview-container">
                        <img id="editor-preview" src="" alt="Предпросмотр">
                    </div>
                    <div class="preview-info">
                        <span id="preview-size">-</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeImageEditor()">
                <i class="fas fa-times"></i> Отмена
            </button>
            <button type="button" class="btn btn-primary" onclick="saveImageEdit()">
                <i class="fas fa-save"></i> Сохранить изменения
            </button>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/cropperjs/dist/cropper.css">
<script src="https://unpkg.com/cropperjs"></script>

<script>
let currentStep = 1;
let originalImage = null;
let cropper = null;
let editedImage = null;

// Drag and drop загрузка
const uploadArea = document.getElementById('upload-area');
const fileInput = document.getElementById('image');

uploadArea.addEventListener('click', () => fileInput.click());

uploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadArea.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', () => {
    uploadArea.classList.remove('dragover');
});

uploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
    
    if (e.dataTransfer.files.length) {
        handleFileSelect(e.dataTransfer.files[0]);
    }
});

fileInput.addEventListener('change', (e) => {
    if (e.target.files.length) {
        handleFileSelect(e.target.files[0]);
    }
});

function handleFileSelect(file) {
    if (!file.type.match('image.*')) {
        alert('Пожалуйста, выберите изображение');
        return;
    }
    
    if (file.size > 10 * 1024 * 1024) {
        alert('Размер файла превышает 10MB');
        return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
        originalImage = e.target.result;
        showPreview(file, e.target.result);
    };
    reader.readAsDataURL(file);
}

function showPreview(file, dataUrl) {
    const preview = document.getElementById('image-preview');
    const previewImage = document.getElementById('preview-image');
    const nextBtn = document.getElementById('next-step-1');
    
    previewImage.src = dataUrl;
    preview.style.display = 'block';
    nextBtn.disabled = false;
    
    // Информация о файле
    document.getElementById('image-format').textContent = file.type.split('/')[1].toUpperCase();
    document.getElementById('image-size').textContent = formatBytes(file.size);
    
    // Получаем размеры изображения
    const img = new Image();
    img.onload = function() {
        document.getElementById('image-dimensions').textContent = 
            `${this.width} × ${this.height}px`;
    };
    img.src = dataUrl;
    
    // Анимация
    preview.classList.add('animate-scale-in');
}

function resetUpload() {
    const preview = document.getElementById('image-preview');
    const nextBtn = document.getElementById('next-step-1');
    
    preview.style.display = 'none';
    nextBtn.disabled = true;
    fileInput.value = '';
    originalImage = null;
    editedImage = null;
}

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

// Управление шагами
function nextStep(step) {
    // Валидация текущего шага
    if (step === 2) {
        if (!originalImage) {
            alert('Пожалуйста, загрузите изображение');
            return;
        }
    } else if (step === 3) {
        const title = document.getElementById('title').value.trim();
        if (!title) {
            alert('Пожалуйста, введите название работы');
            return;
        }
    }
    
    // Скрываем текущий шаг
    document.querySelector(`#step-${currentStep}`).classList.remove('active');
    document.querySelector(`.step[data-step="${currentStep}"]`).classList.remove('active');
    
    // Показываем следующий шаг
    currentStep = step;
    document.querySelector(`#step-${step}`).classList.add('active');
    document.querySelector(`.step[data-step="${step}"]`).classList.add('active');
    
    // Плавная прокрутка к верху
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function prevStep(step) {
    document.querySelector(`#step-${currentStep}`).classList.remove('active');
    document.querySelector(`.step[data-step="${currentStep}"]`).classList.remove('active');
    
    currentStep = step;
    document.querySelector(`#step-${step}`).classList.add('active');
    document.querySelector(`.step[data-step="${step}"]`).classList.add('active');
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Редактор изображений
function openImageEditor() {
    if (!originalImage) return;
    
    const modal = document.getElementById('image-editor-modal');
    const editorImage = document.getElementById('editor-image');
    const editorPreview = document.getElementById('editor-preview');
    
    editorImage.src = editedImage || originalImage;
    editorPreview.src = editedImage || originalImage;
    
    modal.style.display = 'flex';
    
    setTimeout(() => {
        modal.classList.add('active');
        initCropper();
    }, 10);
}

function closeImageEditor() {
    const modal = document.getElementById('image-editor-modal');
    modal.classList.remove('active');
    
    setTimeout(() => {
        modal.style.display = 'none';
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }, 300);
}

function initCropper() {
    const image = document.getElementById('editor-image');
    
    if (cropper) {
        cropper.destroy();
    }
    
    cropper = new Cropper(image, {
        aspectRatio: NaN,
        viewMode: 1,
        autoCropArea: 0.8,
        responsive: true,
        restore: true,
        modal: true,
        guides: true,
        center: true,
        highlight: false,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
        ready: function() {
            updatePreview();
        },
        crop: function() {
            updatePreview();
        }
    });
    
    // Обработчики инструментов
    document.querySelectorAll('.tool-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.tool-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            const tool = this.dataset.tool;
            document.querySelectorAll('.tool-controls').forEach(c => c.style.display = 'none');
            
            if (tool === 'crop') {
                document.getElementById('crop-controls').style.display = 'block';
                cropper.setAspectRatio(NaN);
            } else if (tool === 'rotate') {
                document.getElementById('rotate-controls').style.display = 'block';
            } else if (tool === 'scale') {
                document.getElementById('scale-controls').style.display = 'block';
            }
        });
    });
    
    // Соотношение сторон
    document.getElementById('aspect-ratio').addEventListener('change', function() {
        const ratio = this.value;
        if (ratio === 'free') {
            cropper.setAspectRatio(NaN);
        } else {
            const [w, h] = ratio.split(':').map(Number);
            cropper.setAspectRatio(w / h);
        }
    });
    
    // Масштаб
    const scaleSlider = document.getElementById('scale-slider');
    const scaleValue = document.getElementById('scale-value');
    
    scaleSlider.addEventListener('input', function() {
        scaleValue.textContent = this.value + '%';
        cropper.scale(parseFloat(this.value) / 100);
    });
    
    // Поворот
    const rotateSlider = document.getElementById('rotate-slider');
    const rotateValue = document.getElementById('rotate-value');
    
    rotateSlider.addEventListener('input', function() {
        rotateValue.textContent = this.value + '°';
        cropper.rotateTo(parseFloat(this.value));
    });
}

function updatePreview() {
    if (!cropper) return;
    
    const canvas = cropper.getCroppedCanvas();
    const preview = document.getElementById('editor-preview');
    
    if (canvas) {
        preview.src = canvas.toDataURL('image/jpeg', 0.9);
        document.getElementById('preview-size').textContent = 
            `${canvas.width} × ${canvas.height}px`;
    }
}

function saveImageEdit() {
    if (!cropper) return;
    
    const canvas = cropper.getCroppedCanvas();
    if (canvas) {
        editedImage = canvas.toDataURL('image/jpeg', 0.9);
        document.getElementById('preview-image').src = editedImage;
        
        // Обновляем файл для отправки
        canvas.toBlob(function(blob) {
            const file = new File([blob], 'edited-image.jpg', { type: 'image/jpeg' });
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            document.getElementById('image').files = dataTransfer.files;
        }, 'image/jpeg', 0.9);
    }
    
    closeImageEditor();
}

// Обработка тегов
document.getElementById('tags').addEventListener('input', function(e) {
    const tagsPreview = document.getElementById('tags-preview');
    const tags = e.target.value.split(',').map(tag => tag.trim()).filter(tag => tag);
    
    tagsPreview.innerHTML = tags.map(tag => 
        `<span class="tag-preview">${tag}</span>`
    ).join('');
});

// Счетчик символов
document.getElementById('description').addEventListener('input', function(e) {
    const charCount = document.getElementById('char-count');
    charCount.textContent = e.target.value.length;
    
    if (e.target.value.length > 2000) {
        charCount.style.color = '#ff3366';
    } else if (e.target.value.length > 1800) {
        charCount.style.color = '#ffcc00';
    } else {
        charCount.style.color = '#00cc66';
    }
});

// Показать/скрыть поле цены
document.getElementById('is_for_sale').addEventListener('change', function() {
    document.getElementById('price-input').style.display = this.checked ? 'block' : 'none';
});

// Обработка отправки формы
document.getElementById('artwork-form').addEventListener('submit', function(e) {
    if (!originalImage) {
        e.preventDefault();
        alert('Пожалуйста, загрузите изображение');
        return;
    }
    
    const title = document.getElementById('title').value.trim();
    if (!title) {
        e.preventDefault();
        alert('Пожалуйста, введите название работы');
        return;
    }
    
    // Показываем индикатор загрузки
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalHTML = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Публикация...';
    submitBtn.disabled = true;
});
</script>
