<?php
session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Logout - Professional Page</title>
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
    .container {
      max-width: 500px;
      margin: 80px auto;
      background: #fff;
      padding: 40px 30px;
      border-radius: 6px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.09);
      text-align: center;
    }
    h1 {
      color: #212529;
      margin-bottom: 1em;
      font-weight: 600;
    }
    p {
      margin-bottom: 2em;
      color: #555;
    }
    .btn {
      display: inline-block;
      font-weight: 600;
      text-align: center;
      padding: 10px 22px;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.2s ease;
      border: none;
      color: #fff;
      background-color: #007bff;
      text-decoration: none;
      font-size: 1em;
    }
    .btn:hover {
      background-color: #0069d9;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Logged Out</h1>
    <p>You have been successfully logged out.</p>
    <a href="../index.php" class="btn">Return to home page</a>
  </div>
</body>
</html>
