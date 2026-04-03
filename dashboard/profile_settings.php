<?php
// dashboard/profile_settings.php

require_once '../includes/bootstrap.php';
requireLogin();

$user = new User($mysqli);
$current_user = getCurrentUser();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $update_data = [];
    
    // Обновление основной информации
    if (isset($_POST['bio'])) {
        $update_data['bio'] = $_POST['bio'];
    }
    
    // Обновление аватара
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == UPLOAD_ERR_OK) {
        // Ваша существующая логика для аватара...
    }
    
    // Обновление баннера
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] == UPLOAD_ERR_OK) {
        if ($_FILES['banner']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Баннер слишком большой. Максимальный размер: 5MB';
        } else {
            // Используем простую загрузку
            $upload_dir = dirname(__DIR__) . '/uploads/banners/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $extension = pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);
            $filename = 'banner_' . $_SESSION['user_id'] . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['banner']['tmp_name'], $filepath)) {
                // Удаляем старый баннер
                if (!empty($current_user['banner']) && strpos($current_user['banner'], 'default') === false) {
                    $old_path = dirname(__DIR__) . '/' . str_replace('../', '', $current_user['banner']);
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
                
                // Сохраняем новый путь
                $update_data['banner'] = '../uploads/banners/' . $filename;
                $success = true;
            } else {
                $errors[] = 'Ошибка при загрузке баннера';
            }
        }
    }
    
    // Обновление пароля
    if (!empty($_POST['current_password']) && !empty($_POST['new_password'])) {
        $result = $user->changePassword($_SESSION['user_id'], $_POST['current_password'], $_POST['new_password']);
        if ($result['success']) {
            $success = true;
        } else {
            $errors[] = $result['message'];
        }
    }
    
    // Сохраняем изменения
    if (empty($errors) && !empty($update_data)) {
        $result = $user->updateProfile($_SESSION['user_id'], $update_data);
        if ($result['success']) {
            $success = true;
            $current_user = $user->getUserById($_SESSION['user_id']);
            $_SESSION['user'] = $current_user;
        } else {
            $errors[] = $result['message'];
        }
    }
    
    // Удаление баннера
    if (isset($_POST['remove_banner'])) {
        if (!empty($current_user['banner']) && strpos($current_user['banner'], 'default') === false) {
            // Удаляем файл
            $old_path = dirname(__DIR__) . '/' . str_replace('../', '', $current_user['banner']);
            if (file_exists($old_path)) {
                unlink($old_path);
            }
            
            // Обновляем базу
            $user->updateProfile($_SESSION['user_id'], ['banner' => null]);
            $current_user = $user->getUserById($_SESSION['user_id']);
            $_SESSION['user'] = $current_user;
            $success = true;
        }
    }
}

include '../includes/header.php';
?>

