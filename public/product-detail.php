<?php
require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';
//kiểm tra sản phẩm tồn tại
$productID = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($productID <= 0) {
    header('Location: /products.php');
    exit;
}

$sql = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Description,
        p.Unit,
        p.Price,
        p.StockQuantity,
        c.CategoryName,
        s.SupplierName

    FROM
        products p,
        categories c,
        suppliers s

    WHERE
        p.CategoryID = c.CategoryID
        AND p.SupplierID = s.SupplierID
        AND p.ProductID = ?
        AND p.IsActive = 1
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    'i',
    $productID
);

$stmt->execute();

$result = $stmt->get_result();

$product = $result->fetch_assoc();

$result->free();
$stmt->close();
//Xử lý thêm sản phẩm vào giỏ hàng
$cartMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    verify_csrf();

    $quantity = isset($_POST['quantity'])
        ? (int) $_POST['quantity']
        : 1;

    if ($quantity < 1) {
        $quantity = 1;
    }

    $stockQuantity = (int) $product['StockQuantity'];

    if ($stockQuantity <= 0) {

        $cartMessage = 'Sản phẩm hiện đã hết hàng.';

    } else {

        $currentQuantity =
            $_SESSION['cart'][$productID] ?? 0;

        $newQuantity =
            $currentQuantity + $quantity;

        if ($newQuantity > $stockQuantity) {
            $newQuantity = $stockQuantity;
        }

        $_SESSION['cart'][$productID] =
            $newQuantity;

        $cartMessage =
            'Đã thêm sản phẩm vào giỏ hàng.';
    }
}
//Truy vấn hình ảnh
if (!$product) {
    header('Location: /products.php');
    exit;
}

$sqlImages = "
    SELECT ImageFile, IsPrimary
    FROM product_images
    WHERE ProductID = ?
    ORDER BY IsPrimary DESC
";

$stmtImages = $conn->prepare($sqlImages);

$stmtImages->bind_param(
    'i',
    $productID
);

$stmtImages->execute();

$imageResult = $stmtImages->get_result();

$images = [];

while ($image = $imageResult->fetch_assoc()) {
    $images[] = $image;
}

