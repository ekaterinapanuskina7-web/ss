<?php
require_once 'config.php';

if(!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'cart.php';
    redirect('login.php');
}

// Обработка действий с корзиной
if(isset($_GET['action']) && isset($_GET['id'])) {
    $cart_id = $_GET['id'];
    
    if($_GET['action'] == 'remove') {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $_SESSION['user_id']]);
    } elseif($_GET['action'] == 'update' && isset($_GET['quantity'])) {
        $quantity = max(1, intval($_GET['quantity']));
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
    }
    
    redirect('cart.php');
}

// Получение корзины
$cart_items = getUserCart($pdo, $_SESSION['user_id']);
$total = getCartTotal($cart_items);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container cart-page">
        <h1 class="page-title">Корзина</h1>
        
        <?php if(empty($cart_items)): ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h2>Корзина пуста</h2>
                <p>Добавьте блюда из меню, чтобы оформить заказ</p>
                <a href="menu.php" class="btn-primary">Перейти в меню</a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-image">
                            <img src="images/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.src='https://via.placeholder.com/100x100?text=Блюдо'">
                        </div>
                        
                        <div class="cart-item-details">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <div class="price"><?php echo number_format($item['price'], 0, '', ' '); ?> ₽</div>
                            
                            <div class="cart-item-actions">
                                <div class="quantity-control">
                                    <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                                    <span class="quantity"><?php echo $item['quantity']; ?></span>
                                    <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                                </div>
                                
                                <a href="cart.php?action=remove&id=<?php echo $item['id']; ?>" 
                                   class="btn-remove"
                                   onclick="return confirm('Удалить товар из корзины?')">
                                    Удалить
                                </a>
                            </div>
                        </div>
                        
                        <div class="cart-item-total">
                            <strong><?php echo number_format($item['price'] * $item['quantity'], 0, '', ' '); ?> ₽</strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <h3>Сумма заказа</h3>
                    
                    <div class="summary-row">
                        <span>Товары (<?php echo array_sum(array_column($cart_items, 'quantity')); ?> шт.)</span>
                        <span><?php echo number_format($total, 0, '', ' '); ?> ₽</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Доставка</span>
                        <span>Бесплатно</span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Итого</span>
                        <span><?php echo number_format($total, 0, '', ' '); ?> ₽</span>
                    </div>
                    
                    <a href="checkout.php" class="btn-primary btn-large" style="width: 100%; text-align: center;">
                        Оформить заказ
                    </a>
                    
                    <a href="menu.php" class="btn-outline btn-large" style="width: 100%; text-align: center; margin-top: 10px;">
                        Продолжить покупки
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    function updateQuantity(cartId, change) {
        const quantitySpan = event.target.parentElement.querySelector('.quantity');
        let newQuantity = parseInt(quantitySpan.textContent) + change;
        
        if(newQuantity < 1) newQuantity = 1;
        
        window.location.href = `cart.php?action=update&id=${cartId}&quantity=${newQuantity}`;
    }
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>