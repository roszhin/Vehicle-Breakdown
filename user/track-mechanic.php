<?php
session_start();

// Placeholder for service request tracking data
$tracking_id = $_GET['tracking_id'] ?? null;
$service_status = 'Pending'; // Example status, replace with DB lookup
$mechanic_details = [
  'name' => 'John Mechanic',
  'phone' => '555-1234',
  'email' => 'john.mechanic@example.com'
];

// Replace with actual DB retrieval and validation logic
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Track Mechanic - Professional Page</title>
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
      max-width: 700px;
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
    .status {
      font-weight: 600;
    }
    .status-pending {
      color: orange;
    }
    .status-in-progress {
      color: #007bff;
    }
    .status-completed {
      color: green;
    }
  </style>
</head>
<body>
  <nav>
    <a href="index.php">Home</a>
    <a href="dashboard.php">Dashboard</a>
    <a href="profile.php">Profile</a>
    <a href="invoices.php">Invoices</a>
    <a href="request-assistance.php">Request Assistance</a>
    <a href="history.php">History</a>
    <a href="feedback.php">Feedback</a>
  </nav>

  <div class="container">
    <h1>Track Mechanic</h1>

    <?php if ($tracking_id): ?>
      <p><strong>Tracking ID:</strong> <?= htmlspecialchars($tracking_id) ?></p>
      <p><strong>Status:</strong> <span class="status status-<?= strtolower(str_replace(' ', '-', $service_status)) ?>"><?= htmlspecialchars($service_status) ?></span></p>
      <h2>Mechanic Details</h2>
      <p><strong>Name:</strong> <?= htmlspecialchars($mechanic_details['name']) ?></p>
      <p><strong>Phone:</strong> <?= htmlspecialchars($mechanic_details['phone']) ?></p>
      <p><strong>Email:</strong> <?= htmlspecialchars($mechanic_details['email']) ?></p>
    <?php else: ?>
      <p>Please provide a valid tracking ID in the URL query.</p>
    <?php endif; ?>
  </div>
</body>
</html>
