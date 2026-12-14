<?php

require '/var/www/src/config/admin-auth.php';

$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    $qty = filter_var(
        $_POST['quantity'] ?? null,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 0,
                'max_range' => 2147483647
            ]
        ]
    );

    /* Kiem tra so luong hop le */

    if ($qty === false) {
        exit('Số lượng không hợp lệ');
    }

    $s = $conn->prepare('
        UPDATE products
        SET StockQuantity = ?
        WHERE ProductID = ?
    ');

    $s->bind_param(
        'ii',
        $qty,
        $id
    );

    $s->execute();

    /* Chuyen huong ve trang quan ly ton kho */

    redirect('/admin/inventory.php');

}

$s = $conn->prepare('
    SELECT
        ProductName,
        StockQuantity
    FROM
        products
    WHERE
        ProductID = ?
');

$s->bind_param('i', $id);

$s->execute();

$p = $s->get_result()->fetch_assoc();

if (!$p) {

    http_response_code(404);

    exit;

}

$pageTitle = 'Cập nhật tồn kho';

require '/var/www/src/includes/admin/header.php';
require '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <section class="admin-panel">

        <!-- Ten san pham -->

        <h1>
            <?= e($p['ProductName']) ?>
        </h1>

        <form method="post">

            <!-- Bao mat CSRF -->

            <?= csrf_field() ?>

            <!-- So luong ton kho thuc te -->

            <label>

                Số lượng thực tế

                <input
                    class="form-control"
                    type="number"
                    min="0"
                    name="quantity"
                    value="<?= e($p['StockQuantity']) ?>"
                    required
                >

            </label>

            <!-- Nut luu ton kho -->

            <button class="ds-button">
                Lưu tồn kho
            </button>

        </form>

    </section>

</main>

<?php

require '/var/www/src/includes/admin/footer.php';

?>
