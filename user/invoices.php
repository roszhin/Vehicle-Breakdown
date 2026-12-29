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
$error = '';
$invoices = [];

// Fetch user's invoices/payments with improved query
try {
    $stmt = $pdo->prepare("
        SELECT 
            p.id, 
            p.amount, 
            p.payment_method, 
            p.status as payment_status, 
            p.created_at, 
            p.invoice_pdf_path,
            sr.id as service_request_id,
            sr.vehicle_info, 
            sr.vehicle_number,
            sr.description as service_description,
            sr.created_at as service_date,
            sr.completed_at,
            sr.amount as service_amount,
            sr.status as service_status,  -- Added service status
            u.first_name as mechanic_first_name,
            u.last_name as mechanic_last_name
        FROM payments p
        INNER JOIN service_requests sr ON p.request_id = sr.id
        LEFT JOIN users u ON sr.mechanic_id = u.id
        WHERE sr.user_id = ?
        ORDER BY p.created_at DESC
    ");
    
    $stmt->execute([$user_id]);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error fetching invoices: " . $e->getMessage();
}

// If no invoices found, check for completed services without payments
if (empty($invoices)) {
    try {
        $alt_stmt = $pdo->prepare("
            SELECT 
                sr.id as service_request_id,
                sr.vehicle_info, 
                sr.vehicle_number,
                sr.description as service_description,
                sr.created_at as service_date,
                sr.amount as service_amount,
                sr.completed_at,
                sr.status as service_status,  -- Added service status
                sr.payment_status,
                'cash' as payment_method,
                NULL as invoice_pdf_path,
                u.first_name as mechanic_first_name,
                u.last_name as mechanic_last_name
            FROM service_requests sr
            LEFT JOIN users u ON sr.mechanic_id = u.id
            WHERE sr.user_id = ? AND sr.status = 'completed' AND sr.amount IS NOT NULL
            ORDER BY sr.completed_at DESC
        ");
        
        $alt_stmt->execute([$user_id]);
        $completed_services = $alt_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($completed_services)) {
            $invoices = $completed_services;
            foreach ($invoices as &$invoice) {
                $invoice['id'] = 'SR-' . $invoice['service_request_id'];
                // Set payment_status to 'paid' if service is completed with amount
                if ($invoice['payment_status'] === 'pending' && !empty($invoice['service_amount'])) {
                    $invoice['payment_status'] = 'paid';
                }
            }
        }
        
    } catch(PDOException $e) {
        $error .= " Also, error checking completed services: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Invoices - Professional Page</title>
  <style>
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
    h1, h2, h3, h4 {
      color: #212529;
      margin-bottom: 0.75em;
      font-weight: 600;
    }
    p {
      margin-bottom: 1em;
    }
    .container {
      max-width: 1400px;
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
    .btn {
      display: inline-block;
      font-weight: 600;
      text-align: center;
      padding: 8px 16px;
      border-radius: 4px;
      cursor: pointer;
      transition: all 0.2s ease;
      border: none;
      color: #fff;
      background-color: #007bff;
      text-decoration: none;
      font-size: 0.9rem;
    }
    .btn:hover {
      background-color: #0069d9;
      transform: translateY(-1px);
    }
    .btn-download {
      background-color: #28a745;
    }
    .btn-download:hover {
      background-color: #218838;
    }
    .btn-status {
      background-color: #6f42c1;
    }
    .btn-status:hover {
      background-color: #5e32b3;
    }
    .btn-disabled {
      background-color: #6c757d;
      cursor: not-allowed;
    }
    .btn-disabled:hover {
      background-color: #5a6268;
      transform: none;
    }
    .btn-pending {
      background-color: #ffc107;
      color: #212529;
    }
    .btn-pending:hover {
      background-color: #e0a800;
    }
    .status-completed, .status-paid {
      color: green;
      font-weight: 600;
    }
    .status-pending, .status-assigned, .status-in_process, .status-payment {
      color: orange;
      font-weight: 600;
    }
    .status-failed, .status-cancelled {
      color: red;
      font-weight: 600;
    }
    .no-invoice {
      font-style: italic;
      color: #666;
      padding: 20px 0;
      text-align: center;
      background: #f8f9fa;
      border-radius: 6px;
    }
    .alert {
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .alert-error {
      background-color: #f8d7da;
      color: #721c24;
    }
    .alert-info {
      background-color: #d1ecf1;
      color: #0c5460;
    }
    .vehicle-info {
      font-size: 0.9rem;
    }
    .vehicle-number {
      font-weight: 600;
      color: #333;
    }
    .service-description {
      font-size: 0.8rem;
      color: #666;
      margin-top: 5px;
      font-style: italic;
    }
    .action-cell {
      text-align: center;
    }
    .invoice-id {
      font-weight: 600;
      color: #007bff;
    }
    .amount {
      font-weight: 600;
      color: #28a745;
    }
    .mechanic-info {
      font-size: 0.85rem;
      color: #555;
      margin-top: 3px;
    }
    .service-status-badge {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
    }
    .status-pending-badge { background: #fff3cd; color: #856404; }
    .status-assigned-badge { background: #cce5ff; color: #004085; }
    .status-in-process-badge { background: #d4edda; color: #155724; }
    .status-payment-badge { background: #d1ecf1; color: #0c5460; }
    .status-completed-badge { background: #e2e3e5; color: #383d41; }
    .status-cancelled-badge { background: #f8d7da; color: #721c24; }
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
    <h1>📄 Invoices & Service Status</h1>
    
    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if (count($invoices) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Invoice ID</th>
          <th>Vehicle Information</th>
          <th>Service Description</th>
          <th>Current Status</th>
          <th>Mechanic</th>
          <th>Date Completed</th>
          <th>Amount</th>
          <th>Payment Method</th>
          <th>Payment Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($invoices as $inv): ?>
        <tr>
          <td>
            <span class="invoice-id">
              <?php if (isset($inv['id']) && strpos($inv['id'], 'SR-') === 0): ?>
                <?= htmlspecialchars($inv['id']) ?>
              <?php else: ?>
                #<?= htmlspecialchars($inv['id'] ?? 'N/A') ?>
              <?php endif; ?>
            </span>
          </td>
          <td>
            <div class="vehicle-info">
              <?= htmlspecialchars($inv['vehicle_info'] ?? 'Unknown Vehicle') ?>
              <?php if (!empty($inv['vehicle_number'])): ?>
                <br><span class="vehicle-number">Plate: <?= htmlspecialchars($inv['vehicle_number']) ?></span>
              <?php endif; ?>
            </div>
          </td>
          <td>
            <div class="service-description">
              <?= htmlspecialchars($inv['service_description'] ?? 'No description provided') ?>
            </div>
          </td>
          <td>
            <?php if (isset($inv['service_status'])): ?>
              <span class="service-status-badge status-<?= str_replace('_', '-', strtolower($inv['service_status'])) ?>-badge">
                <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $inv['service_status']))) ?>
              </span>
            <?php else: ?>
              <span class="service-status-badge status-pending-badge">Unknown</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if (!empty($inv['mechanic_first_name'])): ?>
              <?= htmlspecialchars($inv['mechanic_first_name'] . ' ' . $inv['mechanic_last_name']) ?>
            <?php else: ?>
              <em>Not assigned</em>
            <?php endif; ?>
          </td>
          <td>
            <?php 
              $date_to_show = $inv['completed_at'] ?? $inv['created_at'] ?? $inv['service_date'] ?? 'N/A';
              if ($date_to_show !== 'N/A') {
                echo date('M j, Y', strtotime($date_to_show));
              } else {
                echo 'N/A';
              }
            ?>
          </td>
          <td>
            <span class="amount">
              <?php if (isset($inv['amount']) && $inv['amount'] > 0): ?>
                ₹<?= number_format($inv['amount'], 2) ?>
              <?php elseif (isset($inv['service_amount']) && $inv['service_amount'] > 0): ?>
                ₹<?= number_format($inv['service_amount'], 2) ?>
              <?php else: ?>
                <em>Pending</em>
              <?php endif; ?>
            </span>
          </td>
          <td><?= htmlspecialchars(ucfirst($inv['payment_method'] ?? 'Not set')) ?></td>
          <td class="status-<?= strtolower($inv['payment_status'] ?? 'pending') ?>">
            <?= htmlspecialchars(ucfirst($inv['payment_status'] ?? 'Pending')) ?>
          </td>
          <td class="action-cell">
            <?php if (!empty($inv['invoice_pdf_path']) && file_exists($inv['invoice_pdf_path'])): ?>
              <a href="<?= htmlspecialchars($inv['invoice_pdf_path']) ?>" 
                 class="btn btn-download" 
                 download="invoice_<?= $inv['id'] ?>.pdf"
                 target="_blank"
                 style="margin-bottom: 5px; display: block;">
                📄 Download PDF
              </a>
            <?php elseif (($inv['payment_status'] ?? 'pending') === 'paid'): ?>
              <span class="btn btn-pending" style="margin-bottom: 5px; display: block;">PDF Generating</span>
            <?php else: ?>
              <span class="btn btn-disabled" style="margin-bottom: 5px; display: block;">No PDF</span>
            <?php endif; ?>
            
            <a href="history.php" class="btn btn-status" style="display: block;">
              📊 View Status
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    
    <div style="text-align: center; margin-top: 20px;">
      <p><strong>Total Invoices:</strong> <?= count($invoices) ?> 
    </div>
    
    <?php else: ?>
    <div class="no-invoice">
      <h3>No Invoices Found</h3>
      <p>You don't have any invoices yet. Invoices will appear here after mechanics complete your service requests and generate bills.</p>
      <p>Check your <a href="history.php">service history</a> to see all your service requests and their current status.</p>
      <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 6px;">
        <h4>💡 How invoices work:</h4>
        <ul style="text-align: left; max-width: 500px; margin: 10px auto;">
          <li>Mechanic completes your service request</li>
          <li>Mechanic uploads the bill PDF and sets the amount</li>
          <li>Invoice automatically appears in this list</li>
          <li>You can download the PDF invoice for your records</li>
          <li>Check service status in the History page</li>
        </ul>
      </div>
    </div>
    <?php endif; ?>
  </div>
</body>
</html>