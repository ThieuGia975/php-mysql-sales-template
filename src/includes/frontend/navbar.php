
<?php
require_once __DIR__ . '/../../config/app.php';

$cartCount = array_sum($_SESSION['cart'] ?? []);
$logged = !empty($_SESSION['customer_id']);
$customerName = $_SESSION['customer_name'] ?? '';
?>

<header class="site-header">
    <nav class="site-nav container">

        <a class="brand-mark" href="/">
            <span>Sales Management</span>
        </a>

        <button class="mobile-nav-toggle"
                type="button"
                aria-label="Mở menu"
                aria-expanded="false"
                data-nav-toggle>
            ☰
        </button>

        <div class="site-nav-links" data-nav-menu>

            <a href="/">Trang chủ</a>

            <a href="/products.php">Sản phẩm</a>

            <?php if ($logged): ?>

                <a href="/wishlist.php">Yêu thích</a>

                <a href="/orders.php">Đơn hàng</a>

            <?php endif; ?>

            <a href="/cart.php">
                Giỏ hàng
                <span class="cart-count">
                    <?= (int)$cartCount ?>
                </span>
            </a>

        </div>

        <div class="site-nav-account">

            <?php if ($logged): ?>

                <span class="nav-greeting">
                    Xin chào, <a href="/account.php"><?= e($customerName) ?></a>
                </span>

                <a class="nav-pill" href="/logout.php">
                    Đăng xuất
                </a>

            <?php else: ?>

                <a class="nav-login" href="/login.php">
                    Đăng nhập
                </a>

                <a class="nav-pill" href="/register.php">
                    Tạo tài khoản
                </a>

            <?php endif; ?>

        </div>

    </nav>
</header>
