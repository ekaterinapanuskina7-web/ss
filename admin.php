<?php
require_once 'config.php';

if(!isAdmin()) {
    redirect('index.php');
}

// Обработка действий
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['add_menu'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category = $_POST['category'];
        $image_url = $_POST['image_url'];
        
        $stmt = $pdo->prepare("INSERT INTO menu (name, description, price, category, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category, $image_url]);
        
    } elseif(isset($_POST['update_order_status'])) {
        $order_id = $_POST['order_id'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
    }
}

// Удаление блюда
if(isset($_GET['delete_menu'])) {
    $id = $_GET['delete_menu'];
    $stmt = $pdo->prepare("DELETE FROM menu WHERE id = ?");
    $stmt->execute([$id]);
    redirect('admin.php');
}

// Получение статистики
$users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$orders_count = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$menu_count = $pdo->query("SELECT COUNT(*) FROM menu")->fetchColumn();
$revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn();

// Получение последних заказов
$stmt = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.order_date DESC 
    LIMIT 10
");
$recent_orders = $stmt->fetchAll();

// Получение всех блюд
$menu_items = $pdo->query("SELECT * FROM menu ORDER BY category, name")->fetchAll();

// Получение всех пользователей
$users = $pdo->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ панель - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container admin-page">
        <h1 class="page-title">Админ панель</h1>
        
        <div class="admin-stats">
            <div class="stat-card">
                <h3>Пользователи</h3>
                <div class="stat-number"><?php echo $users_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>Заказы</h3>
                <div class="stat-number"><?php echo $orders_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>Блюда в меню</h3>
                <div class="stat-number"><?php echo $menu_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>Выручка</h3>
                <div class="stat-number"><?php echo number_format($revenue ?: 0, 0, '', ' '); ?> ₽</div>
            </div>
        </div>
        
        <div class="admin-tabs">
            <button class="admin-tab active" onclick="showAdminTab('orders')">Заказы</button>
            <button class="admin-tab" onclick="showAdminTab('menu')">Меню</button>
            <button class="admin-tab" onclick="showAdminTab('users')">Пользователи</button>
            <button class="admin-tab" onclick="showAdminTab('add')">Добавить блюдо</button>
        </div>
        
        <!-- Вкладка Заказы -->
        <div id="admin-orders" class="admin-tab-content active">
            <h2>Последние заказы</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Клиент</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td><?php echo htmlspecialchars($order['username']); ?></td>
                        <td><?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Ожидает</option>
                                    <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Подтвержден</option>
                                    <option value="preparing" <?php echo $order['status'] == 'preparing' ? 'selected' : ''; ?>>Готовится</option>
                                    <option value="delivering" <?php echo $order['status'] == 'delivering' ? 'selected' : ''; ?>>В доставке</option>
                                    <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Выполнен</option>
                                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Отменен</option>
                                </select>
                                <input type="hidden" name="update_order_status" value="1">
                            </form>
                        </td>
                        <td><?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></td>
                        <td>
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn-edit">Просмотр</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Вкладка Меню -->
        <div id="admin-menu" class="admin-tab-content">
            <h2>Управление меню</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Категория</th>
                        <th>Цена</th>
                        <th>Доступно</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($menu_items as $item): ?>
                    <tr>
                        <td><?php echo $item['id']; ?></td>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo number_format($item['price'], 0, '', ' '); ?> ₽</td>
                        <td><?php echo $item['available'] ? 'Да' : 'Нет'; ?></td>
                        <td>
                            <a href="edit_menu.php?id=<?php echo $item['id']; ?>" class="btn-edit">Ред.</a>
                            <a href="?delete_menu=<?php echo $item['id']; ?>" class="btn-delete" onclick="return confirm('Удалить блюдо?')">Уд.</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Вкладка Пользователи -->
        <div id="admin-users" class="admin-tab-content">
            <h2>Пользователи</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Имя</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Дата регистрации</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo $user['role']; ?></td>
                        <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Вкладка Добавление блюда -->
        <div id="admin-add" class="admin-tab-content">
            <h2>Добавить новое блюдо</h2>
            
            <form method="POST" class="admin-form" style="max-width: 600px;">
                <div class="form-group">
                    <label for="name">Название блюда</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="3" required></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Цена (₽)</label>
                        <input type="number" id="price" name="price" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Категория</label>
                        <select id="category" name="category" required>
                            <option value="">Выберите категорию</option>
                            <option value="Бургеры">Бургеры</option>
                            <option value="Пицца">Пицца</option>
                            <option value="Паста">Паста</option>
                            <option value="Салаты">Салаты</option>
                            <option value="Гарниры">Гарниры</option>
                            <option value="Напитки">Напитки</option>
                            <option value="Десерты">Десерты</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="image_url">Название файла изображения</label>
                    <input type="text" id="image_url" name="image_url" placeholder="например: burger.jpg" required>
                    <small>Поместите изображение в папку images/</small>
                </div>
                
                <button type="submit" name="add_menu" class="btn-primary">Добавить блюдо</button>
            </form>
        </div>
    </div>

    <script>
    function showAdminTab(tabName) {
        // Скрываем все вкладки
        document.querySelectorAll('.admin-tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Показываем выбранную вкладку
        document.getElementById('admin-' + tabName).classList.add('active');
        
        // Обновляем активную кнопку
        document.querySelectorAll('.admin-tab').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
    }
</script>

    <?php include 'footer.php'; ?>
</body>
</html>