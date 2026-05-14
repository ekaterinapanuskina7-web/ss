<?php
require_once 'config.php';

// Получаем все блюда из меню
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT * FROM menu WHERE available = 1";
$params = [];

if($category_filter) {
    $sql .= " AND category = ?";
    $params[] = $category_filter;
}

if($search_query) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$sql .= " ORDER BY category, name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$menu_items = $stmt->fetchAll();

// Группируем по категориям
$grouped_menu = [];
foreach($menu_items as $item) {
    $grouped_menu[$item['category']][] = $item;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Меню - Хочу кушать</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container menu-page">
        <h1 class="page-title">Наше меню</h1>
        
        <div class="menu-filters">
            <form method="GET" style="display: flex; gap: 10px; width: 100%; max-width: 500px; margin: 0 auto;">
                <input type="text" name="search" placeholder="Поиск блюд..." value="<?php echo htmlspecialchars($search_query); ?>" 
                       style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                <button type="submit" class="btn-primary">Найти</button>
            </form>
        </div>
        
        <div class="menu-filters">
            <a href="menu.php" class="filter-btn <?php echo !$category_filter ? 'active' : ''; ?>">Все</a>
            <?php
            $categories = $pdo->query("SELECT DISTINCT category FROM menu WHERE available = 1")->fetchAll();
            foreach($categories as $cat):
            ?>
            <a href="menu.php?category=<?php echo urlencode($cat['category']); ?>" 
               class="filter-btn <?php echo $category_filter == $cat['category'] ? 'active' : ''; ?>">
                <?php echo htmlspecialchars($cat['category']); ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if(empty($menu_items)): ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">😕</div>
                <h2>Ничего не найдено</h2>
                <p>Попробуйте изменить параметры поиска</p>
                <a href="menu.php" class="btn-primary">Сбросить фильтры</a>
            </div>
        <?php else: ?>
            <?php foreach($grouped_menu as $category => $items): ?>
            <div class="menu-category">
                <h2 class="category-title"><?php echo htmlspecialchars($category); ?></h2>
                <div class="menu-grid">
                    <?php foreach($items as $item): ?>
                    <div class="menu-item">
                        <div class="menu-item-image">
                            <img src="images/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.src='https://via.placeholder.com/350x200?text=<?php echo urlencode($item['name']); ?>'">
                        </div>
                        <div class="menu-item-content">
                            <div class="menu-item-header">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <span class="menu-item-category"><?php echo htmlspecialchars($item['category']); ?></span>
                            </div>
                            <p class="menu-item-description"><?php echo htmlspecialchars($item['description']); ?></p>
                            <div class="menu-item-footer">
                                <span class="price"><?php echo number_format($item['price'], 0, '', ' '); ?> ₽</span>
                                <?php if(isLoggedIn()): ?>
                                    <form action="add_to_cart.php" method="POST">
                                        <input type="hidden" name="menu_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn-add-small">В корзину</button>
                                    </form>
                                <?php else: ?>
                                    <a href="login.php" class="btn-add-small">Войдите чтобы заказать</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>