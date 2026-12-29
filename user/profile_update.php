<?php
// profile_update.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Split name into first and last name
    $name_parts = explode(' ', $name, 2);
    $first_name = $name_parts[0];
    $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
    
    try {
        // Update user in database
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $email, $phone, $address, $user_id]);
        
        // Redirect back to profile with success message
        $_SESSION['success_message'] = "Profile updated successfully!";
        header("Location: profile.php");
        exit();
        
    } catch(PDOException $e) {
        // Handle error (email might be duplicate)
        if ($e->getCode() == 23000) { // Duplicate entry
            $_SESSION['error_message'] = "Email already exists!";
        } else {
            $_SESSION['error_message'] = "Error updating profile: " . $e->getMessage();
        }
        header("Location: profile.php");
        exit();
    }
} else {
    // If not POST request, redirect to profile
    header("Location: profile.php");
    exit();
}
?>