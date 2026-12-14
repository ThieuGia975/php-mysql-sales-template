<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

require_customer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay ma san pham */

    $id = (int) ($_POST['product_id'] ?? 0);

    if ($id > 0) {

        /* Kiem tra san pham da duoc luu hay chua */

        $s = $conn->prepare("
            SELECT
                WishlistID
            FROM
                wishlists
            WHERE
                CustomerID = ?
                AND ProductID = ?
        ");

        $s->bind_param(
            'ii',
            $_SESSION['customer_id'],
            $id
        );

        $s->execute();

        $row = $s->get_result()->fetch_assoc();

        if ($row) {

            $d = $conn->prepare("
                DELETE FROM
                    wishlists
                WHERE
                    WishlistID = ?
            ");

            $d->bind_param(
                'i',
                $row['WishlistID']
            );

            $d->execute();

        }

        else {

            $i = $conn->prepare("
                INSERT IGNORE INTO wishlists (
                    CustomerID,
                    ProductID
                )
                VALUES (?, ?)
            ");

            $i->bind_param(
                'ii',
                $_SESSION['customer_id'],
                $id
            );

            $i->execute();

        }

    }

    /* Chuyen huong ve trang san pham yeu thich */

    redirect('/wishlist.php');

}

$s = $conn->prepare("
    SELECT
        p.ProductID,
        p.ProductName,
        p.Price,

        (
            SELECT ImageFile
            FROM product_images i
            WHERE i.ProductID = p.ProductID
            ORDER BY IsPrimary DESC
            LIMIT 1
        ) ImageFile

    FROM wishlists w

    JOIN products p
        ON p.ProductID = w.ProductID

    WHERE w.CustomerID = ?

    ORDER BY w.CreatedAt DESC
");

$s->bind_param(
    'i',
    $_SESSION['customer_id']
);

$s->execute();

$items = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Sản phẩm yêu thích';

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<main class="page-shell">

    <!-- Tieu de trang -->

    <div class="section-heading">

        <div>

            <span class="eyebrow">
                DÀNH RIÊNG CHO BẠN
            </span>

            <h1>Sản phẩm yêu thích.</h1>

            <p class="muted">
                Danh sách sản phẩm bạn đã lưu.
            </p>

        </div>

        <a class="text-link" href="/products.php">
            Tiếp tục khám phá →
        </a>

    </div>

    <?php if (!$items): ?>

        <div class="empty-state">
            Bạn chưa lưu sản phẩm nào.
        </div>

    <?php else: ?>

        <div class="product-grid">

            <?php foreach ($items as $p): ?>

                <article class="product-card">

                    <!-- Hinh anh san pham -->

                    <a
                        class="product-image"
                        href="/product-detail.php?id=<?= (int) $p['ProductID'] ?>"
                    >

                        <?php if ($p['ImageFile']): ?>

                            <img
                                src="/uploads/products/<?= rawurlencode($p['ImageFile']) ?>"
                                alt="<?= e($p['ProductName']) ?>"
                            >

                        <?php endif; ?>

                    </a>

                    <!-- Thong tin san pham -->

                    <div class="product-info">

                        <!-- Ten san pham -->

                        <h3>
                            <?= e($p['ProductName']) ?>
                        </h3>

                        <!-- Gia san pham -->

                        <strong>
                            <?= money($p['Price']) ?>
                        </strong>

                        <!-- Thao tac san pham -->

                        <div class="product-bottom">

                            <a href="/product-detail.php?id=<?= (int) $p['ProductID'] ?>">
                                Xem sản phẩm
                            </a>

                            <!-- Form xoa san pham yeu thich -->

                            <form method="post">

                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int) $p['ProductID'] ?>"
                                >

                                <button class="text-button">
                                    Bỏ lưu
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

?>
