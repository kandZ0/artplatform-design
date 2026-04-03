<?php
// includes/footer.php
?>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>ART Platform</h3>
                    <p>Ведущая платформа для цифровых художников и иллюстраторов</p>
                    <div class="footer-social">
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-discord"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Навигация</h4>
                    <ul>
                        <li><a href="../public/index.php">Главная</a></li>
                        <li><a href="../public/gallery.php">Галерея</a></li>
                        <li><a href="../public/register.php">Регистрация</a></li>
                        <li><a href="../public/login.php">Вход</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Поддержка</h4>
                    <ul>
                        <li><a href="#">Помощь и FAQ</a></li>
                        <li><a href="#">Контакты</a></li>
                        <li><a href="#">Условия использования</a></li>
                        <li><a href="#">Политика конфиденциальности</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Контакты</h4>
                    <p><i class="fas fa-envelope"></i> support@artplatform.test</p>
                    <p><i class="fas fa-phone"></i> +7 (999) 123-45-67</p>
                    <p><i class="fas fa-map-marker-alt"></i> Москва, ул. Творческая, 42</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> ART Platform. Все права защищены.</p>
            </div>
        </div>
    </footer>
    
    <script src="../assets/js/main.js"></script>
    <?php if (isset($page_scripts)): ?>
        <?= $page_scripts ?>
    <?php endif; ?>
</body>
</html>