<?php

require_once '/var/www/src/config/app.php';

$pageTitle = 'Hỗ trợ mua hàng';

require '/var/www/src/includes/frontend/header.php';
require '/var/www/src/includes/frontend/navbar.php';

?>

<main class="page-shell">

    <h1>Hỗ trợ mua hàng.</h1>

    <section class="admin-panel">

        <h2>Thông tin cần biết</h2>


        <!-- Danh sach cau hoi thuong gap -->

        <?php foreach ([

            'Thanh toán' =>
                'Hệ thống demo hỗ trợ thanh toán khi nhận hàng (COD).',

            'Theo dõi đơn' =>
                'Đăng nhập và mở Đơn hàng của tôi để xem trạng thái.',

            'Đổi trả' =>
                'Mở chi tiết đơn đã hoàn tất để gửi yêu cầu đổi trả.',

            'Tài khoản' =>
                'Cập nhật thông tin và đổi mật khẩu trong hồ sơ cá nhân.'

        ] as $q => $a): ?>


            <!-- Hien thi cau hoi va cau tra loi -->

            <details class="p-3 border-bottom">

                <summary>
                    <?= e($q) ?>
                </summary>

                <p>
                    <?= e($a) ?>
                </p>

            </details>

        <?php endforeach; ?>


        <!-- Lien ket den trang don hang -->

        <a class="ds-button mt-3" href="/orders.php">
            Đơn hàng của tôi
        </a>

    </section>

</main>


<?php

require '/var/www/src/includes/frontend/footer.php';

?>
