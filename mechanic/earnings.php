<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php'; // Added constants

// Check if user is logged in and is a mechanic
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_MECHANIC) {
    header('Location: ../auth/login.php');
    exit();
}

$mechanic_id = $_SESSION['user_id'];

// Get date range from URL parameters or default to current month
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Get completed services count
$sql = "SELECT COUNT(*) as completed_services FROM service_requests 
        WHERE mechanic_id = :mechanic_id AND status = 'completed' 
        AND DATE(completed_at) BETWEEN :start_date AND :end_date";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->bindParam(':start_date', $start_date, PDO::PARAM_STR);
$stmt->bindParam(':end_date', $end_date, PDO::PARAM_STR);
$stmt->execute();
$completed_services = $stmt->fetch(PDO::FETCH_ASSOC)['completed_services'];

// Get total earnings (paid)
$sql = "SELECT SUM(amount) as total_earnings FROM service_requests 
        WHERE mechanic_id = :mechanic_id AND status = 'completed' AND payment_status = 'paid'
        AND DATE(completed_at) BETWEEN :start_date AND :end_date";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->bindParam(':start_date', $start_date, PDO::PARAM_STR);
$stmt->bindParam(':end_date', $end_date, PDO::PARAM_STR);
$stmt->execute();
$total_earnings = $stmt->fetch(PDO::FETCH_ASSOC)['total_earnings'] ?? 0;

// Get pending earnings (unpaid)
$sql = "SELECT SUM(amount) as pending_earnings FROM service_requests 
        WHERE mechanic_id = :mechanic_id AND status = 'completed' AND payment_status = 'pending'";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$pending_earnings = $stmt->fetch(PDO::FETCH_ASSOC)['pending_earnings'] ?? 0;

// Get earnings history
$sql = "SELECT sr.id, sr.amount, sr.completed_at, sr.payment_status, 
        u.first_name, u.last_name, v.make, v.model
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        LEFT JOIN vehicles v ON sr.vehicle_id = v.id
        WHERE sr.mechanic_id = :mechanic_id AND sr.status = 'completed'
        AND DATE(sr.completed_at) BETWEEN :start_date AND :end_date
        ORDER BY sr.completed_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->bindParam(':start_date', $start_date, PDO::PARAM_STR);
$stmt->bindParam(':end_date', $end_date, PDO::PARAM_STR);
$stmt->execute();
$earnings_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly earnings for the past 6 months
$sql = "SELECT DATE_FORMAT(completed_at, '%Y-%m') as month, 
        SUM(amount) as earnings,
        COUNT(*) as services
        FROM service_requests 
        WHERE mechanic_id = :mechanic_id AND status = 'completed' AND payment_status = 'paid'
        AND completed_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(completed_at, '%Y-%m')
        ORDER BY month DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$monthly_earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Earnings</title>
    <style>
        /* Base Reset & Typography */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 16px;
            line-height: 1.6;
            color: #333;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }
        h1 {
            color: #2c3e50;
            font-size: 2.2rem;
            font-weight: 700;
        }
        .nav-links {
            display: flex;
            gap: 15px;
        }
        .nav-links a {
            color: #4facfe;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .nav-links a:hover {
            background: #4facfe;
            color: white;
        }
        
        /* Date Filter */
        .date-filter {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        .date-filter input, .date-filter button {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .date-filter button {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .date-filter button:hover {
            background: linear-gradient(135deg, #2196F3, #21CBF3);
            transform: translateY(-2px);
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 30px 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(79, 172, 254, 0.15);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(79, 172, 254, 0.25);
        }
        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .stat-card p {
            color: #7f8c8d;
            font-weight: 500;
        }
        .stat-card.earnings {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            color: white;
        }
        .stat-card.earnings::before {
            background: rgba(255,255,255,0.3);
        }
        .stat-card.earnings h3,
        .stat-card.earnings p {
            color: white;
        }
        .stat-card.pending {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
        }
        .stat-card.pending::before {
            background: rgba(255,255,255,0.3);
        }
        .stat-card.pending h3,
        .stat-card.pending p {
            color: white;
        }
        
        /* Card Styles */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .card-header {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            padding: 20px 25px;
            font-weight: 600;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-body {
            padding: 25px;
        }
        
        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
            position: sticky;
            top: 0;
        }
        tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Status Badges */
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-paid {
            background: #d4edda;
            color: #155724;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        /* Button Styles */
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #2196F3, #21CBF3);
            transform: translateY(-2px);
        }
        
        .no-data {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 40px;
            font-size: 16px;
        }
        
        /* Trend indicators */
        .trend {
            font-weight: bold;
        }
        .trend-up {
            color: #28a745;
        }
        .trend-down {
            color: #dc3545;
        }
        .trend-neutral {
            color: #6c757d;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            header {
                flex-direction: column;
                gap: 15px;
            }
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            .date-filter {
                flex-direction: column;
                align-items: stretch;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            table {
                font-size: 14px;
            }
            th, td {
                padding: 10px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>💰 My Earnings</h1>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="requests.php">Requests</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <!-- Date Filter -->
        <div class="date-filter">
            <form method="GET" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                <label for="start_date">From:</label>
                <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                
                <label for="end_date">To:</label>
                <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                
                <button type="submit">Filter</button>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">🔧</div>
                <h3><?= $completed_services ?></h3>
                <p>Completed Services</p>
            </div>
            
            <div class="stat-card earnings">
                <div class="icon">💵</div>
                <h3>₹<?= number_format($total_earnings, 2) ?></h3>
                <p>Total Earnings</p>
            </div>
            
            <div class="stat-card pending">
                <div class="icon">⏳</div>
                <h3>₹<?= number_format($pending_earnings, 2) ?></h3>
                <p>Pending Earnings</p>
            </div>
            
            <div class="stat-card">
                <div class="icon">📊</div>
                <h3>₹<?= $completed_services > 0 ? number_format($total_earnings / $completed_services, 2) : '0.00' ?></h3>
                <p>Average per Service</p>
            </div>
        </div>

        <!-- Earnings History -->
        <div class="card">
            <div class="card-header">
                📋 Earnings History
            </div>
            <div class="card-body">
                <?php if (count($earnings_history) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Service ID</th>
                                    <th>Customer</th>
                                    <th>Vehicle</th>
                                    <th>Completed</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($earnings_history as $earning): ?>
                                    <tr>
                                        <td>#<?= htmlspecialchars($earning['id']) ?></td>
                                        <td><?= htmlspecialchars($earning['first_name'] . ' ' . $earning['last_name']) ?></td>
                                        <td><?= htmlspecialchars($earning['make'] . ' ' . $earning['model']) ?></td>
                                        <td><?= date('M j, Y', strtotime($earning['completed_at'])) ?></td>
                                        <td>₹<?= number_format($earning['amount'], 2) ?></td>
                                        <td>
                                            <span class="status status-<?= $earning['payment_status'] ?>">
                                                <?= ucfirst($earning['payment_status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No earnings data available for the selected date range.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Earnings -->
        <div class="card">
            <div class="card-header">
                📈 Monthly Earnings
            </div>
            <div class="card-body">
                <?php if (count($monthly_earnings) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Services</th>
                                    <th>Earnings</th>
                                    <th>Avg per Service</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthly_earnings as $month): ?>
                                    <tr>
                                        <td><?= date('F Y', strtotime($month['month'] . '-01')) ?></td>
                                        <td><?= $month['services'] ?></td>
                                        <td>₹<?= number_format($month['earnings'], 2) ?></td>
                                        <td>₹<?= number_format($month['earnings'] / $month['services'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No monthly earnings data available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>