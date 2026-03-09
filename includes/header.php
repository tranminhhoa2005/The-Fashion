<?php 
// Kiểm tra session
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}

// Kết nối database
include_once __DIR__ . '/../config/db.php'; 

// Lấy danh mục từ database
$sql_cats = "SELECT * FROM categories";
$result_cats = $conn->query($sql_cats);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Fashion Shop 🌸</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --pink-primary: #ff85a2;
            --pink-soft: #ffe3e3;
            --text-color: #555;
        }

        body { 
            background-color: #fff5f7; 
            font-family: 'Quicksand', sans-serif;
            color: var(--text-color);
        }

        /* Navbar Công Chúa */
        .navbar-princess {
            background: linear-gradient(90deg, #ff9a9e 0%, #fecfef 99%, #fecfef 100%);
            box-shadow: 0 4px 15px rgba(255, 154, 158, 0.3);
            border-bottom: 2px solid white;
        }

        .navbar-brand { 
            font-family: 'Pacifico', cursive; 
            font-size: 1.8rem; 
            color: white !important;
            text-shadow: 2px 2px 0px rgba(0,0,0,0.1);
        }

        .nav-link { 
            font-weight: 700; 
            color: white !important;
            transition: 0.3s;
            padding: 8px 15px !important;
            border-radius: 20px;
        }

        .nav-link:hover { 
            background-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        /* Dropdown Menu */
        .dropdown-menu {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(255, 133, 162, 0.2);
            overflow: hidden;
        }
        .dropdown-item:hover {
            background-color: var(--pink-soft);
            color: var(--pink-primary);
        }

        /* Ô tìm kiếm */
        .search-input {
            border: 2px solid white;
            background: rgba(255,255,255,0.2);
            color: white;
            border-radius: 50px 0 0 50px;
        }
        .search-input::placeholder { color: rgba(255,255,255,0.8); }
        .search-input:focus { 
            background: white; 
            color: #ff85a2; 
            box-shadow: none; 
            border-color: white;
        }
        .search-btn {
            background: white;
            color: #ff85a2;
            border-radius: 0 50px 50px 0;
            border: 2px solid white;
            border-left: none;
            font-weight: bold;
        }
        .search-btn:hover { background: var(--pink-soft); }

        /* Nút Giỏ hàng */
        .btn-cart {
            background: white;
            color: #ff85a2;
            border-radius: 50px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border: 2px solid white;
        }
        .btn-cart:hover { background: var(--pink-soft); color: #ff6b6b; }
        .badge-cart {
            background-color: #ff6b6b !important;
            border: 2px solid white;
        }
        
        footer { 
            background: white; 
            color: #888; 
            padding: 40px 0; 
            margin-top: 50px; 
            border-top: 5px solid var(--pink-primary);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-princess sticky-top py-2">
    <div class="container">
        <a class="navbar-brand" href="index.php">The Fashion</a>
        <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <i class="fa fa-bars fa-lg"></i>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto align-items-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Trang chủ</a></li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        Danh mục
                    </a>
                    <ul class="dropdown-menu fade-up">
                        <li><a class="dropdown-item fw-bold" href="index.php">✨ Tất cả sản phẩm</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php 
                        if($result_cats->num_rows > 0) {
                            while($cat = $result_cats->fetch_assoc()) {
                                echo '<li><a class="dropdown-item" href="index.php?cat_id='.$cat['id'].'">🌸 '.$cat['name'].'</a></li>';
                            }
                        }
                        ?>
                    </ul>
                </li>
            </ul>

            <form class="d-flex mx-auto my-2 my-lg-0" action="index.php" method="GET" style="width: 40%;">
                <input class="form-control search-input ps-4" type="search" name="search" placeholder="Tìm váy xinh..." value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                <button class="btn search-btn px-3" type="submit"><i class="fa fa-search"></i></button>
            </form>

            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item">
                    <a class="btn btn-cart position-relative px-4" href="view_cart.php">
                        <i class="fa fa-shopping-bag"></i> Giỏ Hàng
                        <?php if(!empty($_SESSION['cart'])): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill badge-cart">
                                <?php echo array_sum($_SESSION['cart']); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php 
                        // Lấy avatar & tên thật mới nhất từ DB
                        $u_curr = $conn->query("SELECT avatar, fullname FROM users WHERE id = ".$_SESSION['user_id'])->fetch_assoc();
                        
                        // Nếu có avatar thì dùng, không thì dùng ảnh mặc định
                        $avatar_src = !empty($u_curr['avatar']) ? "images/".$u_curr['avatar'] : "https://cdn-icons-png.flaticon.com/512/4140/4140048.png";
                        
                        // Nếu có tên thật (Họ tên) thì dùng, không thì dùng username đăng nhập
                        $display_name = !empty($u_curr['fullname']) ? $u_curr['fullname'] : $_SESSION['user'];
                    ?>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                            <img src="<?php echo $avatar_src; ?>" width="35" height="35" class="rounded-circle border border-2 border-white me-2" style="object-fit: cover;">
                            Hi, <?php echo $display_name; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end mt-2">
                            <li><a class="dropdown-item" href="profile.php"><i class="fa fa-user-circle me-2 text-pink"></i>Hồ sơ cá nhân</a></li>
                            
                            <li><a class="dropdown-item" href="my_orders.php"><i class="fa fa-heart me-2 text-danger"></i>Đơn hàng của tui</a></li>
                            
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 1): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item fw-bold text-primary" href="admin/index.php"><i class="fa fa-crown me-2"></i>Trang quản lý</a></li>
                            <?php endif; ?>
                            
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fa fa-sign-out-alt me-2"></i>Đăng xuất</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-2">
                        <a class="nav-link" href="login.php" style="text-decoration: underline;">Đăng nhập</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-5" style="min-height: 600px;">