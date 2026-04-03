<?php
// dashboard/subscription.php

require_once '../includes/bootstrap.php';
requireLogin();

$subscription = new Subscription($mysqli);
$current_user = getCurrentUser();

// Получаем планы из класса Subscription
$plans = $subscription->getPlans();

// Если планы не определены в классе, используем стандартные
if (empty($plans)) {
    $plans = [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'period' => 'навсегда',
            'color' => 'var(--comet-gray)',
            'icon' => 'fas fa-user',
            'features' => [
                'До 10 работ в портфолио',
                'Базовый аватар',
                'До 10 сообщений в день',
                'Комиссия ' . (PLATFORM_COMMISSION * 100) . '% с продаж',
                'Доступ к галерее'
            ]
        ],
        'standard' => [
            'name' => 'Standard',
            'price' => 249,
            'period' => 'в месяц',
            'color' => 'linear-gradient(135deg, var(--cosmic-blue), #5a3fff)',
            'icon' => 'fas fa-gem',
            'features' => [
                '🎨 Анимированный аватар (GIF/видео)',
                '🌟 Анимированный баннер профиля',
                '🖼️ Кастомный фон профиля',
                '🎁 Доступ к магазину косметики',
                '💬 Кастомизация чата',
                '⚡ Приоритетная загрузка работ'
            ]
        ],
        'pro' => [
            'name' => 'Pro',
            'price' => 499,
            'period' => 'в месяц',
            'color' => 'linear-gradient(135deg, var(--nova-orange), #ffcc00)',
            'icon' => 'fas fa-crown',
            'features' => [
                '🚀 Всё из Standard +',
                '💎 0% комиссия при продажах',
                '📊 Расширенная аналитика',
                '🛡️ Приоритетная поддержка 24/7',
                '🎯 Эксклюзивная косметика',
                '⚡ NFT-отметка на работах',
                '🚀 Ранний доступ к новым функциям'
            ]
        ]
    ];
}

$error = '';
$success = false;

// Обработка покупки подписки
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['purchase_plan'])) {
    $plan_key = $_POST['plan'];
    
    // Проверяем, что тариф существует
    if (!isset($plans[$plan_key])) {
        $error = 'Неверный тариф';
    } else {
        // Используем метод из класса Subscription
        $result = $subscription->purchase($_SESSION['user_id'], $plan_key);
        
        if ($result['success']) {
            $success = true;
            // Обновляем данные пользователя
            $current_user = getCurrentUser();
            
            // Обновляем сессию
            $_SESSION['subscription_tier'] = $current_user['subscription_tier'];
            $_SESSION['subscription_ends_at'] = $current_user['subscription_ends_at'];
        } else {
            $error = $result['message'] ?? 'Ошибка при покупке подписки';
        }
    }
}

include '../includes/header.php';
?>

