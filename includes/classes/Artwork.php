<?php
// includes/classes/Artwork.php

class Artwork {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function create($user_id, $data, $image_file) {
        // Валидация
        if (empty($data['title'])) {
            return ['success' => false, 'message' => 'Название обязательно'];
        }
        
        // Проверка подписки для количества работ
        $stmt = $this->mysqli->prepare("SELECT subscription_tier FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        $limit = $user['subscription_tier'] == 'free' ? 10 : 1000;
        
        $stmt = $this->mysqli->prepare("SELECT COUNT(*) as count FROM artworks WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count >= $limit) {
            return ['success' => false, 'message' => 'Лимит работ исчерпан. Обновите подписку'];
        }
        
        // Обработка изображения
        $upload_result = validateUploadedFile($image_file);
        if (!$upload_result['success']) {
            return $upload_result;
        }
        
        $extension = pathinfo($image_file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $extension;
        $upload_path = UPLOAD_DIR . 'artworks/' . $filename;
        
        // Убедимся, что директория существует
        $upload_dir = dirname($upload_path);
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        if (!move_uploaded_file($image_file['tmp_name'], $upload_path)) {
            error_log("Ошибка перемещения файла:");
            error_log("tmp_name: " . $image_file['tmp_name']);
            error_log("upload_path: " . $upload_path);
            error_log("is_uploaded_file: " . (is_uploaded_file($image_file['tmp_name']) ? 'true' : 'false'));
            error_log("is_writable: " . (is_writable($upload_dir) ? 'true' : 'false'));
            
            return ['success' => false, 'message' => 'Ошибка при сохранении файла. Проверьте права доступа к папке uploads/'];
        }
        
        // Создание записи в БД
        $stmt = $this->mysqli->prepare("
            INSERT INTO artworks 
            (user_id, title, description, image_url, price, is_for_sale, is_for_exchange, category, tags) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $tags = isset($data['tags']) ? json_encode(explode(',', $data['tags'])) : null;
        $description = $data['description'] ?? null;
        $price = $data['price'] ?? null;
        $is_for_sale = isset($data['is_for_sale']) ? 1 : 0;
        $is_for_exchange = isset($data['is_for_exchange']) ? 1 : 0;
        $category = $data['category'] ?? null;
        $image_url = '../uploads/artworks/' . $filename;
        
        $stmt->bind_param(
            "isssdiiss",
            $user_id,
            $data['title'],
            $description,
            $image_url,
            $price,
            $is_for_sale,
            $is_for_exchange,
            $category,
            $tags
        );
        
        try {
            if ($stmt->execute()) {
                return ['success' => true, 'artwork_id' => $this->mysqli->insert_id];
            } else {
                // Удаляем загруженный файл при ошибке
                if (file_exists($upload_path)) {
                    unlink($upload_path);
                }
                return ['success' => false, 'message' => 'Ошибка базы данных: ' . $stmt->error];
            }
        } catch (Exception $e) {
            // Удаляем загруженный файл при ошибке
            if (file_exists($upload_path)) {
                unlink($upload_path);
            }
            return ['success' => false, 'message' => 'Ошибка: ' . $e->getMessage()];
        }
    }
    
    public function update($artwork_id, $user_id, $data) {
        // Проверка прав
        $stmt = $this->mysqli->prepare("SELECT user_id FROM artworks WHERE id = ?");
        $stmt->bind_param("i", $artwork_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $artwork = $result->fetch_assoc();
        
        if (!$artwork) {
            return ['success' => false, 'message' => 'Работа не найдена'];
        }
        
        if ($artwork['user_id'] != $user_id && !isAdmin()) {
            return ['success' => false, 'message' => 'Нет прав на редактирование'];
        }
        
        // Обновление
        $allowed_fields = ['title', 'description', 'price', 'is_for_sale', 'is_for_exchange', 'category', 'tags'];
        $update_data = [];
        $types = '';
        $values = [];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowed_fields)) {
                if ($key == 'tags') {
                    $update_data[$key] = json_encode(explode(',', $value));
                } else if ($key == 'is_for_sale' || $key == 'is_for_exchange') {
                    $update_data[$key] = $value ? 1 : 0;
                } else {
                    $update_data[$key] = $value;
                }
                
                // Определяем тип параметра
                if ($key == 'price') {
                    $types .= 'd'; // double/float
                } else if ($key == 'is_for_sale' || $key == 'is_for_exchange') {
                    $types .= 'i'; // integer
                } else {
                    $types .= 's'; // string
                }
                
                $values[] = $update_data[$key];
            }
        }
        
        if (empty($update_data)) {
            return ['success' => false, 'message' => 'Нет данных для обновления'];
        }
        
        $set_clause = implode(', ', array_map(function($field) {
            return "$field = ?";
        }, array_keys($update_data)));
        
        $types .= 'i'; // для artwork_id
        $values[] = $artwork_id;
        
        $stmt = $this->mysqli->prepare("UPDATE artworks SET $set_clause WHERE id = ?");
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Ошибка при обновлении: ' . $stmt->error];
    }
    
