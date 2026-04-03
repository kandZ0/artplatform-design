<?php
// public/register.php

require_once '../includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = new User($mysqli);
    $result = $user->register(
        $_POST['username'],
        $_POST['email'],
        $_POST['password']
    );
    
    if ($result['success']) {
        $success = true;
        
        // Автоматический вход после регистрации
        $login_result = $user->login($_POST['email'], $_POST['password']);
        if ($login_result['success']) {
            header("Refresh: 2; URL=index.php");
        }
    } else {
        $errors[] = $result['message'];
    }
}

include '../includes/header.php';
?>

<!-- Добавляем Vue 3 CDN -->
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

<section class="platform-features">
<main class="container auth-page">
    <div id="vueRegisterApp" class="auth-form-container">
        <h1>Регистрация</h1>
        
        <!-- PHP сообщение об успехе -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                Регистрация успешна! Вы будете перенаправлены на главную страницу.
            </div>
        <?php else: ?>
            <!-- PHP ошибки (если есть) -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Vue форма регистрации -->
            <form @submit.prevent="handleSubmit" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Имя пользователя</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        v-model="formData.username"
                        @blur="validateField('username')"
                        class="form-control" 
                        :class="{ 'is-invalid': errors.username }"
                        required>
                    <small class="form-text">Не менее 3 символов</small>
                    <div v-if="errors.username" class="invalid-feedback">{{ errors.username }}</div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        v-model="formData.email"
                        @blur="validateField('email')"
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
                        @blur="validateField('password')"
                        class="form-control" 
                        :class="{ 'is-invalid': errors.password }"
                        required>
                    <small class="form-text">Не менее 6 символов</small>
                    <div v-if="errors.password" class="invalid-feedback">{{ errors.password }}</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Подтвердите пароль</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        v-model="formData.confirmPassword"
                        @blur="validateField('confirmPassword')"
                        class="form-control" 
                        :class="{ 'is-invalid': errors.confirmPassword }"
                        required>
                    <div v-if="errors.confirmPassword" class="invalid-feedback">{{ errors.confirmPassword }}</div>
                </div>
                
                <div class="form-group form-check">
                    <input 
                        type="checkbox" 
                        id="terms" 
                        name="terms" 
                        v-model="formData.terms"
                        class="form-check-input" 
                        :class="{ 'is-invalid': errors.terms }"
                        required>
                    <label for="terms" class="form-check-label">
                        Я согласен с <a href="#">правилами использования</a>
                    </label>
                    <div v-if="errors.terms" class="invalid-feedback">{{ errors.terms }}</div>
                </div>
                
                <button 
                    type="submit" 
                    class="btn btn-primary btn-block" 
                    :disabled="isLoading || !isFormValid">
                    <span v-if="isLoading">Регистрация...</span>
                    <span v-else>Зарегистрироваться</span>
                </button>
            </form>
            
            <div class="auth-links">
                <p>Уже есть аккаунт? <a href="login.php">Войдите</a></p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
const { createApp, ref, reactive, computed, watch } = Vue;

createApp({
    setup() {
        // Реактивные данные
        const formData = reactive({
            username: '<?= e($_POST['username'] ?? '') ?>',
            email: '<?= e($_POST['email'] ?? '') ?>',
            password: '',
            confirmPassword: '',
            terms: false
        });
        
        const errors = reactive({
            username: '',
            email: '',
            password: '',
            confirmPassword: '',
            terms: ''
        });
        
        const isLoading = ref(false);
        
        // Валидация отдельных полей
        const validateField = (field) => {
            switch(field) {
                case 'username':
                    if (!formData.username) {
                        errors.username = 'Введите имя пользователя';
                    } else if (formData.username.length < 3) {
                        errors.username = 'Имя пользователя должно содержать не менее 3 символов';
                    } else if (!/^[a-zA-Z0-9_]+$/.test(formData.username)) {
                        errors.username = 'Имя пользователя может содержать только буквы, цифры и подчеркивание';
                    } else {
                        errors.username = '';
                    }
                    break;
                    
                case 'email':
                    if (!formData.email) {
                        errors.email = 'Введите email';
                    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
                        errors.email = 'Введите корректный email';
                    } else {
                        errors.email = '';
                    }
                    break;
                    
                case 'password':
                    if (!formData.password) {
                        errors.password = 'Введите пароль';
                    } else if (formData.password.length < 6) {
                        errors.password = 'Пароль должен содержать не менее 6 символов';
                    } else if (!/(?=.*[a-z])(?=.*[A-Z])/.test(formData.password)) {
                        errors.password = 'Пароль должен содержать хотя бы одну заглавную и одну строчную букву';
                    } else {
                        errors.password = '';
                    }
                    // Проверяем подтверждение пароля, если оно заполнено
                    if (formData.confirmPassword) {
                        validateField('confirmPassword');
                    }
                    break;
                    
                case 'confirmPassword':
                    if (!formData.confirmPassword) {
                        errors.confirmPassword = 'Подтвердите пароль';
                    } else if (formData.password !== formData.confirmPassword) {
                        errors.confirmPassword = 'Пароли не совпадают';
                    } else {
                        errors.confirmPassword = '';
                    }
                    break;
                    
                case 'terms':
                    if (!formData.terms) {
                        errors.terms = 'Необходимо согласиться с правилами использования';
                    } else {
                        errors.terms = '';
                    }
                    break;
            }
        };
        
        // Валидация всей формы
        const isFormValid = computed(() => {
            return !errors.username && 
                   !errors.email && 
                   !errors.password && 
                   !errors.confirmPassword && 
                   !errors.terms &&
                   formData.username &&
                   formData.email &&
                   formData.password &&
                   formData.confirmPassword &&
                   formData.terms;
        });
        
        // Автоматическая валидация при изменении полей
        watch(formData, () => {
            if (formData.username) validateField('username');
            if (formData.email) validateField('email');
            if (formData.password) validateField('password');
            if (formData.confirmPassword) validateField('confirmPassword');
            if (formData.terms) validateField('terms');
        }, { deep: true });
        
        // Отправка формы
        const handleSubmit = async () => {
            // Валидируем все поля
            validateField('username');
            validateField('email');
            validateField('password');
            validateField('confirmPassword');
            validateField('terms');
            
            if (!isFormValid.value) {
                return;
            }
            
            isLoading.value = true;
            
            // Создаем FormData для отправки
            const submitData = new FormData();
            submitData.append('username', formData.username);
            submitData.append('email', formData.email);
            submitData.append('password', formData.password);
            submitData.append('confirm_password', formData.confirmPassword);
            submitData.append('terms', formData.terms ? 'on' : '');
            
            try {
                const response = await fetch('register.php', {
                    method: 'POST',
                    body: submitData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const html = await response.text();
                
                // Если редирект или успех
                if (response.redirected || html.includes('alert-success')) {
                    // Обновляем страницу для отображения PHP сообщения
                    document.open();
                    document.write(html);
                    document.close();
                } else {
                    // Обновляем страницу с PHP ошибками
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
            isFormValid,
            validateField,
            handleSubmit
        };
    }
}).mount('#vueRegisterApp');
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
.form-group {
    margin-bottom: 1rem;
}
</style>