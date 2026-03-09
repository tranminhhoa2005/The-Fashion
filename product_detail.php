<?php 
include 'config/db.php';
include 'includes/header.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 1. LẤY THÔNG TIN SẢN PHẨM HIỆN TẠI
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$p = $result->fetch_assoc();

if (!$p) {
    echo "<div class='container mt-5'><div class='alert alert-danger text-center'>Sản phẩm không tồn tại! <a href='index.php'>Quay lại</a></div></div>";
    include 'includes/footer.php';
    exit();
}

// 2. LẤY SẢN PHẨM LIÊN QUAN (CÙNG DANH MỤC, KHÁC ID HIỆN TẠI)
$cat_id = $p['category_id'];
$related_sql = "SELECT * FROM products WHERE category_id = $cat_id AND id != $id LIMIT 4";
$related = $conn->query($related_sql);
?>

<style>
    /* CSS Riêng cho trang chi tiết */
    .btn-pink-gradient {
        background: linear-gradient(90deg, #ff9a9e 0%, #ff6b6b 100%);
        border: none;
        color: white;
        font-weight: bold;
        transition: 0.3s;
    }
    .btn-pink-gradient:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(255, 107, 107, 0.4);
        color: white;
    }
    .related-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        transition: 0.3s;
    }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="index.php" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="fa fa-arrow-left me-2"></i>Quay lại Trang chủ
        </a>
        
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-muted">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="index.php?cat_id=<?php echo $p['category_id']; ?>" class="text-decoration-none text-muted"><?php echo $p['category_name']; ?></a></li>
                <li class="breadcrumb-item active text-pink fw-bold" aria-current="page">Chi tiết</li>
            </ol>
        </nav>
    </div>

    <div class="row bg-white p-4 rounded-4 shadow-sm">
        <div class="col-md-5 mb-4 mb-md-0">
            <div class="card border-0 overflow-hidden rounded-4">
                <img src="images/<?php echo $p['image']; ?>" class="img-fluid" alt="<?php echo $p['name']; ?>" style="width: 100%; object-fit: cover;">
            </div>
        </div>

        <div class="col-md-7 ps-md-5">
            <h1 class="display-6 fw-bold text-dark"><?php echo $p['name']; ?></h1>
            
            <div class="mb-3">
                <a href="index.php?cat_id=<?php echo $p['category_id']; ?>" class="text-decoration-none">
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill">
                        <?php echo $p['category_name']; ?>
                    </span>
                </a>
                <span class="ms-2 text-warning">
                    <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                </span>
            </div>

            <h2 class="text-danger fw-bold my-3"><?php echo number_format($p['price']); ?>đ</h2>
            
            <p class="text-muted leading-relaxed" style="font-size: 0.95rem; line-height: 1.6;">
                <?php echo nl2br($p['description']); ?>
            </p>
            
            <hr class="text-muted opacity-25">

            <p class="mb-4"><strong>Tình trạng:</strong> 
                <?php echo ($p['stock_quantity'] > 0) 
                    ? "<span class='text-success fw-bold'><i class='fa fa-check-circle'></i> Còn hàng (" . $p['stock_quantity'] . ")</span>" 
                    : "<span class='text-danger fw-bold'><i class='fa fa-times-circle'></i> Hết hàng</span>"; 
                ?>
            </p>
            
            <?php if($p['stock_quantity'] > 0): ?>
            <form action="cart.php" method="POST" class="d-flex gap-3 align-items-end mt-4">
                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                
                <div style="width: 100px;">
                    <label class="small text-muted fw-bold mb-1">Số lượng</label>
                    <input type="number" name="qty" class="form-control text-center rounded-pill border-secondary" value="1" min="1" max="<?php echo $p['stock_quantity']; ?>">
                </div>
                
                <button class="btn btn-pink-gradient btn-lg px-5 rounded-pill flex-grow-1 shadow-sm" type="submit" name="add">
                    <i class="fa fa-shopping-bag me-2"></i> THÊM VÀO GIỎ
                </button>
            </form>
            <?php else: ?>
                <button class="btn btn-secondary btn-lg px-5 mt-4 w-100 rounded-pill" disabled>TẠM HẾT HÀNG</button>
            <?php endif; ?>

            <div class="row mt-5 text-center g-2">
                <div class="col-4">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <i class="fa fa-truck text-danger mb-2 fs-4"></i>
                        <p class="small mb-0 fw-bold">Ship toàn quốc</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <i class="fa fa-sync-alt text-danger mb-2 fs-4"></i>
                        <p class="small mb-0 fw-bold">Đổi trả 7 ngày</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <i class="fa fa-shield-alt text-danger mb-2 fs-4"></i>
                        <p class="small mb-0 fw-bold">Chính hãng 100%</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if($related->num_rows > 0): ?>
    <div class="mt-5 mb-5">
        <h3 class="fw-bold mb-4" style="color: #ff85a2;">💕 Có thể bạn sẽ thích</h3>
        <div class="row">
            <?php while($row = $related->fetch_assoc()): ?>
            <div class="col-md-3 col-6 mb-4">
                <div class="card h-100 border-0 shadow-sm related-card" style="border-radius: 15px; overflow: hidden;">
                    <a href="product_detail.php?id=<?php echo $row['id']; ?>">
                        <img src="images/<?php echo $row['image']; ?>" class="card-img-top" alt="<?php echo $row['name']; ?>" style="height: 250px; object-fit: cover;">
                    </a>
                    <div class="card-body text-center">
                        <h6 class="card-title text-truncate">
                            <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-dark fw-bold">
                                <?php echo $row['name']; ?>
                            </a>
                        </h6>
                        <p class="text-danger fw-bold mb-0"><?php echo number_format($row['price']); ?>đ</p>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>