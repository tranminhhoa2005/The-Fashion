<?php 
include 'check_admin.php';
include '../config/db.php';

// Lấy danh sách danh mục để đổ vào Select Box
$cat_sql = "SELECT * FROM categories";
$cat_result = $conn->query($cat_sql);

if(isset($_POST['add'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id']; // Đã đổi từ tag sang category_id
    $stock = $_POST['stock'];
    $desc = $_POST['description'];
    
    $img = $_FILES['image']['name'];
    $target = "../images/" . basename($img);
    
    // CÂU LỆNH SQL MỚI (Lưu category_id)
    $sql = "INSERT INTO products (name, price, image, category_id, stock_quantity, description) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    // Bind param: s=string, d=double, i=integer
    // Thứ tự: name(s), price(d), image(s), cat_id(i), stock(i), desc(s)
    $stmt->bind_param("sdsiis", $name, $price, $img, $category_id, $stock, $desc);
    
    if($stmt->execute() && move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        $msg = "✨ Tuyệt vời! Đã thêm sản phẩm mới thành công.";
        $type = "success";
    } else {
        $msg = "Oops! Có lỗi: " . $conn->error;
        $type = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm sản phẩm mới 🌸</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: #fff5f7;
            font-family: 'Quicksand', sans-serif;
        }
        .form-container {
            background: white;
            border-radius: 30px;
            box-shadow: 0 15px 35px rgba(255, 133, 162, 0.15);
            padding: 40px;
            margin-top: 50px;
            border: 2px solid #fbe4e9;
        }
        .form-control, .form-select {
            border-radius: 15px;
            border: 1px solid #fbe4e9;
            padding: 12px 20px;
            background-color: #fff9fa;
        }
        .form-control:focus, .form-select:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 133, 162, 0.25);
            border-color: #ff85a2;
        }
        .btn-add {
            background: linear-gradient(135deg, #ff85a2 0%, #ef476f 100%);
            border: none;
            border-radius: 15px;
            padding: 12px;
            font-weight: 700;
            color: white;
            transition: 0.3s;
        }
        .btn-add:hover {
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(239, 71, 111, 0.4);
            color: white;
        }
        .title-pink {
            color: #ef476f;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 form-container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="title-pink m-0">Đăng sản phẩm mới ✨</h3>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Quay lại</a>
                </div>

                <?php if(isset($msg)): ?>
                    <div class="alert alert-<?php echo $type; ?> rounded-4 border-0 shadow-sm"><?php echo $msg; ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="small fw-bold text-muted ms-2">Tên sản phẩm</label>
                            <input type="text" name="name" class="form-control" placeholder="Ví dụ: Váy hoa nhí Pastel" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="small fw-bold text-muted ms-2">Danh mục</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Chọn --</option>
                                <?php 
                                // Reset con trỏ dữ liệu về đầu (nếu cần dùng lại) hoặc loop trực tiếp
                                if($cat_result->num_rows > 0){
                                    while($c = $cat_result->fetch_assoc()){
                                        echo "<option value='".$c['id']."'>".$c['name']."</option>";
                                    }
                                }
                                ?>
                            </select>
                            <?php if($cat_result->num_rows == 0): ?>
                                <small class="text-danger ps-2">⚠ Chưa có danh mục nào. Hãy thêm danh mục trước!</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-muted ms-2">Giá bán (đ)</label>
                            <input type="number" name="price" class="form-control" placeholder="250000" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-muted ms-2">Số lượng kho</label>
                            <input type="number" name="stock" class="form-control" placeholder="10" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted ms-2">Mô tả sản phẩm</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Viết gì đó thật thu hút khách hàng nhé..."></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="small fw-bold text-muted ms-2">Hình ảnh sản phẩm</label>
                        <input type="file" name="image" class="form-control" required>
                    </div>

                    <button type="submit" name="add" class="btn btn-add w-100 fs-5">Lên kệ ngay thôi! 🚀</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>