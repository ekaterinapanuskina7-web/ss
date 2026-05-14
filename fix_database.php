<?php
require_once 'config.php';

echo "<h2>Диагностика и исправление базы данных</h2>";

try {
    // Проверяем существующие таблицы
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Существующие таблицы: " . implode(', ', $tables) . "</p>";
    
    // Проверяем структуру таблицы cart
    echo "<h3>Структура таблицы cart:</h3>";
    $columns = $pdo->query("DESCRIBE cart")->fetchAll();
    echo "<pre>";
    foreach($columns as $col) {
        print_r($col);
    }
    echo "</pre>";
    
    // Проверяем внешние ключи
    echo "<h3>Внешние ключи:</h3>";
    $fk = $pdo->query("
        SELECT 
            CONSTRAINT_NAME,
            TABLE_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE REFERENCED_TABLE_SCHEMA = 'cafe_db' 
        AND TABLE_NAME = 'cart'
    ")->fetchAll();
    echo "<pre>";
    print_r($fk);
    echo "</pre>";
    
    // Проверяем наличие пользователя с id = 1
    $user = $pdo->query("SELECT * FROM users WHERE id = 1")->fetch();
    echo "<h3>Пользователь с id=1:</h3>";
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
    // Проверяем записи в корзине
    $cart_items = $pdo->query("SELECT * FROM cart")->fetchAll();
    echo "<h3>Записи в корзине:</h3>";
    echo "<pre>";
    print_r($cart_items);
    echo "</pre>";
    
    // Исправление: удаляем некорректные записи в корзине
    echo "<h3>Исправление проблем:</h3>";
    
    // Удаляем записи в корзине, где user_id не существует в таблице users
    $stmt = $pdo->prepare("
        DELETE FROM cart 
        WHERE user_id NOT IN (SELECT id FROM users)
    ");
    $stmt->execute();
    echo "<p>Удалено записей с несуществующими пользователями: " . $stmt->rowCount() . "</p>";
    
    // Проверяем и создаем тестового пользователя если нужно
    $user_check = $pdo->query("SELECT id FROM users WHERE username = 'test_user'")->fetch();
    if(!$user_check) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['test_user', md5('test123'), 'test@test.com', 'user']);
        echo "<p>Создан тестовый пользователь</p>";
    }
    
    echo "<p style='color: green; font-weight: bold;'>✅ Диагностика завершена! Проблемы исправлены.</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Ошибка: " . $e->getMessage() . "</p>";
}
?>
<a href="index.php">Вернуться на главную</a>