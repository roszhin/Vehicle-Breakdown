<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_ADMIN) {
    header('Location: ../auth/login.php');
    exit();
}

// Get statistics for dashboard
$sql = "SELECT 
    (SELECT COUNT(*) FROM users WHERE user_type = 'user') as total_users,
    (SELECT COUNT(*) FROM users WHERE user_type = 'mechanic') as total_mechanics,
    (SELECT COUNT(*) FROM service_requests) as total_requests,
    (SELECT COUNT(*) FROM service_requests WHERE status = 'completed') as completed_requests,
    (SELECT COUNT(*) FROM service_requests WHERE status = 'pending') as pending_requests,
    (SELECT SUM(amount) FROM service_requests WHERE status = 'completed' AND payment_status = 'paid') as total_revenue";

$stmt = $pdo->query($sql);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent service requests
$sql = "SELECT sr.*, u.first_name, u.last_name, m.first_name as mech_first_name, m.last_name as mech_last_name
        FROM service_requests sr 
        LEFT JOIN users u ON sr.user_id = u.id 
        LEFT JOIN users m ON sr.mechanic_id = m.id 
        ORDER BY sr.created_at DESC 
        LIMIT 10";

$stmt = $pdo->query($sql);
$recent_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate completion rate
$completion_rate = $stats['total_requests'] > 0 ? round(($stats['completed_requests'] / $stats['total_requests']) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Vehicle Breakdown System</title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            color: #fff;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
            font-weight: 300;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #fff;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 1rem;
            font-weight: 500;
        }

        .stat-change {
            font-size: 0.875rem;
            font-weight: 500;
            color: #059669;
            margin-top: 10px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 15px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
            border-radius: 10px;
            transition: width 2s ease;
            width: 0;
        }

        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .content-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: #667eea;
        }

        .request-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid #e5e7eb;
            transition: all 0.2s ease;
        }

        .request-item:hover {
            background: rgba(103, 126, 234, 0.05);
            margin: 0 -30px;
            padding: 20px 30px;
            border-radius: 10px;
            border-bottom: 1px solid transparent;
        }

        .request-item:last-child {
            border-bottom: none;
        }

        .request-info h4 {
            color: #1f2937;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .request-info p {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-in-progress {
            background: #dbeafe;
            color: #1e40af;
        }

        .overview-stats {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .overview-stat {
            text-align: center;
            padding: 15px;
            border-radius: 12px;
            background: rgba(103, 126, 234, 0.1);
            flex: 1;
            margin: 0 5px;
        }

        .overview-stat h3 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 5px;
        }

        .overview-stat p {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .quick-actions {
            margin-top: 30px;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border: none;
            padding: 15px 20px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(103, 126, 234, 0.4);
        }

        @media (max-width: 1024px) {
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 15px;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .content-card {
                padding: 20px;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
            }
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #d1d5db;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
            <p>Welcome back, Administrator! Here's what's happening with your system today.</p>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <!-- Total Users -->
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-change">Registered customers</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>

            <!-- Total Mechanics -->
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo number_format($stats['total_mechanics']); ?></div>
                        <div class="stat-label">Total Mechanics</div>
                        <div class="stat-change">Available technicians</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-wrench"></i>
                    </div>
                </div>
            </div>

            <!-- Service Requests -->
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo number_format($stats['total_requests']); ?></div>
                        <div class="stat-label">Service Requests</div>
                        <div class="stat-change"><?php echo $completion_rate; ?>% completed</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" data-width="<?php echo $completion_rate; ?>"></div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Recent Service Requests -->
            <div class="content-card">
                <h2 class="card-title">
                    <i class="fas fa-clock"></i>
                    Recent Service Requests
                </h2>
                
                <?php if (!empty($recent_requests)): ?>
                    <?php foreach ($recent_requests as $request): ?>
                        <div class="request-item">
                            <div class="request-info">
                                <h4><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></h4>
                                <p><?php echo htmlspecialchars(isset($request['service_type']) ? $request['service_type'] : 'Service Request'); ?> - <?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></p>
                                <?php if ($request['mech_first_name']): ?>
                                    <p><strong>Mechanic:</strong> <?php echo htmlspecialchars($request['mech_first_name'] . ' ' . $request['mech_last_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($request['status'])); ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No service requests yet</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Sidebar -->
            <div>
                <!-- Request Status Overview -->
                <div class="content-card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        Request Status Overview
                    </h3>
                    
                    <div class="overview-stats">
                        <div class="overview-stat">
                            <h3><?php echo number_format($stats['total_requests']); ?></h3>
                            <p>Total</p>
                        </div>
                        <div class="overview-stat">
                            <h3><?php echo number_format($stats['completed_requests']); ?></h3>
                            <p>Completed</p>
                        </div>
                        <div class="overview-stat">
                            <h3><?php echo number_format($stats['pending_requests']); ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="content-card">
                    <h3 class="card-title">
                        <i class="fas fa-bolt"></i>
                        Quick Actions
                    </h3>
                    
                    <div class="action-buttons">
                        <a href="../admin/users.php" class="action-btn">
                            <i class="fas fa-users"></i>
                            Manage Users
                        </a>
                        <a href="../admin/mechanics.php" class="action-btn">
                            <i class="fas fa-wrench"></i>
                            Manage Mechanics
                        </a>
                        <a href="../admin/requests.php" class="action-btn">
                            <i class="fas fa-list"></i>
                            View All Requests
                        </a>
                        <a href="../admin/reports.php" class="action-btn">
                            <i class="fas fa-chart-bar"></i>
                            Generate Reports
                        </a>                <a href="../index.php" class="action-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Logout
                </a>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animate progress bars
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const targetWidth = bar.getAttribute('data-width');
                
                // Use Intersection Observer to trigger animation when in view
                const progressObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            setTimeout(() => {
                                bar.style.width = targetWidth + '%';
                            }, 500);
                            progressObserver.unobserve(entry.target);
                        }
                    });
                });
                
                progressObserver.observe(bar);
            });
            
            // Animate stat numbers on scroll
            const statNumbers = document.querySelectorAll('.stat-number');
            const animateNumbers = () => {
                statNumbers.forEach(num => {
                    const target = parseInt(num.textContent.replace(/,/g, ''));
                    const increment = target / 50;
                    let current = 0;
                    
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            current = target;
                            clearInterval(timer);
                        }
                        num.textContent = Math.floor(current).toLocaleString();
                    }, 30);
                });
            };
            
            // Trigger number animation after a delay
            setTimeout(animateNumbers, 200);
            
            // Add hover effects for action buttons
            const actionButtons = document.querySelectorAll('.action-btn');
            actionButtons.forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add hover effects for stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>