<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Handle cancel request
if (isset($_POST['cancel_request'])) {
    $request_id = $_POST['request_id'];
    $status = $_POST['status'];
    
    // Only allow cancellation for pending and assigned requests
    if ($status === 'pending' || $status === 'assigned') {
        try {
            $stmt = $pdo->prepare("
                UPDATE service_requests 
                SET status = 'cancelled' 
                WHERE id = ? AND user_id = ? AND status IN ('pending', 'assigned')
            ");
            $stmt->execute([$request_id, $user_id]);
            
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

// Fetch user's service requests history with vehicle details
$service_requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            sr.id, 
            sr.created_at, 
            sr.vehicle_info,
            sr.vehicle_number,
            sr.status, 
            sr.amount, 
            sr.payment_status,
            v.make, 
            v.model,
            v.license_plate
        FROM service_requests sr
        LEFT JOIN vehicles v ON sr.vehicle_id = v.id
        WHERE sr.user_id = ?
        ORDER BY sr.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $service_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error fetching service history: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>History - Professional Page</title>
  <style>
    /* Your existing CSS remains the same */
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
      background-color: #f8f9fa;
      padding: 20px;
    }
    h1, h2, h3 {
      color: #212529;
      margin-bottom: 0.75em;
      font-weight: 600;
    }
    p {
      margin-bottom: 1em;
    }
    .container {
      max-width: 1200px;
      margin: 0 auto;
      background: #fff;
      padding: 30px;
      border-radius: 6px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    nav {
      background-color: #007bff;
      padding: 10px 20px;
      border-radius: 4px;
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .nav-links {
      display: flex;
    }
    nav a {
      color: #fff;
      text-decoration: none;
      margin-right: 15px;
      font-weight: 500;
    }
    nav a:hover {
      opacity: 0.9;
    }
    .user-info {
      color: #fff;
      display: flex;
      align-items: center;
    }
    .user-info span {
      margin-right: 15px;
    }
    .btn-logout {
      background-color: #dc3545;
      padding: 5px 10px;
      border-radius: 4px;
      color: white;
      text-decoration: none;
      font-weight: 500;
    }
    .btn-logout:hover {
      background-color: #c82333;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    th, td {
      padding: 12px 15px;
      border: 1px solid #dee2e6;
      text-align: left;
    }
    th {
      background-color: #007bff;
      color: #fff;
      font-weight: 600;
    }
    tr:nth-child(even) {
      background-color: #f2f2f2;
    }
    .status-completed {
      color: green;
      font-weight: 600;
    }
    .status-pending, .status-assigned, .status-in_process, .status-payment {
      color: orange;
      font-weight: 600;
    }
    .status-cancelled {
      color: red;
      font-weight: 600;
    }
    .payment-paid {
      color: green;
      font-weight: 600;
    }
    .payment-pending, .payment-unpaid {
      color: orange;
      font-weight: 600;
    }
    .payment-failed {
      color: red;
      font-weight: 600;
    }
    .btn {
      display: inline-block;
      font-weight: 600;
      text-align: center;
      padding: 10px 20px;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.2s ease;
      border: none;
      color: #fff;
      background-color: #007bff;
      text-decoration: none;
    }
    .btn:hover {
      background-color: #0069d9;
    }
    .btn-cancel {
      background-color: #dc3545;
      padding: 8px 15px;
      font-size: 14px;
    }
    .btn-cancel:hover {
      background-color: #c82333;
    }
    .btn-cancel:disabled {
      background-color: #6c757d;
      cursor: not-allowed;
    }
    .alert {
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    .alert-error {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    .vehicle-details {
      font-size: 0.9rem;
      color: #555;
    }
    .vehicle-number {
      font-weight: 600;
      color: #333;
    }
    .service-id {
      font-weight: 600;
      color: #007bff;
    }
    .actions-column {
      width: 120px;
      text-align: center;
    }
  </style>
</head>
<body>

<nav>
  <div class="nav-links">
    <a href="../index.php">Home</a>
    <a href="dashboard.php">Dashboard</a>
    <a href="profile.php">Profile</a>
    <a href="invoices.php">Invoices</a>
    <a href="request-assistance.php">Request Assistance</a>
    <a href="history.php">History</a>
    <a href="feedback.php">Feedback</a>
  </div>
  <div class="user-info">
    <span>Welcome, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
    <a href="logout.php" class="btn-logout">Logout</a>
  </div>
</nav>

<div class="container">
  <h1>Service Request History</h1>
  
  <?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
  <?php endif; ?>
  
  <?php if (isset($error_message)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error_message) ?></div>
  <?php endif; ?>
  
  <?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  
  <?php if (count($service_requests) > 0): ?>
  <table>
    <thead>
      <tr>
        <th>Request ID</th>
        <th>Date</th>
        <th>Vehicle Details</th>
        <th>Status</th>
        <th>Payment Status</th>
        <th>Amount</th>
        <th class="actions-column">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($service_requests as $req): ?>
      <tr>
        <td class="service-id">#<?= htmlspecialchars($req['id']) ?></td>
        <td><?= date('M j, Y g:i A', strtotime($req['created_at'])) ?></td>
        <td>
          <div class="vehicle-details">
            <?php if (!empty($req['vehicle_info'])): ?>
              <strong><?= htmlspecialchars($req['vehicle_info']) ?></strong><br>
            <?php elseif (!empty($req['make'])): ?>
              <strong><?= htmlspecialchars($req['make']) ?> <?= htmlspecialchars($req['model']) ?></strong><br>
            <?php else: ?>
              <strong>Vehicle Information</strong><br>
            <?php endif; ?>
            
            <?php if (!empty($req['vehicle_number'])): ?>
              <span class="vehicle-number">Plate: <?= htmlspecialchars($req['vehicle_number']) ?></span>
            <?php elseif (!empty($req['license_plate'])): ?>
              <span class="vehicle-number">Plate: <?= htmlspecialchars($req['license_plate']) ?></span>
            <?php else: ?>
              <span class="vehicle-number">Plate: Not provided</span>
            <?php endif; ?>
          </div>
        </td>
        <td class="status-<?= str_replace('_', '-', strtolower($req['status'])) ?>">
          <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $req['status']))) ?>
        </td>
        <td class="payment-<?= strtolower($req['payment_status']) ?>">
          <?= htmlspecialchars(ucfirst($req['payment_status'])) ?>
        </td>
        <td>
          <?php if ($req['amount'] > 0): ?>
            ₹<?= number_format($req['amount'], 2) ?>
          <?php else: ?>
            <em>Pending</em>
          <?php endif; ?>
        </td>
        <td class="actions-column">
          <?php
          // Show cancel button only for pending and assigned requests
          $canCancel = ($req['status'] === 'pending' || $req['status'] === 'assigned');
          ?>
          <?php if ($canCancel): ?>
            <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel service request #<?= $req['id'] ?>?')">
              <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
              <input type="hidden" name="status" value="<?= $req['status'] ?>">
              <button type="submit" name="cancel_request" class="btn btn-cancel">Cancel</button>
            </form>
          <?php else: ?>
            <button class="btn btn-cancel" disabled>Cancel</button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
  <p>No service requests found.</p>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add confirmation for cancel buttons
    const cancelForms = document.querySelectorAll('form[onsubmit]');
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