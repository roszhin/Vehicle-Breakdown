<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php'; // Added constants

// Check if user is logged in and is a mechanic
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_MECHANIC) {
    header('Location: ../auth/login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechanic Portal - Home</title>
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
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px 0;
            border-bottom: 2px solid #f0f2f5;
        }
        h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .subtitle {
            color: #7f8c8d;
            font-size: 1.2rem;
            font-weight: 400;
        }
        nav {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .nav-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px 25px;
            border-radius: 12px;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
        }
        .nav-card:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }
        .nav-card:hover:before {
            left: 100%;
        }
        .nav-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }
        .nav-card h3 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .nav-card p {
            opacity: 0.9;
            line-height: 1.5;
        }
        .nav-card.dashboard { background: linear-gradient(135deg, #667eea, #764ba2); }
        .nav-card.requests { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .nav-card.earnings { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .nav-card.profile { background: linear-gradient(135deg, #43e97b, #38f9d7); }
        
        footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Mechanic Portal</h1>
            <p class="subtitle">Welcome back! Manage your services and grow your business.</p>
        </header>

        <nav>
            <a href="dashboard.php" class="nav-card dashboard">
                <h3>📊 Dashboard</h3>
                <p>View your statistics, active requests, and quick insights</p>
            </a>
            
            <a href="requests.php" class="nav-card requests">
                <h3>🔧 Service Requests</h3>
                <p>Manage active, pending, and completed service requests</p>
            </a>
            
            <a href="earnings.php" class="nav-card earnings">
                <h3>💰 Earnings</h3>
                <p>Track your income, payment status, and financial reports</p>
            </a>
            
            <a href="profile.php" class="nav-card profile">
                <h3>👤 Profile</h3>
                <p>Update your information, skills, and availability</p>
            </a>
        </nav>

        <footer>
            <p>&copy; 2025 Vehicle Breakdown System. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>