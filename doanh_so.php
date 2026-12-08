<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$ngayTrongTuan = [];
for ($offset = 6; $offset >= 0; $offset--) {
    $ngayTrongTuan[] = date('d/m', strtotime('-' . $offset . ' days'));
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Doanh số bán hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink: #1d2c3d; --muted: #718096; --blue: #2058a4; --line: #e4e9ef; }
        body { background: #f5f7fa; color: var(--ink); }
        .dashboard { max-width: 1240px; }
        .metric { min-height: 132px; border: 1px solid var(--line); border-top: 3px solid var(--metric-color); }
        .metric-label { color: var(--muted); font-size: .9rem; }
        .metric-value { font-size: 2rem; font-weight: 750; }
        .panel { border: 1px solid var(--line); }
        .sales-chart { height: 190px; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; align-items: end; }
        .sales-day { height: 100%; display: flex; flex-direction: column; justify-content: end; align-items: center; gap: 8px; color: var(--muted); font-size: .78rem; }
        .sales-bar-track { width: min(100%, 42px); height: 150px; display: flex; align-items: end; background: #edf2f7; border-radius: 4px 4px 0 0; overflow: hidden; }
        .sales-bar { width: 100%; min-height: 2px; background: #3478ce; border-radius: 4px 4px 0 0; }
        .table thead th { color: var(--muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
        @media (max-width: 575.98px) { .metric-value { font-size: 1.55rem; } .sales-chart { gap: 5px; } .sales-day { font-size: .68rem; } }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="container dashboard py-4 py-lg-5">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3 mb-4">
            <div>
                <p class="text-primary small fw-bold text-uppercase mb-1">Tổng quan cửa hàng</p>
                <h1 class="h2 mb-1">Doanh số bán hàng</h1>
                <p class="text-secondary mb-0">Theo dõi đơn đặt hàng và giá trị bán trong ngày.</p>
            </div>
            <a href="index.php" class="btn btn-outline-primary">Quản lý sản phẩm</a>
        </div>

        <section class="row g-3 mb-4" aria-label="Chỉ số bán hàng">
            <div class="col-12 col-md-4">
                <div class="metric bg-white rounded p-3" style="--metric-color:#2058a4">
                    <div class="metric-label">Doanh số đơn chưa hủy</div>
                    <div class="metric-value mt-2">--</div>
                    <small class="text-secondary">Chờ kết nối dữ liệu đơn hàng</small>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="metric bg-white rounded p-3" style="--metric-color:#df8358">
                    <div class="metric-label">Doanh số tháng này</div>
                    <div class="metric-value mt-2">--</div>
                    <small class="text-secondary"><?php echo date('m/Y'); ?></small>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="metric bg-white rounded p-3" style="--metric-color:#428b72">
                    <div class="metric-label">Đơn mới cần xử lý</div>
                    <div class="metric-value mt-2">--</div>
                    <small class="text-secondary">Chờ kết nối dữ liệu đơn hàng</small>
                </div>
            </div>
        </section>

        <section class="panel bg-white rounded p-3 p-md-4 mb-4">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h2 class="h5 mb-1">Doanh số 7 ngày gần nhất</h2>
                    <p class="small text-secondary mb-0">Biểu đồ sẽ hiển thị sau khi có dữ liệu đơn hàng.</p>
                </div>
            </div>
            <div class="sales-chart" role="img" aria-label="Biểu đồ doanh số theo ngày trong 7 ngày gần nhất">
                <?php foreach ($ngayTrongTuan as $day): ?>
                    <div class="sales-day">
                        <div class="sales-bar-track"><div class="sales-bar" style="height: 1%"></div></div>
                        <span><?php echo htmlspecialchars($day, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel bg-white rounded">
            <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h5 mb-1">Đơn hàng gần đây</h2>
                    <p class="small text-secondary mb-0">Danh sách đơn sẽ hiển thị sau khi kết nối dữ liệu.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-3 ps-md-4">Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Trạng thái</th><th class="text-end pe-3 pe-md-4">Tổng tiền</th></tr></thead>
                    <tbody>
                        <tr><td class="p-4 text-center text-secondary" colspan="5">Chưa kết nối dữ liệu đơn hàng.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>