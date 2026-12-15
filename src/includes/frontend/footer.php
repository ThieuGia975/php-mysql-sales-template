<footer class="site-footer">

    <div class="footer-main">
        <div>
            <a class="brand-mark brand-light" href="/">
                <span>Sales Management</span>
            </a>

            <p>
                Mua sắm tinh giản. Trải nghiệm thuận tiện.
            </p>
        </div>

        <div>
            <strong>Khám phá</strong>

            <a href="/products.php">Sản phẩm</a>

            <a href="/cart.php">Giỏ hàng</a>

            <a href="/wishlist.php">Yêu thích</a>
        </div>

        <div>
            <strong>Hỗ trợ</strong>

            <a href="/orders.php">Đơn hàng</a>

            <a href="mailto:support@example.com">
                support@example.com
            </a>

            <span>Thứ 2 – Chủ nhật</span>
        </div>

    </div>

    <div class="footer-bottom">

        <span>
            © <?= date('Y') ?> Sales Management.
        </span>

        <span>
            Tối giản · Thuận tiện ·
            Bảo mật · Tiện lợi
        </span>

    </div>

</footer>

<div class="chat-assistant">

    <button
        class="chat-launcher"
        type="button"
        data-chat-toggle
        aria-label="Mở trợ lý"
    >
        ✦
    </button>

    <section class="chat-panel" data-chat-panel>

        <div class="chat-panel-head">

            <strong>Trợ lý mua sắm</strong>

            <span>Trả lời nhanh · Demo</span>

        </div>

        <p class="muted small">
            Xin chào! Bạn cần hỗ trợ nội dung nào?
        </p>

        <button
            type="button"
            data-chat-question="Bạn chọn sản phẩm, thêm vào giỏ hàng và tiến hành đặt hàng ở trang Giỏ hàng."
        >
            Cách đặt hàng
        </button>

        <button
            type="button"
            data-chat-question="Đăng nhập và mở mục Đơn hàng để theo dõi trạng thái đơn hàng."
        >
            Theo dõi đơn hàng
        </button>

        <button
            type="button"
            data-chat-question="WELCOME10 là mã khuyến mãi mẫu trong cơ sở dữ liệu. Chức năng áp dụng mã tại thanh toán chưa được tích hợp."
        >
            Mã ưu đãi
        </button>

        <div class="chat-answer" data-chat-answer>
            Chọn một câu hỏi phía trên để xem hướng dẫn.
        </div>

    </section>

</div>

</body>
</html>
