<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// Check if user is logged in and is a mechanic
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_MECHANIC) {
    header('Location: ../auth/login.php');
    exit();
}

$mechanic_id = $_SESSION['user_id'];

// Get active service request with vehicle information
$sql = "SELECT sr.*, u.first_name, u.last_name, u.phone, u.email, 
               sr.vehicle_info, sr.vehicle_number, sr.description as issue_description
        FROM service_requests sr 
        JOIN users u ON sr.user_id = u.id 
        WHERE sr.mechanic_id = :mechanic_id AND sr.status IN ('accepted', 'in_progress') 
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$active_request = $stmt->fetch(PDO::FETCH_ASSOC);

// Get mechanic statistics
$sql = "SELECT 
    (SELECT COUNT(*) FROM service_requests WHERE mechanic_id = :mechanic_id) as total_requests,
    (SELECT COUNT(*) FROM service_requests WHERE mechanic_id = :mechanic_id AND status = 'completed') as completed_requests,
    (SELECT SUM(amount) FROM service_requests WHERE mechanic_id = :mechanic_id AND status = 'completed' AND payment_status = 'paid') as total_earnings,
    (SELECT AVG(rating) FROM feedback WHERE mechanic_id = :mechanic_id) as avg_rating";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechanic Dashboard</title>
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
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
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
            color: #667eea;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .nav-links a:hover {
            background: #667eea;
            color: white;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 25px 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-card p {
            opacity: 0.9;
            font-weight: 500;
        }
        .stat-card.earnings {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }
        .stat-card.rating {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
        }
        .stat-card.completed {
            background: linear-gradient(135deg, #f093fb, #f5576c);
        }
        
        /* Card Styles */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s ease;
            margin-bottom: 25px;
        }
        .card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px 25px;
            font-weight: 600;
            font-size: 1.2rem;
        }
        .card-body {
            padding: 25px;
        }
        
        /* Alert Styles */
        .alert {
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        .alert-info {
            background-color: #e3f2fd;
            border-left-color: #2196f3;
            color: #1565c0;
        }
        .alert-success {
            background-color: #e8f5e8;
            border-left-color: #4caf50;
            color: #2e7d32;
        }
        .alert-warning {
            background-color: #fff3cd;
            border-left-color: #ffc107;
            color: #856404;
        }
        
        /* Request Details Styles */
        .request-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        .detail-group {
            margin-bottom: 15px;
        }
        .detail-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        .detail-value {
            color: #333;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 3px solid #667eea;
        }
        .issue-description {
            grid-column: 1 / -1;
        }
        .issue-description .detail-value {
            background: #fff3cd;
            border-left-color: #ffc107;
            font-style: italic;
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
            margin-top: 15px;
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
        .btn-success:hover {
            background: linear-gradient(135deg, #2dd4bf, #10b981);
            transform: translateY(-2px);
        }
        
        .no-data {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 30px;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-accepted {
            background: #d4edda;
            color: #155724;
        }
        .status-in-progress {
            background: #fff3cd;
            color: #856404;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .request-details {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📊 Mechanic Dashboard</h1>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="requests.php">Service Requests</a>
                <a href="earnings.php">Earnings</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?= $stats['total_requests'] ?? 0 ?></h3>
                <p>Total Requests</p>
            </div>
            <div class="stat-card completed">
                <h3><?= $stats['completed_requests'] ?? 0 ?></h3>
                <p>Completed</p>
            </div>
            <div class="stat-card earnings">
                <h3>₹<?= number_format($stats['total_earnings'] ?? 0, 2) ?></h3>
                <p>Total Earnings</p>
            </div>
            <div class="stat-card rating">
                <h3><?= number_format($stats['avg_rating'] ?? 0, 1) ?>⭐</h3>
                <p>Average Rating</p>
            </div>
        </div>

        <!-- Active Service Request -->
        <div class="card">
            <div class="card-header">
                🔧 Active Service Request
            </div>
            <div class="card-body">
                <?php if ($active_request): ?>
                    <div class="alert alert-info">
                        <strong>You have an active service request from <?= htmlspecialchars($active_request['first_name'] . ' ' . $active_request['last_name']) ?>.</strong>
                        <span class="status-badge status-<?= str_replace('_', '-', $active_request['status']) ?>" style="margin-left: 10px;">
                            <?= ucfirst(str_replace('_', ' ', $active_request['status'])) ?>
                        </span>
                    </div>
                    
                    <div class="request-details">
                        <div class="detail-group">
                            <div class="detail-label">Customer Name</div>
                            <div class="detail-value"><?= htmlspecialchars($active_request['first_name'] . ' ' . $active_request['last_name']) ?></div>
                        </div>
                        
                        <div class="detail-group">
                            <div class="detail-label">Contact Phone</div>
                            <div class="detail-value"><?= htmlspecialchars($active_request['phone'] ?? 'Not provided') ?></div>
                        </div>
                        
                        <div class="detail-group">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?= htmlspecialchars($active_request['email'] ?? 'Not provided') ?></div>
                        </div>
                        
                        <div class="detail-group">
                            <div class="detail-label">Vehicle Information</div>
                            <div class="detail-value"><?= htmlspecialchars($active_request['vehicle_info'] ?? 'Not specified') ?></div>
                        </div>
                        
                        <div class="detail-group">
                            <div class="detail-label">Vehicle Number</div>
                            <div class="detail-value"><?= htmlspecialchars($active_request['vehicle_number'] ?? 'Not specified') ?></div>
                        </div>
                        
                        <div class="detail-group issue-description">
                            <div class="detail-label">Issue Description</div>
                            <div class="detail-value"><?= htmlspecialchars($active_request['issue_description'] ?? 'No description provided') ?></div>
                        </div>
                        
                        <div class="detail-group">
                            <div class="detail-label">Request Date</div>
                            <div class="detail-value"><?= date('F j, Y g:i A', strtotime($active_request['created_at'])) ?></div>
                        </div>
                    </div>
                    
                    <a href="requests.php?view=<?= $active_request['id'] ?>" class="btn btn-primary">Manage Request</a>
                    
                <?php else: ?>
                    <div class="alert alert-success">
                        <strong>No active service requests.</strong> You can check for new service requests in the Requests section.
                    </div>
                    <a href="requests.php" class="btn btn-primary">View Service Requests</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>