<?php 
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy danh sách đơn hàng của user đó, sắp xếp mới nhất lên đầu
$sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<style>
    .order-card {
        border: none;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: 0.3s;
        border: 2px solid transparent;
    }
    .order-card:hover {
        transform: translateY(-5px);
        border-color: #ffe3e3;
    }
    .status-badge {
        padding: 5px 15px;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: bold;
    }
    .bg-pink-soft { background-color: #fff0f3; }
    .btn-pay-now {
        background: linear-gradient(45deg, #ff9a9e, #ff6b6b);
        color: white;
        border: none;
        font-weight: bold;
        box-shadow: 0 4px 10px rgba(255, 107, 107, 0.3);
    }
    .btn-pay-now:hover { color: white; transform: scale(1.05); }
</style>

<div class="container py-5" style="min-height: 600px;">
    <h3 class="text-center fw-bold mb-5" style="font-family: 'Pacifico', cursive; color: #ff85a2;">
        💖 Lịch sử mua sắm của tôi
    </h3>

    <?php if ($result->num_rows > 0): ?>
        <div class="row">
            <div class="col-md-10 offset-md-1">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="card order-card mb-4 overflow-hidden">
                        <div class="card-header bg-white border-bottom border-pink-soft p-3 d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="text-dark">Đơn hàng #<?php echo $row['id']; ?></strong>
                                <span class="text-muted small ms-2">
                                    <i class="fa fa-clock me-1"></i><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?>
                                </span>
                            </div>
                            
                            <div>
                                <?php 
                                    if ($row['status'] == 0) {
                                        echo '<span class="status-badge bg-light text-secondary border">⏳ Chờ duyệt</span>';
                                    } elseif ($row['status'] == 1) {
                                        echo '<span class="status-badge bg-warning text-dark bg-opacity-25 border border-warning">📦 Đang giao</span>';
                                    } elseif ($row['status'] == 2) {
                                        echo '<span class="status-badge bg-success text-success bg-opacity-10 border border-success">✅ Hoàn thành</span>';
                                    } else {
                                        echo '<span class="status-badge bg-danger text-danger bg-opacity-10 border border-danger">❌ Đã hủy</span>';
                                    }
                                ?>
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <p class="mb-1"><strong>Người nhận:</strong> <?php echo htmlspecialchars($row['fullname']); ?> (<?php echo $row['phone']; ?>)</p>
                                    <p class="mb-1"><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($row['address']); ?></p>
                                    <p class="mb-0 text-muted small">
                                        Thanh toán: 
                                        <?php if($row['payment_method'] == 'banking'): ?>
                                            <span class="text-primary fw-bold"><i class="fa fa-qrcode"></i> Chuyển khoản QR</span>
                                        <?php else: ?>
                                            <span class="text-success fw-bold"><i class="fa fa-money-bill-wave"></i> Tiền mặt (COD)</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                
                                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                    <h4 class="text-danger fw-bold mb-3"><?php echo number_format($row['total_price']); ?>đ</h4>
                                    
                                    <?php 
                                        // Logic: Nếu chọn Banking VÀ Đơn chưa hoàn thành (status=0) -> Hiện nút thanh toán lại
                                        if ($row['payment_method'] == 'banking' && $row['status'] == 0): 
                                    ?>
                                        <a href="payment_qr.php?id=<?php echo $row['id']; ?>" class="btn btn-pay-now rounded-pill px-4 btn-sm">
                                            <i class="fa fa-qrcode me-1"></i> Thanh toán ngay
                                        </a>
                                    <?php endif; ?>

                                    </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <img src="https://cdn-icons-png.flaticon.com/512/2038/2038854.png" width="150" class="mb-3 opacity-50">
            <h4 class="text-muted">Bạn chưa mua gì cả nè... 😢</h4>
            <a href="index.php" class="btn btn-danger rounded-pill px-4 mt-3">Đi mua sắm ngay</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>