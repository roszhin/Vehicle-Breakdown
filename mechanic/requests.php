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

// Handle request acceptance
if (isset($_POST['accept_request'])) {
    $request_id = $_POST['request_id'];
    
    $sql = "UPDATE service_requests SET mechanic_id = :mechanic_id, status = 'assigned', accepted_at = NOW() WHERE id = :request_id AND status = 'pending'";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
    $stmt->bindParam(':request_id', $request_id, PDO::PARAM_INT);
    if ($stmt->execute()) {
        $success_message = "Request accepted successfully!";
    } else {
        $error_message = "Error accepting request. Please try again.";
    }
}

// Handle status update with automatic payment handling
if (isset($_POST['update_status'])) {
    $request_id = $_POST['request_id'];
    $new_status = $_POST['status'];
    $bill_amount = $_POST['bill_amount'] ?? null;
    
    // Handle file upload for bill PDF when completing request
    $bill_pdf_path = null;
    if ($new_status === 'completed' && isset($_FILES['bill_pdf']) && $_FILES['bill_pdf']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/bills/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['bill_pdf']['name'], PATHINFO_EXTENSION);
        // Only allow PDF files
        if (strtolower($file_extension) !== 'pdf') {
            $error_message = "Only PDF files are allowed for bills.";
        } else {
            $filename = 'bill_' . $request_id . '_' . time() . '.pdf';
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['bill_pdf']['tmp_name'], $target_path)) {
                $bill_pdf_path = $target_path;
            } else {
                $error_message = "Error uploading bill PDF. Please try again.";
            }
        }
    }
    
    if ($new_status === 'completed') {
        if (empty($bill_amount)) {
            $error_message = "Please enter the total amount before completing the request.";
        } elseif (empty($bill_pdf_path)) {
            $error_message = "Please upload a bill PDF before completing the request.";
        } else {
            // Start transaction to ensure both updates happen
            $pdo->beginTransaction();
            
            try {
                // Update service request status, amount, and payment_status
                $sql = "UPDATE service_requests SET status = :status, completed_at = NOW(), amount = :bill_amount, payment_status = 'paid' WHERE id = :request_id AND mechanic_id = :mechanic_id";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':status', $new_status, PDO::PARAM_STR);
                $stmt->bindParam(':bill_amount', $bill_amount, PDO::PARAM_STR);
                $stmt->bindParam(':request_id', $request_id, PDO::PARAM_INT);
                $stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
                
                if ($stmt->execute()) {
                    // Create payment record in payments table
                    $payment_sql = "INSERT INTO payments (request_id, amount, payment_method, status, invoice_pdf_path, created_at) 
                                   VALUES (:request_id, :amount, 'cash', 'completed', :invoice_pdf_path, NOW())";
                    $payment_stmt = $pdo->prepare($payment_sql);
                    $payment_stmt->bindParam(':request_id', $request_id, PDO::PARAM_INT);
                    $payment_stmt->bindParam(':amount', $bill_amount, PDO::PARAM_STR);
                    $payment_stmt->bindParam(':invoice_pdf_path', $bill_pdf_path, PDO::PARAM_STR);
                    
                    if ($payment_stmt->execute()) {
                        $pdo->commit();
                        $success_message = "Request completed successfully! Payment record created and invoice generated.";
                    } else {
                        $pdo->rollBack();
                        $error_message = "Error creating payment record. Please try again.";
                    }
                } else {
                    $pdo->rollBack();
                    $error_message = "Error updating request status. Please try again.";
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_message = "Error completing request: " . $e->getMessage();
            }
        }
    } else {
        // For other status updates (not completed)
        $sql = "UPDATE service_requests SET status = :status WHERE id = :request_id AND mechanic_id = :mechanic_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':status', $new_status, PDO::PARAM_STR);
        $stmt->bindParam(':request_id', $request_id, PDO::PARAM_INT);
        $stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_message = "Status updated successfully!";
        } else {
            $error_message = "Error updating status. Please try again.";
        }
    }
}

