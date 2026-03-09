<?php 
include 'check_admin.php';
include '../config/db.php';

// --- PHẦN LOGIC (GIỮ NGUYÊN) ---

// 1. TỔNG SẢN PHẨM
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];

// 2. ĐƠN HÀNG MỚI (CHƯA DUYỆT)
$new_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 0")->fetch_assoc()['count'];

// 3. TỔNG DOANH THU (LẤY TỪ BẢNG STATISTICS)
$rev_query = $conn->query("SELECT SUM(sales) as total FROM statistics");
$rev_row = $rev_query->fetch_assoc();
$total_revenue = $rev_row['total'] ?? 0;

// 4. LẤY DỮ LIỆU BIỂU ĐỒ (7 NGÀY GẦN NHẤT)
$chart_sql = "SELECT date, sales FROM statistics ORDER BY date DESC LIMIT 7";
$chart_res = $conn->query($chart_sql);

$dates = [];
$sales = [];

while($row = $chart_res->fetch_assoc()) {
    $dates[] = date('d/m', strtotime($row['date'])); 
    $sales[] = $row['sales'];
}
$dates = array_reverse($dates);
$sales = array_reverse($sales);

// 5. HOẠT ĐỘNG GẦN ĐÂY
$activities = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard 🌸 MyShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --pink-primary: #ff85a2;
            --pink-light: #fff0f3;
            --purple-soft: #cdb4db;
            --blue-soft: #a2d2ff;
            --peach: #ffcaaf;
        }
        body {
            background-color: #fff5f7;
            font-family: 'Quicksand', sans-serif;
            color: #555;
        }
        /* Sidebar xinh xắn */
        .sidebar {
            background: white;
            min-height: 100vh;
            border-right: 2px solid #fbe4e9;
            box-shadow: 5px 0 15px rgba(255, 133, 162, 0.05);
        }
        .sidebar h4 {
            font-family: 'Pacifico', cursive;
            color: var(--pink-primary);
            font-size: 1.8rem;
        }
        .nav-link {
            color: #666;
            font-weight: 600;
            padding: 12px 20px;
            margin-bottom: 5px;
            border-radius: 50px;
            transition: 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            background-color: var(--pink-light);
            color: var(--pink-primary);
            padding-left: 25px;
        }
        
        /* Card thống kê dễ thương */
        .stat-card {
            border: none;
            border-radius: 25px;
            color: white;
            padding: 25px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .bg-purple { background: linear-gradient(135deg, #cdb4db 0%, #a2d2ff 100%); }
        .bg-pink { background: linear-gradient(135deg, #ffafcc 0%, #ffc8dd 100%); }
        .bg-orange { background: linear-gradient(135deg, #ffcaaf 0%, #ffd6a5 100%); }
        
        /* Card trắng nội dung */
        .content-card {
            background: white;
            border-radius: 30px;
            border: 2px solid #fff0f3;
            box-shadow: 0 10px 30px rgba(255, 133, 162, 0.1);
            padding: 25px;
        }

        /* Table cute */
        .table thead th {
            border: none;
            color: var(--pink-primary);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.85rem;
        }
        .table td { border-bottom: 1px solid #fff0f3; padding: 15px 10px; }
        
        .welcome-text {
            font-family: 'Pacifico', cursive;
            color: var(--pink-primary);
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <div class="col-md-2 sidebar p-4">
                <div class="text-center mb-5">
                    <h4>Admin Panel ✨</h4>
                    <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger">Manager</span>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link active" href="index.php">🏠 Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="add_product.php">🎁 Thêm đồ mới</a></li>
                    <li class="nav-item"><a class="nav-link" href="manage_products.php">👗 Kho hàng</a></li>
                    <li class="nav-item"><a class="nav-link" href="manage_orders.php">🛒 Đơn hàng</a></li>
                    <li class="nav-item"><a class="nav-link" href="manage_users.php">👥 Khách iu</a></li>
                    <li class="nav-item mt-3 pt-3 border-top">
                        <a class="nav-link text-secondary" href="../index.php">🌐 Xem Shop</a>
                    </li>
                    <li class="nav-item"><a class="nav-link text-danger" href="../logout.php">🚪 Bye bye</a></li>
                </ul>
            </div>

            <div class="col-md-10 p-5">
                <h2 class="welcome-text">Chào mừng trở lại, Admin xinh đẹp! 🌸</h2>
                
                <div class="row g-4 mb-5">
                    <div class="col-md-4">
                        <div class="stat-card bg-purple">
                            <h6 class="fw-bold text-uppercase opacity-75">Tổng sản phẩm</h6>
                            <h2 class="fw-bold display-5 mb-0"><?php echo $total_products; ?></h2>
                            <small>Mẫu đang bán chạy</small>
                            <i class="fa fa-tshirt position-absolute" style="right: 20px; bottom: 20px; font-size: 3rem; opacity: 0.2;"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card bg-pink">
                            <h6 class="fw-bold text-uppercase opacity-75">Doanh thu</h6>
                            <h2 class="fw-bold display-5 mb-0"><?php echo number_format($total_revenue); ?>đ</h2>
                            <small>Tiền về túi ting ting</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card bg-orange">
                            <h6 class="fw-bold text-uppercase opacity-75">Đơn mới chờ duyệt</h6>
                            <h2 class="fw-bold display-5 mb-0"><?php echo $new_orders; ?></h2>
                            <small>Cần xử lý ngay nhé</small>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-8">
                        <div class="content-card h-100">
                            <h5 class="fw-bold mb-4" style="color: #ff85a2;">📊 Biểu đồ doanh thu tuần qua</h5>
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="content-card h-100">
                            <h5 class="fw-bold mb-4" style="color: #ff85a2;">Vừa mới đặt hàng 👇</h5>
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tbody>
                                        <?php if($activities->num_rows > 0): ?>
                                            <?php while($act = $activities->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($act['fullname']); ?></span><br>
                                                    <small class="text-muted">#<?php echo $act['id']; ?></small>
                                                </td>
                                                <td class="text-end">
                                                    <div class="fw-bold text-danger"><?php echo number_format($act['total_price']); ?>đ</div>
                                                    <small class="text-muted" style="font-size: 0.7rem;"><?php echo date('d/m H:i', strtotime($act['created_at'])); ?></small>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td class="text-center text-muted">Chưa có ai mua hàng cả hic...</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <a href="manage_orders.php" class="btn btn-outline-danger w-100 rounded-pill mt-2">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('revenueChart').getContext('2d');
        const myChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dates); ?>,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: <?php echo json_encode($sales); ?>,
                    backgroundColor: 'rgba(255, 133, 162, 0.2)',
                    borderColor: '#ff85a2',
                    borderWidth: 3,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#ff85a2',
                    pointRadius: 5,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#fff0f3' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    </script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>