<main class="container dashboard-page">
    <div class="dashboard-header">
        <h1><i class="fas fa-crown"></i> Подписка</h1>
    </div>
    
    <div class="dashboard-content">
        <!-- Уведомления -->
        <?php if ($success): ?>
            <div class="alert alert-success animate-scale-in">
                <i class="fas fa-check-circle"></i>
                Подписка успешно оформлена! Новые функции уже доступны.
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger animate-scale-in">
                <i class="fas fa-exclamation-circle"></i>
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <!-- Текущая подписка -->
        <div class="current-subscription mb-5">
            <h2 class="section-title">
                <i class="fas fa-star"></i> Текущий тариф
            </h2>
            <div class="subscription-card current <?= e($current_user['subscription_tier']) ?>-tier">
                <div class="subscription-header">
                    <div class="tier-icon">
                        <?php if (isset($plans[$current_user['subscription_tier']]['icon'])): ?>
                            <i class="<?= e($plans[$current_user['subscription_tier']]['icon']) ?>"></i>
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <h3 class="tier-name">
                        <?php 
                        if (isset($plans[$current_user['subscription_tier']]['name'])) {
                            echo e($plans[$current_user['subscription_tier']]['name']);
                        } else {
                            echo e(ucfirst($current_user['subscription_tier']));
                        }
                        ?>
                    </h3>
                    
                    <div class="price">
                        <?php if ($current_user['subscription_tier'] == 'free'): ?>
                            <span class="amount">Бесплатно</span>
                        <?php else: ?>
                            <?php if (isset($plans[$current_user['subscription_tier']]['price'])): ?>
                                <span class="amount"><?= e($plans[$current_user['subscription_tier']]['price']) ?> ₽</span>
                                <span class="period">/ месяц</span>
                            <?php else: ?>
                                <span class="amount">-</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="subscription-status">
                    <?php if ($current_user['subscription_tier'] != 'free' && $current_user['subscription_ends_at']): ?>
                        <div class="status-item">
                            <i class="fas fa-calendar-check"></i>
                            <span>Действует до: <strong><?= date('d.m.Y', strtotime($current_user['subscription_ends_at'])) ?></strong></span>
                        </div>
                        <div class="status-item">
                            <i class="fas fa-clock"></i>
                            <span>Осталось дней: <strong>
                                <?= max(0, (int)((strtotime($current_user['subscription_ends_at']) - time()) / (60 * 60 * 24))) ?>
                            </strong></span>
                        </div>
                    <?php elseif ($current_user['subscription_tier'] == 'free'): ?>
                        <div class="status-item">
                            <i class="fas fa-infinity"></i>
                            <span>Бессрочная подписка</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($current_user['subscription_tier'] == 'free'): ?>
                    <div class="subscription-limits">
                        <h4><i class="fas fa-info-circle"></i> Ограничения Free тарифа:</h4>
                        <ul>
                            <li><i class="fas fa-ban text-danger"></i> Максимум 10 работ в портфолио</li>
                            <li><i class="fas fa-ban text-danger"></i> Не более 10 сообщений в день</li>
                            <li><i class="fas fa-ban text-danger"></i> Нет кастомизации профиля</li>
                            <li><i class="fas fa-percentage"></i> Комиссия платформы <?= (PLATFORM_COMMISSION * 100) ?>%</li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="active-features">
                        <h4><i class="fas fa-check-circle text-success"></i> Активные возможности:</h4>
                        <ul>
                            <?php if (isset($plans[$current_user['subscription_tier']]['features'])): ?>
                                <?php foreach ($plans[$current_user['subscription_tier']]['features'] as $feature): ?>
                                    <li><i class="fas fa-check text-success"></i> <?= e($feature) ?></li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Доступные тарифы -->
        <div class="available-plans">
            <h2 class="section-title">
                <i class="fas fa-rocket"></i> Доступные тарифы
            </h2>
            <p class="subtitle">Выберите подписку для расширения возможностей</p>
            
            <div class="plans-grid">
                <?php foreach ($plans as $plan_key => $plan): ?>
                    <?php if ($plan_key == 'free') continue; // Пропускаем бесплатный в списке покупок ?>
                    
                    <div class="plan-card <?= $current_user['subscription_tier'] == $plan_key ? 'current-plan' : '' ?>">
                        <?php if ($plan_key == 'pro'): ?>
                            <div class="plan-badge"><i class="fas fa-fire"></i> РЕКОМЕНДУЕМЫЙ</div>
                        <?php endif; ?>
                        
                        <div class="plan-header">
                            <div class="tier-icon" style="background: <?= e($plan['color'] ?? 'var(--cosmic-blue)') ?>">
                                <i class="<?= e($plan['icon'] ?? 'fas fa-star') ?>"></i>
                            </div>
                            <h3 class="tier-name"><?= e($plan['name']) ?></h3>
                            <div class="plan-price">
                                <span class="amount"><?= e($plan['price']) ?> ₽</span>
                                <span class="period">/ <?= e($plan['period'] ?? 'в месяц') ?></span>
                            </div>
                        </div>
                        
                        <div class="plan-features">
                            <ul>
                                <?php foreach ($plan['features'] as $feature): ?>
                                    <li>
                                        <i class="fas fa-check-circle"></i>
                                        <span><?= e($feature) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <div class="plan-action">
                            <?php if ($current_user['subscription_tier'] == $plan_key): ?>
                                <button class="btn btn-success btn-block" disabled>
                                    <i class="fas fa-check"></i> Текущий тариф
                                </button>
                            <?php else: ?>
                                <form method="POST" style="width: 100%;" onsubmit="return confirmPurchase(this)">
                                    <input type="hidden" name="plan" value="<?= e($plan_key) ?>">
                                    <button type="submit" name="purchase_plan" class="btn btn-primary btn-block purchase-btn">
                                        <i class="fas fa-shopping-cart"></i>
                                        <?php if ($current_user['subscription_tier'] == 'free'): ?>
                                            Перейти на <?= e($plan['name']) ?>
                                        <?php else: ?>
                                            Сменить на <?= e($plan['name']) ?>
                                        <?php endif; ?>
                                    </button>
                                    <p class="payment-note">
                                        <i class="fas fa-lock"></i> Безопасная оплата через платежную систему
                                    </p>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Сравнение тарифов -->
        <div class="plan-comparison mt-5">
            <h2 class="section-title">
                <i class="fas fa-balance-scale"></i> Сравнение тарифов
            </h2>
            
            <div class="comparison-table">
                <table>
                    <thead>
                        <tr>
                            <th class="feature-column">Функция</th>
                            <th class="free-column">Free</th>
                            <th class="standard-column">Standard</th>
                            <th class="pro-column">Pro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="feature-name"><i class="fas fa-palette"></i> Кастомизация профиля</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-check text-success"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-user-circle"></i> Анимированный аватар</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-check text-success"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-image"></i> Анимированный баннер</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-check text-success"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-store"></i> Доступ к магазину косметики</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-check text-success"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-comments"></i> Кастомизация чата</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-check text-success"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-percentage"></i> Комиссия с продаж</td>
                            <td class="free-cell"><?= (PLATFORM_COMMISSION * 100) ?>%</td>
                            <td class="standard-cell"><?= (PLATFORM_COMMISSION * 100) ?>%</td>
                            <td class="pro-cell">0%</td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-chart-line"></i> Расширенная аналитика</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-headset"></i> Приоритетная поддержка</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                        <tr>
                            <td class="feature-name"><i class="fas fa-gem"></i> Эксклюзивная косметика</td>
                            <td class="free-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="standard-cell"><i class="fas fa-times text-danger"></i></td>
                            <td class="pro-cell"><i class="fas fa-check text-success"></i></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="comparison-note">
                <i class="fas fa-info-circle"></i>
                Все тарифы обеспечивают равные условия для продвижения работ. 
                Подписка даёт возможность кастомизации и уникальные косметические предметы.
            </div>
        </div>
        
        <!-- История подписок -->
        <div class="subscription-history mt-5">
            <h2 class="section-title">
                <i class="fas fa-history"></i> История подписок
            </h2>
            <?php
            // Получаем историю подписок через mysqli
            $history = [];
            
            // Проверяем существование таблицы subscriptions
            $table_check = $mysqli->query("SHOW TABLES LIKE 'subscriptions'");
            if ($table_check && $table_check->num_rows > 0) {
                // Таблица существует, делаем запрос
                $stmt = $mysqli->prepare("
                    SELECT s.*, t.amount 
                    FROM subscriptions s
                    LEFT JOIN transactions t ON s.payment_transaction_id = t.id
                    WHERE s.user_id = ?
                    ORDER BY s.starts_at DESC
                    LIMIT 10
                ");
                
                if ($stmt) {
                    $stmt->bind_param('i', $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    while ($row = $result->fetch_assoc()) {
                        $history[] = $row;
                    }
                    
                    $stmt->close();
                }
            }
            ?>
            
            <?php if (empty($history)): ?>
                <p class="no-history">История подписок пуста</p>
            <?php else: ?>
                <div class="history-table">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Тариф</th>
                                <th>Начало</th>
                                <th>Окончание</th>
                                <th>Стоимость</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $item): ?>
                                <tr>
                                    <td><?= e(ucfirst($item['tier'])) ?></td>
                                    <td><?= date('d.m.Y', strtotime($item['starts_at'])) ?></td>
                                    <td><?= date('d.m.Y', strtotime($item['ends_at'])) ?></td>
                                    <td><?= e($item['amount']) ?> ₽</td>
                                    <td>
                                        <?php if (strtotime($item['ends_at']) < time()): ?>
                                            <span class="badge badge-secondary">Завершена</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Активна</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
        </div>
    </div>
</main>



<script>
// Анимация для карточек тарифов
document.addEventListener('DOMContentLoaded', function() {
    // Эффект при наведении на карточки тарифов
    const planCards = document.querySelectorAll('.plan-card');
    
    planCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            if (!this.classList.contains('current-plan')) {
                this.style.transform = 'translateY(-10px)';
                this.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.3)';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            if (!this.classList.contains('current-plan')) {
                this.style.transform = '';
                this.style.boxShadow = '';
            }
        });
    });
});

</script>
