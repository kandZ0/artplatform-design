<?php
// includes/classes/Transaction.php

class Transaction {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function createSale($buyer_id, $artwork_id) {
        try {
            $this->mysqli->begin_transaction();
            
            // Получаем информацию о работе
            $stmt = $this->mysqli->prepare("
                SELECT a.*, u.id as seller_id 
                FROM artworks a 
                JOIN users u ON a.user_id = u.id 
                WHERE a.id = ? AND a.is_for_sale = 1
            ");
            $stmt->bind_param("i", $artwork_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $artwork = $result->fetch_assoc();
            
            if (!$artwork) {
                throw new Exception("Работа не найдена или не доступна для продажи");
            }
            
            if ($artwork['seller_id'] == $buyer_id) {
                throw new Exception("Нельзя купить свою собственную работу");
            }
            
            // Проверяем баланс покупателя
            $stmt = $this->mysqli->prepare("SELECT balance FROM users WHERE id = ?");
            $stmt->bind_param("i", $buyer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $buyer_balance = $result->fetch_assoc()['balance'];
            
            if ($buyer_balance < $artwork['price']) {
                throw new Exception("Недостаточно средств на балансе");
            }
            
            // Рассчитываем комиссию
            $platform_fee = $artwork['price'] * PLATFORM_COMMISSION;
            $seller_amount = $artwork['price'] - $platform_fee;
            
            // Создаем транзакцию
            $stmt = $this->mysqli->prepare("
                INSERT INTO transactions 
                (type, buyer_id, seller_id, artwork_id, amount, platform_fee, status) 
                VALUES ('sale', ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->bind_param("iiidd", $buyer_id, $artwork['seller_id'], $artwork_id, $artwork['price'], $platform_fee);
            
            if (!$stmt->execute()) {
                throw new Exception("Ошибка создания транзакции: " . $stmt->error);
            }
            
            $transaction_id = $this->mysqli->insert_id;
            
            // Переводим деньги
            // Списание у покупателя
            $stmt = $this->mysqli->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
            $stmt->bind_param("di", $artwork['price'], $buyer_id);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка списания средств: " . $stmt->error);
            }
            
            // Зачисление продавцу
            $stmt = $this->mysqli->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->bind_param("di", $seller_amount, $artwork['seller_id']);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка зачисления средств: " . $stmt->error);
            }
            
            // Обновляем работу (убираем из продажи)
            $stmt = $this->mysqli->prepare("UPDATE artworks SET is_for_sale = 0 WHERE id = ?");
            $stmt->bind_param("i", $artwork_id);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка обновления работы: " . $stmt->error);
            }
            
            // Обновляем статус транзакции
            $stmt = $this->mysqli->prepare("UPDATE transactions SET status = 'completed' WHERE id = ?");
            $stmt->bind_param("i", $transaction_id);
            if (!$stmt->execute()) {
                throw new Exception("Ошибка обновления статуса транзакции: " . $stmt->error);
            }
            
            $this->mysqli->commit();
            
            return [
                'success' => true, 
                'transaction_id' => $transaction_id,
                'seller_amount' => $seller_amount,
                'platform_fee' => $platform_fee
            ];
            
        } catch (Exception $e) {
            $this->mysqli->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function getTransactions($filters = [], $limit = 50, $offset = 0) {
        $where = [];
        $params = [];
        $types = "";
        
        if (isset($filters['user_id'])) {
            $where[] = "(buyer_id = ? OR seller_id = ?)";
            $params[] = $filters['user_id'];
            $params[] = $filters['user_id'];
            $types .= "ii";
        }
        
        if (isset($filters['type'])) {
            $where[] = "type = ?";
            $params[] = $filters['type'];
            $types .= "s";
        }
        
        if (isset($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        $sql = "
            SELECT t.*, 
                   b.username as buyer_username,
                   s.username as seller_username,
                   a.title as artwork_title
            FROM transactions t
            LEFT JOIN users b ON t.buyer_id = b.id
            LEFT JOIN users s ON t.seller_id = s.id
            LEFT JOIN artworks a ON t.artwork_id = a.id
            $where_clause
            ORDER BY t.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        
        $stmt = $this->mysqli->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $transactions = [];
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        
        return $transactions;
    }
}
?>
