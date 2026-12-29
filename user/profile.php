<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection and constants
require_once '../config/database.php'; // Correct path with ../ to go up one level
require_once '../config/constants.php'; // Correct path with ../ to go up one level

// Fetch user data from database
$user_id = $_SESSION['user_id'];
try {
    $stmt = $pdo->prepare("SELECT first_name, last_name, email, phone, address FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // User not found, redirect to login
        header("Location: login.php");
        exit();
    }
    
    // Combine first and last name
    $user['name'] = $user['first_name'] . ' ' . $user['last_name'];
    
} catch(PDOException $e) {
    die("Error fetching user data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile - Professional Page</title>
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
      max-width: 800px;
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
    label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    input[type="text"],
    input[type="email"],
    input[type="tel"],
    textarea {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ced4da;
      border-radius: 4px;
      font-size: 1rem;
    }
    input:focus,
    textarea:focus {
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
    }
    .btn:hover {
      background-color: #0069d9;
    }
    .user-info {
      background: #f8f9fa;
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .error {
      background: #f8d7da;
      color: #721c24;
      padding: 10px;
      border-radius: 4px;
      margin-bottom: 15px;
    }
    .success {
      background: #d1edff;
      color: #155724;
      padding: 10px;
      border-radius: 4px;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <nav>
    <a href="../index.php">Home</a>
    <a href="dashboard.php">Dashboard</a>
    <a href="profile.php">Profile</a>
    <a href="invoices.php">Invoices</a>
    <a href="request-assistance.php">Request Assistance</a>
    <a href="history.php">History</a>
    <a href="feedback.php">Feedback</a>
    <a href="logout.php" style="float: right;">Logout</a>
  </nav>

  <div class="container">
    <h1>Profile Information</h1>
    
    <!-- Display messages -->
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="error"><?= htmlspecialchars($_SESSION['error_message']) ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="success"><?= htmlspecialchars($_SESSION['success_message']) ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <!-- Display user info -->
    <div class="user-info">
      <strong>User ID:</strong> <?= htmlspecialchars($_SESSION['user_id']) ?><br>
      <strong>Username:</strong> <?= htmlspecialchars($_SESSION['username'] ?? 'N/A') ?>
    </div>
    
    <form method="post" action="profile_update.php">
      <label for="name">Full Name</label>
      <input id="name" name="name" type="text" value="<?= htmlspecialchars($user['name']) ?>" required />

      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="<?= htmlspecialchars($user['email']) ?>" required />

      <label for="phone">Phone</label>
      <input id="phone" name="phone" type="tel" value="<?= htmlspecialchars($user['phone'] ?? 'Not set') ?>" />

      <label for="address">Address</label>
      <textarea id="address" name="address" rows="4"><?= htmlspecialchars($user['address'] ?? 'Not set') ?></textarea>

      <button type="submit" class="btn">Update Profile</button>
    </form>
  </div>
</body>
</html>