    public function getArtwork($id) {
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        
        $sql = "
            SELECT a.*, 
                   u.username, 
                   u.avatar, 
                   u.subscription_tier,
                   COUNT(DISTINCT l.id) as likes_count,
                   COUNT(DISTINCT c.id) as comments_count,
                   EXISTS(
                       SELECT 1 FROM likes 
                       WHERE artwork_id = a.id 
                       AND user_id = ?
                   ) as is_liked
            FROM artworks a
            JOIN users u ON a.user_id = u.id
            LEFT JOIN likes l ON a.id = l.artwork_id
            LEFT JOIN comments c ON a.id = c.artwork_id
            WHERE a.id = ? AND a.is_published = 1
            GROUP BY a.id
        ";
        
        $stmt = $this->mysqli->prepare($sql);
        
        if ($user_id) {
            $stmt->bind_param("ii", $user_id, $id);
        } else {
            // Если пользователь не авторизован, передаем 0
            $fake_user_id = 0;
            $stmt->bind_param("ii", $fake_user_id, $id);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $artwork = $result->fetch_assoc();
        
        if ($artwork) {
            // Преобразуем is_liked в boolean
            $artwork['is_liked'] = (bool)$artwork['is_liked'];
            
            // Увеличиваем счетчик просмотров
            $stmt2 = $this->mysqli->prepare("UPDATE artworks SET views = views + 1 WHERE id = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
        }
        
        return $artwork;
    }
    
    public function getGallery($filters = [], $limit = 20, $offset = 0) {
        $where = ["a.is_published = 1"];
        $params = [];
        $types = "";
        
        if (isset($filters['category']) && $filters['category']) {
            $where[] = "a.category = ?";
            $params[] = $filters['category'];
            $types .= "s";
        }
        
        if (isset($filters['is_for_sale']) && $filters['is_for_sale']) {
            $where[] = "a.is_for_sale = 1";
        }
        
        if (isset($filters['user_id']) && $filters['user_id']) {
            $where[] = "a.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= "i";
        }
        
        if (isset($filters['search']) && $filters['search']) {
            $where[] = "(a.title LIKE ? OR a.description LIKE ?)";
            $search_term = '%' . $filters['search'] . '%';
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "ss";
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        $sql = "
            SELECT a.*, u.username, u.avatar,
                   COUNT(DISTINCT l.id) as likes_count
            FROM artworks a
            JOIN users u ON a.user_id = u.id
            LEFT JOIN likes l ON a.id = l.artwork_id
            $where_clause
            GROUP BY a.id
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->mysqli->prepare($sql);
        
        // Добавляем limit и offset в параметры
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $artworks = [];
        while ($row = $result->fetch_assoc()) {
            $artworks[] = $row;
        }
        
        return $artworks;
    }
    
    public function getUserArtworks($user_id) {
        $stmt = $this->mysqli->prepare("
            SELECT a.*, 
                   COUNT(DISTINCT l.id) as likes_count,
                   COUNT(DISTINCT c.id) as comments_count
            FROM artworks a
            LEFT JOIN likes l ON a.id = l.artwork_id
            LEFT JOIN comments c ON a.id = c.artwork_id
            WHERE a.user_id = ?
            GROUP BY a.id
            ORDER BY a.created_at DESC
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $artworks = [];
        while ($row = $result->fetch_assoc()) {
            $artworks[] = $row;
        }
        
        return $artworks;
    }
    
    public function toggleLike($artwork_id, $user_id) {
        // Проверка существования лайка
        $stmt = $this->mysqli->prepare("SELECT id FROM likes WHERE artwork_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $artwork_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->fetch_assoc()) {
            // Удаляем лайк
            $stmt = $this->mysqli->prepare("DELETE FROM likes WHERE artwork_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $artwork_id, $user_id);
            if ($stmt->execute()) {
                return ['success' => true, 'action' => 'unliked'];
            }
        } else {
            // Добавляем лайк
            $stmt = $this->mysqli->prepare("INSERT INTO likes (artwork_id, user_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $artwork_id, $user_id);
            if ($stmt->execute()) {
                return ['success' => true, 'action' => 'liked'];
            }
        }
        
        return ['success' => false, 'message' => 'Ошибка при обработке лайка'];
    }
    
        public function getGalleryCount($filters = []) {
        $where = ["a.is_published = 1"];
        $params = [];
        $types = "";
        
        if (isset($filters['category']) && $filters['category']) {
            $where[] = "a.category = ?";
            $params[] = $filters['category'];
            $types .= "s";
        }
        
        if (isset($filters['is_for_sale']) && $filters['is_for_sale']) {
            $where[] = "a.is_for_sale = 1";
        }
        
        if (isset($filters['user_id']) && $filters['user_id']) {
            $where[] = "a.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= "i";
        }
        
        if (isset($filters['search']) && $filters['search']) {
            $where[] = "(a.title LIKE ? OR a.description LIKE ?)";
            $search_term = '%' . $filters['search'] . '%';
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "ss";
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        $sql = "
            SELECT COUNT(DISTINCT a.id) as total
            FROM artworks a
            JOIN users u ON a.user_id = u.id
            $where_clause
        ";
        
        $stmt = $this->mysqli->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['total'] ?? 0;
    }
}
?>
