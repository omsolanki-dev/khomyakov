<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
include '../includes/analytics-functions.php';

$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];

$returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$returns_result = $conn->query($returns_query);
$pending_returns = $returns_result->fetch_assoc()['count'];

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

// Get selected period (default: last 30 days)
$period = $_GET['period'] ?? '30days';
$dates = get_date_range($period);
$start_date = $dates['start'];
$end_date = $dates['end'];

// Get previous period for comparison
$prev_dates = get_previous_period_dates($start_date, $end_date);

// Current period metrics
$current_revenue = get_total_revenue($conn, $start_date, $end_date);
$current_orders = get_orders_count($conn, $start_date, $end_date);
$current_aov = get_average_order_value($conn, $start_date, $end_date);
$current_customers = get_new_customers_count($conn, $start_date, $end_date);

// Previous period metrics
$prev_revenue = get_total_revenue($conn, $prev_dates['start'], $prev_dates['end']);
$prev_orders = get_orders_count($conn, $prev_dates['start'], $prev_dates['end']);
$prev_aov = get_average_order_value($conn, $prev_dates['start'], $prev_dates['end']);
$prev_customers = get_new_customers_count($conn, $prev_dates['start'], $prev_dates['end']);

// Calculate percentage changes
$revenue_change = get_percentage_change($current_revenue, $prev_revenue);
$orders_change = get_percentage_change($current_orders, $prev_orders);
$aov_change = get_percentage_change($current_aov, $prev_aov);
$customers_change = get_percentage_change($current_customers, $prev_customers);

