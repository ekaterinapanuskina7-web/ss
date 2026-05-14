<?php
require_once 'config.php';

// Получаем популярные блюда (первые 4 из меню)
$stmt = $pdo->query("SELECT * FROM menu WHERE available = 1 LIMIT 4");
$popular_dishes = $stmt->fetchAll();

// Получаем категории
$categories = [
    'Бургеры' => '🍔',
    'Пицца' => '🍕',
    'Паста' => '🍝',
    'Салаты' => '🥗',
    'Гарниры' => '🍟',
    'Напитки' => '🥤',
    'Десерты' => '🍰'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кафе "Хочу кушать" - Главная</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <header class="hero">
        <div class="hero-content">
            <h1>Добро пожаловать в кафе "Хочу кушать"</h1>
            <p>Вкусная еда для хорошего настроения! Готовим с любовью с 2010 года.</p>
            <div class="hero-buttons">
                <a href="menu.php" class="btn-primary btn-large">Посмотреть меню</a>
                <?php if(!isLoggedIn()): ?>
                    <a href="register.php" class="btn-secondary btn-large">Зарегистрироваться</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <section class="categories">
        <div class="container">
            <h2>Наши категории</h2>
            <div class="category-grid">
                <?php foreach($categories as $category => $emoji): ?>
                <a href="menu.php?category=<?php echo urlencode($category); ?>" class="category-card">
                    <span class="category-icon"><?php echo $emoji; ?></span>
                    <h3><?php echo $category; ?></h3>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="popular-dishes">
        <div class="container">
            <h2>Популярные блюда</h2>
            <div class="dishes-grid">
                <?php foreach($popular_dishes as $dish): ?>
                <div class="dish-card">
                    <div class="dish-image">
                        <img src="images/<?php echo htmlspecialchars($dish['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($dish['name']); ?>"
                             onerror="this.src='https://via.placeholder.com/300x200?text=Блюдо'">
                    </div>
                    <div class="dish-info">
                        <h3><?php echo htmlspecialchars($dish['name']); ?></h3>
                        <p><?php echo htmlspecialchars($dish['description']); ?></p>
                        <div class="dish-footer">
                            <span class="price"><?php echo number_format($dish['price'], 0, '', ' '); ?> ₽</span>
                            <?php if(isLoggedIn()): ?>
                                <form action="add_to_cart.php" method="POST">
                                    <input type="hidden" name="menu_id" value="<?php echo $dish['id']; ?>">
                                    <button type="submit" class="btn-add-small">В корзину</button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="btn-add-small">В корзину</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align: center;">
                <a href="menu.php" class="btn-outline btn-large">Смотреть всё меню</a>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
</body>
</html>