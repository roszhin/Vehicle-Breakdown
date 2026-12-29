<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $email = trim($_POST['email']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $user_type = $_POST['user_type'];
    
    // Validate input
    if (empty($username) || empty($password) || empty($email) || empty($first_name) || empty($last_name)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Check if username or email already exists
        $sql = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = 'Username or email already exists.';
        } else {
            // Hash password
            $hashed_password = md5($password); // Using MD5 for simplicity, consider bcrypt in production
            
            // Set status based on user type
            // Users: active immediately, Mechanics: pending admin approval
            $status = ($user_type === 'user') ? 'active' : 'pending';
            
            // Insert new user
            $sql = "INSERT INTO users (username, password, email, first_name, last_name, phone, address, user_type, status) 
                    VALUES (:username, :password, :email, :first_name, :last_name, :phone, :address, :user_type, :status)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->bindParam(':password', $hashed_password, PDO::PARAM_STR);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->bindParam(':first_name', $first_name, PDO::PARAM_STR);
            $stmt->bindParam(':last_name', $last_name, PDO::PARAM_STR);
            $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
            $stmt->bindParam(':address', $address, PDO::PARAM_STR);
            $stmt->bindParam(':user_type', $user_type, PDO::PARAM_STR);
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                if ($user_type === 'user') {
                    $success = 'Registration successful! You can now login to your account.';
                } else {
                    $success = 'Registration successful! Please wait for administrator approval.';
                }
                // Clear form
                $_POST = array();
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Vehicle Breakdown Assistance</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #3b71fe;
            --secondary: #6c757d;
            --success: #14a44d;
            --danger: #dc4c64;
            --warning: #e4a11b;
            --info: #54b4d3;
            --light: #f8f9fa;
            --dark: #332d2d;
            --gradient: linear-gradient(135deg, var(--primary) 0%, #2a4fcc 100%);
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fb;
            color: #4a5568;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="%23f5f7fb" width="100" height="100"/><path d="M0 50 L100 50 M50 0 L50 100" stroke="%23e2e8f0" stroke-width="0.5" vector-effect="non-scaling-stroke"/></svg>');
            background-size: 30px 30px;
        }
        
        .register-container {
            max-width: 1000px;
            margin: 0 auto;
            animation: fadeIn 0.8s ease-out;
        }
        
        .register-card {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            border: none;
        }
        
        .card-left {
            background: var(--gradient);
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .card-left::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            left: -100px;
        }
        
        .card-left::after {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.07);
            border-radius: 50%;
            bottom: -150px;
            right: -150px;
        }
        
        .brand-text {
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .brand-tagline {
            font-weight: 300;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
            position: relative;
            z-index: 1;
        }
        
        .feature-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .feature-list i {
            margin-right: 10px;
            background: rgba(255, 255, 255, 0.2);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .card-right {
            padding: 40px;
            background: white;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .register-title {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .register-subtitle {
            color: var(--secondary);
            font-weight: 400;
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: #4a5568;
        }
        
        .form-control, .form-select {
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(59, 113, 254, 0.25);
        }
        
        .btn-register {
            background: var(--gradient);
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 113, 254, 0.4);
        }
        
        .alert {
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 20px;
            border: none;
        }
        
        .alert-danger {
            background-color: rgba(220, 76, 100, 0.1);
            color: var(--danger);
        }
        
        .alert-success {
            background-color: rgba(20, 164, 77, 0.1);
            color: var(--success);
        }
        
        .login-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .login-link:hover {
            color: #2a4fcc;
            text-decoration: underline;
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            left: 12px;
            top: 12px;
            color: var(--secondary);
        }
        
        .input-icon .form-control {
            padding-left: 40px;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 12px;
            cursor: pointer;
            color: var(--secondary);
        }
        
        .user-type-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            border-left: 4px solid var(--primary);
            font-size: 0.9rem;
        }
        
        .user-type-info i {
            color: var(--primary);
            margin-right: 8px;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        .shake {
            animation: shake 0.5s;
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        /* Responsive adjustments */
        @media (max-width: 992px) {
            .card-left {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="row g-0 register-card">
            <div class="col-lg-5 card-left">
                <h1 class="brand-text">VehicleBreakdown<span style="color: #ffcc00;">Assist</span></h1>
                <p class="brand-tagline">Your trusted partner on the road</p>
                <ul class="feature-list">
                    <li><i class="fas fa-check-circle"></i> 24/7 Roadside Assistance</li>
                    <li><i class="fas fa-check-circle"></i> Certified Mechanics</li>
                    <li><i class="fas fa-check-circle"></i> Quick Response Time</li>
                    <li><i class="fas fa-check-circle"></i> Transparent Pricing</li>
                </ul>
            </div>
            <div class="col-lg-7 card-right">
                <div class="register-header fade-in">
                    <h2 class="register-title">Create Your Account</h2>
                    <p class="register-subtitle">Join our network of trusted service providers and customers</p>
                </div>
                
                <?php if (!empty($error)): ?>
                <div class="alert alert-danger fade-in" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                <div class="alert alert-success fade-in" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                <div class="input-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo isset($_POST['first_name']) ? $_POST['first_name'] : ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                <div class="input-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo isset($_POST['last_name']) ? $_POST['last_name'] : ''; ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="user_type" class="form-label">I am a <span class="text-danger">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-user-tag"></i>
                            <select class="form-select" id="user_type" name="user_type" required>
                                <option value="user" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'user') ? 'selected' : ''; ?>>Customer</option>
                                <option value="mechanic" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'mechanic') ? 'selected' : ''; ?>>Mechanic</option>
                            </select>
                        </div>
                        <div class="user-type-info" id="userTypeInfo">
                            <i class="fas fa-info-circle"></i>
                            <span id="infoText">Customers can start using the service immediately after registration.</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-at"></i>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo isset($_POST['username']) ? $_POST['username'] : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <span class="password-toggle" id="togglePassword">
                                        
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <span class="password-toggle" id="toggleConfirmPassword">
                                       
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <div class="input-icon">
                            <i class="fas fa-phone"></i>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <div class="input-icon">
                            <i class="fas fa-home"></i>
                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo isset($_POST['address']) ? $_POST['address'] : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="d-grid mb-4">
                        <button type="submit" class="btn btn-primary btn-lg btn-register">
                            <i class="fas fa-user-plus me-2"></i>Register Now
                        </button>
                    </div>
                </form>
                
                <div class="text-center">
                    <p>Already have an account? <a href="login.php" class="login-link">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Password visibility toggle
            $('#togglePassword').click(function() {
                const passwordInput = $('#password');
                const type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
                passwordInput.attr('type', type);
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
            });
            
            $('#toggleConfirmPassword').click(function() {
                const passwordInput = $('#confirm_password');
                const type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
                passwordInput.attr('type', type);
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
            });
            
            // User type info update
            $('#user_type').change(function() {
                const userType = $(this).val();
                const infoText = $('#infoText');
                
                if (userType === 'user') {
                    infoText.text('Customers can start using the service immediately after registration.');
                    $('#userTypeInfo').css('border-left-color', '#14a44d');
                } else {
                    infoText.text('Mechanics require administrator approval before they can start accepting service requests.');
                    $('#userTypeInfo').css('border-left-color', '#e4a11b');
                }
            });
            
            // Trigger change event on page load to set correct info
            $('#user_type').trigger('change');
            
            // Form validation
            $('form').on('submit', function(e) {
                let isValid = true;
                
                // Check required fields
                $('input[required], select[required]').each(function() {
                    if ($(this).val().trim() === '') {
                        isValid = false;
                        $(this).addClass('is-invalid');
                        
                        // Add shake animation to empty required fields
                        $(this).addClass('shake');
                        setTimeout(() => {
                            $(this).removeClass('shake');
                        }, 500);
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });
                
                // Check password match
                const password = $('#password').val();
                const confirmPassword = $('#confirm_password').val();
                
                if (password !== confirmPassword) {
                    isValid = false;
                    $('#confirm_password').addClass('is-invalid');
                    
                    // Add shake animation to password fields
                    $('#password, #confirm_password').addClass('shake');
                    setTimeout(() => {
                        $('#password, #confirm_password').removeClass('shake');
                    }, 500);
                } else {
                    $('#confirm_password').removeClass('is-invalid');
                }
                
                if (!isValid) {
                    e.preventDefault();
                    
                    // Scroll to first error
                    $('.is-invalid').first().focus();
                }
            });
            
            // Remove validation styles on input
            $('input, select').on('input', function() {
                $(this).removeClass('is-invalid');
            });
        });
    </script>
</body>
</html>