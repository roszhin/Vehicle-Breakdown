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
$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($request_id === 0) {
    header('Location: requests.php');
    exit();
}

// Fetch request details
$sql = "SELECT sr.*, 
               u.first_name as user_first_name, u.last_name as user_last_name, 
               u.email as user_email, u.phone as user_phone,
               m.first_name as mechanic_first_name, m.last_name as mechanic_last_name,
               v.make, v.model, v.year, v.license_plate, v.vin, v.color,
               f.rating, f.comment as feedback_comment
        FROM service_requests sr
        LEFT JOIN users u ON sr.user_id = u.id
        LEFT JOIN users m ON sr.mechanic_id = m.id
        LEFT JOIN vehicles v ON sr.vehicle_id = v.id
        LEFT JOIN feedback f ON sr.id = f.request_id
        WHERE sr.id = :request_id 
        AND (sr.mechanic_id = :mechanic_id OR sr.mechanic_id IS NULL)";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(':request_id', $request_id, PDO::PARAM_INT);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header('Location: requests.php?error=Request not found');
    exit();
}

// Fetch service updates
$sql_updates = "SELECT su.*, u.first_name, u.last_name 
                FROM service_updates su 
                LEFT JOIN users u ON su.mechanic_id = u.id 
                WHERE su.request_id = :request_id 
                ORDER BY su.created_at DESC";
$stmt_updates = $pdo->prepare($sql_updates);
$stmt_updates->bindParam(':request_id', $request_id, PDO::PARAM_INT);
$stmt_updates->execute();
$updates = $stmt_updates->fetchAll(PDO::FETCH_ASSOC);

// Handle status update
if (isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    // Update request status
    $sql_update = "UPDATE service_requests SET status = :status";
    
    // Set completed_at if status is completed
    if ($new_status === 'completed') {
        $sql_update .= ", completed_at = NOW()";
    }
    // Set accepted_at if status is accepted and not already set
    elseif ($new_status === 'accepted' && !$request['accepted_at']) {
        $sql_update .= ", accepted_at = NOW()";
    }
    
    $sql_update .= " WHERE id = :request_id AND (mechanic_id = :mechanic_id OR mechanic_id IS NULL)";
    
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->bindParam(':status', $new_status, PDO::PARAM_STR);
    $stmt_update->bindParam(':request_id', $request_id, PDO::PARAM_INT);
    $stmt_update->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
    
    if ($stmt_update->execute()) {
        // Add service update
        $sql_insert_update = "INSERT INTO service_updates (request_id, mechanic_id, status, notes, created_at) 
                             VALUES (:request_id, :mechanic_id, :status, :notes, NOW())";
        $stmt_insert = $pdo->prepare($sql_insert_update);
        $stmt_insert->bindParam(':request_id', $request_id, PDO::PARAM_INT);
        $stmt_insert->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
        $stmt_insert->bindParam(':status', $new_status, PDO::PARAM_STR);
        $stmt_insert->bindParam(':notes', $notes, PDO::PARAM_STR);
        $stmt_insert->execute();
        
        $success_message = "Status updated successfully!";
        
        // Refresh request data
        $stmt->execute();
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Refresh updates
        $stmt_updates->execute();
        $updates = $stmt_updates->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error_message = "Error updating status. Please try again.";
    }
}

