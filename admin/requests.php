<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_ADMIN) {
    header('Location: ../auth/login.php');
    exit();
}

// Get all service requests with customer and mechanic details
$sql = "SELECT sr.*, u.first_name, u.last_name, u.phone, u.email, m.first_name as mechanic_first_name, m.last_name as mechanic_last_name 
        FROM service_requests sr 
        JOIN users u ON sr.user_id = u.id 
        LEFT JOIN users m ON sr.mechanic_id = m.id 
        ORDER BY sr.created_at DESC";
$requests = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Handle request actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $request_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'assign' && isset($_GET['mechanic_id'])) {
        $mechanic_id = intval($_GET['mechanic_id']);
        $sql = "UPDATE service_requests SET mechanic_id = :mechanic_id, status = 'accepted' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
        $stmt->bindParam(':id', $request_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            header('Location: requests.php?message=' . urlencode("Mechanic assigned successfully"));
            exit();
        }
    } elseif ($action === 'cancel') {
        $sql = "UPDATE service_requests SET status = 'cancelled' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $request_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            header('Location: requests.php?message=' . urlencode("Request cancelled successfully"));
            exit();
        }
    } elseif ($action === 'delete') {
        $sql = "DELETE FROM service_requests WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $request_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            header('Location: requests.php?message=' . urlencode("Request deleted successfully"));
            exit();
        }
    }
}

