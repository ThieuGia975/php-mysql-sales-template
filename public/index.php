<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

$pageTitle = 'Sales Management — Mua sắm tinh giản';

$cats = $conn->query("
    SELECT
        CategoryID,
        CategoryName
    FROM
        categories
    ORDER BY
        CategoryName
")->fetch_all(MYSQLI_ASSOC);

$products = $conn->query("
    SELECT
        p.ProductID,
        p.ProductName,
        p.Price,
        p.StockQuantity,
        c.CategoryName,

        (
            SELECT ImageFile
            FROM product_images pi
            WHERE pi.ProductID = p.ProductID
            ORDER BY IsPrimary DESC, SortOrder
            LIMIT 1
        ) ImageFile,

        (
            SELECT ROUND(AVG(Rating), 1)
            FROM reviews r
            WHERE r.ProductID = p.ProductID
              AND r.IsApproved = 1
        ) AverageRating

    FROM products p

    JOIN categories c
        ON c.CategoryID = p.CategoryID

    WHERE p.IsActive = 1

    ORDER BY p.ProductID DESC

    LIMIT 8

")->fetch_all(MYSQLI_ASSOC);

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<main>

    <section class="store-intro">

        <div>

            <span class="eyebrow">
                COMMERCE STORE
            </span>

            <h1>
                Cửa hàng.
                <span>
                    Công nghệ cho mọi khoảnh khắc.
                </span>
            </h1>

        </div>

        <aside>

            <a href="/support.php">
                Cần trợ giúp mua sắm? →
            </a>

            <a href="/orders.php">
                Theo dõi đơn hàng →
            </a>

        </aside>

    </section>

    <section
        class="store-categories"
        aria-label="Danh mục"
    >

        <?php foreach ($cats as $c): ?>

            <?php

            $cid = (int) $c['CategoryID'];

            $im = $conn->query("
                SELECT
                    pi.ImageFile

                FROM product_images pi

                JOIN products p
                    ON p.ProductID = pi.ProductID

                WHERE p.CategoryID = $cid
                  AND p.IsActive = 1

                ORDER BY pi.IsPrimary DESC

                LIMIT 1

            ")->fetch_assoc();

            ?>

            <a href="/products.php?category=<?= $cid ?>">

                <?php if ($im): ?>

                    <img
                        src="/uploads/products/<?= rawurlencode($im['ImageFile']) ?>"
                        alt=""
                    >

                <?php else: ?>

                    <span class="category-fallback">
                        ◇
                    </span>

                <?php endif; ?>

                <strong>
                    <?= e($c['CategoryName']) ?>
                </strong>

            </a>

        <?php endforeach; ?>

    </section>

    <section class="store-banner">

        <div>

            <span class="eyebrow">
                KHÁM PHÁ NGAY
            </span>

            <h2>
                Thiết bị bạn yêu.
                <br>
                Trải nghiệm bạn chọn.
            </h2>

            <p>
                Khám phá bộ sưu tập công nghệ và phụ kiện.
            </p>

            <a class="ds-button" href="/products.php">
                Mua sắm ngay
            </a>

        </div>

        <?php if (!empty($products[0]['ImageFile'])): ?>

            <img
                src="/uploads/products/<?= rawurlencode($products[0]['ImageFile']) ?>"
                alt="<?= e($products[0]['ProductName']) ?>"
            >

        <?php endif; ?>

    </section>

    <section class="product-section" id="featured">

        <!-- Tieu de khu vuc san pham -->

        <div class="section-heading">

            <div>

                <span class="eyebrow">
                    ĐƯỢC QUAN TÂM
                </span>

                <h2>
                    Sản phẩm mới nhất.
                </h2>

                <p class="muted">
                    Những lựa chọn đáng cân nhắc cho công việc
                    và cuộc sống.
                </p>

            </div>

            <a class="text-link" href="/products.php">
                Xem tất cả sản phẩm →
            </a>

        </div>
        
        <!-- Kiem tra danh sach san pham -->

        <?php if (!$products): ?>

            <div class="empty-state">
                Chưa có sản phẩm.
                Hãy thêm sản phẩm trong trang quản trị.
            </div>

        <?php else: ?>

            <div class="product-grid">

                <?php foreach ($products as $p): ?>

                    <article class="product-card">

                        <!-- Hinh anh san pham -->

                        <a
                            class="product-image"
                            href="/product-detail.php?id=<?= (int) $p['ProductID'] ?>"
                        >

                            <?php if ($p['ImageFile']): ?>

                                <img
                                    loading="lazy"
                                    src="/uploads/products/<?= rawurlencode($p['ImageFile']) ?>"
                                    alt="<?= e($p['ProductName']) ?>"
                                >

                            <?php else: ?>

                                <span class="image-placeholder">
                                    Ảnh sản phẩm
                                </span>

                            <?php endif; ?>

                        </a>


                        <!-- Thong tin san pham -->

                        <div class="product-info">

                            <!-- Danh muc va danh gia -->

                            <div class="product-meta">

                                <span>
                                    <?= e($p['CategoryName']) ?>
                                </span>

                                <span>
                                    <?= $p['AverageRating']
                                        ? '★ ' . e($p['AverageRating'])
                                        : 'Chưa đánh giá' ?>
                                </span>

                            </div>


                            <!-- Ten san pham -->

                            <h3>

                                <a href="/product-detail.php?id=<?= (int) $p['ProductID'] ?>">

                                    <?= e($p['ProductName']) ?>

                                </a>

                            </h3>


                            <!-- Gia va lien ket chi tiet -->

                            <div class="product-bottom">

                                <strong>
                                    <?= money($p['Price']) ?>
                                </strong>

                                <a
                                    class="round-arrow"
                                    href="/product-detail.php?id=<?= (int) $p['ProductID'] ?>"
                                    aria-label="Xem sản phẩm"
                                >
                                    ↗
                                </a>

                            </div>


                            <!-- Trang thai ton kho -->

                            <small class="muted">

                                <?= (int) $p['StockQuantity'] > 0
                                    ? 'Còn hàng'
                                    : 'Tạm hết hàng' ?>

                            </small>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section class="service-band">

        <div>

            <span class="eyebrow">
                SALES MANAGEMENT
            </span>

            <h2>
                Mua sắm theo cách của bạn.
            </h2>

            <p>
                Quản lý đơn hàng, lưu sản phẩm yêu thích
                và theo dõi hành trình mua sắm trong
                tài khoản cá nhân.
            </p>

        </div>

        <a
            class="ds-button ds-button-light"
            href="<?= !empty($_SESSION['customer_id'])
                ? '/orders.php'
                : '/register.php' ?>"
        >

            <?= !empty($_SESSION['customer_id'])
                ? 'Đơn hàng của tôi'
                : 'Tạo tài khoản' ?> →

        </a>

    </section>

</main>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

?>
