<?php

require_once '/var/www/src/config/order-tools.php';
require_once '/var/www/src/config/database.php';

require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    exit;

}

/* Kiem tra bao mat CSRF */

verify_csrf();

$id = (int) ($_POST['id'] ?? 0);

if (!owned_order($conn, $id)) {

    http_response_code(404);

    exit;

}

/* Lay thao tac cua khach hang */

$action = $_POST['action'] ?? '';

if ($action === 'rebuy') {

    $added = 0;

    /* Duyet danh sach san pham trong don hang */

    foreach (order_items($conn, $id) as $it) {

        $pid = (int) $it['ProductID'];

        /* Kiem tra san pham con hoat dong */

        if (!$it['IsActive']) {
            continue;
        }

        /* Lay so luong hien co trong gio hang */

        $old = (int) ($_SESSION['cart'][$pid] ?? 0);

        /* Tinh so luong san pham co the them */

        $n = min(
            (int) $it['Quantity'],
            max(
                0,
                (int) $it['StockQuantity'] - $old
            )
        );

        /* Them san pham vao gio hang */

        if ($n > 0) {

            $_SESSION['cart'][$pid] = $old + $n;

            $added += $n;

        }

    }

    /* Thong bao ket qua mua lai */

    flash(
        'order',
        $added
            ? 'Đã thêm sản phẩm còn hàng vào giỏ.'
            : 'Không có sản phẩm còn hàng để mua lại.'
    );

}

elseif ($action === 'cancel') {

    try {

        /* Bat dau giao dich co so du lieu */

        $conn->begin_transaction();

        $s = $conn->prepare("
            UPDATE orders
            SET Status = 'Cancelled'
            WHERE OrderID = ?
              AND CustomerID = ?
              AND Status = 'Pending'
        ");

        $s->bind_param(
            'ii',
            $id,
            $_SESSION['customer_id']
        );

        $s->execute();

        /* Kiem tra ket qua huy don hang */

        if ($s->affected_rows !== 1) {

            throw new Exception();

        }

        $u = $conn->prepare('
            UPDATE products
            SET StockQuantity = StockQuantity + ?
            WHERE ProductID = ?
        ');

        /* Duyet san pham trong don hang da huy */

        foreach (order_items($conn, $id) as $it) {

            $u->bind_param(
                'ii',
                $it['Quantity'],
                $it['ProductID']
            );

            $u->execute();

        }

        $conn->commit();

        /* Thong bao huy don thanh cong */

        flash(
            'order',
            'Đã hủy đơn hàng.'
        );

    }

    catch (Throwable $ex) {

        $conn->rollback();

        flash(
            'order',
            'Không thể hủy đơn hàng ở trạng thái hiện tại.'
        );

    }

}

redirect('/order-detail.php?id=' . $id);
