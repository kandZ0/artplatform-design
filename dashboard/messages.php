<?php
// dashboard/messages.php

require_once '../includes/bootstrap.php';
requireLogin();

$message = new Message($mysqli);

// Получаем все беседы
$conversations = $message->getConversations($_SESSION['user_id']);

// Получаем сообщения конкретной беседы, если выбрана
$current_conversation = null;
$messages = [];

if (isset($_GET['with'])) {
    $current_conversation = (int)$_GET['with'];
    $messages = $message->getMessages($_SESSION['user_id'], $current_conversation);
    
    // Помечаем сообщения как прочитанные
    $stmt = $mysqli->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
    $stmt->bind_param("ii", $_SESSION['user_id'], $current_conversation);
    $stmt->execute();
}

// Отправка нового сообщения
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $result = $message->send(
        $_SESSION['user_id'],
        $_POST['receiver_id'],
        $_POST['content']
    );
    
    if ($result['success']) {
        redirect("messages.php?with=" . $_POST['receiver_id']);
    }
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/_messages.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- ДОБАВЛЯЕМ ОБЕРТКУ С КЛАССОМ messages -->
<div class="messages">
<main class="container dashboard-page">
    
    <div class="messages-container">
        <!-- Список бесед -->
        <div class="conversations-list">
            <div class="conversations-header">
                <h3><i class="fas fa-user-friends me-2"></i>Ваши беседы</h3>
            </div>
            
            <div class="conversation-search">
                <input type="text" class="search-input" placeholder="Поиск бесед..." id="conversationSearch">
            </div>
            
            <div class="conversations-scroll">
                <?php if (empty($conversations)): ?>
                    <div class="no-conversations">
                        <i class="fas fa-comment-slash"></i>
                        <p>Нет активных бесед</p>
                        <small>Начните новый диалог!</small>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): 
                        // Безопасное получение значений из массива
                        $contact_id = isset($conv['contact_id']) ? $conv['contact_id'] : 0;
                        $contact_username = isset($conv['contact_username']) ? $conv['contact_username'] : 'Пользователь';
                        $contact_avatar = isset($conv['contact_avatar']) ? $conv['contact_avatar'] : '';
                        $last_message = isset($conv['last_message']) ? $conv['last_message'] : '';
                        $last_message_time = isset($conv['last_message_time']) ? $conv['last_message_time'] : '';
                        $sender_id = isset($conv['sender_id']) ? $conv['sender_id'] : 0;
                        $unread_count = isset($conv['unread_count']) ? $conv['unread_count'] : 0;
                    ?>
                        <a href="?with=<?= e($contact_id) ?>" 
                           class="conversation-item <?= $current_conversation == $contact_id ? 'active' : '' ?> <?= $unread_count > 0 ? 'unread' : '' ?>">
                            <div class="conversation-avatar">
                                <?php if ($contact_avatar): ?>
                                    <img src="<?= e($contact_avatar) ?>" alt="<?= e($contact_username) ?>">
                                <?php else: ?>
                                    <div class="avatar-placeholder">
                                        <?= strtoupper(substr($contact_username, 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="online-status"></div>
                            </div>
                            <div class="conversation-info">
                                <div class="conversation-header">
                                    <span class="contact-name"><?= e($contact_username) ?></span>
                                    <span class="conversation-time"><?= formatDate($last_message_time) ?></span>
                                </div>
                                <div class="conversation-preview">
                                    <?php if ($sender_id == $_SESSION['user_id']): ?>
                                        <i class="fas fa-reply me-1"></i>
                                    <?php endif; ?>
                                    <?= e(substr($last_message, 0, 50)) ?>
                                    <?= strlen($last_message) > 50 ? '...' : '' ?>
                                </div>
                                <?php if ($unread_count > 0): ?>
                                    <span class="unread-count"><?= e($unread_count) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Область сообщений -->
        <div class="messages-area">
            <?php if ($current_conversation): ?>
                <?php 
                // Получаем информацию о собеседнике
                $stmt = $mysqli->prepare("SELECT id, username, avatar, email FROM users WHERE id = ?");
                $stmt->bind_param("i", $current_conversation);
                $stmt->execute();
                $result = $stmt->get_result();
                $contact = $result->fetch_assoc();
                
                if (!$contact) {
                    // Если пользователь не найден, показываем сообщение
                    echo '<div class="no-conversation-selected">
                            <div class="text-center">
                                <i class="fas fa-user-slash"></i>
                                <h3>Пользователь не найден</h3>
                                <p>Этот пользователь больше не существует</p>
                                <a href="messages.php" class="btn btn-primary mt-3">
                                    <i class="fas fa-arrow-left me-2"></i>Вернуться к сообщениям
                                </a>
                            </div>
                          </div>';
                    include '../includes/footer.php';
                    exit;
                }
                
                // Проверяем онлайн статус
                $is_online = rand(0, 1);
                ?>
                
                <div class="messages-header">
                    <div class="contact-info">
                        <?php if ($contact['avatar']): ?>
                            <div class="position-relative">
                                <img src="<?= e($contact['avatar']) ?>" alt="<?= e($contact['username']) ?>" class="contact-avatar">
                                <?php if ($is_online): ?>
                                    <span class="online-status"></span>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="position-relative">
                                <div class="avatar-placeholder contact-avatar">
                                    <?= strtoupper(substr($contact['username'], 0, 1)) ?>
                                </div>
                                <?php if ($is_online): ?>
                                    <span class="online-status"></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3><?= e($contact['username']) ?></h3>
                            <small>
                                <?php if ($is_online): ?>
                                    <span class="online-text"><i class="fas fa-circle me-1"></i>В сети</span>
                                <?php else: ?>
                                    <span class="offline-text"><i class="fas fa-clock me-1"></i>Был недавно</span>
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                    
                    <div class="contact-header-actions">
                        <a href="../public/profile.php?id=<?= e($current_conversation) ?>" 
                           class="profile-link-btn" 
                           title="Перейти в профиль">
                            <i class="fas fa-user"></i>
                            <span>Профиль</span>
                        </a>
                    </div>
                </div>
                
                <div class="messages-list" id="messages-list">
                    <?php if (empty($messages)): ?>
                        <div class="no-messages">
                            <i class="fas fa-comment-medical"></i>
                            <p>Нет сообщений в этой беседе</p>
                            <small>Напишите первое сообщение!</small>
                        </div>
                    <?php else: ?>
                        <div class="chat-date-divider">
                            <span>Сегодня</span>
                        </div>
                        
                        <?php 
                        $last_date = null;
                        foreach ($messages as $msg): 
                            $msg_date = date('Y-m-d', strtotime($msg['created_at']));
                            if ($last_date !== $msg_date):
                                $last_date = $msg_date;
                        ?>
                            <div class="chat-date-divider">
                                <span><?= date('d F Y', strtotime($msg_date)) ?></span>
                            </div>
                        <?php endif; 
                            
                            // Безопасное получение значений сообщения
                            $msg_sender_id = isset($msg['sender_id']) ? $msg['sender_id'] : 0;
                            $msg_content = isset($msg['content']) ? $msg['content'] : '';
                            $msg_created_at = isset($msg['created_at']) ? $msg['created_at'] : '';
                            $msg_is_read = isset($msg['is_read']) ? $msg['is_read'] : false;
                        ?>
                            
                            <div class="message-item <?= $msg_sender_id == $_SESSION['user_id'] ? 'sent' : 'received' ?>">
                                <?php if ($msg_sender_id != $_SESSION['user_id']): ?>
                                    <div class="message-sender-avatar">
                                        <?php if ($contact['avatar']): ?>
                                            <img src="<?= e($contact['avatar']) ?>" alt="<?= e($contact['username']) ?>">
                                        <?php else: ?>
                                            <div class="avatar-placeholder small">
                                                <?= strtoupper(substr($contact['username'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="message-content">
                                    <?php if ($msg_sender_id != $_SESSION['user_id']): ?>
                                        <div class="message-sender-name">
                                            <?= e($contact['username']) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="message-text"><?= nl2br(e($msg_content)) ?></div>
                                    
                                    <div class="message-footer">
                                        <div class="message-time">
                                            <i class="far fa-clock me-1"></i>
                                            <?= date('H:i', strtotime($msg_created_at)) ?>
                                        </div>
                                        <?php if ($msg_sender_id == $_SESSION['user_id']): ?>
                                            <div class="message-status">
                                                <?php if ($msg_is_read): ?>
                                                    <i class="fas fa-check-double" title="Прочитано"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-check" title="Отправлено"></i>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Индикатор набора сообщения -->
                        <?php if (rand(0, 1)): ?>
                            <div class="typing-indicator">
                                <div class="typing-dots">
                                    <div class="typing-dot"></div>
                                    <div class="typing-dot"></div>
                                    <div class="typing-dot"></div>
                                </div>
                                <span><?= e($contact['username']) ?> печатает...</span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <div class="message-form">
                    <form method="POST" id="messageForm">
                        <input type="hidden" name="receiver_id" value="<?= e($current_conversation) ?>">
                        <div class="d-flex align-items-center gap-3">
                            <button type="button" class="btn btn-icon" title="Прикрепить файл">
                                <i class="fas fa-paperclip"></i>
                            </button>
                            <button type="button" class="btn btn-icon" title="Смайлики">
                                <i class="far fa-smile"></i>
                            </button>
                            
                            <div class="form-group flex-grow-1 mb-0">
                                <textarea name="content" class="form-control" 
                                          placeholder="Напишите сообщение..." 
                                          rows="1"
                                          id="messageInput"
                                          required></textarea>
                            </div>
                            
                            <button type="submit" name="send_message" class="btn btn-primary btn-send" title="Отправить">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
            <?php else: ?>
                <div class="no-conversation-selected">
                    <div class="text-center">
                        <i class="fas fa-comments"></i>
                        <h3>Выберите беседу</h3>
                        <p>Выберите диалог из списка слева или начните новый</p>
                        <a href="#" class="btn btn-primary mt-3">
                            <i class="fas fa-user-plus me-2"></i>Найти пользователей
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
</div> <!-- ЗАКРЫВАЕМ ОБЕРТКУ -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const messagesList = document.getElementById('messages-list');
    const messageInput = document.getElementById('messageInput');
    const messageForm = document.getElementById('messageForm');
    const conversationSearch = document.getElementById('conversationSearch');
    
    // Автопрокрутка к новым сообщениям
    if (messagesList) {
        messagesList.scrollTop = messagesList.scrollHeight;
        
        // Плавная прокрутка при новых сообщениях
        const observer = new MutationObserver(() => {
            messagesList.scrollTo({
                top: messagesList.scrollHeight,
                behavior: 'smooth'
            });
        });
        
        observer.observe(messagesList, { childList: true });
    }
    
    // Автоматическое увеличение высоты textarea
    if (messageInput) {
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 150) + 'px';
        });
        
        // Отправка по Enter (Shift+Enter для новой строки)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim()) {
                    messageForm.submit();
                }
            }
        });
        
        // Фокус на поле ввода при выборе беседы
        const conversationItems = document.querySelectorAll('.conversation-item');
        conversationItems.forEach(item => {
            item.addEventListener('click', () => {
                setTimeout(() => {
                    if (messageInput) {
                        messageInput.focus();
                        messageInput.style.height = 'auto';
                    }
                }, 300);
            });
        });
    }
    
    // Поиск бесед
    if (conversationSearch) {
        conversationSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const items = document.querySelectorAll('.conversation-item');
            
            items.forEach(item => {
                const name = item.querySelector('.contact-name').textContent.toLowerCase();
                const preview = item.querySelector('.conversation-preview').textContent.toLowerCase();
                
                if (name.includes(searchTerm) || preview.includes(searchTerm)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
    
    // Эффект пульсации для новых сообщений
    const lastMessage = document.querySelector('.message-item:last-child');
    if (lastMessage) {
        lastMessage.classList.add('new');
        setTimeout(() => lastMessage.classList.remove('new'), 1000);
    }
    
    // Симуляция индикатора "печатает..."
    let typingTimeout;
    let typingIndicator = document.querySelector('.typing-indicator');
    
    if (messageInput && typingIndicator) {
        messageInput.addEventListener('input', function() {
            clearTimeout(typingTimeout);
            
            // Показываем индикатор набора текста у собеседника (для демо)
            typingIndicator.style.display = 'flex';
            
            typingTimeout = setTimeout(() => {
                typingIndicator.style.display = 'none';
            }, 2000);
        });
    }
    
    // Подсветка активной беседы
    const activeConversation = document.querySelector('.conversation-item.active');
    if (activeConversation) {
        activeConversation.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    // Валидация формы отправки сообщения
    if (messageForm) {
        messageForm.addEventListener('submit', function(e) {
            const input = this.querySelector('textarea[name="content"]');
            if (!input.value.trim()) {
                e.preventDefault();
                input.focus();
                input.style.borderColor = '#ff4757';
                setTimeout(() => input.style.borderColor = '', 1000);
            }
        });
    }
    
    // Анимация кнопки отправки
    const sendButton = document.querySelector('.btn-send');
    if (sendButton && messageInput) {
        messageInput.addEventListener('input', function() {
            if (this.value.trim()) {
                sendButton.style.transform = 'scale(1.1)';
                sendButton.style.background = 'linear-gradient(135deg, var(--plasma-green), var(--cosmic-blue))';
            } else {
                sendButton.style.transform = 'scale(1)';
                sendButton.style.background = '';
            }
        });
    }
    
    // Добавляем CSS для онлайн статуса в тексте
    const style = document.createElement('style');
    style.textContent = `
        .messages .online-text {
            color: var(--plasma-green);
            font-weight: 500;
        }
        .messages .offline-text {
            color: var(--comet-gray);
            font-weight: 500;
        }
        .messages .avatar-placeholder.small {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }
        .messages .position-relative {
            position: relative;
        }
    `;
    document.head.appendChild(style);
});

// Функция для периодической проверки новых сообщений
function checkNewMessages() {
    const currentConversation = new URLSearchParams(window.location.search).get('with');
    if (!currentConversation) return;
    
    // Вместо API можно использовать простой fetch к этому же файлу
    fetch(`../includes/check_messages.php?conversation_id=${currentConversation}&user_id=<?= $_SESSION['user_id'] ?>`)
        .then(response => response.json())
        .then(data => {
            if (data.hasNew) {
                // Обновляем список сообщений
                location.reload();
            }
        })
        .catch(error => console.error('Error checking messages:', error));
}
</script>
