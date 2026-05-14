<?php
require_once 'config.php';

if(!isLoggedIn() || !isset($_GET['id'])) {
    redirect('profile.php');
}

$order_id = $_GET['id'];

// Получение информации о заказе
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.email, u.phone as user_phone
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
    SELECT oi.*, m.name, m.description 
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
    <title>Детали заказа №<?php echo $order_id; ?> - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="order-details-page">
            <div class="order-header">
                <h1>Заказ №<?php echo $order_id; ?></h1>
                <span class="order-status-large status-<?php echo $order['status']; ?>">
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
            
            <div class="order-timeline">
                <div class="timeline-step <?php echo $order['status'] != 'cancelled' ? 'completed' : ''; ?>">
                    <div class="step-icon">✓</div>
                    <div class="step-info">
                        <h4>Заказ оформлен</h4>
                        <p><?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></p>
                    </div>
                </div>
                
                <div class="timeline-step <?php echo in_array($order['status'], ['confirmed', 'preparing', 'delivering', 'completed']) ? 'completed' : ''; ?>">
                    <div class="step-icon"><?php echo in_array($order['status'], ['confirmed', 'preparing', 'delivering', 'completed']) ? '✓' : '○'; ?></div>
                    <div class="step-info">
                        <h4>Подтвержден</h4>
                    </div>
                </div>
                
                <div class="timeline-step <?php echo in_array($order['status'], ['preparing', 'delivering', 'completed']) ? 'completed' : ''; ?>">
                    <div class="step-icon"><?php echo in_array($order['status'], ['preparing', 'delivering', 'completed']) ? '✓' : '○'; ?></div>
                    <div class="step-info">
                        <h4>Готовится</h4>
                    </div>
                </div>
                
                <div class="timeline-step <?php echo in_array($order['status'], ['delivering', 'completed']) ? 'completed' : ''; ?>">
                    <div class="step-icon"><?php echo in_array($order['status'], ['delivering', 'completed']) ? '✓' : '○'; ?></div>
                    <div class="step-info">
                        <h4>В доставке</h4>
                    </div>
                </div>
                
                <div class="timeline-step <?php echo $order['status'] == 'completed' ? 'completed' : ($order['status'] == 'cancelled' ? 'cancelled' : ''); ?>">
                    <div class="step-icon"><?php echo $order['status'] == 'completed' ? '✓' : ($order['status'] == 'cancelled' ? '✗' : '○'); ?></div>
                    <div class="step-info">
                        <h4><?php echo $order['status'] == 'completed' ? 'Доставлен' : ($order['status'] == 'cancelled' ? 'Отменен' : 'Ожидает'); ?></h4>
                    </div>
                </div>
            </div>
            
            <div class="order-info-grid">
                <div class="info-card">
                    <h3>📋 Информация о заказе</h3>
                    <p><strong>Дата заказа:</strong> <?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></p>
                    <p><strong>Статус:</strong> 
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
                    </p>
                    <p><strong>Сумма заказа:</strong> <?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</p>
                </div>
                
                <div class="info-card">
                    <h3>👤 Получатель</h3>
                    <p><strong>Имя:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
                    <p><strong>Телефон:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                </div>
                
                <div class="info-card">
                    <h3>🚚 Доставка</h3>
                    <p><strong>Адрес:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                    <p><strong>Способ оплаты:</strong> 
                        <?php 
                        switch($order['payment_method']) {
                            case 'cash': echo 'Наличными при получении'; break;
                            case 'card': echo 'Картой при получении'; break;
                            case 'online': echo 'Онлайн оплата'; break;
                        }
                        ?>
                    </p>
                </div>
                
                <?php if($order['comment']): ?>
                <div class="info-card">
                    <h3>💬 Комментарий</h3>
                    <p><?php echo nl2br(htmlspecialchars($order['comment'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="order-items-detailed">
                <h3>🍽️ Состав заказа</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Блюдо</th>
                            <th>Описание</th>
                            <th>Количество</th>
                            <th>Цена</th>
                            <th>Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($order_items as $item): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($item['description']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($item['price'], 0, '', ' '); ?> ₽</td>
                            <td><?php echo number_format($item['price'] * $item['quantity'], 0, '', ' '); ?> ₽</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" align="right"><strong>Итого:</strong></td>
                            <td><strong><?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="order-actions">
                <?php if($order['status'] == 'pending'): ?>
                    <a href="cancel_order.php?id=<?php echo $order_id; ?>" class="btn-cancel" onclick="return confirm('Отменить заказ?')">Отменить заказ</a>
                <?php endif; ?>
                <a href="profile.php#orders" class="btn-secondary">← Вернуться к истории заказов</a>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>