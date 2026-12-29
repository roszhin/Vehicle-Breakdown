<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_ADMIN) {
    header('Location: ../auth/login.php');
    exit();
}

// Get all mechanics
$sql = "SELECT id, first_name, last_name, username, email, phone, status, created_at FROM users WHERE user_type = 'mechanic' ORDER BY created_at DESC";
$mechanics = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Handle mechanic actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $mechanic_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $sql = "UPDATE users SET status = 'active' WHERE id = :id AND user_type = 'mechanic'";
    } elseif ($action === 'suspend') {
        $sql = "UPDATE users SET status = 'suspended' WHERE id = :id AND user_type = 'mechanic'";
    } elseif ($action === 'delete') {
        $sql = "DELETE FROM users WHERE id = :id AND user_type = 'mechanic'";
    }
    
    if (!empty($sql)) {
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $mechanic_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            header('Location: mechanics.php?message=' . urlencode("Mechanic $action successfully"));
            exit();
        } else {
            $error = "Error performing action on mechanic.";
        }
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
    <title>Manage Mechanics - Vehicle Breakdown System</title>
    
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

        .container {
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header h1 {
            color: #fff;
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .message {
            background: rgba(16, 185, 129, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #065f46;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .error {
            background: rgba(239, 68, 68, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #991b1b;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .table-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            overflow: hidden;
        }

        .table-header {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #fff;
            padding: 20px 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .table-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th, td {
            padding: 20px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        tbody tr {
            transition: all 0.2s ease;
        }

        tbody tr:hover {
            background: rgba(245, 158, 11, 0.05);
        }

        .mechanic-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .mechanic-avatar {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .mechanic-details h4 {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 2px;
        }

        .mechanic-details p {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .contact-info .email {
            color: #4f46e5;
            font-weight: 500;
            font-size: 0.875rem;
        }

        .contact-info .phone {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .contact-info .username {
            color: #059669;
            font-weight: 500;
            font-size: 0.875rem;
        }

        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-suspended {
            background: #fee2e2;
            color: #991b1b;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            border: none;
            cursor: pointer;
        }

        .btn-approve {
            background: #10b981;
            color: #fff;
        }

        .btn-approve:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .btn-suspend {
            background: #f59e0b;
            color: #fff;
        }

        .btn-suspend:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        .btn-activate {
            background: #3b82f6;
            color: #fff;
        }

        .btn-activate:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }

        .btn-delete {
            background: #ef4444;
            color: #fff;
        }

        .btn-delete:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #d1d5db;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            margin-bottom: 8px;
            color: #374151;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .header {
                padding: 20px;
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .header h1 {
                font-size: 2rem;
            }

            th, td {
                padding: 15px 10px;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                justify-content: center;
            }

            .stats-row {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 480px) {
            .mechanic-info {
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }

            .contact-info {
                text-align: center;
            }

            .actions {
                gap: 5px;
            }

            .stats-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-wrench"></i>
                Manage Mechanics
            </h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

        <!-- Statistics -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($mechanics); ?></div>
                <div class="stat-label">Total Mechanics</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($mechanics, function($m) { return $m['status'] === 'active'; })); ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($mechanics, function($m) { return $m['status'] === 'pending'; })); ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($mechanics, function($m) { return $m['status'] === 'suspended'; })); ?></div>
                <div class="stat-label">Suspended</div>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_GET['message'])): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Mechanics Table -->
        <div class="table-card">
            <div class="table-header">
                <i class="fas fa-tools"></i>
                <h2>Registered Mechanics</h2>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Mechanic</th>
                            <th>Contact Info</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($mechanics)): ?>
                            <?php foreach ($mechanics as $mechanic): ?>
                                <tr>
                                    <td><?php echo $mechanic['id']; ?></td>
                                    <td>
                                        <div class="mechanic-info">
                                            <div class="mechanic-avatar">
                                                <i class="fas fa-wrench"></i>
                                            </div>
                                            <div class="mechanic-details">
                                                <h4><?php echo htmlspecialchars($mechanic['first_name'] . ' ' . $mechanic['last_name']); ?></h4>
                                                <p>Registered <?php echo date('M Y', strtotime($mechanic['created_at'])); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="contact-info">
                                            <span class="email"><?php echo htmlspecialchars($mechanic['email']); ?></span>
                                            <span class="phone"><?php echo $mechanic['phone'] ? htmlspecialchars($mechanic['phone']) : 'No phone'; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="username">@<?php echo htmlspecialchars($mechanic['username']); ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $mechanic['status']; ?>">
                                            <?php echo ucfirst($mechanic['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($mechanic['created_at'])); ?></td>
                                    <td>
                                        <div class="actions">
                                            <?php if ($mechanic['status'] === 'pending'): ?>
                                                <a href="?action=approve&id=<?php echo $mechanic['id']; ?>" class="btn btn-approve">
                                                    <i class="fas fa-check"></i>
                                                    Approve
                                                </a>
                                            <?php elseif ($mechanic['status'] === 'active'): ?>
                                                <a href="?action=suspend&id=<?php echo $mechanic['id']; ?>" class="btn btn-suspend">
                                                    <i class="fas fa-ban"></i>
                                                    Suspend
                                                </a>
                                            <?php elseif ($mechanic['status'] === 'suspended'): ?>
                                                <a href="?action=approve&id=<?php echo $mechanic['id']; ?>" class="btn btn-activate">
                                                    <i class="fas fa-play"></i>
                                                    Activate
                                                </a>
                                            <?php endif; ?>
                                            <a href="?action=delete&id=<?php echo $mechanic['id']; ?>" 
                                               class="btn btn-delete" 
                                               onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($mechanic['first_name'] . ' ' . $mechanic['last_name']); ?>? This action cannot be undone.');">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-tools"></i>
                                        <h3>No Mechanics Found</h3>
                                        <p>There are currently no mechanics registered in the system.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth hover animations
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            // Enhanced delete confirmation with mechanic name
            const deleteButtons = document.querySelectorAll('.btn-delete');
            deleteButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const mechanicName = this.closest('tr').querySelector('.mechanic-details h4').textContent;
                    if (!confirm(`Are you sure you want to delete "${mechanicName}"?\n\nThis will:\n• Remove their account permanently\n• Cancel all their assigned service requests\n• Remove all their service history\n\nThis action cannot be undone.`)) {
                        e.preventDefault();
                    }
                });
            });

            // Add loading states for action buttons
            const actionButtons = document.querySelectorAll('.btn:not(.btn-delete)');
            actionButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    this.style.pointerEvents = 'none';
                    
                    // Reset after 3 seconds in case redirect fails
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.style.pointerEvents = 'auto';
                    }, 3000);
                });
            });

            // Animate statistics on load
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach((num, index) => {
                const target = parseInt(num.textContent);
                const increment = target / 20;
                let current = 0;
                
                setTimeout(() => {
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            current = target;
                            clearInterval(timer);
                        }
                        num.textContent = Math.floor(current);
                    }, 50);
                }, index * 200);
            });
        });
    </script>
</body>
</html>