// Handle payment status update separately (for completed requests)
if (isset($_POST['update_payment_status'])) {
    $request_id = $_POST['request_id'];
    $payment_status = $_POST['payment_status'];
    
    $sql = "UPDATE service_requests SET payment_status = :payment_status WHERE id = :request_id AND mechanic_id = :mechanic_id AND status = 'completed'";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':payment_status', $payment_status, PDO::PARAM_STR);
    $stmt->bindParam(':request_id', $request_id, PDO::PARAM_INT);
    $stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        $success_message = "Payment status updated to " . $payment_status . "!";
    } else {
        $error_message = "Error updating payment status. Please try again.";
    }
}

// Handle request cancellation (using the same logic as history.php)
if (isset($_POST['cancel_request'])) {
    $request_id = $_POST['request_id'];
    $status = $_POST['status'];
    
    // Only allow cancellation for pending and assigned requests
    if ($status === 'pending' || $status === 'assigned') {
        try {
            $stmt = $pdo->prepare("
                UPDATE service_requests 
                SET status = 'cancelled'
                WHERE id = ? AND mechanic_id = ? AND status IN ('pending', 'assigned')
            ");
            $stmt->execute([$request_id, $mechanic_id]);
            
            if ($stmt->rowCount() > 0) {
                $success_message = "Service request #" . $request_id . " has been cancelled successfully.";
            } else {
                $error_message = "Unable to cancel request. It may have already been processed.";
            }
        } catch(PDOException $e) {
            $error_message = "Error cancelling request: " . $e->getMessage();
        }
    } else {
        $error_message = "This request cannot be cancelled as it has already been processed.";
    }
}

// Get active requests for this mechanic
$sql = "SELECT sr.*, u.first_name, u.last_name, u.email, u.phone,
               sr.vehicle_info, sr.vehicle_number
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        WHERE sr.mechanic_id = :mechanic_id AND sr.status IN ('pending', 'assigned', 'in_process', 'payment')
        ORDER BY 
            CASE 
                WHEN sr.status = 'pending' THEN 1
                WHEN sr.status = 'assigned' THEN 2
                WHEN sr.status = 'in_process' THEN 3
                WHEN sr.status = 'payment' THEN 4
                ELSE 5
            END,
            sr.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$active_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available requests
$sql = "SELECT sr.*, u.first_name, u.last_name, u.phone,
               sr.vehicle_info, sr.vehicle_number,
        (6371 * acos(cos(radians(:lat)) * cos(radians(sr.latitude)) * cos(radians(sr.longitude) - radians(:lng)) + sin(radians(:lat)) * sin(radians(sr.latitude)))) AS distance
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        WHERE sr.status = 'pending' 
        AND (sr.mechanic_id IS NULL OR sr.mechanic_id = :mechanic_id)
        HAVING distance < 50
        ORDER BY 
            CASE 
                WHEN sr.mechanic_id = :mechanic_id THEN 0 
                ELSE 1 
            END,
            distance ASC
        LIMIT 10";

$default_lat = 40.7128;
$default_lng = -74.0060;
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':lat', $default_lat, PDO::PARAM_STR);
$stmt->bindParam(':lng', $default_lng, PDO::PARAM_STR);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$available_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get completed and cancelled requests - FIXED: removed cancelled_at reference
$sql = "SELECT sr.*, u.first_name, u.last_name, sr.amount, sr.payment_status,
               sr.vehicle_info, sr.vehicle_number
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        WHERE sr.mechanic_id = :mechanic_id AND sr.status IN ('completed', 'cancelled')
        ORDER BY 
            CASE 
                WHEN sr.status = 'completed' THEN sr.completed_at 
                ELSE sr.created_at 
            END DESC
        LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mechanic_id', $mechanic_id, PDO::PARAM_INT);