<main class="warning-container dashboard-page">
    
    <div class="warning-dashboard-content">
        <?php if ($success): ?>
            <div class="warning-alert alert-success">
                <i class="warning-fas fa-check-circle"></i> Настройки успешно обновлены
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="warning-alert alert-danger">
                <i class="warning-fas fa-exclamation-circle"></i>
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="warning-settings-tabs">
            <div class="warning-tab-buttons">
                <button class="warning-tab-button active" data-tab="general">Основное</button>
                <button class="warning-tab-button" data-tab="avatar">Аватар</button>
                <button class="warning-tab-button" data-tab="banner">Баннер</button>
                <button class="warning-tab-button" data-tab="customization">Кастомизация</button>
                <button class="warning-tab-button" data-tab="password">Безопасность</button>
            </div>
            
            <div class="warning-tab-content">
                <!-- Основные настройки -->
                <div class="warning-tab-pane active" id="general-tab">
                    <form method="POST" class="warning-settings-form">
                        <div class="warning-form-group">
                            <label for="username">Имя пользователя</label>
                            <input type="text" id="username" class="warning-form-control" 
                                   value="<?= e($current_user['username']) ?>" disabled>
                            <small class="warning-form-text">Имя пользователя нельзя изменить</small>
                        </div>
                        
                        <div class="warning-form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" class="warning-form-control" 
                                   value="<?= e($current_user['email']) ?>" disabled>
                        </div>
                        
                        <div class="warning-form-group">
                            <label for="bio">О себе</label>
                            <textarea id="bio" name="bio" class="warning-form-control" rows="4" 
                                      maxlength="1000"><?= e($current_user['bio'] ?? '') ?></textarea>
                            <small class="warning-form-text">Расскажите о себе, своем творчестве, опыте</small>
                            <div class="warning-char-counter"><span id="bio-counter">0</span>/1000</div>
                        </div>
                        
                        <button type="submit" class="warning-btn btn-primary">
                            <i class="warning-fas fa-save"></i> Сохранить изменения
                        </button>
                    </form>
                </div>
                
                <!-- Настройки аватара -->
                <div class="warning-tab-pane" id="avatar-tab">
                    <form method="POST" enctype="multipart/form-data" class="warning-settings-form">
                        <div class="warning-avatar-preview mb-4">
                            <h4>Текущий аватар:</h4>
                            <?php if (!empty($current_user['avatar'])): ?>
                                <img src="<?= e($current_user['avatar']) ?>" alt="Текущий аватар" class="warning-avatar-large">
                            <?php else: ?>
                                <div class="warning-avatar-placeholder large">
                                    <?= strtoupper(substr($current_user['username'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="warning-form-group">
                            <label for="avatar" class="warning-file-upload-label">
                                <i class="warning-fas fa-cloud-upload-alt"></i>
                                <span>Выберите новый аватар</span>
                                <input type="file" id="avatar" name="avatar" accept="image/*" class="warning-form-control-file">
                            </label>
                            <small class="warning-form-text">Рекомендуемый размер: 200×200px. Максимальный размер: 2MB</small>
                            <div class="warning-file-info" id="avatar-info"></div>
                        </div>
                        
                        <div class="warning-form-actions">
                            <button type="submit" class="warning-btn btn-primary">
                                <i class="warning-fas fa-upload"></i> Загрузить аватар
                            </button>
                            <?php if (!empty($current_user['avatar'])): ?>
                                <button type="button" class="warning-btn btn-danger" id="remove-avatar">
                                    <i class="warning-fas fa-trash"></i> Удалить аватар
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Настройки баннера -->
                <div class="warning-tab-pane" id="banner-tab">
                    <form method="POST" enctype="multipart/form-data" class="warning-settings-form">
                        <div class="warning-banner-preview mb-4">
                            <h4>Текущий баннер:</h4>
                            <div class="warning-banner-container">
                                <?php if (!empty($current_user['banner'])): ?>
                                    <img src="<?= e($current_user['banner']) ?>" alt="Текущий баннер" class="warning-banner-large">
                                <?php else: ?>
                                    <div class="warning-banner-placeholder">
                                        <i class="warning-fas fa-image"></i>
                                        <span>Баннер не установлен</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="warning-form-group">
                            <label for="banner" class="warning-file-upload-label">
                                <i class="warning-fas fa-cloud-upload-alt"></i>
                                <span>Выберите новый баннер</span>
                                <input type="file" id="banner" name="banner" accept="image/*" class="warning-form-control-file">
                            </label>
                            <small class="warning-form-text">Рекомендуемый размер: 1500×500px. Максимальный размер: 5MB</small>
                            <div class="warning-file-info" id="banner-info"></div>
                        </div>
                        
                        <div class="warning-form-actions">
                            <button type="submit" class="warning-btn btn-primary">
                                <i class="warning-fas fa-upload"></i> Загрузить баннер
                            </button>
                            <?php if (!empty($current_user['banner'])): ?>
                                <button type="button" class="warning-btn btn-danger" id="remove-banner">
                                    <i class="warning-fas fa-trash"></i> Удалить баннер
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Кастомизация -->
                 <div class="warning-tab-pane" id="customization-tab">
                    <form id="customization-form">
                        <div class="warning-alert alert-info">
                            <i class="warning-fas fa-info-circle"></i> 
                            Ваш текущий план: <strong><?= strtoupper($current_user['subscription_tier']) ?></strong>.
                            <?php if($current_user['subscription_tier'] == 'free'): ?>
                                <a href="subscription.php" style="color: inherit; text-decoration: underline;">Обновите подписку</a> для доступа к эксклюзиву!
                            <?php endif; ?>
                        </div>

                        <h4 class="warning-mb-3">Задний фон профиля</h4>
                        <div class="warning-customization-grid">
                            <div class="warning-custom-option" onclick="selectOption('background', 'default', 'free')" id="bg-default">
                                <div class="warning-preview-box" style="background: #1a1a1a;"></div>
                                <span>Стандартный</span>
                            </div>
                            
                            <div class="warning-custom-option <?= ($current_user['subscription_tier'] == 'free') ? 'locked' : '' ?>" 
                                onclick="selectOption('background', 'cosmic', 'premium')" id="bg-cosmic">
                                <?php if($current_user['subscription_tier'] == 'free'): ?><div class="warning-lock-icon"><i class="warning-fas fa-lock"></i></div><?php endif; ?>
                                <div class="warning-preview-box" style="background: linear-gradient(135deg, #2b1055, #7597de);"></div>
                                <span>Космос (Premium)</span>
                            </div>

                            <div class="warning-custom-option <?= ($current_user['subscription_tier'] != 'pro') ? 'locked' : '' ?>" 
                                onclick="selectOption('background', 'nebula', 'pro')" id="bg-nebula">
                                <?php if($current_user['subscription_tier'] != 'pro'): ?><div class="warning-lock-icon"><i class="warning-fas fa-lock"></i></div><?php endif; ?>
                                <div class="warning-preview-box" style="background: linear-gradient(to right, #0f0c29, #302b63, #24243e);"></div>
                                <span>Туманность (PRO)</span>
                            </div>
                        </div>

                        <h4 class="warning-mb-3">Рамка аватара</h4>
                        <div class="warning-customization-grid">
                            <div class="warning-custom-option" onclick="selectOption('frame', 'default', 'free')" id="frame-default">
                                <div class="warning-preview-box" style="display:flex;align-items:center;justify-content:center;">
                                    <div style="width:40px;height:40px;background:#555;border-radius:50%;"></div>
                                </div>
                                <span>Нет</span>
                            </div>

                            <div class="warning-custom-option <?= ($current_user['subscription_tier'] == 'free') ? 'locked' : '' ?>" 
                                onclick="selectOption('frame', 'gold', 'premium')" id="frame-gold">
                                <?php if($current_user['subscription_tier'] == 'free'): ?><div class="warning-lock-icon"><i class="warning-fas fa-lock"></i></div><?php endif; ?>
                                <div class="warning-preview-box" style="display:flex;align-items:center;justify-content:center;">
                                    <div style="width:40px;height:40px;border-radius:50%;background:#555;border:3px solid gold;"></div>
                                </div>
                                <span>Золото</span>
                            </div>

                            <div class="warning-custom-option <?= ($current_user['subscription_tier'] != 'pro') ? 'locked' : '' ?>" 
                                onclick="selectOption('frame', 'fire', 'pro')" id="frame-fire">
                                <?php if($current_user['subscription_tier'] != 'pro'): ?><div class="warning-lock-icon"><i class="warning-fas fa-lock"></i></div><?php endif; ?>
                                <div class="warning-preview-box" style="display:flex;align-items:center;justify-content:center;">
                                    <div style="width:40px;height:40px;border-radius:50%;background:#555;box-shadow: 0 0 10px red;"></div>
                                </div>
                                <span>Огонь (PRO)</span>
                            </div>
                        </div>

                        <h4 class="warning-mb-3">Эффекты (Частицы)</h4>
                        <div class="warning-customization-grid">
                            <div class="warning-custom-option" onclick="selectOption('effect', 'none', 'free')" id="effect-none">
                                <span>Без эффектов</span>
                            </div>
                            
                            <div class="warning-custom-option <?= ($current_user['subscription_tier'] != 'pro') ? 'locked' : '' ?>" 
                                onclick="selectOption('effect', 'particles', 'pro')" id="effect-particles">
                                <?php if($current_user['subscription_tier'] != 'pro'): ?><div class="warning-lock-icon"><i class="warning-fas fa-lock"></i></div><?php endif; ?>
                                <span>Снег / Искры (PRO)</span>
                            </div>
                        </div>

                        <input type="hidden" id="selected_background" name="customizations[background]" value="">
                        <input type="hidden" id="selected_frame" name="customizations[frame]" value="">
                        <input type="hidden" id="selected_effect" name="customizations[effect]" value="">

                        <div class="warning-form-actions mt-4">
                            <button type="button" class="warning-btn btn-primary" onclick="saveCustomizations()">
                                <i class="warning-fas fa-save"></i> Сохранить стиль
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Настройки безопасности -->
                <div class="warning-tab-pane" id="password-tab">
                    <form method="POST" class="warning-settings-form">
                        <div class="warning-form-group">
                            <label for="current_password">Текущий пароль</label>
                            <div class="warning-password-input">
                                <input type="password" id="current_password" name="current_password" 
                                       class="warning-form-control" required>
                                <button type="button" class="warning-toggle-password" data-target="current_password">
                                    <i class="warning-fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="warning-form-group">
                            <label for="new_password">Новый пароль</label>
                            <div class="warning-password-input">
                                <input type="password" id="new_password" name="new_password" 
                                       class="warning-form-control" required minlength="6">
                                <button type="button" class="warning-toggle-password" data-target="new_password">
                                    <i class="warning-fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="warning-form-text">Минимум 6 символов</small>
                            <div class="warning-password-strength" id="password-strength">
                                <div class="warning-strength-bar"></div>
                                <span class="warning-strength-text">Надежность пароля</span>
                            </div>
                        </div>
                        
                        <div class="warning-form-group">
                            <label for="confirm_new_password">Подтвердите новый пароль</label>
                            <div class="warning-password-input">
                                <input type="password" id="confirm_new_password" 
                                       class="warning-form-control" required>
                                <button type="button" class="warning-toggle-password" data-target="confirm_new_password">
                                    <i class="warning-fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="warning-password-match" id="password-match">
                                <i class="warning-fas fa-check"></i> Пароли совпадают
                            </div>
                        </div>
                        
                        <button type="submit" class="warning-btn btn-primary">
                            <i class="warning-fas fa-key"></i> Сменить пароль
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Статистика аккаунта -->
        <div class="warning-account-stats mt-5">
            <h3><i class="warning-fas fa-chart-line"></i> Статистика аккаунта</h3>
            <div class="warning-stats-grid">
                <div class="warning-stat-card">
                    <div class="warning-stat-icon"><i class="warning-fas fa-calendar-alt"></i></div>
                    <div class="warning-stat-content">
                        <div class="warning-stat-title">Дата регистрации</div>
                        <div class="warning-stat-value"><?= date('d.m.Y', strtotime($current_user['created_at'])) ?></div>
                    </div>
                </div>
                <div class="warning-stat-card">
                    <div class="warning-stat-icon"><i class="warning-fas fa-crown"></i></div>
                    <div class="warning-stat-content">
                        <div class="warning-stat-title">Тип подписки</div>
                        <div class="warning-stat-value">
                            <?= e(ucfirst($current_user['subscription_tier'])) ?>
                        </div>
                    </div>
                </div>
                <div class="warning-stat-card">
                    <div class="warning-stat-icon"><i class="warning-fas fa-wallet"></i></div>
                    <div class="warning-stat-content">
                        <div class="warning-stat-title">Баланс</div>
                        <div class="warning-stat-value"><?= e($current_user['balance']) ?> ₽</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Переключение вкладок с улучшенной анимацией
document.addEventListener('DOMContentLoaded', function() {
    // Инициализация вкладок
    document.querySelectorAll('.warning-tab-button').forEach(button => {
        button.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Анимация переключения
            document.querySelectorAll('.warning-tab-button').forEach(btn => {
                btn.classList.remove('active');
                btn.style.transform = 'scale(0.95)';
                setTimeout(() => btn.style.transform = '', 300);
            });
            
            document.querySelectorAll('.warning-tab-pane').forEach(pane => {
                if (pane.classList.contains('active')) {
                    pane.style.animation = 'fadeOut 0.3s ease forwards';
                    setTimeout(() => {
                        pane.classList.remove('active');
                        pane.style.animation = '';
                    }, 300);
                }
            });
            
            this.classList.add('active');
            this.style.transform = 'scale(1.05)';
            setTimeout(() => this.style.transform = '', 300);
            
            const activePane = document.getElementById(tabId + '-tab');
            setTimeout(() => {
                activePane.classList.add('active');
            }, 50);
        });
    });
    
    // Счетчик символов для bio с анимацией
    const bioTextarea = document.getElementById('bio');
    const bioCounter = document.getElementById('bio-counter');
    
    if (bioTextarea && bioCounter) {
        bioCounter.textContent = bioTextarea.value.length;
        
        bioTextarea.addEventListener('input', function() {
            const length = this.value.length;
            bioCounter.textContent = length;
            
            // Анимация изменения счетчика
            bioCounter.style.transform = 'scale(1.2)';
            bioCounter.style.color = length > 950 ? '#ff4757' : '#00ff9d';
            setTimeout(() => bioCounter.style.transform = 'scale(1)', 200);
            
            if (length > 1000) {
                this.value = this.value.substring(0, 1000);
                bioCounter.textContent = 1000;
                bioCounter.style.color = '#ff4757';
                
                // Анимация ограничения
                this.style.animation = 'shake 0.5s ease';
                setTimeout(() => this.style.animation = '', 500);
            }
        });
    }
    
    // Предпросмотр аватара с улучшенной обработкой
    const avatarInput = document.getElementById('avatar');
    const avatarInfo = document.getElementById('avatar-info');
    
    if (avatarInput) {
        avatarInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Валидация
                if (file.size > 2 * 1024 * 1024) {
                    showError('Файл слишком большой. Максимальный размер: 2MB', 'error');
                    this.value = '';
                    return;
                }
                
                if (!file.type.match('image.*')) {
                    showError('Пожалуйста, выберите изображение', 'error');
                    this.value = '';
                    return;
                }
                
                // Отображение информации
                avatarInfo.innerHTML = `
                    <i class="warning-fas fa-check-circle"></i>
                    <span>${file.name} (${formatBytes(file.size)})</span>
                `;
                avatarInfo.classList.add('show');
                
                // Создание предпросмотра
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.querySelector('.warning-avatar-preview img');
                    let placeholder = document.querySelector('.warning-avatar-placeholder.large');
                    
                    if (!preview) {
                        if (placeholder) placeholder.style.display = 'none';
                        preview = document.createElement('img');
                        preview.className = 'warning-avatar-large';
                        document.querySelector('.warning-avatar-preview').appendChild(preview);
                    }
                    
                    // Анимированная загрузка
                    preview.style.opacity = '0';
                    preview.style.transform = 'scale(0.8) rotate(-10deg)';
                    preview.src = e.target.result;
                    
                    setTimeout(() => {
                        preview.style.transition = 'all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1)';
                        preview.style.opacity = '1';
                        preview.style.transform = 'scale(1) rotate(0deg)';
                    }, 100);
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Предпросмотр баннера
    const bannerInput = document.getElementById('banner');
    const bannerInfo = document.getElementById('banner-info');
    
    if (bannerInput) {
        bannerInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    showError('Файл слишком большой. Максимальный размер: 5MB', 'error');
                    this.value = '';
                    return;
                }
                
                if (!file.type.match('image.*')) {
                    showError('Пожалуйста, выберите изображение', 'error');
                    this.value = '';
                    return;
                }
                
                bannerInfo.innerHTML = `
                    <i class="warning-fas fa-check-circle"></i>
                    <span>${file.name} (${formatBytes(file.size)})</span>
                `;
                bannerInfo.classList.add('show');
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.querySelector('.warning-banner-large');
                    let placeholder = document.querySelector('.warning-banner-placeholder');
                    
                    if (!preview) {
                        if (placeholder) placeholder.style.display = 'none';
                        preview = document.createElement('img');
                        preview.className = 'warning-banner-large';
                        document.querySelector('.warning-banner-container').appendChild(preview);
                    }
                    
                    preview.style.opacity = '0';
                    preview.style.transform = 'scale(1.1)';
                    preview.src = e.target.result;
                    
                    setTimeout(() => {
                        preview.style.transition = 'all 0.8s cubic-bezier(0.22, 1, 0.36, 1)';
                        preview.style.opacity = '1';
                        preview.style.transform = 'scale(1)';
                    }, 100);
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Удаление аватара
    const removeAvatarBtn = document.getElementById('remove-avatar');
    if (removeAvatarBtn) {
        removeAvatarBtn.addEventListener('click', function() {
            showConfirmDialog({
                title: 'Удаление аватара',
                message: 'Вы уверены, что хотите удалить аватар?',
                confirmText: 'Удалить',
                cancelText: 'Отмена',
                onConfirm: () => {
                    fetch('remove_avatar.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=remove_avatar'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Аватар успешно удален', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showError(data.message || 'Ошибка при удалении аватара');
                        }
                    })
                    .catch(error => {
                        showError('Ошибка сети');
                    });
                }
            });
        });
    }
    
    // Удаление баннера
    const removeBannerBtn = document.getElementById('remove-banner');
    if (removeBannerBtn) {
        removeBannerBtn.addEventListener('click', function() {
            showConfirmDialog({
                title: 'Удаление баннера',
                message: 'Вы уверены, что хотите удалить баннер?',
                confirmText: 'Удалить',
                cancelText: 'Отмена',
                onConfirm: () => {
                    fetch('remove_banner.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=remove_banner'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Баннер успешно удален', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showError(data.message || 'Ошибка при удалении баннера');
                        }
                    })
                    .catch(error => {
                        showError('Ошибка сети');
                    });
                }
            });
        });
    }
    
    // Показать/скрыть пароль
    document.querySelectorAll('.warning-toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                input.focus();
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
            
            // Анимация иконки
            icon.style.transform = 'scale(1.3)';
            setTimeout(() => icon.style.transform = 'scale(1)', 200);
        });
    });
    
    // Проверка силы пароля
    const newPasswordInput = document.getElementById('new_password');
    const strengthBar = document.querySelector('.warning-strength-bar');
    const strengthText = document.querySelector('.warning-strength-text');
    
    if (newPasswordInput && strengthBar) {
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            let color = '#e74c3c';
            let text = 'Слабый';
            
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/\d/)) strength++;
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            switch(strength) {
                case 0: color = '#e74c3c'; text = 'Слабый'; break;
                case 1: color = '#e67e22'; text = 'Слабый'; break;
                case 2: color = '#3498db'; text = 'Средний'; break;
                case 3: color = '#2ecc71'; text = 'Хороший'; break;
                case 4: color = '#27ae60'; text = 'Надежный'; break;
            }
            
            strengthBar.style.setProperty('--strength-color', color);
            strengthBar.style.backgroundColor = color;
            strengthText.textContent = text;
            strengthText.style.color = color;
            
            // Анимация текста
            strengthText.style.transform = 'translateY(-5px)';
            setTimeout(() => strengthText.style.transform = 'translateY(0)', 200);
        });
    }
    
    // Проверка совпадения паролей
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_new_password');
    const passwordMatch = document.getElementById('password-match');
    
    function checkPasswordMatch() {
        if (newPassword && confirmPassword && passwordMatch) {
            if (newPassword.value && confirmPassword.value) {
                if (newPassword.value === confirmPassword.value) {
                    passwordMatch.classList.add('show');
                    confirmPassword.style.borderColor = '#2ecc71';
                    confirmPassword.style.boxShadow = '0 0 0 3px rgba(46, 204, 113, 0.2)';
                } else {
                    passwordMatch.classList.remove('show');
                    confirmPassword.style.borderColor = '#e74c3c';
                    confirmPassword.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.1)';
                }
            }
        }
    }
    
    if (newPassword && confirmPassword) {
        newPassword.addEventListener('input', checkPasswordMatch);
        confirmPassword.addEventListener('input', checkPasswordMatch);
    }
    
    // Проверка формы пароля
    const passwordForm = document.querySelector('#password-tab form');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            const currentPass = document.getElementById('current_password');
            const newPass = document.getElementById('new_password');
            const confirmPass = document.getElementById('confirm_new_password');
            
            if (!currentPass.value || !newPass.value || !confirmPass.value) {
                e.preventDefault();
                showError('Заполните все поля', 'error');
                return;
            }
            
            if (newPass.value.length < 6) {
                e.preventDefault();
                showError('Пароль должен содержать минимум 6 символов', 'error');
                return;
            }
            
            if (newPass.value !== confirmPass.value) {
                e.preventDefault();
                showError('Пароли не совпадают', 'error');
                return;
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="warning-fas fa-spinner fa-spin"></i> Сохранение...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = '<i class="warning-fas fa-key"></i> Сменить пароль';
                    submitBtn.disabled = false;
                }, 10000);
            }
        });
    }
    
    // Анимация загрузки для всех форм
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.dataset.noLoading) {
                const originalHTML = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="warning-fas fa-spinner fa-spin"></i> Обработка...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalHTML;
                    submitBtn.disabled = false;
                }, 8000);
            }
        });
    });
    
    // Инициализация кастомизации
    initCustomization();
});