$imageResult->free();
$stmtImages->close();
?>
<?php

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['submit_review'])) {
    if (empty($_SESSION['customer_id'])) { $_SESSION['redirect_after_login']=$_SERVER['REQUEST_URI']??'/'; header('Location: /login.php'); exit; }
    verify_csrf();
    $rating=max(1,min(5,(int)($_POST['rating']??5)));
    $reviewTitle=trim($_POST['review_title']??''); $reviewContent=trim($_POST['review_content']??'');
    $reviewStmt=$conn->prepare("INSERT INTO reviews(ProductID,CustomerID,Rating,ReviewTitle,ReviewContent) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE Rating=VALUES(Rating),ReviewTitle=VALUES(ReviewTitle),ReviewContent=VALUES(ReviewContent),IsApproved=1,CreatedAt=CURRENT_TIMESTAMP");
    $reviewStmt->bind_param('iisss',$productID,$_SESSION['customer_id'],$rating,$reviewTitle,$reviewContent);$reviewStmt->execute();
    header('Location: /product-detail.php?id='.$productID.'#reviews');exit;
}
$reviewStmt=$conn->prepare("SELECT r.Rating,r.ReviewTitle,r.ReviewContent,r.CreatedAt,c.CustomerName FROM reviews r JOIN customers c ON c.CustomerID=r.CustomerID WHERE r.ProductID=? AND r.IsApproved=1 ORDER BY r.CreatedAt DESC");
$reviewStmt->bind_param('i',$productID);$reviewStmt->execute();$reviews=$reviewStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$wishlisted=false;
if(!empty($_SESSION['customer_id'])){$w=$conn->prepare("SELECT WishlistID FROM wishlists WHERE CustomerID=? AND ProductID=?");$w->bind_param('ii',$_SESSION['customer_id'],$productID);$w->execute();$wishlisted=(bool)$w->get_result()->fetch_assoc();}
$relatedStmt=$conn->prepare("SELECT p.ProductID,p.ProductName,p.Price,(SELECT ImageFile FROM product_images i WHERE i.ProductID=p.ProductID AND i.IsPrimary=1 LIMIT 1) ImageFile FROM products p WHERE p.CategoryID=(SELECT CategoryID FROM products WHERE ProductID=?) AND p.ProductID<>? AND p.IsActive=1 ORDER BY p.ProductID DESC LIMIT 4");
$relatedStmt->bind_param('ii',$productID,$productID);$relatedStmt->execute();$relatedProducts=$relatedStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pageTitle=$product['ProductName'];
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-5">

    <div class="mb-4">

        <a
            href="/products.php"
            class="text-decoration-none"
        >
            &larr; Quay lại danh sách sản phẩm
        </a>

    </div>

    <div class="row g-5">

        <div class="col-lg-6">

            <?php if (!empty($images)): ?>

                <div
                    class="bg-light d-flex
                           align-items-center
                           justify-content-center
                           p-3 mb-3"
                    style="height: 420px;"
                >

                    <img
                        src="/uploads/products/<?=
                            htmlspecialchars(
                                $images[0]['ImageFile']
                            )
                        ?>"
                        alt="<?=
                            htmlspecialchars(
                                $product['ProductName']
                            )
                        ?>"
                        style="
                            width: 100%;
                            height: 100%;
                            object-fit: contain;
                        "
                    >

                </div>

                <?php if (count($images) > 1): ?>

                    <div class="row g-2">

                        <?php foreach ($images as $image): ?>

                            <div class="col-4">

                                <div
                                    class="border rounded
                                           bg-light
                                           d-flex
                                           align-items-center
                                           justify-content-center
                                           p-2"
                                    style="height: 120px;"
                                >

                                    <img
                                        src="/uploads/products/<?=
                                            htmlspecialchars(
                                                $image['ImageFile']
                                            )
                                        ?>"
                                        alt="<?=
                                            htmlspecialchars(
                                                $product['ProductName']
                                            )
                                        ?>"
                                        style="
                                            width: 100%;
                                            height: 100%;
                                            object-fit: contain;
                                        "
                                    >

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            <?php else: ?>

                <div
                    class="bg-light d-flex
                           align-items-center
                           justify-content-center
                           text-muted"
                    style="height: 420px;"
                >
                    Chưa có hình ảnh
                </div>

            <?php endif; ?>

        </div>

        <div class="col-lg-6">

            <p class="text-muted mb-2">
                <?=
                    htmlspecialchars(
                        $product['CategoryName']
                    )
                ?>
            </p>

            <h1 class="mb-3">
                <?=
                    htmlspecialchars(
                        $product['ProductName']
                    )
                ?>
            </h1>

            <p class="text-muted">
                Mã sản phẩm:
                <?=
                    htmlspecialchars(
                        $product['ProductCode']
                    )
                ?>
            </p>

            <p class="fs-3 fw-bold">
                <?=
                    number_format(
                        (float) $product['Price'],
                        0,
                        ',',
                        '.'
                    )
                ?> đ
            </p>

            <hr>

            <dl class="row">

                <dt class="col-sm-4">
                    Danh mục
                </dt>

                <dd class="col-sm-8">
                    <?=
                        htmlspecialchars(
                            $product['CategoryName']
                        )
                    ?>
                </dd>

                <dt class="col-sm-4">
                    Nhà cung cấp
                </dt>

                <dd class="col-sm-8">
                    <?=
                        htmlspecialchars(
                            $product['SupplierName']
                        )
                    ?>
                </dd>

                <dt class="col-sm-4">
                    Đơn vị tính
                </dt>

                <dd class="col-sm-8">
                    <?=
                        htmlspecialchars(
                            $product['Unit'] ?? ''
                        )
                    ?>
                </dd>

                <dt class="col-sm-4">
                    Tồn kho
                </dt>

                <dd class="col-sm-8">
                    <?= (int) $product['StockQuantity'] ?>
                </dd>

            </dl>