$stmt->execute();
$completed_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Requests</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px 25px;
            font-weight: 600;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-header.active {
            background: linear-gradient(135deg, #f093fb, #f5576c);
        }
        .card-header.available {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }
        .card-header.completed {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
        }
        .card-body {
            padding: 25px;
        }
        
        /* Alert Styles */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
            font-weight: 500;
        }
        .alert-success {
            background-color: #e8f5e8;
            border-left-color: #4caf50;
            color: #2e7d32;
        }
        .alert-error {
            background-color: #ffebee;
            border-left-color: #f44336;
            color: #c62828;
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
            margin: 2px;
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
        .btn-warning {
            background: linear-gradient(135deg, #feca57, #ff9ff3);
            color: white;
        }
        .btn-warning:hover {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            transform: translateY(-2px);
        }
        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
        }
        .btn-danger:hover {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            transform: translateY(-2px);
        }
        .btn-info {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }
        .btn-info:hover {
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
            transform: translateY(-2px);
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        /* Status Badges */
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-assigned {
            background: #cce5ff;
            color: #004085;
        }
        .status-in-process {
            background: #d4edda;
            color: #155724;
        }
        .status-payment {
            background: #d1ecf1;
            color: #0c5460;
        }
        .status-completed {
            background: #e2e3e5;
            color: #383d41;
        }
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        .status-assigned-badge {
            background: #e0f7fa;
            color: #006064;
            border: 1px solid #80deea;
        }
        .status-general {
            background: #f3e5f5;
            color: #4a148c;
            border: 1px solid #ce93d8;
        }
        .payment-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .payment-paid {
            background: #d4edda;
            color: #155724;
        }
        .payment-unpaid {
            background: #f8d7da;
            color: #721c24;
        }
        
        .no-data {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 40px;
            font-size: 16px;
        }
        
        /* Form Styles */
        select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
            font-size: 14px;
        }
        
        /* Request Type Badge */
        .request-type {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 5px;
        }
        .type-specific {
            background: #fff8e1;
            color: #ff6f00;
            border: 1px solid #ffd54f;
        }
        .type-general {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        
        /* Bill Upload Styles */
        .bill-upload-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #007bff;
        }
        .bill-upload-section h4 {
            margin-bottom: 10px;
            color: #495057;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            margin: 10px 0;
        }
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
        }
        .file-input-label {
            display: inline-block;
            padding: 8px 16px;
            background: #6c757d;
            color: white;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .file-input-label:hover {
            background: #545b62;
        }
        .file-name {
            margin-left: 10px;
            font-size: 14px;
            color: #495057;
        }
        .amount-input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 150px;
            margin-right: 10px;
        }
        
        /* Service Details Styles */
        .service-details {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 6px;
            margin: 5px 0;
        }
        .vehicle-info {
            background: #e8f5e8;
            padding: 8px 12px;
            border-radius: 4px;
            margin: 5px 0;
            font-size: 14px;
        }
        .vehicle-details {
            background: #fff3cd;
            padding: 8px 12px;
            border-radius: 4px;
            margin: 5px 0;
            border-left: 4px solid #ffc107;
        }
        
        /* Payment Section */
        .payment-section {
            background: #f0f8ff;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #28a745;
        }
        .payment-section h4 {
            margin-bottom: 10px;
            color: #495057;
        }
        
        /* Cancellation Section */
        .cancellation-section {
            background: #fff3f3;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #dc3545;
        }
        .cancellation-section h4 {
            margin-bottom: 10px;
            color: #721c24;
        }
        .cancellation-reason {
            background: #f8d7da;
            padding: 8px 12px;
            border-radius: 4px;
            margin: 5px 0;
            border-left: 4px solid #dc3545;
            font-size: 14px;
        }
        .cancellation-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 14px;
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
            table {
                font-size: 14px;
            }
            th, td {
                padding: 10px 8px;
            }
            .btn {
                padding: 8px 12px;
                font-size: 12px;
            }
            .bill-upload-section {
                padding: 10px;
            }
            .payment-section {
                padding: 10px;
            }
            .cancellation-section {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🔧 Service Requests</h1>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="earnings.php">Earnings</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <!-- Active Requests -->
        <div class="card">
            <div class="card-header active">
                🚨 Active Requests
            </div>
            <div class="card-body">
                <?php if (count($active_requests) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Service Details</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></strong><br>
                                            <small>📞 <?= htmlspecialchars($request['phone']) ?></small>
                                        </td>
                                        <td>
                                            <div class="service-details">
                                                <strong>Issue Description:</strong><br>
                                                <?= htmlspecialchars($request['description']) ?>
                                            </div>
                                            <?php if ($request['vehicle_info'] || $request['vehicle_number']): ?>
                                                <div class="vehicle-details">
                                                    <strong>🚗 Vehicle Details:</strong><br>
                                                    <?php if ($request['vehicle_info']): ?>
                                                        <strong>Vehicle:</strong> <?= htmlspecialchars($request['vehicle_info']) ?><br>
                                                    <?php endif; ?>
                                                    <?php if ($request['vehicle_number']): ?>
                                                        <strong>License Plate:</strong> <?= htmlspecialchars($request['vehicle_number']) ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status status-<?= str_replace('_', '-', $request['status']) ?>">
                                                <?= ucfirst(str_replace('_', ' ', $request['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($request['payment_status']): ?>
                                                <span class="payment-status payment-<?= $request['payment_status'] ?>">
                                                    <?= ucfirst($request['payment_status']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="payment-status payment-unpaid">Unpaid</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('M j, Y g:i A', strtotime($request['created_at'])) ?></td>
                                        <td>
                                            <!-- Status Update Form with Bill Upload for Completion -->
                                            <form method="post" enctype="multipart/form-data" style="margin-bottom: 5px;">
                                                <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                
                                                <?php if ($request['status'] === 'payment'): ?>
                                                    <!-- Show bill upload section when status is payment -->
                                                    <div class="bill-upload-section">
                                                        <h4>💰 Complete Service</h4>
                                                        <div style="margin-bottom: 10px;">
                                                            <strong>Total Amount:</strong><br>
                                                            <input type="number" name="bill_amount" class="amount-input" 
                                                                   placeholder="Enter amount" step="0.01" min="0" required>
                                                        </div>
                                                        <div style="margin-bottom: 10px;">
                                                            <strong>Upload Bill PDF:</strong><br>
                                                            <div class="file-input-wrapper">
                                                                <label class="file-input-label">📄 Choose PDF File</label>
                                                                <input type="file" name="bill_pdf" accept=".pdf" required 
                                                                       onchange="document.getElementById('file-name-<?= $request['id'] ?>').textContent = this.files[0]?.name || 'No file chosen'">
                                                            </div>
                                                            <span id="file-name-<?= $request['id'] ?>" class="file-name">No file chosen</span>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <select name="status" onchange="this.form.submit()" style="margin-bottom: 5px; width: 100%;">
                                                    <option value="pending" <?= $request['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="assigned" <?= $request['status'] == 'assigned' ? 'selected' : '' ?>>Assigned</option>
                                                    <option value="in_process" <?= $request['status'] == 'in_process' ? 'selected' : '' ?>>In Process</option>
                                                    <option value="payment" <?= $request['status'] == 'payment' ? 'selected' : '' ?>>Payment</option>
                                                    <option value="completed" <?= $request['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>

                                            <!-- Payment Status Update - Only for completed requests -->
                                            <?php if ($request['status'] === 'completed'): ?>
                                                <form method="post" style="margin-top: 5px;">
                                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                    <div class="payment-section">
                                                        <h4>💰 Update Payment Status</h4>
                                                        <select name="payment_status" onchange="this.form.submit()" style="margin-bottom: 5px; width: 100%;">
                                                            <option value="unpaid" <?= $request['payment_status'] == 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                                            <option value="paid" <?= $request['payment_status'] == 'paid' ? 'selected' : '' ?>>Paid</option>
                                                        </select>
                                                        <input type="hidden" name="update_payment_status" value="1">
                                                    </div>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Cancel Request Button - Only for pending and assigned requests -->
                                            <?php
                                            $canCancel = ($request['status'] === 'pending' || $request['status'] === 'assigned');
                                            ?>
                                            <?php if ($canCancel): ?>
                                                <form method="post" class="cancel-form" style="margin-top: 5px;">
                                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                    <input type="hidden" name="status" value="<?= $request['status'] ?>">
                                                    <div class="cancellation-section">
                                                        <h4>❌ Cancel Request</h4>
                                                        <button type="submit" name="cancel_request" class="btn btn-danger btn-sm" 
                                                                onclick="return confirm('Are you sure you want to cancel request #<?= $request['id'] ?>?')">
                                                            Cancel Request
                                                        </button>
                                                    </div>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">You don't have any active service requests.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Available Requests -->
        <div class="card">
            <div class="card-header available">
                🌟 Available Requests
            </div>
            <div class="card-body">
                <?php if (count($available_requests) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Service Details</th>
                                    <th>Distance</th>
                                    <th>Type</th>
                                    <th>Posted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($available_requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></strong><br>
                                            <small>📞 <?= htmlspecialchars($request['phone']) ?></small>
                                        </td>
                                        <td>
                                            <div class="service-details">
                                                <strong>Issue Description:</strong><br>
                                                <?= htmlspecialchars($request['description']) ?>
                                            </div>
                                            <?php if ($request['vehicle_info'] || $request['vehicle_number']): ?>
                                                <div class="vehicle-details">
                                                    <strong>🚗 Vehicle Details:</strong><br>
                                                    <?php if ($request['vehicle_info']): ?>
                                                        <strong>Vehicle:</strong> <?= htmlspecialchars($request['vehicle_info']) ?><br>
                                                    <?php endif; ?>
                                                    <?php if ($request['vehicle_number']): ?>
                                                        <strong>License Plate:</strong> <?= htmlspecialchars($request['vehicle_number']) ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= number_format($request['distance'], 1) ?> km</td>
                                        <td>
                                            <?php if ($request['mechanic_id'] == $mechanic_id): ?>
                                                <span class="request-type type-specific">Assigned</span>
                                            <?php else: ?>
                                                <span class="request-type type-general">General</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('M j, Y g:i A', strtotime($request['created_at'])) ?></td>
                                        <td>
                                            <?php if ($request['mechanic_id'] == $mechanic_id): ?>
                                                <span class="status status-assigned-badge">Assigned to You</span>
                                            <?php else: ?>
                                                <form method="post" style="display: inline;">
                                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                    <button type="submit" name="accept_request" class="btn btn-success btn-sm">Accept</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No available requests in your area at the moment.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Completed & Cancelled Requests -->
        <div class="card">
            <div class="card-header completed">
                ✅ Recent Completed & Cancelled Requests
            </div>
            <div class="card-body">
                <?php if (count($completed_requests) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Service Details</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                    <th>Update Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($completed_requests as $request): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></td>
                                        <td>
                                            <div class="service-details">
                                                <strong>Service:</strong> <?= htmlspecialchars($request['description']) ?>
                                            </div>
                                            <?php if ($request['vehicle_info'] || $request['vehicle_number']): ?>
                                                <div class="vehicle-info">
                                                    <strong>Vehicle:</strong> <?= htmlspecialchars($request['vehicle_info']) ?><br>
                                                    <strong>License:</strong> <?= htmlspecialchars($request['vehicle_number']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status status-<?= $request['status'] ?>">
                                                <?= ucfirst($request['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($request['status'] === 'completed' && $request['completed_at']): ?>
                                                <?= date('M j, Y g:i A', strtotime($request['completed_at'])) ?>
                                            <?php else: ?>
                                                <?= date('M j, Y g:i A', strtotime($request['created_at'])) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($request['amount']): ?>
                                                $<?= number_format($request['amount'], 2) ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($request['payment_status']): ?>
                                                <span class="payment-status payment-<?= $request['payment_status'] ?>">
                                                    <?= ucfirst($request['payment_status']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="payment-status payment-unpaid">Unpaid</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($request['status'] === 'completed'): ?>
                                                <form method="post">
                                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                    <select name="payment_status" onchange="this.form.submit()" style="margin-bottom: 5px; width: 100%;">
                                                        <option value="unpaid" <?= $request['payment_status'] == 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                                        <option value="paid" <?= $request['payment_status'] == 'paid' ? 'selected' : '' ?>>Paid</option>
                                                    </select>
                                                    <input type="hidden" name="update_payment_status" value="1">
                                                </form>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No completed or cancelled requests yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // File input display
        document.addEventListener('DOMContentLoaded', function() {
            const fileInputs = document.querySelectorAll('input[type="file"]');
            fileInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const fileName = this.files[0]?.name || 'No file chosen';
                    const fileDisplay = document.getElementById('file-name-' + this.name.split('_')[1]);
                    if (fileDisplay) {
                        fileDisplay.textContent = fileName;
                    }
                });
            });

            // Add confirmation for cancel buttons
            const cancelForms = document.querySelectorAll('.cancel-form');
            cancelForms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm('Are you sure you want to cancel this service request?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>