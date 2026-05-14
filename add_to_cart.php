<?php
require_once 'config.php';

if(!isLoggedIn()) {
    $_SESSION['redirect_url'] = $_SERVER['HTTP_REFERER'] ?? 'menu.php';
    redirect('login.php');
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['menu_id'])) {
    $menu_id = (int)$_POST['menu_id'];
    $user_id = (int)$_SESSION['user_id'];
    
    try {
        // Проверяем существование пользователя
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_exists = $stmt->fetch();
        
        if(!$user_exists) {
            // Если пользователь не найден, очищаем сессию и перенаправляем на логин
            session_destroy();
            redirect('login.php?error=session_expired');
        }
        
        // Проверяем существование блюда
        $stmt = $pdo->prepare("SELECT id FROM menu WHERE id = ? AND available = 1");
        $stmt->execute([$menu_id]);
        $menu_exists = $stmt->fetch();
        
        if(!$menu_exists) {
            $_SESSION['error'] = 'Блюдо не найдено или недоступно';
            redirect($_SERVER['HTTP_REFERER'] ?? 'menu.php');
        }
        
        // Проверяем, есть ли уже такой товар в корзине
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND menu_id = ?");
        $stmt->execute([$user_id, $menu_id]);
        $existing = $stmt->fetch();
        
        if($existing) {
            // Обновляем количество
            $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
            $stmt->execute([$existing['id']]);
            $_SESSION['success'] = 'Количество товара обновлено';
        } else {
            // Добавляем новый товар
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, menu_id, quantity) VALUES (?, ?, 1)");
            $stmt->execute([$user_id, $menu_id]);
            $_SESSION['success'] = 'Товар добавлен в корзину';
        }
        
    } catch(PDOException $e) {
        // Логируем ошибку
        error_log("Error adding to cart: " . $e->getMessage());
        $_SESSION['error'] = 'Ошибка при добавлении в корзину';
    }
}

// Возвращаемся на предыдущую страницу
$redirect = $_SERVER['HTTP_REFERER'] ?? 'menu.php';
redirect($redirect);
?>