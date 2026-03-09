<?php 
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

// Xử lý cập nhật thông tin
if (isset($_POST['update_profile'])) {
    $fullname = $_POST['fullname'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $avatar = $_POST['old_avatar'];

    // Xử lý upload ảnh
    if (isset($_FILES['avatar']['name']) && $_FILES['avatar']['name'] != "") {
        $img_name = time() . "_" . $_FILES['avatar']['name']; // Thêm time() để tránh trùng tên
        $target = "images/" . $img_name;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
            $avatar = $img_name;
        }
    }

    $stmt = $conn->prepare("UPDATE users SET fullname=?, phone=?, address=?, avatar=? WHERE id=?");
    $stmt->bind_param("ssssi", $fullname, $phone, $address, $avatar, $user_id);
    
    if ($stmt->execute()) {
        $msg = "<div class='alert alert-success'>Cập nhật thông tin thành công! 🌸</div>";
        // Cập nhật lại session avatar nếu cần hiển thị ngay ở header
        $_SESSION['avatar'] = $avatar;
        $_SESSION['user'] = $fullname ? $fullname : $_SESSION['user']; // Cập nhật tên hiển thị
    } else {
        $msg = "<div class='alert alert-danger'>Lỗi: " . $conn->error . "</div>";
    }
}

// Lấy thông tin user hiện tại
$u = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header text-white text-center py-4" style="background: linear-gradient(90deg, #ff9a9e 0%, #ff6b6b 100%);">
                    <h3 class="fw-bold mb-0">Hồ sơ cá nhân 🎀</h3>
                </div>
                
                <div class="card-body p-5 bg-white">
                    <?php echo $msg; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="text-center mb-4">
                            <div class="position-relative d-inline-block">
                                <img src="images/<?php echo !empty($u['avatar']) ? $u['avatar'] : 'default_avatar.png'; ?>" 
                                     class="rounded-circle border border-4 border-pink shadow-sm" 
                                     style="width: 150px; height: 150px; object-fit: cover; border-color: #ff9a9e !important;">
                                
                                <label for="file-upload" class="position-absolute bottom-0 end-0 bg-white text-danger rounded-circle p-2 shadow-sm border border-danger cursor-pointer" style="cursor: pointer;">
                                    <i class="fa fa-camera"></i>
                                </label>
                                <input id="file-upload" type="file" name="avatar" style="display: none;">
                                <input type="hidden" name="old_avatar" value="<?php echo $u['avatar']; ?>">
                            </div>
                            <h5 class="mt-3 fw-bold text-dark"><?php echo $u['username']; ?></h5>
                            <p class="text-muted small"><?php echo $u['email']; ?></p>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Họ và tên</label>
                                <input type="text" name="fullname" class="form-control rounded-pill" value="<?php echo $u['fullname']; ?>" placeholder="Nhập tên thật...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Số điện thoại</label>
                                <input type="text" name="phone" class="form-control rounded-pill" value="<?php echo $u['phone']; ?>" placeholder="09xxxx...">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold text-muted small">Địa chỉ giao hàng mặc định</label>
                                <textarea name="address" class="form-control rounded-4" rows="3" placeholder="Số nhà, đường, phường xã..."><?php echo $u['address']; ?></textarea>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" name="update_profile" class="btn btn-danger btn-lg rounded-pill px-5 shadow-sm" style="background: #ff6b6b; border: none;">
                                Lưu thay đổi 💾
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>