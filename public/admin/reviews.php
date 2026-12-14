<?php

require_once '/var/www/src/config/admin-auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay ma danh gia */

    $id = (int) ($_POST['review_id'] ?? 0);

    /* Cap nhat trang thai hien thi danh gia */

    $st = $conn->prepare("
        UPDATE reviews
        SET IsApproved = 1 - IsApproved
        WHERE ReviewID = ?
    ");

    $st->bind_param('i', $id);

    $st->execute();

}

$rows = $conn->query("
    SELECT
        r.*,
        p.ProductName,
        c.CustomerName

    FROM reviews r

    JOIN products p
        ON p.ProductID = r.ProductID

    JOIN customers c
        ON c.CustomerID = r.CustomerID

    ORDER BY r.CreatedAt DESC

")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Đánh giá sản phẩm';

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <!-- Tieu de trang -->

    <div class="admin-page-heading">

        <div>

            <span class="eyebrow">
                PHẢN HỒI KHÁCH HÀNG
            </span>

            <h1>Đánh giá sản phẩm.</h1>

            <p>
                Ẩn hoặc hiển thị đánh giá trên cửa hàng.
            </p>

        </div>

    </div>

    <section class="admin-panel">

        <div class="table-responsive">

            <table class="table ds-table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Sản phẩm</th>

                        <th>Khách hàng</th>

                        <th>Điểm</th>

                        <th>Nội dung</th>

                        <th>Ngày</th>

                        <th>Hiển thị</th>

                        <th></th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ten san pham -->

                            <td>
                                <?= e($r['ProductName']) ?>
                            </td>

                            <!-- Ten khach hang -->

                            <td>
                                <?= e($r['CustomerName']) ?>
                            </td>

                            <!-- Diem danh gia -->

                            <td>
                                <?= (int) $r['Rating'] ?>/5
                            </td>

                            <!-- Noi dung danh gia -->

                            <td>

                                <?= e($r['ReviewTitle']) ?>

                                <br>

                                <?= e($r['ReviewContent']) ?>

                            </td>

                            <!-- Ngay danh gia -->

                            <td>
                                <?= e($r['CreatedAt']) ?>
                            </td>

                            <!-- Trang thai hien thi -->

                            <td>

                                <?= $r['IsApproved']
                                    ? 'Có'
                                    : 'Không' ?>

                            </td>

                            <td>

                                <form method="post">

                                    <!-- Bao mat CSRF -->

                                    <?= csrf_field() ?>

                                    <!-- Ma danh gia -->

                                    <input
                                        type="hidden"
                                        name="review_id"
                                        value="<?= (int) $r['ReviewID'] ?>"
                                    >

                                    <!-- Nut thay doi trang thai -->

                                    <button class="btn btn-sm btn-outline-secondary">

                                        <?= $r['IsApproved']
                                            ? 'Ẩn'
                                            : 'Hiện' ?>

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$rows): ?>

                        <tr>

                            <td
                                colspan="7"
                                class="text-center muted"
                            >
                                Chưa có đánh giá.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php

require_once '/var/www/src/includes/admin/footer.php';

?>