// Глобальные переменные кастомизации
let userTier = "<?= $current_user['subscription_tier'] ?>";
let currentCustoms = <?= json_encode($user->getUserCustomizations($_SESSION['user_id'])['active'] ?? []) ?>;

// Функции кастомизации
function initCustomization() {
    const bg = currentCustoms.background || 'default';
    const fr = currentCustoms.frame || 'default';
    const ef = currentCustoms.effect || 'none';

    setActive('background', bg);
    setActive('frame', fr);
    setActive('effect', ef);
}

function selectOption(type, value, requiredTier) {
    // Проверка доступа
    if (requiredTier === 'premium' && userTier === 'free') {
        showError('Эта опция доступна только для Premium подписки', 'info');
        return;
    }
    if (requiredTier === 'pro' && (userTier === 'free' || userTier === 'premium')) {
        showError('Эта опция доступна только для PRO подписки', 'info');
        return;
    }

    setActive(type, value);
    
    // Анимация выбора
    const element = document.getElementById(`${type === 'background' ? 'bg' : type}-${value}`);
    if (element) {
        element.style.transform = 'scale(0.95)';
        setTimeout(() => element.style.transform = 'scale(1)', 200);
    }
}

function setActive(type, value) {
    document.querySelectorAll(`[id^="${type === 'background' ? 'bg' : type}-"]`).forEach(el => {
        el.classList.remove('active');
        el.style.animation = '';
    });
    
    const el = document.getElementById(`${type === 'background' ? 'bg' : type}-${value}`);
    if(el) {
        el.classList.add('active');
        el.style.animation = 'pulse 0.5s ease';
    }

    document.getElementById(`selected_${type}`).value = value;
}

