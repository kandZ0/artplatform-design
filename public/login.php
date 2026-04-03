<?php
// public/login.php

require_once '../includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = new User($mysqli);
    $result = $user->login($_POST['email'], $_POST['password']);
    
    if ($result['success']) {
        $redirect_url = isset($_SESSION['redirect_to']) ? $_SESSION['redirect_to'] : 'index.php';
        unset($_SESSION['redirect_to']);
        redirect($redirect_url);
    } else {
        $error = $result['message'];
    }
}

include '../includes/header.php';
?>

<!-- Добавляем Vue 3 CDN -->
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

<section class="platform-features">
<main class="container auth-page">
    <div id="vueLoginApp" class="auth-form-container">
        <h1>Вход в аккаунт</h1>
        
        <!-- Оригинальная PHP ошибка (если есть) -->
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        
        <!-- Vue-форма для входа -->
        <form @submit.prevent="handleSubmit" method="POST" class="auth-form">
            <div class="form-group">
                <label for="email">Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    v-model="formData.email"
                    class="form-control" 
                    :class="{ 'is-invalid': errors.email }"
                    required>
                <div v-if="errors.email" class="invalid-feedback">{{ errors.email }}</div>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    v-model="formData.password"
                    class="form-control" 
                    :class="{ 'is-invalid': errors.password }"
                    required>
                <div v-if="errors.password" class="invalid-feedback">{{ errors.password }}</div>
            </div>
            
            <button 
                type="submit" 
                class="btn btn-primary btn-block" 
                :disabled="isLoading">
                <span v-if="isLoading">Вход...</span>
                <span v-else>Войти</span>
            </button>
        </form>
        
        <div class="auth-links">
            <p>Нет аккаунта? <a href="register.php">Зарегистрируйтесь</a></p>
            <p><a href="#">Забыли пароль?</a></p>
        </div>
    </div>
</main>

<script>
const { createApp, ref, reactive } = Vue;

createApp({
    setup() {
        // Реактивные данные
        const formData = reactive({
            email: '<?= e($_POST['email'] ?? '') ?>',
            password: ''
        });
        
        const errors = reactive({
            email: '',
            password: ''
        });
        
        const isLoading = ref(false);
        
        // Валидация
        const validateForm = () => {
            let isValid = true;
            
            // Очищаем ошибки
            errors.email = '';
            errors.password = '';
            
            // Валидация email
            if (!formData.email) {
                errors.email = 'Введите email';
                isValid = false;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
                errors.email = 'Введите корректный email';
                isValid = false;
            }
            
            // Валидация пароля
            if (!formData.password) {
                errors.password = 'Введите пароль';
                isValid = false;
            } else if (formData.password.length < 6) {
                errors.password = 'Пароль должен содержать не менее 6 символов';
                isValid = false;
            }
            
            return isValid;
        };
        
        // Отправка формы
        const handleSubmit = async () => {
            if (!validateForm()) {
                return;
            }
            
            isLoading.value = true;
            
            // Создаем FormData для отправки
            const submitData = new FormData();
            submitData.append('email', formData.email);
            submitData.append('password', formData.password);
            
            try {
                // Отправляем запрос на сервер
                const response = await fetch('login.php', {
                    method: 'POST',
                    body: submitData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const html = await response.text();
                
                // Проверяем редирект или ошибку
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    // Если есть ошибки, обновляем страницу с PHP ошибкой
                    document.open();
                    document.write(html);
                    document.close();
                }
            } catch (error) {
                console.error('Ошибка:', error);
                // Fallback - обычная отправка формы
                document.querySelector('.auth-form').submit();
            } finally {
                isLoading.value = false;
            }
        };
        
        return {
            formData,
            errors,
            isLoading,
            handleSubmit
        };
    }
}).mount('#vueLoginApp');
</script>

<style>
.is-invalid {
    border-color: #dc3545;
}
.invalid-feedback {
    color: #dc3545;
    font-size: 0.875em;
    margin-top: 0.25rem;
}
.btn-block {
    width: 100%;
}
.btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}
</style>