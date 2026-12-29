<?php
session_start();

/**
 * profile.php (corrected)
 *
 * Fixes:
 *  - Uses `users` table for mechanic base info (user_type = 'mechanic')
 *  - Creates a fallback `mechanics` table if it doesn't exist (so legacy code works)
 *  - Keeps the full-page structure, form handling, validation, and UX from your original file
 *  - Updates `mechanic_availability` table if present
 *
 * IMPORTANT:
 *  - Adjust the DB config include path below to match your project structure.
 *  - This file intentionally preserves and expands the original form fields and layout.
 */

/* ---------- Adjust this include to your DB config ---------- */
// Example: require_once '../config/database.php';
require_once __DIR__ . '/../config/database.php'; // change if needed
/* ----------------------------------------------------------- */

try {
    // Ensure $pdo exists (require_once should provide it)
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new Exception("Database connection (\$pdo) not found. Check your ../config/database.php");
    }
} catch (Exception $e) {
    // If DB is not available, show a readable error (instead of raw PDO exception)
    echo "<h2 style='color:red; text-align:center'>Configuration error: " . htmlspecialchars($e->getMessage()) . "</h2>";
    exit;
}

// Protect the page: only logged-in mechanics should see it
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'mechanic') {
    // not logged in or not a mechanic
    header('Location: ../auth/login.php');
    exit;
}

$mechanic_user_id = (int) $_SESSION['user_id'];
$success_message = '';
$error_message = '';

/**
 * Step 0: Create a fallback `mechanics` table if it doesn't exist.
 * Your SQL dump did not include a `mechanics` table — the system used `users` with user_type = 'mechanic'.
 * To keep the rest of your application compatible (and to store mechanic-specific fields like
 * specialization, experience, hourly_rate, etc.), we create a lightweight table if it is missing.
 *
 * This avoids SQLSTATE[42S02] errors and keeps your existing code logic valid.
 */
$createMechanicsSQL = "
CREATE TABLE IF NOT EXISTS `mechanics` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL UNIQUE,
  `specialization` VARCHAR(255) DEFAULT NULL,
  `experience` INT(3) DEFAULT 0,
  `hourly_rate` DECIMAL(10,2) DEFAULT 0.00,
  `availability` TINYINT(1) DEFAULT 1,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `zip_code` VARCHAR(20) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
try {
    $pdo->exec($createMechanicsSQL);
} catch (PDOException $e) {
    // Non-fatal: if creation fails, keep going but show a message later
    $error_message .= " (Warning: could not create fallback mechanics table: " . htmlspecialchars($e->getMessage()) . ")";
}

