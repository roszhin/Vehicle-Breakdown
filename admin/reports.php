<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Include database connection
require_once '../config/database.php';

$error = '';
$success = '';
$reports = [];
$mechanic_details = [];
$invoice_details = [];
$mechanic_services = [];

// Get filter parameters
$mechanic_id = $_GET['mechanic_id'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$status = $_GET['status'] ?? '';
$view_services = $_GET['view_services'] ?? '';

// Handle report download
if (isset($_GET['download_report'])) {
    $download_mechanic_id = $_GET['download_report'];
    downloadMechanicReport($download_mechanic_id, $pdo);
    exit();
}

// Fetch all mechanics for filter dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, first_name, last_name, email, phone 
        FROM users 
        WHERE user_type = 'mechanic' 
        ORDER BY first_name, last_name
    ");
    $stmt->execute();
    $mechanics = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching mechanics: " . $e->getMessage();
}

// Build the main report query with filters
try {
    $sql = "
        SELECT 
            sr.id as request_id,
            sr.description,
            sr.status,
            sr.amount,
            sr.payment_status,
            sr.created_at,
            sr.accepted_at,
            sr.completed_at,
            sr.vehicle_info,
            sr.vehicle_number,
            u.id as user_id,
            u.first_name as user_first_name,
            u.last_name as user_last_name,
            u.phone as user_phone,
            m.id as mechanic_id,
            m.first_name as mechanic_first_name,
            m.last_name as mechanic_last_name,
            m.phone as mechanic_phone,
            p.invoice_pdf_path,
            p.created_at as payment_date,
            f.rating,
            f.comment as feedback
        FROM service_requests sr
        LEFT JOIN users u ON sr.user_id = u.id
        LEFT JOIN users m ON sr.mechanic_id = m.id
        LEFT JOIN payments p ON sr.id = p.request_id
        LEFT JOIN feedback f ON sr.id = f.request_id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Apply filters
    if (!empty($mechanic_id)) {
        $sql .= " AND sr.mechanic_id = ?";
        $params[] = $mechanic_id;
    }
    
    if (!empty($start_date)) {
        $sql .= " AND DATE(sr.created_at) >= ?";
        $params[] = $start_date;
    }
    
    if (!empty($end_date)) {
        $sql .= " AND DATE(sr.created_at) <= ?";
        $params[] = $end_date;
    }
    
    if (!empty($status) && $status !== 'all') {
        $sql .= " AND sr.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY sr.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error generating reports: " . $e->getMessage();
}

// Get mechanic performance summary
try {
    $summary_sql = "
        SELECT 
            m.id as mechanic_id,
            m.first_name,
            m.last_name,
            COUNT(sr.id) as total_requests,
            SUM(CASE WHEN sr.status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
            SUM(CASE WHEN sr.status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
            SUM(CASE WHEN sr.status IN ('accepted', 'en_route', 'on_site') THEN 1 ELSE 0 END) as active_requests,
            SUM(CASE WHEN sr.status = 'completed' THEN sr.amount ELSE 0 END) as total_earnings,
            AVG(CASE WHEN sr.status = 'completed' THEN f.rating ELSE NULL END) as avg_rating
        FROM users m
        LEFT JOIN service_requests sr ON m.id = sr.mechanic_id
        LEFT JOIN feedback f ON sr.id = f.request_id
        WHERE m.user_type = 'mechanic'
        GROUP BY m.id, m.first_name, m.last_name
        ORDER BY total_earnings DESC
    ";
    
    $summary_stmt = $pdo->prepare($summary_sql);
    $summary_stmt->execute();
    $mechanic_summary = $summary_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error .= " Error fetching summary: " . $e->getMessage();
}

// Handle viewing specific mechanic details
if (isset($_GET['view_mechanic'])) {
    $view_mechanic_id = $_GET['view_mechanic'];
    
    try {
        $detail_sql = "
            SELECT 
                u.*,
                m.specialization,
                m.experience,
                m.hourly_rate,
                m.availability,
                m.address,
                m.city,
                m.state,
                m.zip_code,
                m.bio,
                COUNT(sr.id) as total_services,
                AVG(f.rating) as average_rating
            FROM users u
            LEFT JOIN mechanics m ON u.id = m.user_id
            LEFT JOIN service_requests sr ON u.id = sr.mechanic_id
            LEFT JOIN feedback f ON sr.id = f.request_id
            WHERE u.id = ?
            GROUP BY u.id
        ";
        
        $detail_stmt = $pdo->prepare($detail_sql);
        $detail_stmt->execute([$view_mechanic_id]);
        $mechanic_details = $detail_stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error = "Error fetching mechanic details: " . $e->getMessage();
    }
}

// Handle viewing specific mechanic services
if (isset($_GET['view_services'])) {
    $view_services_id = $_GET['view_services'];
    
    try {
        $services_sql = "
            SELECT 
                sr.id as request_id,
                sr.description,
                sr.status,
                sr.amount,
                sr.payment_status,
                sr.created_at,
                sr.accepted_at,
                sr.completed_at,
                sr.vehicle_info,
                sr.vehicle_number,
                u.first_name as user_first_name,
                u.last_name as user_last_name,
                u.phone as user_phone,
                p.invoice_pdf_path,
                f.rating,
                f.comment as feedback
            FROM service_requests sr
            LEFT JOIN users u ON sr.user_id = u.id
            LEFT JOIN payments p ON sr.id = p.request_id
            LEFT JOIN feedback f ON sr.id = f.request_id
            WHERE sr.mechanic_id = ?
            ORDER BY sr.created_at DESC
        ";
        
        $services_stmt = $pdo->prepare($services_sql);
        $services_stmt->execute([$view_services_id]);
        $mechanic_services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get mechanic name for the header
        $mechanic_stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
        $mechanic_stmt->execute([$view_services_id]);
        $current_mechanic = $mechanic_stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error = "Error fetching mechanic services: " . $e->getMessage();
    }
}

// Handle viewing invoice
if (isset($_GET['view_invoice'])) {
    $request_id = $_GET['view_invoice'];
    
    try {
        $invoice_sql = "
            SELECT 
                sr.*,
                p.*,
                u.first_name as user_first_name,
                u.last_name as user_last_name,
                u.phone as user_phone,
                m.first_name as mechanic_first_name,
                m.last_name as mechanic_last_name
            FROM service_requests sr
            LEFT JOIN payments p ON sr.id = p.request_id
            LEFT JOIN users u ON sr.user_id = u.id
            LEFT JOIN users m ON sr.mechanic_id = m.id
            WHERE sr.id = ?
        ";
        
        $invoice_stmt = $pdo->prepare($invoice_sql);
        $invoice_stmt->execute([$request_id]);
        $invoice_details = $invoice_stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error = "Error fetching invoice details: " . $e->getMessage();
    }
}

// Function to download mechanic report
function downloadMechanicReport($mechanic_id, $pdo) {
    try {
        // Get mechanic details
        $mechanic_stmt = $pdo->prepare("
            SELECT u.first_name, u.last_name, u.email, u.phone, 
                   m.specialization, m.experience, m.hourly_rate
            FROM users u 
            LEFT JOIN mechanics m ON u.id = m.user_id 
            WHERE u.id = ?
        ");
        $mechanic_stmt->execute([$mechanic_id]);
        $mechanic = $mechanic_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get mechanic services
        $services_stmt = $pdo->prepare("
            SELECT sr.*, u.first_name as user_first_name, u.last_name as user_last_name,
                   u.phone as user_phone, f.rating, f.comment as feedback
            FROM service_requests sr
            LEFT JOIN users u ON sr.user_id = u.id
            LEFT JOIN feedback f ON sr.id = f.request_id
            WHERE sr.mechanic_id = ?
            ORDER BY sr.created_at DESC
        ");
        $services_stmt->execute([$mechanic_id]);
        $services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate statistics
        $total_services = count($services);
        $completed_services = count(array_filter($services, fn($s) => $s['status'] === 'completed'));
        $total_earnings = array_sum(array_column($services, 'amount'));
        $average_rating = 0;
        $ratings = array_filter(array_column($services, 'rating'));
        if (!empty($ratings)) {
            $average_rating = array_sum($ratings) / count($ratings);
        }
        
        // Generate CSV content
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mechanic_report_' . $mechanic['first_name'] . '_' . $mechanic['last_name'] . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Add header information
        fputcsv($output, ['Mechanic Performance Report']);
        fputcsv($output, ['']);
        fputcsv($output, ['Mechanic Information:']);
        fputcsv($output, ['Name', $mechanic['first_name'] . ' ' . $mechanic['last_name']]);
        fputcsv($output, ['Email', $mechanic['email']]);
        fputcsv($output, ['Phone', $mechanic['phone']]);
        fputcsv($output, ['Specialization', $mechanic['specialization']]);
        fputcsv($output, ['Experience', $mechanic['experience'] . ' years']);
        fputcsv($output, ['Hourly Rate', '₹' . number_format($mechanic['hourly_rate'], 2)]);
        fputcsv($output, ['']);
        fputcsv($output, ['Performance Summary:']);
        fputcsv($output, ['Total Services', $total_services]);
        fputcsv($output, ['Completed Services', $completed_services]);
        fputcsv($output, ['Completion Rate', round(($completed_services / max($total_services, 1)) * 100, 2) . '%']);
        fputcsv($output, ['Total Earnings', '₹' . number_format($total_earnings, 2)]);
        fputcsv($output, ['Average Rating', number_format($average_rating, 2) . '/5']);
        fputcsv($output, ['']);
        fputcsv($output, ['Detailed Service History:']);
        fputcsv($output, ['Request ID', 'Customer Name', 'Vehicle Info', 'Description', 'Status', 'Amount', 'Payment Status', 'Created Date', 'Completed Date', 'Rating', 'Feedback']);
        
        // Add service data
        foreach ($services as $service) {
            fputcsv($output, [
                $service['id'],
                $service['user_first_name'] . ' ' . $service['user_last_name'],
                $service['vehicle_info'] . ' (' . $service['vehicle_number'] . ')',
                $service['description'],
                ucfirst($service['status']),
                '₹' . number_format($service['amount'] ?? 0, 2),
                ucfirst($service['payment_status'] ?? 'pending'),
                date('Y-m-d H:i', strtotime($service['created_at'])),
                $service['completed_at'] ? date('Y-m-d H:i', strtotime($service['completed_at'])) : 'N/A',
                $service['rating'] ?? 'N/A',
                $service['feedback'] ?? 'N/A'
            ]);
        }
        
        fclose($output);
        exit();
        
    } catch (PDOException $e) {
        // If CSV fails, redirect back with error
        header("Location: reports.php?error=" . urlencode("Error generating report: " . $e->getMessage()));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - Mechanic Performance</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
            border-radius: 10px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
        }
        
        .nav-links {
            display: flex;
            gap: 15px;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            font-size: 1.3rem;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #495057;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a67d8, #6b46c1);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
        }
        
        .btn-download {
            background: linear-gradient(135deg, #ff9a9e, #fad0c4);
            color: #333;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        th, td {
            padding: 12px 15px;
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
        
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-accepted { background: #cce5ff; color: #004085; }
        .status-en_route { background: #d4edda; color: #155724; }
        .status-on_site { background: #d1ecf1; color: #0c5460; }
        .status-completed { background: #e2e3e5; color: #383d41; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .payment-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .payment-paid { background: #d4edda; color: #155724; }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-failed { background: #f8d7da; color: #721c24; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert-error {
            background-color: #ffebee;
            border-left-color: #f44336;
            color: #c62828;
        }
        
        .alert-success {
            background-color: #e8f5e8;
            border-left-color: #4caf50;
            color: #2e7d32;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 80%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .invoice-preview {
            width: 100%;
            height: 600px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .back-button {
            margin-bottom: 20px;
        }
        
        .offline-indicator {
            position: fixed;
            top: 10px;
            right: 10px;
            background: #f5576c;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            z-index: 1001;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            display: none;
        }
        
        @media (max-width: 768px) {
            .filters {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="offline-indicator" id="offlineIndicator">🔴 Offline Mode</div>
    
    <header>
        <div class="header-content">
            <div>
                <h1>📊 Admin Reports Dashboard</h1>
                <p>Comprehensive overview of mechanic performance and service requests</p>
            </div>
            <nav class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="users.php">Manage Users</a>
                <a href="mechanics.php">Manage mechanic</a>
                <a href="../index.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Back button for mechanic services view -->
        <?php if (isset($_GET['view_services'])): ?>
            <div class="back-button">
                <a href="reports.php" class="btn btn-primary">← Back to All Reports</a>
            </div>
        <?php endif; ?>

        <!-- Statistics Overview -->
        <?php if (!isset($_GET['view_services'])): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= count($reports) ?></div>
                <div class="stat-label">Total Service Requests</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= count(array_filter($reports, fn($r) => $r['status'] === 'completed')) ?></div>
                <div class="stat-label">Completed Services</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?= count($mechanics) ?></div>
                <div class="stat-label">Active Mechanics</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Mechanic Performance Summary -->
        <?php if (!isset($_GET['view_services'])): ?>
        <div class="card">
            <div class="card-header">
                👨‍🔧 Mechanic Performance Summary
            </div>
            <div class="card-body">
                <?php if (count($mechanic_summary) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mechanic</th>
                                    <th>Total Requests</th>
                                    <th>Completed</th>
                                    <th>Active</th>
                                    <th>Pending</th>
                                    <th>Avg Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mechanic_summary as $mechanic): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($mechanic['first_name'] . ' ' . $mechanic['last_name']) ?></strong>
                                        </td>
                                        <td><?= $mechanic['total_requests'] ?></td>
                                        <td><?= $mechanic['completed_requests'] ?></td>
                                        <td><?= $mechanic['active_requests'] ?></td>
                                        <td><?= $mechanic['pending_requests'] ?></td>
                                        <td>
                                            <?php if ($mechanic['avg_rating']): ?>
                                                ⭐ <?= number_format($mechanic['avg_rating'], 1) ?>/5
                                            <?php else: ?>
                                                <em>No ratings</em>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="?view_mechanic=<?= $mechanic['mechanic_id'] ?>" class="btn btn-info btn-sm">View Details</a>
                                            <a href="?view_services=<?= $mechanic['mechanic_id'] ?>" class="btn btn-primary btn-sm">View Services</a>
                                            <a href="?download_report=<?= $mechanic['mechanic_id'] ?>" class="btn btn-download btn-sm">📥 Download Report</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No mechanic data available.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Specific Mechanic Services View -->
        <?php if (isset($_GET['view_services']) && !empty($mechanic_services)): ?>
        <div class="card">
            <div class="card-header">
                🔧 Services by <?= htmlspecialchars($current_mechanic['first_name'] . ' ' . $current_mechanic['last_name']) ?>
                <a href="?download_report=<?= $view_services_id ?>" class="btn btn-download">📥 Download Full Report</a>
            </div>
            <div class="card-body">
                <?php if (count($mechanic_services) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Customer</th>
                                    <th>Service Description</th>
                                    <th>Vehicle</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Created</th>
                                    <th>Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mechanic_services as $service): ?>
                                    <tr>
                                        <td>#<?= $service['request_id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($service['user_first_name'] . ' ' . $service['user_last_name']) ?></strong><br>
                                            <small>📞 <?= htmlspecialchars($service['user_phone'] ?? 'N/A') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($service['description']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($service['vehicle_info'] ?? 'N/A') ?>
                                            <?php if ($service['vehicle_number']): ?>
                                                <br><small>(<?= htmlspecialchars($service['vehicle_number']) ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($service['amount']): ?>
                                                <strong>₹<?= number_format($service['amount'], 2) ?></strong>
                                            <?php else: ?>
                                                <em>Not set</em>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status status-<?= $service['status'] ?>">
                                                <?= ucfirst(str_replace('_', ' ', $service['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="payment-status payment-<?= $service['payment_status'] ?>">
                                                <?= ucfirst($service['payment_status'] ?? 'pending') ?>
                                            </span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($service['created_at'])) ?></td>
                                        <td>
                                            <?php if ($service['rating']): ?>
                                                ⭐ <?= $service['rating'] ?>/5
                                            <?php else: ?>
                                                <em>No rating</em>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <?php if ($service['invoice_pdf_path'] && file_exists($service['invoice_pdf_path'])): ?>
                                                <a href="?view_invoice=<?= $service['request_id'] ?>" class="btn btn-success btn-sm">View Invoice</a>
                                                <a href="<?= htmlspecialchars($service['invoice_pdf_path']) ?>" 
                                                   class="btn btn-info btn-sm" 
                                                   target="_blank"
                                                   download="invoice_<?= $service['request_id'] ?>.pdf">
                                                    Download
                                                </a>
                                            <?php else: ?>
                                                <span class="btn btn-warning btn-sm">No Invoice</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No services found for this mechanic.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <?php if (!isset($_GET['view_services'])): ?>
        <div class="card">
            <div class="card-header">
                🔍 Filter Reports
            </div>
            <div class="card-body">
                <form method="GET" class="filters">
                    <div class="filter-group">
                        <label for="mechanic_id">Mechanic</label>
                        <select name="mechanic_id" id="mechanic_id">
                            <option value="">All Mechanics</option>
                            <?php foreach ($mechanics as $mechanic): ?>
                                <option value="<?= $mechanic['id'] ?>" <?= $mechanic_id == $mechanic['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mechanic['first_name'] . ' ' . $mechanic['last_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($start_date) ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="end_date">End Date</label>
                        <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($end_date) ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Status</label>
                        <select name="status" id="status">
                            <option value="all">All Statuses</option>
                            <option value="pending" <?= $status == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="accepted" <?= $status == 'accepted' ? 'selected' : '' ?>>Accepted</option>
                            <option value="en_route" <?= $status == 'en_route' ? 'selected' : '' ?>>En Route</option>
                            <option value="on_site" <?= $status == 'on_site' ? 'selected' : '' ?>>On Site</option>
                            <option value="completed" <?= $status == 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $status == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="filter-group" style="grid-column: 1 / -1; text-align: center;">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="reports.php" class="btn btn-warning">Reset Filters</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Detailed Reports Table -->
        <?php if (!isset($_GET['view_services']) && !isset($_GET['view_services'])): ?>
        <div class="card">
            <div class="card-header">
                📋 Detailed Service Reports
            </div>
            <div class="card-body">
                <?php if (count($reports) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Customer</th>
                                    <th>Mechanic</th>
                                    <th>Service Description</th>
                                    <th>Vehicle</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Created</th>
                                    <th>Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reports as $report): ?>
                                    <tr>
                                        <td>#<?= $report['request_id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($report['user_first_name'] . ' ' . $report['user_last_name']) ?></strong><br>
                                            <small>📞 <?= htmlspecialchars($report['user_phone'] ?? 'N/A') ?></small>
                                        </td>
                                        <td>
                                            <?php if ($report['mechanic_first_name']): ?>
                                                <strong><?= htmlspecialchars($report['mechanic_first_name'] . ' ' . $report['mechanic_last_name']) ?></strong><br>
                                                <small>📞 <?= htmlspecialchars($report['mechanic_phone'] ?? 'N/A') ?></small>
                                            <?php else: ?>
                                                <em>Not assigned</em>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($report['description']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($report['vehicle_info'] ?? 'N/A') ?>
                                            <?php if ($report['vehicle_number']): ?>
                                                <br><small>(<?= htmlspecialchars($report['vehicle_number']) ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($report['amount']): ?>
                                                <strong>₹<?= number_format($report['amount'], 2) ?></strong>
                                            <?php else: ?>
                                                <em>Not set</em>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status status-<?= $report['status'] ?>">
                                                <?= ucfirst(str_replace('_', ' ', $report['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="payment-status payment-<?= $report['payment_status'] ?>">
                                                <?= ucfirst($report['payment_status'] ?? 'pending') ?>
                                            </span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($report['created_at'])) ?></td>
                                        <td>
                                            <?php if ($report['rating']): ?>
                                                ⭐ <?= $report['rating'] ?>/5
                                            <?php else: ?>
                                                <em>No rating</em>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <?php if ($report['invoice_pdf_path'] && file_exists($report['invoice_pdf_path'])): ?>
                                                <a href="?view_invoice=<?= $report['request_id'] ?>" class="btn btn-success btn-sm">View Invoice</a>
                                                <a href="<?= htmlspecialchars($report['invoice_pdf_path']) ?>" 
                                                   class="btn btn-info btn-sm" 
                                                   target="_blank"
                                                   download="invoice_<?= $report['request_id'] ?>.pdf">
                                                    Download
                                                </a>
                                            <?php else: ?>
                                                <span class="btn btn-warning btn-sm">No Invoice</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No reports found with the selected filters.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Invoice Modal -->
    <div id="invoiceModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Invoice Preview</h2>
            <?php if (!empty($invoice_details)): ?>
                <div class="invoice-preview">
                    <iframe src="<?= htmlspecialchars($invoice_details['invoice_pdf_path']) ?>" 
                            width="100%" height="100%" frameborder="0"></iframe>
                </div>
                <div style="margin-top: 20px; text-align: center;">
                    <a href="<?= htmlspecialchars($invoice_details['invoice_pdf_path']) ?>" 
                       class="btn btn-primary" 
                       target="_blank"
                       download="invoice_<?= $invoice_details['id'] ?>.pdf">
                        Download Invoice
                    </a>
                </div>
            <?php else: ?>
                <p>Invoice not found.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Service Worker Registration -->
    <script>
        // Register service worker for offline functionality
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('./sw.js')
                    .then(function(registration) {
                        console.log('ServiceWorker registration successful with scope: ', registration.scope);
                    })
                    .catch(function(error) {
                        console.log('ServiceWorker registration failed: ', error);
                    });
            });
        }

        // Offline detection
        window.addEventListener('online', function() {
            document.getElementById('offlineIndicator').style.display = 'none';
        });

        window.addEventListener('offline', function() {
            document.getElementById('offlineIndicator').style.display = 'block';
        });

        // Check initial status
        if (!navigator.onLine) {
            document.getElementById('offlineIndicator').style.display = 'block';
        }

        // Modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('invoiceModal');
            const closeBtn = document.querySelector('.close');
            
            // Close modal when clicking X
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    modal.style.display = 'none';
                });
            }
            
            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
            
            // Show modal if URL has view_invoice parameter
            <?php if (isset($_GET['view_invoice'])): ?>
                modal.style.display = 'block';
            <?php endif; ?>
        });
    </script>
</body>
</html>