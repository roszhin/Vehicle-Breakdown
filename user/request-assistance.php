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
$success = '';

// Fetch available mechanics directly from users table
$mechanics = [];
try {
    $stmt = $pdo->prepare("
        SELECT u.id, u.first_name, u.last_name, u.phone, u.email,
               u.specialization, u.experience, u.address, u.city, u.state, u.zip_code,
               u.availability AS is_available, u.hourly_rate
        FROM users u
        WHERE u.user_type = 'mechanic' AND u.status = 'active'
        AND (u.availability = 1 OR u.availability IS NULL)
        ORDER BY u.city, u.state, u.first_name
    ");
    $stmt->execute();
    $mechanics = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error fetching mechanics: " . $e->getMessage();
}

// Group mechanics by location
$mechanics_by_location = [];
foreach ($mechanics as $mechanic) {
    $location = ($mechanic['city'] ?? 'Unknown') . ', ' . ($mechanic['state'] ?? 'Unknown');
    if (!isset($mechanics_by_location[$location])) {
        $mechanics_by_location[$location] = [];
    }
    $mechanics_by_location[$location][] = $mechanic;
}

// If form submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vehicle_info = trim($_POST['vehicle_info'] ?? '');
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $mechanic_id = trim($_POST['mechanic_id'] ?? '');
    $issue = trim($_POST['issue'] ?? '');
    $preferred_date = trim($_POST['preferred_date'] ?? '');

    if (empty($vehicle_info) || empty($vehicle_number) || empty($mechanic_id) || empty($issue)) {
        $error = 'Please fill all required fields.';
    } else {
        try {
            // Insert service request into database with vehicle information
            $stmt = $pdo->prepare("
                INSERT INTO service_requests 
                (user_id, vehicle_id, vehicle_info, vehicle_number, mechanic_id, description, status, created_at) 
                VALUES (?, NULL, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$user_id, $vehicle_info, $vehicle_number, $mechanic_id, $issue]);
            
            $success = 'Your assistance request has been submitted successfully. The mechanic will contact you shortly.';
            
            // Clear form fields
            $_POST = [];
            
        } catch(PDOException $e) {
            $error = "Error submitting request: " . $e->getMessage();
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
  <title>Request Assistance - Professional Page</title>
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
      max-width: 900px;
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
    select,
    input[type="text"],
    input[type="date"],
    input[type="tel"],
    textarea {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ced4da;
      border-radius: 4px;
      font-size: 1rem;
    }
    select:focus,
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
    .btn-secondary {
      background-color: #6c757d;
    }
    .btn-secondary:hover {
      background-color: #545b62;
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
    .location-section {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 6px;
      margin-bottom: 20px;
    }
    .mechanic-card {
      background: white;
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 10px;
      border-left: 4px solid #007bff;
    }
    .mechanic-card h4 {
      margin-bottom: 5px;
      color: #007bff;
    }
    .mechanic-info {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 10px;
    }
    .mechanic-specialization {
      background: #e9ecef;
      padding: 5px 10px;
      border-radius: 4px;
      font-size: 0.9rem;
    }
    .availability-online {
      color: green;
      font-weight: 600;
    }
    .availability-offline {
      color: red;
      font-weight: 600;
    }
    .mechanics-list {
      display: none;
      margin-top: 15px;
    }
    .no-mechanics {
      background: #fff3cd;
      padding: 15px;
      border-radius: 4px;
      color: #856404;
      text-align: center;
    }
    .vehicle-info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }
    @media (max-width: 768px) {
      .vehicle-info-grid {
        grid-template-columns: 1fr;
      }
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
    <h1>Request Assistance</h1>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <!-- Vehicle Information Grid -->
      <div class="vehicle-info-grid">
        <div>
          <label for="vehicle_info">Vehicle Information *</label>
          <input id="vehicle_info" name="vehicle_info" type="text" required 
                 placeholder="e.g., Toyota Corolla 2020, Honda Civic 2018, etc."
                 value="<?= htmlspecialchars($_POST['vehicle_info'] ?? '') ?>">
        </div>
        <div>
          <label for="vehicle_number">Vehicle Number (License Plate) *</label>
          <input id="vehicle_number" name="vehicle_number" type="text" required 
                 placeholder="e.g., KL01AB1234, DL05CD5678, etc."
                 value="<?= htmlspecialchars($_POST['vehicle_number'] ?? '') ?>">
        </div>
      </div>

      <!-- Mechanic Location Selection -->
      <div class="location-section">
        <label for="mechanic_location"><strong>Select Mechanic Location *</strong></label>
        <select id="mechanic_location" name="mechanic_location" required onchange="showMechanics(this.value)">
          <option value="">-- Select a Location --</option>
          <?php foreach ($mechanics_by_location as $location => $mechanics_list): ?>
            <option value="<?= htmlspecialchars($location) ?>" 
                    <?= ($_POST['mechanic_location'] ?? '') == $location ? 'selected' : '' ?>>
              <?= htmlspecialchars($location) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <!-- Mechanics will be displayed here based on selected location -->
        <div id="mechanics_container">
          <?php foreach ($mechanics_by_location as $location => $mechanics_list): ?>
            <div class="mechanics-list" id="mechanics_<?= htmlspecialchars(str_replace([' ', ','], ['_', ''], $location)) ?>">
              <h3>Available Mechanics in <?= htmlspecialchars($location) ?></h3>
              
              <?php foreach ($mechanics_list as $mechanic): ?>
                <div class="mechanic-card">
                  <div style="margin-bottom: 10px;">
                    <input type="radio" 
                           id="mechanic_<?= $mechanic['id'] ?>" 
                           name="mechanic_id" 
                           value="<?= $mechanic['id'] ?>" 
                           required
                           <?= ($_POST['mechanic_id'] ?? '') == $mechanic['id'] ? 'checked' : '' ?>>
                    <label for="mechanic_<?= $mechanic['id'] ?>" style="display: inline; margin-left: 5px; font-size: 1.1rem;">
                      <strong><?= htmlspecialchars($mechanic['first_name']) ?> <?= htmlspecialchars($mechanic['last_name']) ?></strong>
                    </label>
                    <span class="<?= $mechanic['is_available'] ? 'availability-online' : 'availability-offline' ?>" style="margin-left: 10px;">
                      ● <?= $mechanic['is_available'] ? 'Available' : 'Not Available' ?>
                    </span>
                  </div>
                  
                  <div class="mechanic-info">
                    <div>
                      <strong>📞 Phone:</strong> <?= htmlspecialchars($mechanic['phone'] ?? 'Not provided') ?><br>
                      <strong>📧 Email:</strong> <?= htmlspecialchars($mechanic['email']) ?>
                    </div>
                    <div>
                      <strong>⭐ Experience:</strong> <?= htmlspecialchars($mechanic['experience'] ?? '0') ?> years<br>
                      <strong>💰 Rate:</strong> ₹<?= number_format($mechanic['hourly_rate'] ?? 0, 2) ?>/hour
                    </div>
                  </div>
                  
                  <?php if ($mechanic['specialization']): ?>
                    <div class="mechanic-specialization">
                      <strong>🔧 Specialization:</strong> <?= htmlspecialchars($mechanic['specialization']) ?>
                    </div>
                  <?php endif; ?>
                  
                  <?php if ($mechanic['address']): ?>
                    <div style="margin-top: 10px; font-size: 0.9rem;">
                      <strong>📍 Address:</strong> <?= htmlspecialchars($mechanic['address']) ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Issue Description -->
      <label for="issue">Issue Description *</label>
      <textarea id="issue" name="issue" rows="4" required placeholder="Please describe the issue with your vehicle..."><?= htmlspecialchars($_POST['issue'] ?? '') ?></textarea>

      <!-- Preferred Date -->
      <label for="preferred_date">Preferred Assistance Date</label>
      <input id="preferred_date" name="preferred_date" type="date" value="<?= htmlspecialchars($_POST['preferred_date'] ?? '') ?>" />

      <button type="submit" class="btn">Submit Assistance Request</button>
      <button type="reset" class="btn btn-secondary" style="margin-left: 10px;">Reset Form</button>
    </form>
  </div>

  <script>
    // Auto-set minimum date to today
    document.getElementById('preferred_date').min = new Date().toISOString().split('T')[0];
    
    // Function to show mechanics based on selected location
    function showMechanics(location) {
      // Hide all mechanic lists
      const allMechanicLists = document.querySelectorAll('.mechanics-list');
      allMechanicLists.forEach(list => {
        list.style.display = 'none';
      });
      
      // Show selected location's mechanics
      if (location) {
        const locationId = 'mechanics_' + location.replace(/ /g, '_').replace(/,/g, '');
        const selectedList = document.getElementById(locationId);
        if (selectedList) {
          selectedList.style.display = 'block';
        }
      }
    }
    
    // Show previously selected location on page load
    <?php if (isset($_POST['mechanic_location'])): ?>
      document.addEventListener('DOMContentLoaded', function() {
        const selectedLocation = "<?= htmlspecialchars($_POST['mechanic_location']) ?>";
        const selectElement = document.getElementById('mechanic_location');
        selectElement.value = selectedLocation;
        showMechanics(selectedLocation);
      });
    <?php endif; ?>
  </script>
</body>
</html>