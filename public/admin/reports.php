<?php

require_once '/var/www/src/config/admin-auth.php';

$from = $_GET['from'] ?? date('Y-m-01');

$to = $_GET['to'] ?? date('Y-m-d');

if (
    isset($_GET['export'])
    && $_GET['export'] === 'csv'
) {

    /* Kiem tra dinh dang ngay */

    if (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)
        || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)
    ) {

        http_response_code(400);

        exit('Ngày không hợp lệ');

    }

    $st = $conn->prepare("
        SELECT
            o.OrderID,
            o.OrderDate,
            c.CustomerName,
            c.Email,
            o.TotalAmount,
            o.Status

        FROM orders o

        JOIN customers c
            ON c.CustomerID = o.CustomerID

        WHERE DATE(o.OrderDate) BETWEEN ? AND ?

        ORDER BY o.OrderDate DESC
    ");

    $st->bind_param(
        'ss',
        $from,
        $to
    );

    $st->execute();

    $rs = $st->get_result();

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="apple-commerce-report.csv"'
    );

    /* Mo luong xuat du lieu */

    $out = fopen('php://output', 'w');


    /* Them UTF-8 BOM de ho tro tieng Viet trong Excel */

    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [

        'Mã đơn',

        'Ngày đặt',

        'Khách hàng',

        'Email',

        'Tổng tiền',

        'Trạng thái'

    ]);

    while ($r = $rs->fetch_assoc()) {

        fputcsv(
            $out,
            array_values($r)
        );

    }

    /* Dong luong va ket thuc xuat bao cao */

    fclose($out);

    exit;

}

$st = $conn->prepare("
    SELECT
        COUNT(*) n,

        COALESCE(
            SUM(TotalAmount),
            0
        ) revenue,

        COALESCE(
            AVG(TotalAmount),
            0
        ) avg_order

    FROM orders

    WHERE DATE(OrderDate) BETWEEN ? AND ?

      AND Status <> 'Cancelled'
");

$st->bind_param(
    'ss',
    $from,
    $to
);

$st->execute();

$sum = $st->get_result()->fetch_assoc();

$st = $conn->prepare("
    SELECT
        DATE(OrderDate) day,
        COUNT(*) n,
        SUM(TotalAmount) revenue

    FROM orders

    WHERE DATE(OrderDate) BETWEEN ? AND ?

      AND Status <> 'Cancelled'

    GROUP BY DATE(OrderDate)

    ORDER BY day DESC
");

$st->bind_param(
    'ss',
    $from,
    $to
);

$st->execute();

$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Báo cáo kinh doanh';

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <div class="admin-page-heading">

        <div>

            <span class="eyebrow">
                PHÂN TÍCH
            </span>

            <h1>Báo cáo kinh doanh.</h1>

            <p>
                Tổng hợp doanh thu theo khoảng thời gian.
            </p>

        </div>

        <!-- Nut in va luu bao cao PDF -->

        <button
            class="ds-button"
            onclick="window.print()"
        >
            In / Lưu PDF
        </button>

    </div>

    <form class="report-filter">

        <!-- Ngay bat dau -->

        <label>

            Từ ngày

            <input
                type="date"
                name="from"
                value="<?= e($from) ?>"
                required
            >

        </label>

        <!-- Ngay ket thuc -->

        <label>

            Đến ngày

            <input
                type="date"
                name="to"
                value="<?= e($to) ?>"
                required
            >

        </label>

        <!-- Nut loc du lieu -->

        <button class="ds-button">
            Lọc dữ liệu
        </button>

        <!-- Nut xuat bao cao CSV -->

        <a
            class="ds-button ds-button-secondary"
            href="?export=csv&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>"
        >
            Xuất Excel (CSV)
        </a>

    </form>

    <section class="metric-grid">

        <!-- Tong doanh thu -->

        <article class="metric-card">

            <span>
                Doanh thu
            </span>

            <strong>
                <?= money($sum['revenue']) ?>
            </strong>

        </article>

        <!-- Tong so don hang -->

        <article class="metric-card">

            <span>
                Đơn hàng
            </span>

            <strong>
                <?= (int) $sum['n'] ?>
            </strong>

        </article>

        <!-- Gia tri don hang trung binh -->

        <article class="metric-card">

            <span>
                Giá trị đơn trung bình
            </span>

            <strong>
                <?= money($sum['avg_order']) ?>
            </strong>

        </article>

    </section>

    <section class="admin-panel mt-4">

        <!-- Tieu de bao cao -->

        <div class="panel-heading">

            <h2>Chi tiết theo ngày</h2>

        </div>

        <div class="table-responsive">

            <table class="table ds-table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Ngày</th>

                        <th>Số đơn</th>

                        <th>Doanh thu</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ngay thong ke -->

                            <td>
                                <?= e($r['day']) ?>
                            </td>

                            <!-- So luong don hang -->

                            <td>
                                <?= (int) $r['n'] ?>
                            </td>

                            <!-- Doanh thu trong ngay -->

                            <td>
                                <?= money($r['revenue']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <!-- Thong bao khi khong co du lieu -->

                    <?php if (!$rows): ?>

                        <tr>

                            <td
                                colspan="3"
                                class="text-center muted"
                            >
                                Không có dữ liệu.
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
