<?php 
include 'check_admin.php';
include '../config/db.php';

if(!isset($_GET['id'])) {
    header("Location: manage_orders.php");
    exit();
}

$id = intval($_GET['id']);

// 1. LẤY THÔNG TIN ĐƠN HÀNG
$order_query = $conn->query("SELECT * FROM orders WHERE id = $id");
if($order_query->num_rows == 0) {
    echo "Đơn hàng không tồn tại!";
    exit();
}
$order = $order_query->fetch_assoc();

// 2. LẤY CHI TIẾT SẢN PHẨM TRONG ĐƠN (JOIN bảng order_details và products)
$items_sql = "SELECT od.*, p.name, p.image 
              FROM order_details od 
              JOIN products p ON od.product_id = p.id 
              WHERE od.order_id = $id";
$items = $conn->query($items_sql);

// Xử lý nút bấm cập nhật trạng thái
if(isset($_POST['update_status'])) {
    $status = intval($_POST['status']);
    
    // Nếu chuyển sang Hoàn tất (2) -> Cộng dồn thống kê
    if($status == 2 && $order['status'] != 2) {
        $total_money = $order['total_price'];
        $total_qty = 0;
        
        // Tính tổng số lượng
        $q_check = $conn->query("SELECT SUM(quantity) as qty FROM order_details WHERE order_id = $id");
        $r_check = $q_check->fetch_assoc();
        $total_qty = $r_check['qty'];

        $today = date('Y-m-d');
        $check_stat = $conn->query("SELECT * FROM statistics WHERE date = '$today'");
        if($check_stat->num_rows > 0) {
            $conn->query("UPDATE statistics SET sales = sales + $total_money, quantity = quantity + $total_qty, order_count = order_count + 1 WHERE date = '$today'");
        } else {
            $conn->query("INSERT INTO statistics (date, sales, quantity, order_count) VALUES ('$today', $total_money, $total_qty, 1)");
        }
    }

    $conn->query("UPDATE orders SET status = $status WHERE id = $id");
    header("Location: order_detail.php?id=$id&msg=updated");
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng #<?php echo $id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #fff5f7; font-family: 'Quicksand', sans-serif; color: #555; }
        
        /* Card chính */
        .invoice-card {
            background: white;
            border-radius: 30px;
            box-shadow: 0 15px 40px rgba(255, 133, 162, 0.15);
            border: 2px solid #fff0f3;
            overflow: hidden;
        }

        /* Header hồng */
        .card-header-pink {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            color: white;
            padding: 25px;
            border-bottom: none;
        }

        /* Thông tin khách hàng */
        .info-box {
            background: #fff9fa;
            border-radius: 20px;
            padding: 20px;
            border: 1px solid #ffe3e3;
            height: 100%;
        }
        .info-title { color: #ff85a2; font-weight: 700; margin-bottom: 15px; text-transform: uppercase; font-size: 0.9rem; }

        /* Bảng sản phẩm */
        .table-custom thead th {
            background-color: #ffe3e3;
            color: #ff85a2;
            border: none;
            padding: 15px;
        }
        .table-custom tbody td {
            vertical-align: middle;
            padding: 15px;
            border-bottom: 1px solid #fff0f3;
        }
        .img-thumb { width: 60px; height: 60px; object-fit: cover; border-radius: 10px; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }

        /* Tổng tiền */
        .total-row {
            background-color: #fff9fa;
            color: #ef476f;
            font-size: 1.2rem;
            font-weight: 700;
        }

        /* Nút bấm */
        .btn-back { background: white; border: 2px solid #ff85a2; color: #ff85a2; border-radius: 50px; font-weight: 700; }
        .btn-back:hover { background: #ff85a2; color: white; }
        
        .btn-update { background: linear-gradient(45deg, #ff9a9e, #fad0c4); border: none; color: white; border-radius: 50px; font-weight: 700; box-shadow: 0 4px 10px rgba(255, 154, 158, 0.3); }
        .btn-update:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(255, 154, 158, 0.4); }
    </style>
</head>
<body class="py-5">
    <div class="container">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="manage_orders.php" class="btn btn-back px-4"><i class="fa fa-arrow-left me-2"></i>Quay lại</a>
            <h3 class="fw-bold" style="color: #ef476f; font-family: 'Pacifico', cursive;">Chi tiết đơn hàng 🎀</h3>
        </div>

        <div class="invoice-card">
            <div class="card-header-pink d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1 fw-bold">Đơn hàng #<?php echo $order['id']; ?></h4>
                    <span class="opacity-75"><i class="fa fa-clock me-2"></i>Đặt ngày: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div>
                    <?php 
                        if($order['status'] == 0) echo '<span class="badge bg-light text-dark fs-6 px-3 py-2 rounded-pill shadow-sm">🧁 Chờ duyệt</span>';
                        elseif($order['status'] == 1) echo '<span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill shadow-sm">📦 Đang giao</span>';
                        else echo '<span class="badge bg-success fs-6 px-3 py-2 rounded-pill shadow-sm">✅ Hoàn tất</span>';
                    ?>
                </div>
            </div>

            <div class="card-body p-4">
                <div class="row mb-4 g-4">
                    <div class="col-md-6">
                        <div class="info-box">
                            <div class="info-title"><i class="fa fa-user-circle me-2"></i>Thông tin khách hàng</div>
                            <p class="mb-2"><strong>Họ tên:</strong> <?php echo htmlspecialchars($order['fullname']); ?></p>
                            <p class="mb-2"><strong>Điện thoại:</strong> <?php echo $order['phone']; ?></p>
                            <p class="mb-0"><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="info-box">
                            <div class="info-title"><i class="fa fa-cog me-2"></i>Cập nhật trạng thái</div>
                            <form method="POST" class="d-flex gap-2">
                                <select name="status" class="form-select rounded-pill border-pink" style="border-color: #ffe3e3;">
                                    <option value="0" <?php if($order['status']==0) echo 'selected'; ?>>Chờ duyệt</option>
                                    <option value="1" <?php if($order['status']==1) echo 'selected'; ?>>Đang giao hàng</option>
                                    <option value="2" <?php if($order['status']==2) echo 'selected'; ?>>Đã giao (Hoàn tất)</option>
                                    <option value="3" <?php if($order['status']==3) echo 'selected'; ?>>Đã hủy</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-update px-4">Lưu</button>
                            </form>
                            <small class="text-muted d-block mt-2 fst-italic">* Lưu ý: Chuyển sang "Đã giao" sẽ cộng doanh thu vào báo cáo.</small>
                        </div>
                    </div>
                </div>

                <h5 class="fw-bold mb-3" style="color: #ff85a2;">🛒 Danh sách sản phẩm</h5>
                <div class="table-responsive rounded-4 border border-pink overflow-hidden">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-center">Đơn giá</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $cal_total = 0;
                            if($items->num_rows > 0):
                                while($row = $items->fetch_assoc()): 
                                    $subtotal = $row['price'] * $row['quantity'];
                                    $cal_total += $subtotal;
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="../images/<?php echo $row['image']; ?>" class="img-thumb me-3">
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($row['name']); ?></span>
                                    </div>
                                </td>
                                <td class="text-center"><?php echo number_format($row['price']); ?>đ</td>
                                <td class="text-center fw-bold">x<?php echo $row['quantity']; ?></td>
                                <td class="text-end fw-bold text-danger"><?php echo number_format($subtotal); ?>đ</td>
                            </tr>
                            <?php endwhile; endif; ?>
                            
                            <tr class="total-row">
                                <td colspan="3" class="text-end">Tổng cộng:</td>
                                <td class="text-end"><?php echo number_format($order['total_price']); ?>đ</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>