function saveCustomizations() {
    const data = {
        customizations: {
            background: document.getElementById('selected_background').value,
            frame: document.getElementById('selected_frame').value,
            effect: document.getElementById('selected_effect').value
        }
    };

    const saveBtn = document.querySelector('#customization-form .warning-btn');
    const originalText = saveBtn ? saveBtn.innerHTML : '';
    
    if (saveBtn) {
        saveBtn.innerHTML = '<i class="warning-fas fa-spinner fa-spin"></i> Сохранение...';
        saveBtn.disabled = true;
    }

    fetch('../includes/save_customization.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            showNotification('Стиль успешно обновлен!', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(res.message, 'error');
        }
        
        if (saveBtn) {
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
        }
    })
    .catch(error => {
        showNotification('Ошибка сети', 'error');
        if (saveBtn) {
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
        }
    });
}

// Вспомогательные функции
function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function showError(message, type = 'error') {
    const notification = document.createElement('div');
    notification.className = `warning-notification ${type}`;
    notification.innerHTML = `
        <div class="warning-notification-content">
            <i class="warning-fas fa-${type === 'error' ? 'exclamation-circle' : type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="warning-notification-close">&times;</button>
    `;
    
    // Обновленные цвета:
    const bgColor = type === 'error' ? 'rgba(231, 76, 60, 0.95)' : 
                   type === 'success' ? 'rgba(46, 204, 113, 0.95)' : 
                   'rgba(52, 152, 219, 0.95)';
    const borderColor = type === 'error' ? '#e74c3c' : 
                       type === 'success' ? '#2ecc71' : 
                       '#3498db';
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        min-width: 300px;
        max-width: 400px;
        padding: 1rem 1.25rem;
        background: ${bgColor};
        color: white;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        z-index: 9999;
        backdrop-filter: blur(10px);
        border: 1px solid ${borderColor};
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        transform: translateX(100%);
        opacity: 0;
        transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.transform = 'translateX(0)';
        notification.style.opacity = '1';
    }, 10);
    
    notification.querySelector('.warning-notification-close').addEventListener('click', () => {
        notification.style.transform = 'translateX(100%)';
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 500);
    });
    
    setTimeout(() => {
        notification.style.transform = 'translateX(100%)';
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 500);
    }, 5000);
}

