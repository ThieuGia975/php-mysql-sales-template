
<?php

require_once '/var/www/src/config/admin-auth.php';

$pageTitle = 'Khách hàng';

$q = trim($_GET['q'] ?? '');

$like = '%' . $q . '%';

$s = $conn->prepare('
    SELECT
        c.CustomerID,
        c.CustomerName,
        c.Email,
        c.Phone,

        COUNT(o.OrderID) n,

        COALESCE(
            SUM(
                CASE
                    WHEN o.Status IN (
                        \'Completed\',
                        \'Delivered\'
                    )
                    THEN o.TotalAmount
                    ELSE 0
                END
            ),
            0
        ) total

    FROM customers c

    LEFT JOIN orders o
        ON o.CustomerID = c.CustomerID

    WHERE
        c.CustomerName LIKE ?
        OR c.Email LIKE ?

    GROUP BY c.CustomerID

    ORDER BY c.CustomerID DESC

    LIMIT 200
');

/* Truyen tham so tim kiem */

$s->bind_param(
    'ss',
    $like,
    $like
);

/* Thuc thi cau truy van */

$s->execute();

$rows = $s->get_result();

require '/var/www/src/includes/admin/header.php';
require '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <!-- Tieu de trang -->

    <div class="admin-page-heading">

        <h1>Khách hàng</h1>

    </div>

    <section class="admin-panel">

        <form class="d-flex gap-2 mb-3">

            <input
                class="form-control"
                name="q"
                value="<?= e($q) ?>"
                placeholder="Tên hoặc email"
            >

            <button class="ds-button">
                Tìm kiếm
            </button>

        </form>

        <div class="table-responsive">

            <table class="table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Mã</th>

                        <th>Họ tên</th>

                        <th>Email</th>

                        <th>Điện thoại</th>

                        <th>Đơn hàng</th>

                        <th>Giá trị đã giao</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ma khach hang -->

                            <td>
                                <?= e($r['CustomerID']) ?>
                            </td>

                            <!-- Ho va ten -->

                            <td>
                                <?= e($r['CustomerName']) ?>
                            </td>

                            <!-- Dia chi Email -->

                            <td>
                                <?= e($r['Email']) ?>
                            </td>

                            <!-- So dien thoai -->

                            <td>
                                <?= e($r['Phone']) ?>
                            </td>

                            <!-- Tong so don hang -->

                            <td>
                                <?= e($r['n']) ?>
                            </td>

                            <!-- Tong gia tri don hang da giao -->

                            <td>
                                <?= money($r['total']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>


<?php

require '/var/www/src/includes/admin/footer.php';

?>