// Fetch base user data from users table (this always exists)
try {
    $sqlUser = "SELECT id, username, email, first_name, last_name, phone, address, status, created_at 
                FROM users WHERE id = :id AND user_type = 'mechanic' LIMIT 1";
    $stmt = $pdo->prepare($sqlUser);
    $stmt->execute([':id' => $mechanic_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // If we don't find a user with user_type 'mechanic', allow fetching the user anyway (defensive)
        $sqlUserFallback = "SELECT id, username, email, first_name, last_name, phone, address, status, created_at 
                            FROM users WHERE id = :id LIMIT 1";
        $stmt = $pdo->prepare($sqlUserFallback);
        $stmt->execute([':id' => $mechanic_user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $error_message .= " Note: user_type for this account is not 'mechanic' in users table.";
        } else {
            throw new Exception("Mechanic user record not found in users table.");
        }
    }
} catch (Exception $e) {
    echo "<h2 style='color:red; text-align:center'>Database error: " . htmlspecialchars($e->getMessage()) . "</h2>";
    exit;
}

/**
 * Fetch mechanic-specific profile row from `mechanics` table (fallback created above).
 * If a row does not exist yet (new import), insert a default row so the form fields work.
 */
try {
    $sqlMech = "SELECT * FROM mechanics WHERE user_id = :uid LIMIT 1";
    $stmt = $pdo->prepare($sqlMech);
    $stmt->execute([':uid' => $mechanic_user_id]);
    $mech = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$mech) {
        // Insert a default mechanics row for this user so form fields can be used/updated later.
        $insertSQL = "INSERT INTO mechanics (user_id, specialization, experience, hourly_rate, availability, address, city, state, zip_code, bio)
                      VALUES (:user_id, '', 0, 0.00, 1, :address, '', '', '', '')";
        $stmt = $pdo->prepare($insertSQL);
        $stmt->execute([':user_id' => $mechanic_user_id, ':address' => $user['address'] ?? null]);

        // Re-fetch
        $stmt = $pdo->prepare($sqlMech);
        $stmt->execute([':uid' => $mechanic_user_id]);
        $mech = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Show the error but continue; we'll still allow editing users table fields.
    $error_message .= " Could not access mechanics fallback table: " . htmlspecialchars($e->getMessage());
    $mech = [
        'specialization' => '',
        'experience' => 0,
        'hourly_rate' => 0.00,
        'availability' => 1,
        'address' => $user['address'] ?? '',
        'city' => '',
        'state' => '',
        'zip_code' => '',
        'bio' => ''
    ];
}

/**
 * Update handling - when mechanic submits the form to update profile
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize input (trim)
    $first_name   = trim($_POST['first_name'] ?? '');
    $last_name    = trim($_POST['last_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $experience   = (int) ($_POST['experience'] ?? 0);
    $hourly_rate  = number_format((float) ($_POST['hourly_rate'] ?? 0), 2, '.', '');
    $availability = isset($_POST['availability']) ? 1 : 0;
    $addressForm  = trim($_POST['address'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $state        = trim($_POST['state'] ?? '');
    $zip_code     = trim($_POST['zip_code'] ?? '');
    $bio          = trim($_POST['bio'] ?? '');

    // Simple server-side validation
    if ($first_name === '' || $last_name === '' || $email === '') {
        $error_message = "First name, last name and email are required.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1) Update users table
            $sqlUpdateUser = "UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, address = :address WHERE id = :id";
            $stmt = $pdo->prepare($sqlUpdateUser);
            $stmt->execute([
                ':first_name' => $first_name,
                ':last_name' => $last_name,
                ':email' => $email,
                ':phone' => $phone ?: null,
                ':address' => $addressForm ?: null,
                ':id' => $mechanic_user_id
            ]);

            // 2) Update mechanics table (fallback)
            $sqlUpdateMech = "UPDATE mechanics SET specialization = :specialization, experience = :experience, hourly_rate = :hourly_rate, availability = :availability, address = :address, city = :city, state = :state, zip_code = :zip_code, bio = :bio WHERE user_id = :user_id";
            $stmt = $pdo->prepare($sqlUpdateMech);
            $stmt->execute([
                ':specialization' => $specialization ?: null,
                ':experience' => $experience,
                ':hourly_rate' => $hourly_rate,
                ':availability' => $availability,
                ':address' => $addressForm ?: null,
                ':city' => $city ?: null,
                ':state' => $state ?: null,
                ':zip_code' => $zip_code ?: null,
                ':bio' => $bio ?: null,
                ':user_id' => $mechanic_user_id
            ]);

            // 3) Update mechanic_availability table if exists (keeps availability in sync)
            // mechanic_availability table exists in your SQL dump. We'll INSERT/UPDATE accordingly.
            $sqlAvailCheck = "SELECT id FROM mechanic_availability WHERE mechanic_id = :mid LIMIT 1";
            $stmt = $pdo->prepare($sqlAvailCheck);
            $stmt->execute([':mid' => $mechanic_user_id]);
            $availRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($availRow) {
                $sqlAvailUpdate = "UPDATE mechanic_availability SET is_available = :is_available, last_updated = CURRENT_TIMESTAMP WHERE mechanic_id = :mid";
                $stmt = $pdo->prepare($sqlAvailUpdate);
                $stmt->execute([':is_available' => $availability, ':mid' => $mechanic_user_id]);
            } else {
                $sqlAvailInsert = "INSERT INTO mechanic_availability (mechanic_id, is_available) VALUES (:mid, :is_available)";
                $stmt = $pdo->prepare($sqlAvailInsert);
                $stmt->execute([':mid' => $mechanic_user_id, ':is_available' => $availability]);
            }

            $pdo->commit();
            $success_message = "Profile updated successfully.";

            // Refresh user and mech data for display
            $stmt = $pdo->prepare($sqlUser);
            $stmt->execute([':id' => $mechanic_user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare($sqlMech);
            $stmt->execute([':uid' => $mechanic_user_id]);
            $mech = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error_message = "Failed to update profile: " . $ex->getMessage();
        }
    }
}

/**
 * Utility: friendly status label class
 */
function statusBadgeClass($status) {
    $s = strtolower($status ?? '');
    if ($s === 'active') return 'status-active';
    if ($s === 'pending') return 'status-pending';
    if ($s === 'suspended') return 'status-suspended';
    return 'status-pending';
}

/* ------------------------- Page HTML (full layout, forms, styling) ------------------------- */
?>
<!doctype html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mechanic Profile</title>
<style>
    :root{
        --accent1: #43e97b;
        --accent2: #38f9d7;
        --card-bg: #ffffff;
        --muted: #6c757d;
    }
    body {
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #eef9f4 0%, #f0f7ff 100%);
        padding: 30px 15px;
    }
    .profile-wrap {
        max-width: 1100px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 360px 1fr;
        gap: 24px;
        align-items: start;
    }
    .card-custom {
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(23,33,45,0.06);
        padding: 24px;
    }
  page-title {
        font-size: 22px;
        margin-bottom: 10px;
        text-align: left;
        color: #223;
    }
    .profile-name {
        font-size: 20px;
        font-weight: 700;
        text-align: center;
        margin-bottom: 6px;
    }
    .muted {
        color: var(--muted);
        text-align: center;
    }
    .stat-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 12px;
    }
    .stat {
        background: #f8fafb;
        border-radius: 8px;
        padding: 12px;
        text-align: center;
    }
    .stat .v { font-weight:700; font-size:18px; color:#333; }
    .stat .l { color:var(--muted); font-size:13px; }
    .status-badge {
        display:inline-block;
        padding:8px 12px;
        border-radius:6px;
        font-weight:600;
        color:#fff;
    }
    .status-active { background: #2ecc71; }
    .status-pending { background: #f39c12; }
    .status-suspended { background: #e74c3c; }

    /* Form */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2,1fr);
        gap: 16px;
    }
    .form-grid .full { grid-column: 1 / -1; }
    label { font-weight:600; color:#374151; }
    input, select, textarea {
        width:100%; padding:10px 12px; border:1px solid #dfe6ee; border-radius:8px;
    }
    textarea { min-height:120px; resize: vertical; }
    .btn-primary {
        background: linear-gradient(135deg,var(--accent1),var(--accent2));
        border:none;
        box-shadow: 0 8px 20px rgba(67,233,123,0.12);
        color:white;
    }

    /* Responsive */
    @media (max-width: 900px) {
        .profile-wrap { grid-template-columns: 1fr; }
        .form-grid { grid-template-columns: 1fr; }
    }
</style>
</head>
<body>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title">My Profile</h1>
        <div>
            <a href="../" class="btn btn-outline-secondary">Home</a>
            <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
        </div>
    </div>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <div class="profile-wrap">
        <!-- Left column: profile card -->
        <div class="card-custom">
            <div class="profile-name"><?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></div>
            <div class="muted"><?= htmlspecialchars($user['username'] ?? '') ?> • <?= htmlspecialchars($user['email'] ?? '') ?></div>

            <div class="stat-grid mt-3">
                <div class="stat">
                    <div class="v"><?= htmlspecialchars($mech['experience'] ?? '0') ?> yrs</div>
                    <div class="l">Experience</div>
                </div>
                <div class="stat">
                    <div class="v">₹<?= htmlspecialchars(number_format($mech['hourly_rate'] ?? 0,2)) ?>/hr</div>
                    <div class="l">Hourly Rate</div>
                </div>
            </div>

            <div class="text-center mt-3">
                <span class="status-badge <?= statusBadgeClass($user['status']) ?>">
                    <?= htmlspecialchars(ucfirst($user['status'] ?? 'pending')) ?>
                </span>
            </div>

            <hr style="margin:18px 0">

            <div>
                <h6 style="margin-bottom:8px">About</h6>
                <p style="color:#4b5563; font-size:14px; line-height:1.5"><?= nl2br(htmlspecialchars($mech['bio'] ?? 'No bio provided.')) ?></p>
            </div>

            <hr style="margin:18px 0">

            <div>
                <h6 style="margin-bottom:8px">Contact</h6>
                <p style="color:#4b5563; font-size:14px; margin-bottom:4px"><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?? 'N/A') ?></p>
                <p style="color:#4b5563; font-size:14px"><strong>Address:</strong> <?= nl2br(htmlspecialchars($mech['address'] ?? $user['address'] ?? 'N/A')) ?></p>
            </div>
        </div>

        <!-- Right column: editable form -->
        <div class="card-custom">
            <form method="post" novalidate>
                <div class="form-grid">
                    <div>
                        <label for="first_name">First name *</label>
                        <input id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="last_name">Last name *</label>
                        <input id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required>
                    </div>

                    <div>
                        <label for="email">Email *</label>
                        <input id="email" name="email" type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>

                    <div>
                        <label for="specialization">Specialization</label>
                        <select id="specialization" name="specialization">
                            <option value="">-- Select specialization --</option>
                            <?php
                            $specs = ['General Auto Repair','Engine Specialist','Brake Specialist','Transmission Specialist','Electrical Systems','AC & Heating','Tire Services'];
                            foreach ($specs as $s) {
                                $sel = ($mech['specialization'] ?? '') === $s ? 'selected' : '';
                                echo "<option value=\"".htmlspecialchars($s)."\" $sel>".htmlspecialchars($s)."</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div>
                        <label for="experience">Years of experience</label>
                        <input id="experience" name="experience" type="number" min="0" max="80" value="<?= htmlspecialchars($mech['experience'] ?? 0) ?>">
                    </div>
                    <div>
                        <label for="hourly_rate">Hourly rate ($)</label>
                        <input id="hourly_rate" name="hourly_rate" type="number" step="0.01" min="0" value="<?= htmlspecialchars($mech['hourly_rate'] ?? '0.00') ?>">
                    </div>

                    <div>
                        <label for="availability">Availability</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <input type="checkbox" id="availability" name="availability" value="1" <?= (!empty($mech['availability']) && $mech['availability']) ? 'checked' : '' ?>>
                            <label for="availability" style="margin:0">Available for new requests</label>
                        </div>
                    </div>

                    <div class="full">
                        <label for="address">Address</label>
                        <input id="address" name="address" value="<?= htmlspecialchars($mech['address'] ?? $user['address'] ?? '') ?>">
                    </div>

                    <div>
                        <label for="city">City</label>
                        <input id="city" name="city" value="<?= htmlspecialchars($mech['city'] ?? '') ?>">
                    </div>
                    <div>
                        <label for="state">State</label>
                        <input id="state" name="state" value="<?= htmlspecialchars($mech['state'] ?? '') ?>">
                    </div>

                    <div>
                        <label for="zip_code">ZIP / Postal code</label>
                        <input id="zip_code" name="zip_code" value="<?= htmlspecialchars($mech['zip_code'] ?? '') ?>">
                    </div>

                    <div class="full">
                        <label for="bio">Bio / Description</label>
                        <textarea id="bio" name="bio"><?= htmlspecialchars($mech['bio'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save changes</button>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                    <a href="../index.php" class="btn btn-danger ms-auto">Logout</a>
                </div>
            </form>

            <hr style="margin:18px 0">

            <div>
                <h6>Account details</h6>
                <p class="muted"><strong>Username:</strong> <?= htmlspecialchars($user['username'] ?? '') ?></p>
                <p class="muted"><strong>Member since:</strong> <?= htmlspecialchars(isset($user['created_at']) ? $user['created_at'] : 'Unknown') ?></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
