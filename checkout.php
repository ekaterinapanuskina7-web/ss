<?php
require_once 'config.php';

if(!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'checkout.php';
    redirect('login.php');
}

// Получение корзины
$cart_items = getUserCart($pdo, $_SESSION['user_id']);

if(empty($cart_items)) {
    redirect('cart.php');
}

// Получение информации о пользователе
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$total = getCartTotal($cart_items);
$error = '';

// Обработка отправки заказа
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $payment_method = $_POST['payment_method'];
    $comment = trim($_POST['comment']);
    
    if(empty($address) || empty($phone)) {
        $error = 'Пожалуйста, заполните все обязательные поля';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Создание заказа
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount, address, phone, payment_method, comment, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$_SESSION['user_id'], $total, $address, $phone, $payment_method, $comment]);
            $order_id = $pdo->lastInsertId();
            
            // Добавление позиций заказа
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_id, quantity, price) VALUES (?, ?, ?, ?)");
            
            foreach($cart_items as $item) {
                $stmt->execute([$order_id, $item['menu_id'], $item['quantity'], $item['price']]);
            }
            
            // Очистка корзины
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            $pdo->commit();
            
            redirect("order_success.php?id=" . $order_id);
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Ошибка при оформлении заказа: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформление заказа - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container checkout-page">
        <h1 class="page-title">Оформление заказа</h1>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-container">
            <div class="checkout-form">
                <h2>Данные для доставки</h2>
                
                <form method="POST" id="checkoutForm">
                    <div class="form-group">
                        <label for="phone">Телефон *</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                               placeholder="+7 (999) 999-99-99" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Адрес доставки *</label>
                        <textarea id="address" name="address" rows="3" 
                                  placeholder="Улица, дом, квартира, подъезд, этаж" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Способ оплаты *</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Выберите способ оплаты</option>
                            <option value="cash">Наличными при получении</option>
                            <option value="card">Картой при получении</option>
                            <option value="online">Онлайн оплата</option>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="delivery_date">Дата доставки</label>
                            <input type="date" id="delivery_date" name="delivery_date" 
                                   min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="delivery_time">Время доставки</label>
                            <select id="delivery_time" name="delivery_time">
                                <option value="asap">Как можно скорее</option>
                                <option value="12-14">12:00 - 14:00</option>
                                <option value="14-16">14:00 - 16:00</option>
                                <option value="16-18">16:00 - 18:00</option>
                                <option value="18-20">18:00 - 20:00</option>
                                <option value="20-22">20:00 - 22:00</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="comment">Комментарий к заказу</label>
                        <textarea id="comment" name="comment" rows="2" 
                                  placeholder="Пожелания по доставке, составу блюд и т.д."></textarea>
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="agree" name="agree" required>
                        <label for="agree">Я согласен с условиями доставки и обработкой персональных данных</label>
                    </div>
                    
                    <button type="submit" class="btn-primary btn-large" style="width: 100%;">Подтвердить заказ</button>
                </form>
            </div>
            
            <div class="checkout-summary">
                <h3>Ваш заказ</h3>
                
                <div class="order-items">
                    <?php foreach($cart_items as $item): ?>
                    <div class="order-item">
                        <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                        <span><?php echo number_format($item['price'] * $item['quantity'], 0, '', ' '); ?> ₽</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Сумма:</span>
                        <span><?php echo number_format($total, 0, '', ' '); ?> ₽</span>
                    </div>
                    <div class="summary-row">
                        <span>Доставка:</span>
                        <span>Бесплатно</span>
                    </div>
                    <div class="summary-row total">
                        <span>Итого:</span>
                        <span><?php echo number_format($total, 0, '', ' '); ?> ₽</span>
                    </div>
                </div>
                
                <div class="delivery-info">
                    <h4>Информация о доставке</h4>
                    <p>📍 Доставка осуществляется с 10:00 до 23:00</p>
                    <p>🚚 Бесплатная доставка от 500 ₽</p>
                    <p>⏱ Среднее время доставки: 60 минут</p>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>