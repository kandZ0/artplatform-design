<?php
// includes/classes/Message.php

class Message {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function send($sender_id, $receiver_id, $content, $artwork_id = null) {
        // Проверка подписки для отправки сообщений
        $stmt = $this->mysqli->prepare("SELECT subscription_tier FROM users WHERE id = ?");
        $stmt->bind_param("i", $sender_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $sender = $result->fetch_assoc();
        
        // Проверка лимита сообщений для бесплатного тарифа
        if ($sender['subscription_tier'] == 'free') {
            $stmt = $this->mysqli->prepare("
                SELECT COUNT(*) as message_count 
                FROM messages 
                WHERE sender_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
            ");
            $stmt->bind_param("i", $sender_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['message_count'];
            
            if ($count >= 10) {
                return ['success' => false, 'message' => 'Достигнут дневной лимит сообщений. Обновите подписку'];
            }
        }
        
        $stmt = $this->mysqli->prepare("
            INSERT INTO messages (sender_id, receiver_id, artwork_id, content) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iiis", $sender_id, $receiver_id, $artwork_id, $content);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message_id' => $this->mysqli->insert_id];
        }
        
        return ['success' => false, 'message' => 'Ошибка при отправке сообщения: ' . $stmt->error];
    }
    
    public function getConversations($user_id) {
        $stmt = $this->mysqli->prepare("
            SELECT 
                DISTINCT 
                CASE 
                    WHEN sender_id = ? THEN receiver_id 
                    ELSE sender_id 
                END as contact_id,
                -- Добавляем ID последнего сообщения как conversation_id
                MAX(m.id) as last_message_id,
                u.username as contact_username,
                u.avatar as contact_avatar,
                m.content as last_message,
                m.created_at as last_message_time,
                m.is_read,
                (SELECT COUNT(*) FROM messages 
                 WHERE ((sender_id = ? AND receiver_id = contact_id) 
                        OR (sender_id = contact_id AND receiver_id = ?)) 
                 AND is_read = 0 AND receiver_id = ?) as unread_count
            FROM messages m
            JOIN users u ON u.id = CASE 
                WHEN m.sender_id = ? THEN m.receiver_id 
                ELSE m.sender_id 
            END
            WHERE m.sender_id = ? OR m.receiver_id = ?
            GROUP BY contact_id
            ORDER BY m.created_at DESC
        ");
        
        $stmt->bind_param("iiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $conversations = [];
        while ($row = $result->fetch_assoc()) {
            $conversations[] = $row;
        }
        
        return $conversations;
    }
    
    public function getMessages($user1_id, $user2_id) {
        $stmt = $this->mysqli->prepare("
            SELECT m.*, 
                   s.username as sender_username,
                   s.avatar as sender_avatar,
                   r.username as receiver_username
            FROM messages m
            JOIN users s ON m.sender_id = s.id
            JOIN users r ON m.receiver_id = r.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->bind_param("iiii", $user1_id, $user2_id, $user2_id, $user1_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Помечаем сообщения как прочитанные
        $this->markAsRead($user1_id, $user2_id);
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        
        return $messages;
    }
    
    private function markAsRead($reader_id, $sender_id) {
        $stmt = $this->mysqli->prepare("
            UPDATE messages 
            SET is_read = 1 
            WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
        ");
        $stmt->bind_param("ii", $reader_id, $sender_id);
        $stmt->execute();
    }
}
?>
