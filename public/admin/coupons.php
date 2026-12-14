<?php

require_once '/var/www/src/config/admin-auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {

        /* Lay du lieu tu form */

        $code = strtoupper(trim($_POST['code'] ?? ''));

        $type = $_POST['discount_type'] ?? 'percent';

        $value = (float) ($_POST['discount_value'] ?? 0);

        $minimum = (float) ($_POST['min_order'] ?? 0);

        $limit = (int) ($_POST['usage_limit'] ?? 0);

        $expiry = str_replace(
            'T',
            ' ',
            $_POST['expires_at'] ?? ''
        );

        /* Kiem tra tinh hop le cua du lieu */

        if (
            preg_match('/^[A-Z0-9_-]{3,40}$/', $code)
            && in_array($type, ['percent', 'fixed'], true)
            && $value > 0
            && ($type !== 'percent' || $value <= 100)
            && $minimum >= 0
        ) {

            /* Luu ma giam gia vao co so du lieu */

            $st = $conn->prepare("
                INSERT INTO coupons (
                    Code,
                    DiscountType,
                    DiscountValue,
                    MinOrderAmount,
                    UsageLimit,
                    ExpiresAt,
                    IsActive
                )
                VALUES (
                    ?,
                    ?,
                    ?,
                    ?,
                    NULLIF(?, 0),
                    NULLIF(?, ''),
                    1
                )
            ");

            $st->bind_param(
                'ssddis',
                $code,
                $type,
                $value,
                $minimum,
                $limit,
                $expiry
            );

            $st->execute();

        }

    }

    elseif ($action === 'toggle') {

        /* Lay ma dinh danh coupon */

        $id = (int) ($_POST['coupon_id'] ?? 0);

        /* Thay doi trang thai hoat dong */

        $st = $conn->prepare("
            UPDATE coupons
            SET IsActive = 1 - IsActive
            WHERE CouponID = ?
        ");

        $st->bind_param('i', $id);

        $st->execute();

    }

}

$rows = $conn->query("
    SELECT *
    FROM coupons
    ORDER BY CouponID DESC
")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Mã giảm giá';

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <!-- Tieu de trang -->

    <div class="admin-page-heading">

        <div>

            <span class="eyebrow">
                KHUYẾN MÃI
            </span>

            <h1>Mã giảm giá.</h1>

            <p>
                Tạo mã ưu đãi và kiểm soát lượt sử dụng.
            </p>

        </div>

    </div>

    <section class="admin-panel mb-4">

        <h2 class="h5">Tạo mã mới</h2>

        <form method="post" class="report-filter">

            <!-- Bao mat CSRF -->

            <?= csrf_field() ?>

            <!-- Xac dinh thao tac tao ma -->

            <input
                type="hidden"
                name="action"
                value="create"
            >

            <!-- Ma giam gia -->

            <label>

                Mã

                <input
                    name="code"
                    maxlength="40"
                    required
                    placeholder="SUMMER15"
                >

            </label>

            <!-- Loai giam gia -->

            <label>

                Loại

                <select
                    name="discount_type"
                    class="form-select"
                >

                    <option value="percent">
                        Phần trăm (%)
                    </option>

                    <option value="fixed">
                        Số tiền (₫)
                    </option>

                </select>

            </label>

            <!-- Gia tri giam gia -->

            <label>

                Giá trị

                <input
                    type="number"
                    name="discount_value"
                    min="1"
                    step="0.01"
                    required
                >

            </label>

            <!-- Gia tri don hang toi thieu -->

            <label>

                Đơn tối thiểu

                <input
                    type="number"
                    name="min_order"
                    min="0"
                    step="1000"
                    value="0"
                >

            </label>

            <!-- Gioi han luot su dung -->

            <label>

                Giới hạn lượt dùng

                <input
                    type="number"
                    name="usage_limit"
                    min="0"
                    value="0"
                >

            </label>

            <!-- Thoi gian het han -->

            <label>

                Hết hạn

                <input
                    type="datetime-local"
                    name="expires_at"
                >

            </label>

            <!-- Nut tao ma giam gia -->

            <button class="ds-button">
                Tạo mã
            </button>

        </form>

        <!-- Huong dan gioi han luot su dung -->

        <small class="muted">
            Giới hạn lượt dùng = 0 nghĩa là không giới hạn.
        </small>

    </section>

    <section class="admin-panel">

        <div class="table-responsive">

            <table class="table ds-table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Mã</th>

                        <th>Giảm giá</th>

                        <th>Đơn tối thiểu</th>

                        <th>Đã dùng</th>

                        <th>Hết hạn</th>

                        <th>Trạng thái</th>

                        <th></th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ma va mo ta khuyen mai -->

                            <td>

                                <strong>
                                    <?= e($r['Code']) ?>
                                </strong>

                                <br>

                                <small class="muted">
                                    <?= e($r['Description']) ?>
                                </small>

                            </td>

                            <!-- Gia tri giam gia -->

                            <td>

                                <?= e(
                                    $r['DiscountType'] === 'percent'
                                        ? $r['DiscountValue'] . '%'
                                        : money($r['DiscountValue'])
                                ) ?>

                            </td>

                            <!-- Gia tri don hang toi thieu -->

                            <td>

                                <?= money($r['MinOrderAmount']) ?>

                            </td>

                            <!-- So luot da su dung -->

                            <td>

                                <?= (int) $r['UsedCount'] ?>

                                /

                                <?= $r['UsageLimit'] === null
                                    ? '∞'
                                    : (int) $r['UsageLimit'] ?>

                            </td>

                            <!-- Thoi gian het han -->

                            <td>

                                <?= e(
                                    $r['ExpiresAt']
                                    ?? 'Không giới hạn'
                                ) ?>

                            </td>

                            <!-- Trang thai hoat dong -->

                            <td>

                                <?= $r['IsActive']
                                    ? 'Đang bật'
                                    : 'Đã tắt' ?>

                            </td>

                            <td>

                                <form method="post">

                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="toggle"
                                    >

                                    <input
                                        type="hidden"
                                        name="coupon_id"
                                        value="<?= (int) $r['CouponID'] ?>"
                                    >


                                    <button class="btn btn-sm btn-outline-secondary">

                                        <?= $r['IsActive']
                                            ? 'Tắt'
                                            : 'Bật' ?>

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php

require_once '/var/www/src/includes/admin/footer.php';

?>