// Get available mechanics
$sql = "SELECT id, first_name, last_name FROM users WHERE user_type = 'mechanic' AND status = 'active'";
$mechanics = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Requests - Vehicle Breakdown System</title>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    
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
            max-width: 1600px;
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

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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

        .table-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            overflow: hidden;
        }

        .table-header {
            background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%);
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
            min-width: 1200px;
        }

        th, td {
            padding: 20px 15px;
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
            background: rgba(139, 92, 246, 0.05);
        }

        .request-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .request-avatar {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .request-details h4 {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .request-details p {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .mechanic-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mechanic-avatar {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 0.75rem;
        }

        .not-assigned {
            color: #6b7280;
            font-style: italic;
            display: flex;
            align-items: center;
            gap: 6px;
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

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-accepted { background: #dbeafe; color: #1e40af; }
        .status-en-route { background: #e0e7ff; color: #3730a3; }
        .status-on-site { background: #f3e8ff; color: #7c2d12; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .amount {
            font-weight: 600;
            color: #059669;
            font-size: 1rem;
        }

        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 4px;
            border: none;
            cursor: pointer;
        }

        .btn-assign { background: #3b82f6; color: #fff; }
        .btn-assign:hover { background: #2563eb; transform: translateY(-1px); }
        
        .btn-cancel { background: #f59e0b; color: #fff; }
        .btn-cancel:hover { background: #d97706; transform: translateY(-1px); }
        
        .btn-view { background: #8b5cf6; color: #fff; }
        .btn-view:hover { background: #7c3aed; transform: translateY(-1px); }
        
        .btn-delete { background: #ef4444; color: #fff; }
        .btn-delete:hover { background: #dc2626; transform: translateY(-1px); }

        /* Modal styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }

        .modal-overlay.show .modal-content {
            transform: scale(1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6b7280;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }

        .form-select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            background: #fff;
            transition: border-color 0.2s ease;
        }

        .form-select:focus {
            outline: none;
            border-color: #8b5cf6;
        }

        .modal-footer {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
        }

        .btn-secondary {
            background: #6b7280;
            color: #fff;
            padding: 10px 20px;
        }

        .btn-primary {
            background: #8b5cf6;
            color: #fff;
            padding: 10px 20px;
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
            .request-info {
                flex-direction: column;
                text-align: center;
                gap: 8px;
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
                <i class="fas fa-clipboard-list"></i>
                Service Requests
            </h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

        <!-- Statistics -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($requests); ?></div>
                <div class="stat-label">Total Requests</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($requests, function($r) { return $r['status'] === 'pending'; })); ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($requests, function($r) { return $r['status'] === 'accepted'; })); ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($requests, function($r) { return $r['status'] === 'completed'; })); ?></div>
                <div class="stat-label">Completed</div>
            </div>
                    </div>

        <!-- Messages -->
        <?php if (isset($_GET['message'])): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Requests Table -->
        <div class="table-card">
            <div class="table-header">
                <i class="fas fa-list-alt"></i>
                <h2>All Service Requests</h2>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Mechanic</th>
                            <th>Service Type</th>
                            <th>Status</th>
                            <th>Amount</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($requests)): ?>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td>#<?php echo $request['id']; ?></td>
                                    <td>
                                        <div class="request-info">
                                            <div class="request-avatar">
                                                <?php echo strtoupper(substr($request['first_name'], 0, 1) . substr($request['last_name'], 0, 1)); ?>
                                            </div>
                                            <div class="request-details">
                                                <h4><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></h4>
                                                <p><?php echo htmlspecialchars($request['email']); ?></p>
                                                <?php if ($request['phone']): ?>
                                                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($request['phone']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($request['mechanic_id']): ?>
                                            <div class="mechanic-info">
                                                <div class="mechanic-avatar">
                                                    <i class="fas fa-wrench"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($request['mechanic_first_name'] . ' ' . $request['mechanic_last_name']); ?></strong>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="not-assigned">
                                                <i class="fas fa-clock"></i>
                                                Not assigned
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($request['service_type'] ?? 'General Service'); ?></strong>
                                        <?php if (isset($request['description'])): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($request['description'], 0, 50)) . '...'; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($request['status'])); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="amount">₹<?php echo number_format($request['amount'], 2); ?></span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($request['created_at'])); ?><br><small><?php echo date('g:i A', strtotime($request['created_at'])); ?></small></td>
                                    <td>
                                        <div class="actions">
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <button class="btn btn-assign" onclick="showAssignModal(<?php echo $request['id']; ?>)">
                                                    <i class="fas fa-user-plus"></i>
                                                    Assign
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if (!in_array($request['status'], ['completed', 'cancelled'])): ?>
                                                <a href="?action=cancel&id=<?php echo $request['id']; ?>" 
                                                   class="btn btn-cancel" 
                                                   onclick="return confirm('Cancel this service request?');">
                                                    <i class="fas fa-ban"></i>
                                                    Cancel
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="?action=delete&id=<?php echo $request['id']; ?>" 
                                               class="btn btn-delete" 
                                               onclick="return confirm('Delete this request permanently? This action cannot be undone.');">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <h3>No Service Requests</h3>
                                        <p>There are currently no service requests in the system.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Assign Mechanic Modal -->
    <div class="modal-overlay" id="assignModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Assign Mechanic</h3>
                <button class="modal-close" onclick="hideAssignModal()">&times;</button>
            </div>
            <form id="assignForm" method="GET" action="requests.php">
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="id" id="requestId">
                
                <div class="form-group">
                    <label for="mechanic_id" class="form-label">Select Available Mechanic</label>
                    <select class="form-select" id="mechanic_id" name="mechanic_id" required>
                        <option value="">-- Choose a mechanic --</option>
                        <?php foreach ($mechanics as $mechanic): ?>
                            <option value="<?php echo $mechanic['id']; ?>">
                                <?php echo htmlspecialchars($mechanic['first_name'] . ' ' . $mechanic['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="hideAssignModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i>
                        Assign Mechanic
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showAssignModal(requestId) {
            document.getElementById('requestId').value = requestId;
            const modal = document.getElementById('assignModal');
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('show'), 10);
        }

        function hideAssignModal() {
            const modal = document.getElementById('assignModal');
            modal.classList.remove('show');
            setTimeout(() => modal.style.display = 'none', 300);
        }

        // Close modal on overlay click
        document.getElementById('assignModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideAssignModal();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Animate statistics on load
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach((num, index) => {
                if (num.textContent.includes('$')) {
                    return; // Skip revenue animation
                }
                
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

            // Add hover effects
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>