// Get chart data
$revenue_trend = get_revenue_by_period($conn, $start_date, $end_date);
$top_products = get_top_products($conn, 10, $start_date, $end_date);
$orders_by_status = get_orders_by_status($conn, $start_date, $end_date);
$sales_by_category = get_sales_by_category($conn, $start_date, $end_date);
$payment_methods = get_orders_by_payment_method($conn, $start_date, $end_date);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - <?php echo BRAND_NAME; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            scrollbar-width: thin;
            scrollbar-color: #002e7a transparent;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #002e7a; border-radius: 0; }
        ::-webkit-scrollbar-thumb:hover { background: #001c4a; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #1a1a1a;
            color: white;
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            padding: 0 25px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 25px;
        }
        
        .sidebar-brand h1 {
            font-size: 20px;
            font-weight: 500;
        }
        
        .sidebar-nav {
            padding: 0 15px;
        }
        
        .sidebar-nav a {
            display: block;
            padding: 12px 15px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 5px;
            transition: all 0.2s;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar-divider {
            margin: 20px 0;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 28px;
            color: #1a1a1a;
        }
        
        .period-selector {
            display: flex;
            gap: 10px;
        }
        
        .period-btn {
            padding: 8px 16px;
            border: 1px solid #ddd;
            background: white;
            color: #333;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .period-btn:hover, .period-btn.active {
            background: #002e7a;
            color: white;
            border-color: #002e7a;
        }
        
        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .kpi-card {
            background: white;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .kpi-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
        }
        
        .kpi-value {
            font-size: 32px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 8px;
        }
        
        .kpi-change {
            font-size: 14px;
            font-weight: 500;
        }
        
        .kpi-change.positive {
            color: #1E8E3E;
        }
        
        .kpi-change.negative {
            color: #D93025;
        }
        
        /* Charts */
        .charts-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .chart-card {
            background: white;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .chart-card h2 {
            font-size: 18px;
            color: #1a1a1a;
            margin-bottom: 20px;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        .chart-container.large {
            height: 400px;
        }
        
        .two-col {
            grid-template-columns: 1fr 1fr;
        }
        
        @media (max-width: 968px) {
            .sidebar {
                width: 200px;
            }
            .main-content {
                margin-left: 200px;
            }
            .two-col {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
            }
            .period-selector {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <h1><?php echo BRAND_NAME; ?> Admin</h1>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="analytics.php" class="active">Analytics</a>
                <a href="products.php">Products</a>
                <a href="inventory.php">Inventory</a>
                <a href="orders.php">Orders</a>
                <a href="returns.php">Returns <?php if($pending_returns > 0) echo "($pending_returns)"; ?></a>
                <a href="reviews.php">Reviews</a>
                
                <a href="newsletter.php">Newsletter</a>
                <a href="contacts.php">Messages <?php if($unread_contacts_count > 0) echo "($unread_contacts_count)"; ?></a>
                <a href="users.php">Users</a>
                <a href="categories.php">Categories</a>
                <a href="lookbook.php">Lookbook</a>
                <a href="hero.php">Hero Image</a>
                <a href="settings.php">Site Settings</a>
                <div class="sidebar-divider"></div>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Analytics Dashboard</h1>
                <div style="display: flex; gap: 15px; align-items: center;">
                    <div class="period-selector">
                        <a href="?period=today" class="period-btn <?php echo $period == 'today' ? 'active' : ''; ?>">Today</a>
                        <a href="?period=7days" class="period-btn <?php echo $period == '7days' ? 'active' : ''; ?>">7 Days</a>
                        <a href="?period=30days" class="period-btn <?php echo $period == '30days' ? 'active' : ''; ?>">30 Days</a>
                        <a href="?period=this_month" class="period-btn <?php echo $period == 'this_month' ? 'active' : ''; ?>">This Month</a>
                        <a href="?period=this_year" class="period-btn <?php echo $period == 'this_year' ? 'active' : ''; ?>">This Year</a>
                    </div>
                    <div style="position: relative;">
                        <button onclick="toggleExportMenu()" style="padding: 8px 16px; background: #002e7a; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">
                            📥 Export Data
                        </button>
                        <div id="exportMenu" style="display: none; position: absolute; right: 0; top: 100%; margin-top: 5px; background: white; border: 1px solid #ddd; border-radius: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); min-width: 180px; z-index: 1000;">
                            <a href="export.php?type=revenue&period=<?php echo $period; ?>" style="display: block; padding: 10px 15px; color: #333; text-decoration: none; border-bottom: 1px solid #f0f0f0;">Revenue Data</a>
                            <a href="export.php?type=products&period=<?php echo $period; ?>" style="display: block; padding: 10px 15px; color: #333; text-decoration: none; border-bottom: 1px solid #f0f0f0;">Top Products</a>
                            <a href="export.php?type=orders&period=<?php echo $period; ?>" style="display: block; padding: 10px 15px; color: #333; text-decoration: none; border-bottom: 1px solid #f0f0f0;">Orders</a>
                            <a href="export.php?type=customers&period=<?php echo $period; ?>" style="display: block; padding: 10px 15px; color: #333; text-decoration: none;">Customers</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Total Revenue</div>
                    <div class="kpi-value">₹<?php echo number_format($current_revenue, 2); ?></div>
                    <div class="kpi-change <?php echo $revenue_change >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $revenue_change >= 0 ? '↑' : '↓'; ?> <?php echo abs($revenue_change); ?>% vs previous period
                    </div>
                </div>
                
                <div class="kpi-card">
                    <div class="kpi-label">Total Orders</div>
                    <div class="kpi-value"><?php echo number_format($current_orders); ?></div>
                    <div class="kpi-change <?php echo $orders_change >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $orders_change >= 0 ? '↑' : '↓'; ?> <?php echo abs($orders_change); ?>% vs previous period
                    </div>
                </div>
                
                <div class="kpi-card">
                    <div class="kpi-label">Average Order Value</div>
                    <div class="kpi-value">₹<?php echo number_format($current_aov, 2); ?></div>
                    <div class="kpi-change <?php echo $aov_change >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $aov_change >= 0 ? '↑' : '↓'; ?> <?php echo abs($aov_change); ?>% vs previous period
                    </div>
                </div>
                
                <div class="kpi-card">
                    <div class="kpi-label">New Customers</div>
                    <div class="kpi-value"><?php echo number_format($current_customers); ?></div>
                    <div class="kpi-change <?php echo $customers_change >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $customers_change >= 0 ? '↑' : '↓'; ?> <?php echo abs($customers_change); ?>% vs previous period
                    </div>
                </div>
            </div>

            <!-- Revenue Trend Chart -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h2>Revenue Trend</h2>
                    <div class="chart-container large">
                        <canvas id="revenueTrendChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Two Column Charts -->
            <div class="charts-grid two-col">
                <div class="chart-card">
                    <h2>Top 10 Products</h2>
                    <div class="chart-container">
                        <canvas id="topProductsChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h2>Orders by Status</h2>
                    <div class="chart-container">
                        <canvas id="orderStatusChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="charts-grid two-col">
                <div class="chart-card">
                    <h2>Sales by Category</h2>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h2>Payment Methods</h2>
                    <div class="chart-container">
                        <canvas id="paymentMethodChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Revenue Trend Chart
        const revenueTrendData = <?php echo json_encode($revenue_trend); ?>;
        const revenueTrendCtx = document.getElementById('revenueTrendChart').getContext('2d');
        new Chart(revenueTrendCtx, {
            type: 'line',
            data: {
                labels: revenueTrendData.map(d => d.date),
                datasets: [{
                    label: 'Revenue (₹)',
                    data: revenueTrendData.map(d => parseFloat(d.revenue)),
                    borderColor: '#002e7a',
                    backgroundColor: 'rgba(0, 46, 122, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Top Products Chart
        const topProductsData = <?php echo json_encode($top_products); ?>;
        const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
        new Chart(topProductsCtx, {
            type: 'bar',
            data: {
                labels: topProductsData.map(p => p.name.substring(0, 20) + (p.name.length > 20 ? '...' : '')),
                datasets: [{
                    label: 'Revenue (₹)',
                    data: topProductsData.map(p => parseFloat(p.revenue)),
                    backgroundColor: '#002e7a'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Order Status Chart
        const orderStatusData = <?php echo json_encode($orders_by_status); ?>;
        const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
        new Chart(orderStatusCtx, {
            type: 'doughnut',
            data: {
                labels: orderStatusData.map(s => s.status.charAt(0).toUpperCase() + s.status.slice(1)),
                datasets: [{
                    data: orderStatusData.map(s => parseInt(s.count)),
                    backgroundColor: ['#002e7a', '#1E8E3E', '#FFC107', '#D93025', '#6B6B6B']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Category Chart
        const categoryData = <?php echo json_encode($sales_by_category); ?>;
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: categoryData.map(c => c.category),
                datasets: [{
                    label: 'Revenue (₹)',
                    data: categoryData.map(c => parseFloat(c.revenue)),
                    backgroundColor: '#002e7a'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Payment Method Chart
        const paymentData = <?php echo json_encode($payment_methods); ?>;
        const paymentCtx = document.getElementById('paymentMethodChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'pie',
            data: {
                labels: paymentData.map(p => p.payment_method.toUpperCase()),
                datasets: [{
                    data: paymentData.map(p => parseInt(p.count)),
                    backgroundColor: ['#002e7a', '#1E8E3E', '#FFC107']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Toggle export menu
        function toggleExportMenu() {
            const menu = document.getElementById('exportMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        // Close export menu when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('exportMenu');
            const button = event.target.closest('button');
            
            if (!button && menu.style.display === 'block') {
                menu.style.display = 'none';
            }
        });
    </script>
</body>
</html>