// Псевдонимы для совместимости
function showNotification(message, type = 'success') {
    showError(message, type);
}

function showConfirmDialog(options) {
    const dialog = document.createElement('div');
    dialog.className = 'warning-confirm-dialog';
    dialog.innerHTML = `
        <div class="warning-dialog-overlay"></div>
        <div class="warning-dialog-content">
            <h3>${options.title}</h3>
            <p>${options.message}</p>
            <div class="warning-dialog-actions">
                <button class="warning-btn btn-secondary" id="dialog-cancel">${options.cancelText || 'Отмена'}</button>
                <button class="warning-btn btn-danger" id="dialog-confirm">${options.confirmText || 'Подтвердить'}</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(dialog);
    
    setTimeout(() => {
        dialog.classList.add('show');
    }, 10);
    
    dialog.querySelector('#dialog-cancel').addEventListener('click', () => {
        dialog.classList.remove('show');
        setTimeout(() => dialog.remove(), 300);
    });
    
    dialog.querySelector('#dialog-confirm').addEventListener('click', () => {
        if (options.onConfirm) options.onConfirm();
        dialog.classList.remove('show');
        setTimeout(() => dialog.remove(), 300);
    });
}

// Стили для диалога подтверждения (инлайн)
const dialogStyles = document.createElement('style');
dialogStyles.textContent = `
    .warning-confirm-dialog {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 10000;
        display: none;
    }
    
    .warning-confirm-dialog.show {
        display: block;
    }
    
    .warning-dialog-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.8);
        backdrop-filter: blur(5px);
    }
    
    .warning-dialog-content {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: var(--background-dark, #0a0a0f);
        border-radius: 16px;
        padding: 2rem;
        min-width: 400px;
        border: 2px solid var(--neon-blue, #00f3ff);
        box-shadow: 0 20px 60px rgba(0, 243, 255, 0.3);
        animation: dialogAppear 0.3s ease;
    }
    
    @keyframes dialogAppear {
        from {
            opacity: 0;
            transform: translate(-50%, -60%);
        }
        to {
            opacity: 1;
            transform: translate(-50%, -50%);
        }
    }
    
    .warning-dialog-content h3 {
        color: var(--neon-blue, #00f3ff);
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }
    
    .warning-dialog-content p {
        color: var(--text-primary, #ffffff);
        margin-bottom: 2rem;
        line-height: 1.6;
    }
    
    .warning-dialog-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }
    
    .warning-btn.btn-secondary {
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-primary, #ffffff);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .warning-btn.btn-secondary:hover {
        background: rgba(255, 255, 255, 0.2);
    }
`;

document.head.appendChild(dialogStyles);

// Анимация shake для инпутов
const shakeAnimation = document.createElement('style');
shakeAnimation.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
        20%, 40%, 60%, 80% { transform: translateX(5px); }
    }
    
    @keyframes fadeOut {
        from { opacity: 1; transform: translateY(0); }
        to { opacity: 0; transform: translateY(-10px); }
    }
`;
document.head.appendChild(shakeAnimation);
</script>