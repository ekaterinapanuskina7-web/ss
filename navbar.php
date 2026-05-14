<?php
// Получаем количество товаров в корзине для отображения
$cart_count = 0;
if(isLoggedIn()) {
    $cart_count = getCartCount($pdo, $_SESSION['user_id']);
}
?>
<nav class="navbar">
    <div class="nav-container">
        <div class="logo">
            <a href="index.php">
                <span class="logo-icon">🍽️</span>
                <h1>Хочу кушать</h1>
            </a>
        </div>
        
        <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
            <span></span>
            <span></span>
            <span></span>
        </button>
        
        <ul class="nav-menu">
            <li><a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Главная</a></li>
            <li><a href="menu.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'menu.php' ? 'active' : ''; ?>">Меню</a></li>
            
            <?php if(isLoggedIn()): ?>
                <li>
                    <a href="cart.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'active' : ''; ?>">
                        Корзина 
                        <?php if($cart_count > 0): ?>
                            <span class="cart-badge"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">Профиль</a></li>
                
                <?php if(isAdmin()): ?>
                    <li><a href="admin.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'active' : ''; ?>">Админ панель</a></li>
                <?php endif; ?>
                
                <li class="user-info">
                    <span class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="logout-btn">Выход</a>
                </li>
            <?php else: ?>
                <li><a href="login.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">Вход</a></li>
                <li><a href="register.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">Регистрация</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<script>
function toggleMobileMenu() {
    document.querySelector('.nav-menu').classList.toggle('active');
    document.querySelector('.mobile-menu-btn').classList.toggle('active');
}
</script>