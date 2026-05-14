<?php
require_once 'config.php';

if(!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'profile.php';
    redirect('login.php');
}

// Получение информации о пользователе
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Получение истории заказов
$stmt = $pdo->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY order_date DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Подсчет статистики
$total_orders = count($orders);
$total_spent = 0;
foreach($orders as $order) {
    $total_spent += $order['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container profile-page">
        <h1 class="page-title">Личный кабинет</h1>
        
        <div class="profile-container">
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <div class="avatar-placeholder">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                    <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                    <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-label">Заказов:</span>
                        <span class="stat-value"><?php echo $total_orders; ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Потрачено:</span>
                        <span class="stat-value"><?php echo number_format($total_spent, 0, '', ' '); ?> ₽</span>
                    </div>
                </div>
                
                <ul class="profile-menu">
                    <li><a href="#profile" class="active" onclick="showTab('profile')">📋 Профиль</a></li>
                    <li><a href="#orders" onclick="showTab('orders')">📦 История заказов</a></li>
                    <li><a href="#settings" onclick="showTab('settings')">⚙️ Настройки</a></li>
                </ul>
            </div>
            
            <div class="profile-content">
                <!-- Вкладка Профиль -->
                <div id="profile-tab" class="profile-tab active">
                    <h2>Информация о профиле</h2>
                    
                    <div class="profile-info">
                        <div class="info-row">
                            <span class="info-label">Имя пользователя:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Телефон:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? 'Не указан'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Адрес:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['address'] ?? 'Не указан'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Дата регистрации:</span>
                            <span class="info-value"><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Вкладка История заказов -->
                <div id="orders-tab" class="profile-tab">
                    <h2>История заказов</h2>
                    
                    <?php if(empty($orders)): ?>
                        <div class="empty-state">
                            <p>У вас пока нет заказов</p>
                            <a href="menu.php" class="btn-primary">Перейти в меню</a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <div>
                                        <strong>Заказ №<?php echo $order['id']; ?></strong>
                                        <span class="order-date">от <?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></span>
                                    </div>
                                    <span class="order-status status-<?php echo $order['status']; ?>">
                                        <?php 
                                        switch($order['status']) {
                                            case 'pending': echo 'Ожидает подтверждения'; break;
                                            case 'confirmed': echo 'Подтвержден'; break;
                                            case 'preparing': echo 'Готовится'; break;
                                            case 'delivering': echo 'В доставке'; break;
                                            case 'completed': echo 'Выполнен'; break;
                                            case 'cancelled': echo 'Отменен'; break;
                                        }
                                        ?>
                                    </span>
                                </div>
                                <div class="order-body">
                                    <p><strong>Сумма:</strong> <?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</p>
                                    <p><strong>Адрес:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                                    <p><strong>Оплата:</strong> 
                                        <?php 
                                        switch($order['payment_method']) {
                                            case 'cash': echo 'Наличные'; break;
                                            case 'card': echo 'Карта'; break;
                                            case 'online': echo 'Онлайн'; break;
                                        }
                                        ?>
                                    </p>
                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn-details">Подробнее</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Вкладка Настройки -->
                <div id="settings-tab" class="profile-tab">
                    <h2>Настройки профиля</h2>
                    
                    <form method="POST" action="update_profile.php" class="settings-form">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Телефон</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Адрес доставки</label>
                            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <h3>Смена пароля</h3>
                        
                        <div class="form-group">
                            <label for="current_password">Текущий пароль</label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Новый пароль</label>
                            <input type="password" id="new_password" name="new_password" minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Подтвердите пароль</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                        
                        <button type="submit" class="btn-primary">Сохранить изменения</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    function showTab(tabName) {
        // Скрываем все вкладки
        document.querySelectorAll('.profile-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Показываем выбранную вкладку
        document.getElementById(tabName + '-tab').classList.add('active');
        
        // Обновляем активный пункт меню
        document.querySelectorAll('.profile-menu a').forEach(link => {
            link.classList.remove('active');
        });
        event.target.classList.add('active');
    }
    
    // Показываем вкладку из URL если есть
    const hash = window.location.hash.substring(1);
    if(hash) {
        showTab(hash);
    }
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>