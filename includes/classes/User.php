<?php
// includes/classes/User.php

class User {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function register($username, $email, $password) {
        // Валидация
        if (strlen($username) < 3) {
            return ['success' => false, 'message' => 'Имя пользователя должно быть не менее 3 символов'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Некорректный email'];
        }
        
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Пароль должен быть не менее 6 символов'];
        }
        
        // Проверка существования пользователя
        $stmt = $this->mysqli->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->fetch_assoc()) {
            return ['success' => false, 'message' => 'Пользователь с таким именем или email уже существует'];
        }
        
        // Создание пользователя
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->mysqli->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $password_hash);
        
        if ($stmt->execute()) {
            return ['success' => true, 'user_id' => $this->mysqli->insert_id];
        }
        
        return ['success' => false, 'message' => 'Ошибка при создании пользователя: ' . $stmt->error];
    }
    
    public function login($email, $password) {
        $stmt = $this->mysqli->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Неверный email или пароль'];
        }
        
        // Обновляем сессию
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        
        return ['success' => true, 'user' => $user];
    }
    
    public function updateProfile($user_id, $data) {
    // РАСШИРЬТЕ СПИСОК РАЗРЕШЕННЫХ ПОЛЕЙ
    $allowed_fields = ['bio', 'avatar', 'banner'];
    $update_data = [];
    $types = '';
    $values = [];
    
    foreach ($data as $key => $value) {
        if (in_array($key, $allowed_fields)) {
            $update_data[$key] = $value;
            $types .= 's';
            $values[] = $value;
        }
    }
    
    if (empty($update_data)) {
        return ['success' => false, 'message' => 'Нет данных для обновления'];
    }
    
    $set_clause = implode(', ', array_map(function($field) {
        return "$field = ?";
    }, array_keys($update_data)));
    
    $types .= 'i'; // для user_id
    $values[] = $user_id;
    
    $stmt = $this->mysqli->prepare("UPDATE users SET $set_clause WHERE id = ?");
    $stmt->bind_param($types, ...$values);
    
    if ($stmt->execute()) {
        return ['success' => true];
    }
    
    return ['success' => false, 'message' => 'Ошибка при обновлении профиля: ' . $stmt->error];
}
    
public function getUserById($id) {
    $stmt = $this->mysqli->prepare("
        SELECT u.*, 
               COUNT(DISTINCT a.id) as artwork_count,
               COUNT(DISTINCT l.id) as total_likes
        FROM users u
        LEFT JOIN artworks a ON u.id = a.user_id AND a.is_published = 1
        LEFT JOIN likes l ON a.id = l.artwork_id
        WHERE u.id = ?
        GROUP BY u.id
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    return $user;
}

// В класс User добавьте:
public function getUserCustomizations($user_id) {
    $stmt = $this->mysqli->prepare("SELECT customizations FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return json_decode($row['customizations'] ?? '{}', true);
    }
    
    return [];
}

public function updateCustomizations($user_id, $customizations) {
    $customizations_json = json_encode($customizations);
    
    $stmt = $this->mysqli->prepare("UPDATE users SET customizations = ? WHERE id = ?");
    $stmt->bind_param("si", $customizations_json, $user_id);
    
    return $stmt->execute();
}

// Добавьте этот метод в класс User (в файл includes/classes/User.php)
public function updateAvatar($user_id, $avatar_path) {
    $stmt = $this->mysqli->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->bind_param("si", $avatar_path, $user_id);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return false;
    }
}
    public function getUsers($limit = 50, $offset = 0) {
        $stmt = $this->mysqli->prepare("
            SELECT u.*, COUNT(a.id) as artwork_count 
            FROM users u 
            LEFT JOIN artworks a ON u.id = a.user_id AND a.is_published = 1
            WHERE u.role != 'admin'
            GROUP BY u.id 
            ORDER BY u.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
        return $users;
    }
}
?>
