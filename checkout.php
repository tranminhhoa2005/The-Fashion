<?php 
include 'config/db.php';
include 'includes/header.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Vui lòng đăng nhập để đặt hàng!'); window.location='login.php';</script>";
    exit();
}

// Kiểm tra giỏ hàng
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo "<script>alert('Giỏ hàng trống!'); window.location='index.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];

// LẤY THÔNG TIN USER ĐỂ ĐIỀN SẴN VÀO FORM (AUTO-FILL)
$user_info = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

if (isset($_POST['order'])) {
    $fullname = $_POST['fullname'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $payment_method = $_POST['payment_method']; // Lấy phương thức thanh toán
    
    // --- BƯỚC 1: TÍNH TỔNG TIỀN LẠI (BẢO MẬT) ---
    $calculated_total = 0;
    foreach($_SESSION['cart'] as $id => $qty) {
        $check_price = $conn->query("SELECT price FROM products WHERE id = $id");
        if ($check_price->num_rows > 0) {
            $row_price = $check_price->fetch_assoc();
            $calculated_total += $row_price['price'] * $qty;
        }
    }

    // --- BƯỚC 2: TẠO ĐƠN HÀNG ---
    // Thêm cột payment_method vào câu lệnh INSERT
    $stmt = $conn->prepare("INSERT INTO orders (user_id, fullname, address, phone, total_price, status, created_at, payment_method) VALUES (?, ?, ?, ?, ?, 0, NOW(), ?)");
    $stmt->bind_param("isssds", $user_id, $fullname, $address, $phone, $calculated_total, $payment_method);
    
    if ($stmt->execute()) {
        $order_id = $conn->insert_id;

        // --- BƯỚC 3: LƯU CHI TIẾT & TRỪ KHO ---
        $stmt_detail = $conn->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt_stock = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");

        foreach($_SESSION['cart'] as $product_id => $qty) {
            $p_query = $conn->query("SELECT price FROM products WHERE id = $product_id");
            $prod = $p_query->fetch_assoc();
            $current_price = $prod['price'];

            // Insert chi tiết
            $stmt_detail->bind_param("iiid", $order_id, $product_id, $qty, $current_price);
            $stmt_detail->execute();

            // Trừ kho
            $stmt_stock->bind_param("ii", $qty, $product_id);
            $stmt_stock->execute();
        }

        // --- BƯỚC 4: XỬ LÝ CHUYỂN HƯỚNG THEO PHƯƠNG THỨC THANH TOÁN ---
        unset($_SESSION['cart']); // Xóa giỏ hàng
        
        if ($payment_method == 'banking') {
            // Nếu chọn chuyển khoản -> Chuyển sang trang QR
            echo "<script>window.location='payment_qr.php?id=$order_id';</script>";
        } else {
            // Nếu chọn COD -> Thông báo thành công luôn
            echo "<div class='container mt-5'>
                    <div class='card shadow-lg border-0 rounded-4 text-center p-5'>
                        <div class='mb-3'>
                            <img src='https://cdn-icons-png.flaticon.com/512/7518/7518748.png' width='100'>
                        </div>
                        <h4 class='fw-bold text-success'>Đặt hàng thành công! 🌸</h4>
                        <p>Mã đơn hàng của bạn là: <strong class='text-danger'>#$order_id</strong></p>
                        <p class='text-muted'>Chúng mình sẽ sớm liên hệ để giao hàng cho bạn nha!</p>
                        <div class='mt-4'>
                            <a href='index.php' class='btn btn-pink rounded-pill px-4 me-2'>Mua thêm món khác</a>
                            <a href='my_orders.php' class='btn btn-outline-secondary rounded-pill px-4'>Xem đơn hàng</a>
                        </div>
                    </div>
                  </div>";
            include 'includes/footer.php';
            exit();
        }
    } else {
        echo "<script>alert('Lỗi hệ thống: " . $conn->error . "');</script>";
    }
}
?>

<style>
    .checkout-card {
        background: white;
        border-radius: 30px;
        box-shadow: 0 15px 40px rgba(255, 133, 162, 0.15);
        border: 2px solid #fff0f3;
        overflow: hidden;
    }
    .checkout-header {
        background: linear-gradient(90deg, #ff9a9e 0%, #ff6b6b 100%);
        color: white;
        padding: 20px;
        text-align: center;
    }
    .form-control, .form-select {
        border-radius: 15px;
        border: 1px solid #ffe3e3;
        padding: 12px 20px;
    }
    .form-control:focus {
        border-color: #ff85a2;
        box-shadow: 0 0 0 0.2rem rgba(255, 133, 162, 0.25);
    }
    .btn-pink {
        background: linear-gradient(45deg, #ff85a2, #ff6b6b);
        color: white;
        border: none;
        font-weight: bold;
    }
    .btn-pink:hover { color: white; opacity: 0.9; }
    
    .payment-option {
        cursor: pointer;
        transition: 0.3s;
        border: 2px solid transparent;
    }
    .payment-option:hover { background-color: #fff5f7; }
    .form-check-input:checked + label {
        color: #ff6b6b;
        font-weight: bold;
    }
</style>

<div class="row justify-content-center py-4">
    <div class="col-md-7">
        <div class="checkout-card">
            <div class="checkout-header">
                <h3 class="mb-0 fw-bold" style="font-family: 'Pacifico', cursive;">Thông tin nhận hàng 🎀</h3>
            </div>
            
            <form method="POST" class="p-4 p-md-5">
                <div class="mb-3">
                    <label class="fw-bold text-muted small ms-2">Họ và tên người nhận</label>
                    <input type="text" name="fullname" class="form-control" required 
                           placeholder="Nhập họ tên..." 
                           value="<?php echo !empty($user_info['fullname']) ? $user_info['fullname'] : ''; ?>">
                </div>
                
                <div class="mb-3">
                    <label class="fw-bold text-muted small ms-2">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" required 
                           placeholder="Nhập số điện thoại..." 
                           value="<?php echo !empty($user_info['phone']) ? $user_info['phone'] : ''; ?>">
                </div>
                
                <div class="mb-3">
                    <label class="fw-bold text-muted small ms-2">Địa chỉ nhận hàng</label>
                    <textarea name="address" class="form-control" rows="3" required 
                              placeholder="Số nhà, đường, phường/xã..."><?php echo !empty($user_info['address']) ? $user_info['address'] : ''; ?></textarea>
                </div>

                <hr class="my-4 text-pink-soft">

                <h5 class="fw-bold mb-3 text-secondary">Phương thức thanh toán</h5>
                
                <div class="border rounded-4 p-3 mb-2 d-flex align-items-center bg-light payment-option">
                    <input class="form-check-input me-3" type="radio" name="payment_method" value="cod" id="pay_cod" checked style="width: 20px; height: 20px;">
                    <label class="form-check-label w-100 cursor-pointer" for="pay_cod">
                        <i class="fa fa-truck text-success me-2 fa-lg"></i> Thanh toán khi nhận hàng (COD)
                    </label>
                </div>

                <div class="border rounded-4 p-3 mb-4 d-flex align-items-center bg-light payment-option">
                    <input class="form-check-input me-3" type="radio" name="payment_method" value="banking" id="pay_banking" style="width: 20px; height: 20px;">
                    <label class="form-check-label w-100 cursor-pointer" for="pay_banking">
                        <i class="fa fa-qrcode text-primary me-2 fa-lg"></i> Chuyển khoản ngân hàng (QR Code)
                    </label>
                </div>

                <?php 
                $display_total = 0;
                if(isset($_SESSION['cart'])) {
                    foreach($_SESSION['cart'] as $id => $qty) {
                        $p = $conn->query("SELECT price FROM products WHERE id = $id")->fetch_assoc();
                        $display_total += $p['price'] * $qty;
                    }
                }
                ?>
                <div class="bg-pink-soft p-3 rounded-4 mb-4 text-center" style="background-color: #fff0f3;">
                    <span class="text-muted">Tổng thanh toán:</span>
                    <h3 class="fw-bold text-danger mb-0"><?php echo number_format($display_total); ?> VNĐ</h3>
                </div>

                <button type="submit" name="order" class="btn btn-pink btn-lg w-100 rounded-pill shadow-sm">
                    XÁC NHẬN ĐẶT HÀNG <i class="fa fa-check-circle ms-2"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>