// Handle accept request
if (isset($_POST['accept_request'])) {
    $sql_accept = "UPDATE service_requests SET mechanic_id = :mechanic_id, status = 'accepted', accepted_at = NOW() 
                   WHERE id = :request_id AND status = 'pending'";
    $stmt_accept = $pdo->prepare($sql_accept);
    $stmt_accept->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
    $stmt_accept->bindParam(':request_id', $request_id, PDO::PARAM_INT);
    
    if ($stmt_accept->execute()) {
        // Add service update
        $sql_insert_update = "INSERT INTO service_updates (request_id, mechanic_id, status, notes, created_at) 
                             VALUES (:request_id, :mechanic_id, 'accepted', 'Mechanic accepted the request', NOW())";
        $stmt_insert = $pdo->prepare($sql_insert_update);
        $stmt_insert->bindParam(':request_id', $request_id, PDO::PARAM_INT);
        $stmt_insert->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
        $stmt_insert->execute();
        
        $success_message = "Request accepted successfully!";
        
        // Refresh request data
        $stmt->execute();
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Refresh updates
        $stmt_updates->execute();
        $updates = $stmt_updates->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error_message = "Error accepting request. Please try again.";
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
    <title>Request Details - Vehicle Breakdown System</title>
    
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
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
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

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #fff;
            padding: 20px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .info-section {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .info-section h3 {
            color: #374151;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-item {
            display: flex;
            justify-content: between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5e7eb;
        }

        .info-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #6b7280;
            min-width: 120px;
        }

        .info-value {
            color: #1f2937;
            font-weight: 500;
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

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-accepted {
            background: #d1fae5;
            color: #065f46;
        }

        .status-in-progress {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .action-section {
            background: #f0f9ff;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #bae6fd;
        }

        .action-form {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: #0369a1;
            margin-bottom: 8px;
        }

        select, textarea {
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        select:focus, textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-primary {
            background: #3b82f6;
            color: #fff;
        }

        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }

        .btn-success {
            background: #10b981;
            color: #fff;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .btn-accept {
            background: #f59e0b;
            color: #fff;
        }

        .btn-accept:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        .updates-section {
            margin-top: 30px;
        }

        .update-item {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            margin-bottom: 15px;
            display: flex;
            gap: 15px;
        }

        .update-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
            flex-shrink: 0;
        }

        .update-content {
            flex: 1;
        }

        .update-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .update-mechanic {
            font-weight: 600;
            color: #1f2937;
        }

        .update-time {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .update-status {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .update-notes {
            color: #4b5563;
            margin-top: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #d1d5db;
        }

        @media (max-width: 768px) {
            .header {
                padding: 20px;
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .header h1 {
                font-size: 2rem;
            }

            .card-body {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .action-form {
                grid-template-columns: 1fr;
            }

            .update-header {
                flex-direction: column;
                align-items: start;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-tools"></i>
                Service Request Details
            </h1>
            <a href="requests.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Requests
            </a>
        </div>

        <!-- Messages -->
        <?php if (isset($success_message)): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Request Details Card -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-file-alt"></i>
                    Request #<?php echo $request['id']; ?>
                </h2>
                <span class="status-badge status-<?php echo $request['status']; ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                </span>
            </div>
            
            <div class="card-body">
                <!-- Customer and Vehicle Information -->
                <div class="info-grid">
                    <div class="info-section">
                        <h3><i class="fas fa-user"></i> Customer Information</h3>
                        <div class="info-item">
                            <span class="info-label">Name:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['user_first_name'] . ' ' . $request['user_last_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['user_email']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Phone:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['user_phone'] ?: 'Not provided'); ?></span>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3><i class="fas fa-car"></i> Vehicle Information</h3>
                        <?php if ($request['make'] && $request['model']): ?>
                            <div class="info-item">
                                <span class="info-label">Vehicle:</span>
                                <span class="info-value"><?php echo htmlspecialchars($request['make'] . ' ' . $request['model'] . ' (' . $request['year'] . ')'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">License Plate:</span>
                                <span class="info-value"><?php echo htmlspecialchars($request['license_plate'] ?: 'Not provided'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Color:</span>
                                <span class="info-value"><?php echo htmlspecialchars($request['color'] ?: 'Not provided'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">VIN:</span>
                                <span class="info-value"><?php echo htmlspecialchars($request['vin'] ?: 'Not provided'); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="info-item">
                                <span class="info-value"><em>No vehicle information provided</em></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="info-section">
                        <h3><i class="fas fa-info-circle"></i> Request Details</h3>
                        <div class="info-item">
                            <span class="info-label">Description:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['description'] ?: 'No description provided'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Created:</span>
                            <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></span>
                        </div>
                        <?php if ($request['accepted_at']): ?>
                        <div class="info-item">
                            <span class="info-label">Accepted:</span>
                            <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($request['accepted_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($request['completed_at']): ?>
                        <div class="info-item">
                            <span class="info-label">Completed:</span>
                            <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($request['completed_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($request['amount']): ?>
                        <div class="info-item">
                            <span class="info-label">Amount:</span>
                            <span class="info-value">₹<?php echo number_format($request['amount'], 2); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Service Updates -->
                <div class="updates-section">
                    <h3><i class="fas fa-history"></i> Service Updates</h3>
                    
                    <?php if (!empty($updates)): ?>
                        <?php foreach ($updates as $update): ?>
                            <div class="update-item">
                                <div class="update-icon">
                                    <i class="fas fa-user-cog"></i>
                                </div>
                                <div class="update-content">
                                    <div class="update-header">
                                        <span class="update-mechanic">
                                            <?php echo htmlspecialchars($update['first_name'] . ' ' . $update['last_name']); ?>
                                        </span>
                                        <span class="update-time">
                                            <?php echo date('M j, Y g:i A', strtotime($update['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div class="update-status status-<?php echo $update['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $update['status'])); ?>
                                    </div>
                                    <?php if ($update['notes']): ?>
                                        <div class="update-notes">
                                            <?php echo htmlspecialchars($update['notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h3>No Updates Yet</h3>
                            <p>No service updates have been recorded for this request.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add confirmation for status changes
            const statusForm = document.querySelector('form[action=""]');
            if (statusForm) {
                statusForm.addEventListener('submit', function(e) {
                    const statusSelect = this.querySelector('select[name="status"]');
                    if (statusSelect && statusSelect.value === 'completed') {
                        if (!confirm('Are you sure you want to mark this request as completed? This action cannot be undone.')) {
                            e.preventDefault();
                        }
                    }
                });
            }

            // Add loading state for buttons
            const buttons = document.querySelectorAll('button[type="submit"]');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    this.disabled = true;
                    
                    // Re-enable after 5 seconds (in case of error)
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 5000);
                });
            });
        });
    </script>
</body>
</html>