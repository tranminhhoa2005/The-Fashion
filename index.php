<?php 
include 'config/db.php';
include 'includes/header.php';

// 1. XỬ LÝ THAM SỐ ĐẦU VÀO
$search = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";
// Đổi từ 'tag' thành 'cat_id' để lọc theo ID danh mục
$cat_id = isset($_GET['cat_id']) ? intval($_GET['cat_id']) : 0; 

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 8;
$offset = ($page - 1) * $per_page;

// 2. TẠO CÂU QUERY ĐẾM TỔNG (Để phân trang)
// Nếu có chọn danh mục ($cat_id > 0) thì thêm điều kiện WHERE category_id = ...
if ($cat_id > 0) {
    $count_sql = "SELECT COUNT(*) as total FROM products WHERE name LIKE ? AND category_id = ?";
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param("si", $search, $cat_id);
} else {
    $count_sql = "SELECT COUNT(*) as total FROM products WHERE name LIKE ?";
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param("s", $search);
}

$count_stmt->execute();
$total_products = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_products / $per_page);

// 3. TẠO CÂU QUERY LẤY SẢN PHẨM (KẾT HỢP JOIN BẢNG CATEGORIES)
// Lấy thêm cột c.name và đặt tên là category_name
if ($cat_id > 0) {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.name LIKE ? AND p.category_id = ? 
            ORDER BY p.id DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siii", $search, $cat_id, $per_page, $offset);
} else {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.name LIKE ? 
            ORDER BY p.id DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $search, $per_page, $offset);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<div class="p-5 mb-4 rounded-5 shadow-sm" style="background: linear-gradient(45deg, #ff85a2, #ffd166); color: white;">
    <div class="container-fluid py-5 text-center">
        <h1 class="display-4 fw-bold" style="font-family: 'Pacifico', cursive;">Mùa Hè Rực Rỡ ✨</h1>
        <p class="fs-4">Khám phá những mẫu váy áo xinh xắn nhất tuần này!</p>
        <a href="#list-products" class="btn btn-light btn-lg rounded-pill px-5 fw-bold" style="color: #ff85a2;">Xem Ngay</a>
    </div>
</div>

<div class="row" id="list-products">
    <div class="col-12">
        <h2 class="mb-4">
            <?php 
                if($cat_id > 0) {
                    // Truy vấn nhỏ để lấy tên danh mục hiện tại
                    $cat_name_query = $conn->query("SELECT name FROM categories WHERE id = $cat_id");
                    $cat_row = $cat_name_query->fetch_assoc();
                    echo "Danh mục: " . ($cat_row ? $cat_row['name'] : "Không xác định");
                }
                elseif(isset($_GET['search']) && $_GET['search'] != "") {
                    echo "Kết quả tìm kiếm cho: '" . $_GET['search'] . "'";
                }
                else {
                    echo "Tất cả sản phẩm";
                }
            ?>
        </h2>
    </div>

    <?php if($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="col-md-3 mb-4">
                <div class="product-card card shadow-sm" style="background: linear-gradient(135deg, #ffeef5 0%, #fff9e6 100%); border: 2px solid #ffb3d9; position: relative;">
                    
                    <?php if(!empty($row['category_name'])): ?>
                        <a href="index.php?cat_id=<?php echo $row['category_id']; ?>" class="text-decoration-none">
                            <span class="position-absolute badge rounded-pill" style="background: #ff6b6b; color: white; top: 15px; left: 15px; padding: 8px 12px; font-weight: 700; z-index: 10; cursor: pointer;">
                                <?php echo $row['category_name']; ?>
                            </span>
                        </a>
                    <?php endif; ?>

                    <div style="width: 100%; height: 280px; overflow: hidden; background: #f8f8f8;">
                        <img src="images/<?php echo $row['image']; ?>" class="card-img-top" alt="<?php echo $row['name']; ?>" style="width: 100%; height: 100%; object-fit: contain; display: block;">
                    </div>
                    <div class="card-body">
                        <h5 class="card-title text-truncate"><?php echo $row['name']; ?></h5>
                        <p class="price text-danger fw-bold"><?php echo number_format($row['price']); ?>đ</p>
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="btn-detail w-100 btn btn-outline-danger">Xem chi tiết</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12 text-center py-5">
            <img src="https://cdn-icons-png.flaticon.com/512/5089/5089735.png" width="100" class="mb-3 opacity-50">
            <p class="text-muted">Rất tiếc, chúng tôi không tìm thấy sản phẩm nào phù hợp!</p>
            <a href="index.php" class="btn btn-primary">Xem tất cả sản phẩm</a>
        </div>
    <?php endif; ?>
</div>

<?php if($total_pages > 1): ?>
<nav aria-label="Page navigation" class="mt-5 mb-5">
    <ul class="pagination justify-content-center">
        <?php 
            $param_link = "";
            if(isset($_GET['search'])) $param_link .= '&search=' . urlencode($_GET['search']);
            if($cat_id > 0) $param_link .= '&cat_id=' . $cat_id;
        ?>

        <?php if($page > 1): ?>
            <li class="page-item">
                <a class="page-link" href="index.php?page=1<?php echo $param_link; ?>">« Đầu tiên</a>
            </li>
            <li class="page-item">
                <a class="page-link" href="index.php?page=<?php echo $page - 1; ?><?php echo $param_link; ?>">‹ Trước</a>
            </li>
        <?php endif; ?>

        <?php for($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <?php if($i == $page): ?>
                <li class="page-item active"><span class="page-link" style="background: #ff85a2; border-color: #ff85a2;"><?php echo $i; ?></span></li>
            <?php else: ?>
                <li class="page-item">
                    <a class="page-link" href="index.php?page=<?php echo $i; ?><?php echo $param_link; ?>"><?php echo $i; ?></a>
                </li>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if($page < $total_pages): ?>
            <li class="page-item">
                <a class="page-link" href="index.php?page=<?php echo $page + 1; ?><?php echo $param_link; ?>">Sau ›</a>
            </li>
            <li class="page-item">
                <a class="page-link" href="index.php?page=<?php echo $total_pages; ?><?php echo $param_link; ?>">Cuối cùng »</a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>