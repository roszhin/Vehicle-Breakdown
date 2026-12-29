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
$request_id = $_GET['request_id'] ?? null;
$error = '';
$success = '';

// Fetch user's completed service requests for feedback
$completed_requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT sr.id, sr.created_at, v.make, v.model, v.license_plate, 
               u.first_name, u.last_name, sr.completed_at
        FROM service_requests sr
        LEFT JOIN vehicles v ON sr.vehicle_id = v.id
        LEFT JOIN users u ON sr.mechanic_id = u.id
        WHERE sr.user_id = ? AND sr.status = 'completed'
        AND NOT EXISTS (SELECT 1 FROM feedback f WHERE f.request_id = sr.id)
        ORDER BY sr.completed_at DESC
    ");
    $stmt->execute([$user_id]);
    $completed_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error fetching service requests: " . $e->getMessage();
}

// Fetch specific request details if request_id is provided
$request = null;
if ($request_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT sr.id, sr.created_at, v.make, v.model, v.license_plate, 
                   u.first_name, u.last_name, sr.completed_at, sr.description
            FROM service_requests sr
            LEFT JOIN vehicles v ON sr.vehicle_id = v.id
            LEFT JOIN users u ON sr.mechanic_id = u.id
            WHERE sr.id = ? AND sr.user_id = ? AND sr.status = 'completed'
        ");
        $stmt->execute([$request_id, $user_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$request) {
            $error = "Invalid service request or request not completed.";
            $request_id = null;
        }
    } catch(PDOException $e) {
        $error = "Error fetching request details: " . $e->getMessage();
    }
}

// Check if feedback already exists for this request
$feedback_exists = false;
if ($request_id) {
    try {
        $stmt = $pdo->prepare("SELECT id FROM feedback WHERE request_id = ?");
        $stmt->execute([$request_id]);
        $feedback_exists = $stmt->fetch() !== false;
    } catch(PDOException $e) {
        $error = "Error checking feedback: " . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request_id && !$feedback_exists) {
    $rating = $_POST['rating'] ?? '';
    $comment = trim($_POST['comment'] ?? '');

    if (empty($rating)) {
        $error = 'Please select a rating.';
    } else {
        try {
            // Insert feedback into database
            $stmt = $pdo->prepare("
                INSERT INTO feedback (request_id, user_id, mechanic_id, rating, comment, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            // Get mechanic_id from the service request
            $stmt_mechanic = $pdo->prepare("SELECT mechanic_id FROM service_requests WHERE id = ?");
            $stmt_mechanic->execute([$request_id]);
            $mechanic = $stmt_mechanic->fetch(PDO::FETCH_ASSOC);
            $mechanic_id = $mechanic['mechanic_id'] ?? null;
            
            $stmt->execute([$request_id, $user_id, $mechanic_id, $rating, $comment]);
            
            $success = 'Thank you for submitting your feedback.';
            $feedback_exists = true;
            
        } catch(PDOException $e) {
            $error = "Error submitting feedback: " . $e->getMessage();
        }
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
  <title>Feedback - Professional Page</title>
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
    label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    select, textarea {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ced4da;
      border-radius: 4px;
      font-size: 1rem;
    }
    select:focus, textarea:focus {
      outline: none;
      border-color: #80bdff;
      box-shadow: 0 0 3px rgba(0,123,255,0.25);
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
    .alert {
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .alert-success {
      background-color: #d4edda;
      color: #155724;
    }
    .alert-error {
      background-color: #f8d7da;
      color: #721c24;
    }
    .request-list {
      margin-top: 20px;
    }
    .request-item {
      padding: 15px;
      border: 1px solid #dee2e6;
      border-radius: 4px;
      margin-bottom: 10px;
      background-color: #f8f9fa;
    }
    .request-item:hover {
      background-color: #e9ecef;
    }
    .btn-small {
      padding: 5px 10px;
      font-size: 0.9rem;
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
    <h1>Service Feedback</h1>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!$request_id): ?>
      <div>
        <h3>Select a Service Request to Provide Feedback</h3>
        <p>Please select a completed service request from the list below to provide feedback:</p>
        
        <div class="request-list">
          <?php if (count($completed_requests) > 0): ?>
            <?php foreach ($completed_requests as $req): ?>
              <div class="request-item">
                <h4><?= htmlspecialchars($req['make'] ?? 'Unknown') ?> <?= htmlspecialchars($req['model'] ?? '') ?></h4>
                <p><strong>Request ID:</strong> <?= htmlspecialchars($req['id']) ?></p>
                <p><strong>License Plate:</strong> <?= htmlspecialchars($req['license_plate'] ?? 'N/A') ?></p>
                <p><strong>Mechanic:</strong> <?= htmlspecialchars($req['first_name'] ?? 'Unknown') ?> <?= htmlspecialchars($req['last_name'] ?? '') ?></p>
                <p><strong>Completed:</strong> <?= htmlspecialchars($req['completed_at'] ?? 'N/A') ?></p>
                <a href="feedback.php?request_id=<?= $req['id'] ?>" class="btn btn-small">Provide Feedback</a>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p>No completed service requests available for feedback.</p>
          <?php endif; ?>
        </div>
      </div>
    <?php elseif ($request): ?>
      <div>
        <h3>Service Request Details</h3>
        <p><strong>Request ID:</strong> <?= htmlspecialchars($request['id']) ?></p>
        <p><strong>Vehicle:</strong> <?= htmlspecialchars($request['make'] ?? 'Unknown') ?> <?= htmlspecialchars($request['model'] ?? '') ?></p>
        <p><strong>License Plate:</strong> <?= htmlspecialchars($request['license_plate'] ?? 'N/A') ?></p>
        <p><strong>Mechanic:</strong> <?= htmlspecialchars($request['first_name'] ?? 'Unknown') ?> <?= htmlspecialchars($request['last_name'] ?? '') ?></p>
        <p><strong>Description:</strong> <?= htmlspecialchars($request['description'] ?? 'N/A') ?></p>
        <p><strong>Completed:</strong> <?= htmlspecialchars($request['completed_at'] ?? 'N/A') ?></p>
      </div>

      <?php if (!$feedback_exists && !$success): ?>
      <form method="post" action="">
        <input type="hidden" name="request_id" value="<?= htmlspecialchars($request_id) ?>">
        
        <label for="rating">Rating</label>
        <select id="rating" name="rating" required>
          <option value="">Select rating</option>
          <option value="5">Excellent (5)</option>
          <option value="4">Good (4)</option>
          <option value="3">Average (3)</option>
          <option value="2">Poor (2)</option>
          <option value="1">Very Poor (1)</option>
        </select>

        <label for="comment">Comments</label>
        <textarea id="comment" name="comment" rows="4" placeholder="Leave your comments here (optional)"></textarea>

        <button type="submit" class="btn">Submit Feedback</button>
      </form>
      <?php endif; ?>
    <?php else: ?>
      <div class="alert alert-error">Invalid service request ID.</div>
    <?php endif; ?>
  </div>
</body>
</html>