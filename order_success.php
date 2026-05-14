<?php
require_once 'config.php';

if(!isLoggedIn() || !isset($_GET['id'])) {
    redirect('index.php');
}

$order_id = $_GET['id'];

// Получение информации о заказе
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if(!$order) {
    redirect('profile.php');
}

// Получение позиций заказа
$stmt = $pdo->prepare("
    SELECT oi.*, m.name 
    FROM order_items oi 
    JOIN menu m ON oi.menu_id = m.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заказ оформлен - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="success-page">
            <div class="success-icon">✅</div>
            <h1>Спасибо за заказ!</h1>
            <p class="success-message">Ваш заказ №<?php echo $order_id; ?> успешно оформлен</p>
            
            <div class="order-details">
                <h2>Детали заказа</h2>
                
                <div class="order-info">
                    <div class="info-row">
                        <span class="info-label">Дата заказа:</span>
                        <span class="info-value"><?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Сумма заказа:</span>
                        <span class="info-value"><?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Способ оплаты:</span>
                        <span class="info-value">
                            <?php 
                            switch($order['payment_method']) {
                                case 'cash': echo 'Наличными при получении'; break;
                                case 'card': echo 'Картой при получении'; break;
                                case 'online': echo 'Онлайн оплата'; break;
                            }
                            ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Адрес доставки:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['address']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Телефон:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                    </div>
                    <?php if($order['comment']): ?>
                    <div class="info-row">
                        <span class="info-label">Комментарий:</span>
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($order['comment'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <h3>Состав заказа</h3>
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th>Блюдо</th>
                            <th>Количество</th>
                            <th>Цена</th>
                            <th>Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($order_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($item['price'], 0, '', ' '); ?> ₽</td>
                            <td><?php echo number_format($item['price'] * $item['quantity'], 0, '', ' '); ?> ₽</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" align="right"><strong>Итого:</strong></td>
                            <td><strong><?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="success-actions">
                <p>Мы отправили подтверждение на ваш email: <strong><?php echo htmlspecialchars($order['email']); ?></strong></p>
                <p>Статус заказа вы можете отслеживать в личном кабинете</p>
                
                <div style="display: flex; gap: 20px; justify-content: center; margin-top: 30px;">
                    <a href="profile.php" class="btn-secondary">История заказов</a>
                    <a href="menu.php" class="btn-primary">Продолжить покупки</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>