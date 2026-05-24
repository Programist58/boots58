<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$profile_link = isset($_SESSION['user_id']) ? 'myprofile.php' : 'vhod.php';
$love_link    = isset($_SESSION['user_id']) ? 'love.php' : 'vhod.php';
$cart_link    = isset($_SESSION['user_id']) ? 'cart.php' : 'vhod.php';
?>

<header>
    <div class="header-container">
        <div class="logo">
            <a href="index.php">
                <img src="assets/img/kjuj.png" alt="Boot's Logo">
            </a>
        </div>
 
        <div class="search-wrapper">
            <form action="search.php" method="GET" class="search-bar">
                <input type="text" name="query" placeholder="Напишите что-то..." required>
                <button type="submit" class="search-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>
        </div>

        <div class="header-icons">
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="admin.php" class="icon-link" title="Админ-панель">
                    <img src="assets/img/admin_icon.png" alt="Admin" class="header-custom-icon">
                </a>
            <?php endif; ?>

            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'seller'): ?>
                <a href="seller.php" class="icon-link" title="Панель продавца">
                    <img src="assets/img/seller_icon.png" alt="Seller" class="header-custom-icon">
                </a>
            <?php endif; ?>

          <a href="<?php echo $profile_link; ?>" class="icon-link">
                <img src="assets/img/men.png" alt="Профиль" class="header-custom-icon">
            </a>

           <a href="<?php echo $love_link; ?>" class="icon-link">
            <img src="assets/img/like.png" alt="Избранное" class="header-custom-icon">
        </a>

            <a href="cart.php" class="icon-link">
            <img src="assets/img/basket.png" alt="Корзина" class="header-custom-icon">
        </a>
        </div>
    </div>
</header>
<link rel="stylesheet" href="assets/style.css">