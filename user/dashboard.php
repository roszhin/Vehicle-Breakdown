<?php
// Example PHP placeholders for dynamic content, replace with actual database queries and session checks
session_start();
$user = 'User'; // replace with actual user session data
$vehicles = []; // replace with actual vehicles from DB
$service_requests = []; // replace with actual recent service requests from DB

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard - Professional Page</title>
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
    .no-data {
      font-style: italic;
      color: #666;
      padding: 10px 0;
    }
  </style>
</head>
<body>
  <nav>
    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="dashboard.php">Dashboard</a>
      <a href="profile.php">Profile</a>
      <a href="invoices.php">Invoices</a>
      <a href="request-assistance.php">Request Assistance</a>
      <a href="history.php">History</a>
      <a href="feedback.php">Feedback</a>
    </div>
    <div class="user-info">
      <span>Welcome, <?php echo htmlspecialchars($user); ?></span>
      <a href="logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <div class="container">
    <h1>Dashboard Overview</h1>
    
    <section>
      <h2>My Vehicles</h2>
      <?php if (count($vehicles) > 0): ?>
      <table>
        <thead>
          <tr>
            <th>Make & Model</th>
            <th>Year</th>
            <th>License Plate</th>
            <th>Color</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($vehicles as $v): ?>
          <tr>
            <td><?= htmlspecialchars($v['make_model']) ?></td>
            <td><?= htmlspecialchars($v['year']) ?></td>
            <td><?= htmlspecialchars($v['license_plate']) ?></td>
            <td><?= htmlspecialchars($v['color']) ?></td>
            <td><a href="edit-vehicle.php?id=<?= urlencode($v['id']) ?>" class="btn">Edit</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <p class="no-data">You haven't added any vehicles yet.</p>
      <?php endif; ?>
    </section>

    <section>
      <h2>Recent Service Requests <a href="history.php" style="font-size:0.8rem;float:right;">View All</a></h2>
      <?php if (count($service_requests) > 0): ?>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Mechanic</th>
            <th>Status</th>
            <th>Created</th>
            <th>Amount</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($service_requests as $req): ?>
          <tr>
            <td><?= htmlspecialchars($req['id']) ?></td>
            <td><?= htmlspecialchars($req['mechanic_name']) ?></td>
            <td><?= htmlspecialchars($req['status']) ?></td>
            <td><?= htmlspecialchars($req['created_at']) ?></td>
            <td>$<?= htmlspecialchars(number_format($req['amount'], 2)) ?></td>
            <td><a href="view-request.php?id=<?= urlencode($req['id']) ?>" class="btn">View</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <p class="no-data">You haven't made any service requests yet.</p>
      <?php endif; ?>
    </section>
  </div>
</body>
</html>