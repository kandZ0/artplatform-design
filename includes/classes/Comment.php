<?php
// includes/classes/Comment.php

class Comment {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function create($artwork_id, $user_id, $content, $parent_id = null) {
        if (empty(trim($content))) {
            return ['success' => false, 'message' => 'Комментарий не может быть пустым'];
        }
        
        // Проверка существования artwork
        $stmt = $this->mysqli->prepare("SELECT id FROM artworks WHERE id = ? AND is_published = 1");
        $stmt->bind_param("i", $artwork_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!$result->fetch_assoc()) {
            return ['success' => false, 'message' => 'Работа не найдена'];
        }
        
        $stmt = $this->mysqli->prepare("
            INSERT INTO comments (artwork_id, user_id, content, parent_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iisi", $artwork_id, $user_id, $content, $parent_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'comment_id' => $this->mysqli->insert_id];
        }
        
        return ['success' => false, 'message' => 'Ошибка при добавлении комментария: ' . $stmt->error];
    }
    
    public function getComments($artwork_id) {
        $stmt = $this->mysqli->prepare("
            SELECT c.*, u.username, u.avatar,
                   (SELECT COUNT(*) FROM comments WHERE parent_id = c.id) as replies_count
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.artwork_id = ? AND c.parent_id IS NULL
            ORDER BY c.created_at ASC
        ");
        $stmt->bind_param("i", $artwork_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $comments = [];
        while ($row = $result->fetch_assoc()) {
            $row['replies'] = $this->getReplies($row['id']);
            $comments[] = $row;
        }
        
        return $comments;
    }
    
    private function getReplies($parent_id) {
        $stmt = $this->mysqli->prepare("
            SELECT c.*, u.username, u.avatar
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.parent_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->bind_param("i", $parent_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $replies = [];
        while ($row = $result->fetch_assoc()) {
            $replies[] = $row;
        }
        
        return $replies;
    }
}
?>
