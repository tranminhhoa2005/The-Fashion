<?php 
include 'config/db.php';
include 'includes/header.php';

if (!isset($_GET['id'])) { 
    echo "<script>window.location='index.php';</script>"; 
    exit(); 
}

$order_id = intval($_GET['id']);
$order = $conn->query("SELECT * FROM orders WHERE id = $order_id")->fetch_assoc();

if (!$order) {
    echo "<script>alert('Đơn hàng không tồn tại!'); window.location='index.php';</script>";
    exit();
}

// --- CẤU HÌNH TÀI KHOẢN NGÂN HÀNG (SỬA LẠI CHO ĐÚNG CỦA BẠN) ---
$bank_id = "MB";        // Mã ngân hàng (VD: MB, VCB, BIDV, TCB, ACB...)
$account_no = "0947036422";  // Số tài khoản
$account_name = "TRAN MINH HOA"; // Tên chủ tài khoản

$template = "compact2"; // Kiểu dáng QR
$amount = intval($order['total_price']);
$content = "THANHTOAN DON " . $order_id; 

// Tạo Link QR (Dùng urlencode để xử lý khoảng trắng, tránh lỗi ảnh)
$qr_url = "https://img.vietqr.io/image/" . $bank_id . "-" . $account_no . "-" . $template . ".png" .
          "?amount=" . $amount .
          "&addInfo=" . urlencode($content) .
          "&accountName=" . urlencode($account_name);
?>

<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="card-header text-white py-3" style="background: linear-gradient(90deg, #ff9a9e 0%, #ff6b6b 100%);">
                    <h4 class="mb-0 fw-bold">Thanh toán QR Code 🎀</h4>
                </div>
                <div class="card-body p-4 bg-white">
                    <p class="text-muted mb-3">Quét mã để thanh toán cho đơn hàng <strong class="text-danger">#<?php echo $order_id; ?></strong></p>
                    
                    <div class="position-relative d-inline-block">
                        <img src="<?php echo $qr_url; ?>" class="img-fluid border border-2 border-pink rounded-3 mb-3 shadow-sm" style="max-width: 100%; width: 350px;">
                        <div class="spinner-border text-danger position-absolute top-50 start-50 translate-middle" role="status" style="z-index: -1;"></div>
                    </div>
                    
                    <h3 class="text-danger fw-bold my-2"><?php echo number_format($amount); ?>đ</h3>
                    <p class="small text-muted fst-italic mb-3">Nội dung: <strong><?php echo $content; ?></strong></p>
                    
                    <div class="alert alert-warning small text-start">
                        <i class="fa fa-info-circle me-1"></i> <strong>Lưu ý:</strong>
                        <ul class="mb-0 ps-3 mt-1">
                            <li>Vui lòng giữ nguyên nội dung chuyển khoản.</li>
                            <li>Sau khi chuyển, ấn nút bên dưới để xác nhận.</li>
                        </ul>
                    </div>

                    <a href="index.php" class="btn btn-success rounded-pill px-5 w-100 fw-bold shadow-sm py-2 mb-2">
                        <i class="fa fa-check-circle me-2"></i> TÔI ĐÃ THANH TOÁN
                    </a>
                    <a href="index.php" class="btn btn-link text-muted text-decoration-none small">Thanh toán sau (Về trang chủ)</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>