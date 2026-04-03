<?php
// includes/classes/Subscription.php

class Subscription {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    
    public function getPlans() {
        return [
            'premium' => [
                'name' => 'Премиум',
                'price' => 299,
                'duration_days' => 30,
                'features' => [
                    'До 100 работ в портфолио',
                    'Неограниченные сообщения',
                    'Кастомизация профиля',
                    'Продвижение в галерее'
                ]
            ],
            'pro' => [
                'name' => 'PRO',
                'price' => 799,
                'duration_days' => 30,
                'features' => [
                    'Все из Премиум',
                    'Без комиссии на продажи',
                    'Премиум-поддержка',
                    'Аналитика продаж',
                    'Кастомный домен профиля'
                ]
            ]
        ];
    }
    
    public function purchase($user_id, $plan) {
        $plans = $this->getPlans();
        
        if (!isset($plans[$plan])) {
            return ['success' => false, 'message' => 'Неверный план подписки'];
        }
        
        $selected_plan = $plans[$plan];
        
        try {
            $this->mysqli->begin_transaction();
            
            // Проверяем баланс пользователя
            $stmt = $this->mysqli->prepare("SELECT balance FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $balance = $result->fetch_assoc()['balance'];
            
            if ($balance < $selected_plan['price']) {
                throw new Exception("Недостаточно средств на балансе");
            }
            
            // Списание средств
            $stmt = $this->mysqli->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
            $stmt->bind_param("di", $selected_plan['price'], $user_id);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка списания средств: " . $stmt->error);
            }
            
            // Создаем транзакцию
            $stmt = $this->mysqli->prepare("
                INSERT INTO transactions 
                (type, buyer_id, amount, status) 
                VALUES ('subscription_purchase', ?, ?, 'completed')
            ");
            $stmt->bind_param("id", $user_id, $selected_plan['price']);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка создания транзакции: " . $stmt->error);
            }
            
            $transaction_id = $this->mysqli->insert_id;
            
            // Обновляем подписку пользователя
            $start_date = new DateTime();
            $end_date = (new DateTime())->modify("+{$selected_plan['duration_days']} days");
            $end_date_str = $end_date->format('Y-m-d H:i:s');
            
            $stmt = $this->mysqli->prepare("
                UPDATE users 
                SET subscription_tier = ?, 
                    subscription_ends_at = ?
                WHERE id = ?
            ");
            $stmt->bind_param("ssi", $plan, $end_date_str, $user_id);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка обновления подписки: " . $stmt->error);
            }
            
            // Сохраняем историю подписки
            $start_date_str = $start_date->format('Y-m-d H:i:s');
            $stmt = $this->mysqli->prepare("
                INSERT INTO subscriptions 
                (user_id, tier, starts_at, ends_at, payment_transaction_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("isssi", $user_id, $plan, $start_date_str, $end_date_str, $transaction_id);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка сохранения истории подписки: " . $stmt->error);
            }
            
            $this->mysqli->commit();
            
            return [
                'success' => true,
                'end_date' => $end_date_str,
                'transaction_id' => $transaction_id
            ];
            
        } catch (Exception $e) {
            $this->mysqli->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function checkExpiredSubscriptions() {
        $stmt = $this->mysqli->prepare("
            SELECT id, username 
            FROM users 
            WHERE subscription_tier != 'free' 
            AND subscription_ends_at < NOW()
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $expired_users = [];
        while ($row = $result->fetch_assoc()) {
            $expired_users[] = $row;
        }
        
        foreach ($expired_users as $user) {
            $stmt = $this->mysqli->prepare("
                UPDATE users 
                SET subscription_tier = 'free', 
                    subscription_ends_at = NULL 
                WHERE id = ?
            ");
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();
        }
        
        return count($expired_users);
    }
}
?>