<!-- Giao diện thêm sp-->
            <?php if ($cartMessage !== ''): ?>

                <div class="alert alert-info">
                    <?= htmlspecialchars($cartMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ((int) $product['StockQuantity'] > 0): ?>

                <form method="post" class="mb-4">
                    <?= csrf_field() ?>

                    <div class="row g-3 align-items-end">

                        <div class="col-auto">

                            <label
                                for="quantity"
                                class="form-label"
                            >
                                Số lượng
                            </label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                value="1"
                                min="1"
                                max="<?= (int) $product['StockQuantity'] ?>"
                                style="width: 100px;"
                            >

                        </div>

                        <div class="col-auto">

                            <button
                                type="submit"
                                name="add_to_cart"
                                class="btn btn-primary"
                            >
                                Thêm vào giỏ hàng
                            </button>

                        </div>

                    </div>

                </form>

            <?php else: ?>

                <div class="alert alert-warning">
                    Sản phẩm hiện đã hết hàng.
                </div>

            <?php endif; ?>


            <?php if (!empty($_SESSION['customer_id'])): ?>
            <form method="post" action="/wishlist.php" class="mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int)$productID ?>">
                <button class="btn btn-outline-secondary" type="submit"><?= $wishlisted ? 'Đã lưu · Bỏ lưu yêu thích' : '♡ Lưu vào yêu thích' ?></button>
            </form>
            <?php else: ?>
            <a class="btn btn-outline-secondary mb-3" href="/login.php">♡ Đăng nhập để lưu yêu thích</a>
            <?php endif; ?>

<!-- Mô tả sản phẩm-->
            <?php if (!empty($product['Description'])): ?>

                <hr>

                <h5>Mô tả sản phẩm</h5>

                <p>
                    <?=
                        nl2br(
                            htmlspecialchars(
                                $product['Description']
                            )
                        )
                    ?>
                </p>

            <?php endif; ?>

        </div>

    </div>


<?php if(!empty($relatedProducts)): ?>
<section class="product-section"><div class="section-heading"><div><span class="eyebrow">KHÁM PHÁ THÊM</span><h2>Có thể bạn cũng thích.</h2></div></div><div class="product-grid"><?php foreach($relatedProducts as $rp): ?><article class="product-card"><a class="product-image" href="/product-detail.php?id=<?=(int)$rp['ProductID']?>"><?php if($rp['ImageFile']): ?><img loading="lazy" src="/uploads/products/<?=rawurlencode($rp['ImageFile'])?>" alt="<?=e($rp['ProductName'])?>"><?php endif; ?></a><div class="product-info"><h3><a href="/product-detail.php?id=<?=(int)$rp['ProductID']?>"><?=e($rp['ProductName'])?></a></h3><strong><?=money($rp['Price'])?></strong></div></article><?php endforeach; ?></div></section>
<?php endif; ?>
<section class="review-section page-shell" id="reviews">
 <div class="section-heading"><div><span class="eyebrow">CỘNG ĐỒNG</span><h2>Đánh giá sản phẩm.</h2><p class="muted"><?= count($reviews) ?> đánh giá</p></div></div>
 <?php if(!empty($_SESSION['customer_id'])): ?>
 <form method="post" class="review-form"><?= csrf_field() ?><input type="hidden" name="submit_review" value="1">
 <label>Đánh giá<select class="form-select" name="rating"><option value="5">★★★★★ — Rất hài lòng</option><option value="4">★★★★ — Hài lòng</option><option value="3">★★★ — Bình thường</option><option value="2">★★ — Chưa tốt</option><option value="1">★ — Không hài lòng</option></select></label>
 <label>Tiêu đề<input class="form-control" name="review_title" maxlength="160"></label><label>Nhận xét<textarea class="form-control" name="review_content" rows="3" maxlength="2000"></textarea></label><button class="ds-button">Gửi đánh giá</button></form>
 <?php else: ?><p class="muted">Đăng nhập để gửi đánh giá sản phẩm.</p><?php endif; ?>
 <div class="review-list"><?php foreach($reviews as $r): ?><article><div class="review-rating"><?= str_repeat('★',(int)$r['Rating']) ?><?= str_repeat('☆',5-(int)$r['Rating']) ?></div><strong><?= e($r['ReviewTitle'] ?: 'Đánh giá sản phẩm') ?></strong><p><?= nl2br(e($r['ReviewContent'])) ?></p><small class="muted"><?= e($r['CustomerName']) ?> · <?= e($r['CreatedAt']) ?></small></article><?php endforeach; ?><?php if(!$reviews): ?><p class="muted">Sản phẩm chưa có đánh giá.</p><?php endif; ?></div>
</section>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';