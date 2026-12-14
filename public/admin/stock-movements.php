<?php

require '/var/www/src/config/admin-auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay du lieu tu form */

    $id = (int) ($_POST['product'] ?? 0);

    $type = $_POST['type'] ?? '';

    $qty = filter_var(
        $_POST['qty'] ?? null,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 1000000
            ]
        ]
    );

    $ref = trim($_POST['ref'] ?? '');

    $note = trim($_POST['note'] ?? '');

    if (
        !$qty
        || !in_array($type, ['in', 'out'], true)
        || !$ref
        || strlen($ref) > 100
        || strlen($note) > 500
    ) {

        $error = 'Thông tin phiếu không hợp lệ.';

    } else {

        try {

            $conn->begin_transaction();

            $s = $conn->prepare('
                SELECT
                    StockQuantity
                FROM
                    products
                WHERE
                    ProductID = ?
                FOR UPDATE
            ');

            $s->bind_param('i', $id);

            $s->execute();

            $p = $s->get_result()->fetch_assoc();

            /* Kiem tra san pham ton tai */

            if (!$p) {

                throw new RuntimeException(
                    'Sản phẩm không tồn tại'
                );

            }

            /* So luong truoc khi cap nhat */

            $before = (int) $p['StockQuantity'];

            /* Xac dinh so luong nhap hoac xuat */

            $delta = $type === 'in'
                ? $qty
                : -$qty;

            /* So luong sau khi cap nhat */

            $after = $before + $delta;

            /* Kiem tra so luong ton kho hop le */

            if (
                $after < 0
                || $after > 2147483647
            ) {

                throw new RuntimeException(
                    'Số lượng tồn không hợp lệ'
                );

            }

            $s = $conn->prepare('
                UPDATE products
                SET StockQuantity = ?
                WHERE ProductID = ?
            ');

            $s->bind_param(
                'ii',
                $after,
                $id
            );

            $s->execute();

            $actor = $role . ':' . (
                $_SESSION['admin_id']
                ?? $_SESSION['staff_id']
            );

            $s = $conn->prepare('
                INSERT INTO stock_movements (
                    ProductID,
                    MovementType,
                    QuantityDelta,
                    BeforeQty,
                    AfterQty,
                    ReferenceCode,
                    Note,
                    Actor
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');

            $s->bind_param(
                'isiiisss',
                $id,
                $type,
                $delta,
                $before,
                $after,
                $ref,
                $note,
                $actor
            );

            $s->execute();

            $conn->commit();

            /* Chuyen huong sau khi lap phieu thanh cong */

            redirect('/admin/stock-movements.php?saved=1');

        }

        catch (Throwable $ex) {

            $conn->rollback();

            $error = 'Không thể ghi phiếu. Kiểm tra tồn kho và dữ liệu.';

        }

    }

}

$products = $conn->query('
    SELECT
        ProductID,
        ProductName,
        StockQuantity
    FROM
        products
    ORDER BY
        ProductName
')->fetch_all(MYSQLI_ASSOC);

$rows = $conn->query('
    SELECT
        m.*,
        p.ProductName

    FROM stock_movements m

    LEFT JOIN products p
        ON p.ProductID = m.ProductID

    ORDER BY MovementID DESC

    LIMIT 200
')->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Nhập xuất kho';

require '/var/www/src/includes/admin/header.php';
require '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <h1>Nhập / xuất kho</h1>

    <!-- Thong bao loi -->

    <?php if ($error): ?>

        <p class="alert alert-danger">

            <?= e($error) ?>

        </p>

    <?php endif; ?>

    <!-- Thong bao lap phieu thanh cong -->

    <?php if (isset($_GET['saved'])): ?>

        <p class="alert alert-success">

            Đã ghi phiếu và cập nhật tồn kho.

        </p>

    <?php endif; ?>

    <section class="admin-panel mb-4">

        <h2>Lập phiếu kho</h2>

        <form method="post" class="row g-3">

            <!-- Bao mat CSRF -->

            <?= csrf_field() ?>

            <label class="col-md-6">

                Sản phẩm

                <select
                    name="product"
                    class="form-select"
                    required
                >

                    <?php foreach ($products as $p): ?>

                        <option value="<?= e($p['ProductID']) ?>">

                            <?= e($p['ProductName']) ?>

                            (tồn <?= e($p['StockQuantity']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </label>

            <label class="col-md-3">

                Loại phiếu

                <select
                    name="type"
                    class="form-select"
                >

                    <option value="in">
                        Nhập kho
                    </option>

                    <option value="out">
                        Xuất kho ngoài đơn bán
                    </option>

                </select>

            </label>

            <label class="col-md-3">

                Số lượng

                <input
                    name="qty"
                    type="number"
                    min="1"
                    max="1000000"
                    required
                    class="form-control"
                >

            </label>

            <label class="col-md-6">

                Mã chứng từ

                <input
                    name="ref"
                    required
                    maxlength="100"
                    class="form-control"
                >

            </label>

            <label class="col-md-6">

                Ghi chú / nhà cung cấp

                <input
                    name="note"
                    maxlength="500"
                    class="form-control"
                >

            </label>

            <!-- Canh bao tranh tru ton kho hai lan -->

            <p>
                Không lập phiếu xuất cho đơn bán đã tự trừ tồn kho.
            </p>

            <!-- Nut ghi phieu kho -->

            <div>

                <button class="btn btn-primary">
                    Ghi phiếu
                </button>

            </div>

        </form>

    </section>

    <section class="admin-panel">

        <h2>Lịch sử phiếu kho</h2>

        <div class="table-responsive">

            <table class="table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Mã phiếu</th>

                        <th>Sản phẩm</th>

                        <th>Biến động</th>

                        <th>Trước</th>

                        <th>Sau</th>

                        <th>Chứng từ</th>

                        <th>Người lập</th>

                        <th>Ngày</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <?php foreach ([

                                'MovementID',

                                'ProductName',

                                'QuantityDelta',

                                'BeforeQty',

                                'AfterQty',

                                'ReferenceCode',

                                'Actor',

                                'CreatedAt'

                            ] as $k): ?>

                                <td>

                                    <?= e($r[$k]) ?>

                                </td>

                            <?php endforeach; ?>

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
