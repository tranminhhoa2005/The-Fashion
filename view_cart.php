<?php 
include 'config/db.php';
include 'includes/header.php';

// XỬ LÝ CẬP NHẬT SỐ LƯỢNG
if (isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $id => $qty) {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            // Kiểm tra tồn kho thực tế (để tránh khách nhập số ảo)
            $stock_check = $conn->query("SELECT stock_quantity FROM products WHERE id = $id")->fetch_assoc();
            if ($qty > $stock_check['stock_quantity']) {
                $qty = $stock_check['stock_quantity']; // Nếu nhập quá, lấy max tồn kho
            }
            $_SESSION['cart'][$id] = $qty;
        }
    }
}

// XỬ LÝ XÓA SẢN PHẨM
if (isset($_GET['del'])) {
    $id = intval($_GET['del']);
    unset($_SESSION['cart'][$id]);
    echo "<script>window.location='view_cart.php';</script>";
}
?>

<style>
    /* CSS RIÊNG CHO GIỎ HÀNG */
    .cart-container {
        background: white;
        border-radius: 30px;
        box-shadow: 0 10px 40px rgba(255, 133, 162, 0.15);
        overflow: hidden;
    }
    
    .cart-header {
        background: linear-gradient(135deg, #ff9a9e 0%, #ffc3a0 100%);
        color: white;
        padding: 20px;
        font-family: 'Pacifico', cursive;
        letter-spacing: 1px;
    }

    .table-cart th {
        border: none;
        color: #ff85a2;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.85rem;
        background-color: #fff5f7;
        padding: 15px;
    }

    .table-cart td {
        vertical-align: middle;
        padding: 15px;
        border-bottom: 1px solid #ffe3e3;
    }

    .img-cart {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 15px;
        border: 2px solid #ffe3e3;
    }

    .qty-input {
        width: 60px;
        text-align: center;
        border: 2px solid #ffe3e3;
        border-radius: 10px;
        color: #ff85a2;
        font-weight: bold;
    }
    .qty-input:focus {
        border-color: #ff85a2;
        outline: none;
        box-shadow: 0 0 5px rgba(255, 133, 162, 0.3);
    }

    .btn-checkout {
        background: linear-gradient(45deg, #ff85a2, #ff6b6b);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 700;
        box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        transition: 0.3s;
    }
    .btn-checkout:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255, 107, 107, 0.4);
        color: white;
    }

    .total-box {
        background-color: #fff9fa;
        border-radius: 20px;
        padding: 25px;
        border: 2px dashed #ffc3a0;
    }
</style>

<div class="container py-5">

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="text-center py-5">
            <img src="https://cdn-icons-png.flaticon.com/512/11329/11329060.png" width="200" class="mb-4 opacity-75">
            <h3 class="fw-bold" style="color: #ff85a2;">Ôi không! Giỏ hàng đang trống trơn 😭</h3>
            <p class="text-muted">Hãy lấp đầy nó bằng những bộ cánh xinh đẹp nhé!</p>
            <a href="index.php" class="btn btn-checkout mt-3 px-5">
                <i class="fa fa-shopping-bag me-2"></i>Đi mua sắm ngay
            </a>
        </div>

    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <form action="view_cart.php" method="POST">
                    <div class="cart-container mb-4">
                        <div class="cart-header">
                            <h4 class="mb-0"><i class="fa fa-heart me-2"></i> Giỏ hàng của bạn</h4>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-cart mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Sản phẩm</th>
                                        <th class="text-center">Giá</th>
                                        <th class="text-center">Số lượng</th>
                                        <th class="text-end pe-4">Thành tiền</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_all = 0;
                                    // Duyệt qua session cart để lấy ID sản phẩm
                                    foreach ($_SESSION['cart'] as $id => $qty):
                                        // Truy vấn lấy thông tin chi tiết sản phẩm từ DB
                                        $sql = "SELECT * FROM products WHERE id = $id";
                                        $result = $conn->query($sql);
                                        if ($result->num_rows > 0):
                                            $p = $result->fetch_assoc();
                                            $total_item = $p['price'] * $qty;
                                            $total_all += $total_item;
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <img src="images/<?php echo $p['image']; ?>" class="img-cart me-3">
                                                <div>
                                                    <a href="product_detail.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-dark fw-bold">
                                                        <?php echo $p['name']; ?>
                                                    </a>
                                                    <div class="small text-muted mt-1">
                                                        Kho: <?php echo $p['stock_quantity']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center text-muted">
                                            <?php echo number_format($p['price']); ?>đ
                                        </td>
                                        <td class="text-center">
                                            <input type="number" name="qty[<?php echo $id; ?>]" value="<?php echo $qty; ?>" min="1" max="<?php echo $p['stock_quantity']; ?>" class="qty-input">
                                        </td>
                                        <td class="text-end pe-4 fw-bold text-danger">
                                            <?php echo number_format($total_item); ?>đ
                                        </td>
                                        <td class="text-center">
                                            <a href="view_cart.php?del=<?php echo $id; ?>" class="text-secondary opacity-50 hover-danger" onclick="return confirm('Bạn muốn bỏ món này ra khỏi giỏ sao? 😢')">
                                                <i class="fa fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endif; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="p-4 d-flex justify-content-between align-items-center bg-white border-top border-pink-light">
                            <a href="index.php" class="text-decoration-none fw-bold" style="color: #ff85a2;">
                                <i class="fa fa-arrow-left me-1"></i> Mua thêm món khác
                            </a>
                            <button type="submit" name="update_cart" class="btn btn-outline-secondary rounded-pill px-4 btn-sm fw-bold">
                                <i class="fa fa-sync-alt me-1"></i> Cập nhật giỏ
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="total-box shadow-sm sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-4" style="color: #555;">Tổng thanh toán</h5>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tạm tính:</span>
                        <span class="fw-bold"><?php echo number_format($total_all); ?>đ</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 border-bottom pb-3" style="border-color: #ffe3e3 !important;">
                        <span class="text-muted">Phí vận chuyển:</span>
                        <span class="text-success fw-bold">Miễn phí 🎁</span>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-4">
                        <span class="fs-5 fw-bold text-dark">Tổng cộng:</span>
                        <span class="fs-4 fw-bold text-danger"><?php echo number_format($total_all); ?>đ</span>
                    </div>

                    <a href="checkout.php" class="btn btn-checkout w-100 py-3 d-block text-center text-decoration-none">
                        TIẾN HÀNH THANH TOÁN <i class="fa fa-arrow-right ms-2"></i>
                    </a>
                    
                    <div class="mt-3 text-center">
                        <img src="https://cdn-icons-png.flaticon.com/512/8675/8675796.png" width="40" class="opacity-50">
                        <small class="d-block text-muted mt-2 fst-italic">Bảo mật thanh toán 100%</small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>