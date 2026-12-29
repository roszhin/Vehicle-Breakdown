<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_ADMIN) {
    header('Location: ../auth/login.php');
    exit();
}

// Get all service pricing
$sql = "SELECT * FROM service_pricing ORDER BY service_type";
$pricing = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Handle pricing actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_service'])) {
        $service_type = trim($_POST['service_type']);
        $base_price = $_POST['base_price'];
        $per_km_price = $_POST['per_km_price'];
        $min_price = $_POST['min_price'];
        
        $sql = "INSERT INTO service_pricing (service_type, base_price, per_km_price, min_price) 
                VALUES (:service_type, :base_price, :per_km_price, :min_price)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':service_type', $service_type, PDO::PARAM_STR);
        $stmt->bindParam(':base_price', $base_price, PDO::PARAM_STR);
        $stmt->bindParam(':per_km_price', $per_km_price, PDO::PARAM_STR);
        $stmt->bindParam(':min_price', $min_price, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            header('Location: pricing.php?message=' . urlencode("Service added successfully"));
            exit();
        }
    } elseif (isset($_POST['update_service'])) {
        $id = $_POST['id'];
        $service_type = trim($_POST['service_type']);
        $base_price = $_POST['base_price'];
        $per_km_price = $_POST['per_km_price'];
        $min_price = $_POST['min_price'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE service_pricing SET service_type = :service_type, base_price = :base_price, 
                per_km_price = :per_km_price, min_price = :min_price, is_active = :is_active 
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':service_type', $service_type, PDO::PARAM_STR);
        $stmt->bindParam(':base_price', $base_price, PDO::PARAM_STR);
        $stmt->bindParam(':per_km_price', $per_km_price, PDO::PARAM_STR);
        $stmt->bindParam(':min_price', $min_price, PDO::PARAM_STR);
        $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            header('Location: pricing.php?message=' . urlencode("Service updated successfully"));
            exit();
        }
    }
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $sql = "DELETE FROM service_pricing WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        header('Location: pricing.php?message=' . urlencode("Service deleted successfully"));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pricing - Vehicle Breakdown Assistance</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/navigation.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Service Pricing</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                        <i class="fas fa-plus"></i> Add New Service
                    </button>
                </div>
                
                <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message']); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Service Type</th>
                                        <th>Base Price</th>
                                        <th>Per KM Price</th>
                                        <th>Minimum Price</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pricing as $service): ?>
                                    <tr>
                                        <td><?php echo $service['service_type']; ?></td>
                                        <td>$<?php echo number_format($service['base_price'], 2); ?></td>
                                        <td>$<?php echo number_format($service['per_km_price'], 2); ?></td>
                                        <td>$<?php echo number_format($service['min_price'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $service['is_active'] ? 'success' : 'danger'; ?>">
                                                <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editServiceModal" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    data-service-type="<?php echo $service['service_type']; ?>"
                                                    data-base-price="<?php echo $service['base_price']; ?>"
                                                    data-per-km-price="<?php echo $service['per_km_price']; ?>"
                                                    data-min-price="<?php echo $service['min_price']; ?>"
                                                    data-is-active="<?php echo $service['is_active']; ?>">
                                                Edit
                                            </button>
                                            <a href="pricing.php?action=delete&id=<?php echo $service['id']; ?>" class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this service?')">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Add Service Modal -->
    <div class="modal fade" id="addServiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="service_type" class="form-label">Service Type</label>
                            <input type="text" class="form-control" id="service_type" name="service_type" required>
                        </div>
                        <div class="mb-3">
                            <label for="base_price" class="form-label">Base Price ($)</label>
                            <input type="number" class="form-control" id="base_price" name="base_price" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="per_km_price" class="form-label">Per KM Price ($)</label>
                            <input type="number" class="form-control" id="per_km_price" name="per_km_price" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="min_price" class="form-label">Minimum Price ($)</label>
                            <input type="number" class="form-control" id="min_price" name="min_price" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="add_service">Add Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Service Modal -->
    <div class="modal fade" id="editServiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="update_service" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_service_type" class="form-label">Service Type</label>
                            <input type="text" class="form-control" id="edit_service_type" name="service_type" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_base_price" class="form-label">Base Price ($)</label>
                            <input type="number" class="form-control" id="edit_base_price" name="base_price" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_per_km_price" class="form-label">Per KM Price ($)</label>
                            <input type="number" class="form-control" id="edit_per_km_price" name="per_km_price" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_min_price" class="form-label">Minimum Price ($)</label>
                            <input type="number" class="form-control" id="edit_min_price" name="min_price" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" value="1">
                                <label class="form-check-label" for="edit_is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
    // Update edit modal with service data
    $('#editServiceModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var serviceId = button.data('service-id');
        var serviceType = button.data('service-type');
        var basePrice = button.data('base-price');
        var perKmPrice = button.data('per-km-price');
        var minPrice = button.data('min-price');
        var isActive = button.data('is-active');
        
        var modal = $(this);
        modal.find('#edit_id').val(serviceId);
        modal.find('#edit_service_type').val(serviceType);
        modal.find('#edit_base_price').val(basePrice);
        modal.find('#edit_per_km_price').val(perKmPrice);
        modal.find('#edit_min_price').val(minPrice);
        modal.find('#edit_is_active').prop('checked', isActive == 1);
    });
    </script>
</body>
</html>