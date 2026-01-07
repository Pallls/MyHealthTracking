<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all food intake records for the user
try {
    $query = "SELECT * FROM nutrition_data WHERE user_id = :user_id ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
    $foodRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Intake Management - MyHealthTracker</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .crud-container {
            margin-top: 50px;
            max-width: 1000px;
        }
        .btn-yellow {
            background-color: #f1c232;
            color: #000;
            border: none;
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            padding: 10px 20px;
            border-radius: 5px;
        }
        .btn-yellow:hover {
            background-color: #d4a917;
            color: #000;
        }
        .form-card {
            background: #fff;
            border: 1px solid #ccc;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .record-card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .section-title {
            color: #0056a5;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #0056a5;
        }
        .section-divider {
            border-top: 2px solid #0056a5;
            margin: 30px 0;
        }
        .btn-api {
            background-color: #28a745;
            color: white;
        }
        .btn-api:hover {
            background-color: #218838;
            color: white;
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="btn btn-yellow">Back to Dashboard</a>

    <div class="container crud-container">
        <h1 class="text-center mb-4">🍽️ Food Intake Management</h1>

        <!-- Service/API Integration Section -->
        <div class="form-card">
            <h3 class="section-title">🔗 Service/API Integration Component</h3>
            <p class="text-muted">Retrieve nutritional information from external API</p>
            <a href="nutritionix.html" class="btn btn-api btn-block">
                <i>📡</i> Search Food Nutrition via USDA API
            </a>
        </div>

        <!-- Add Food Intake Record -->
        <div class="form-card">
            <h3 class="section-title">➕ Add Food Intake Record</h3>
            <form id="addFoodForm">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="food_name">Food Name</label>
                        <input type="text" class="form-control" id="food_name" name="food_name" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="calories">Calories (kcal)</label>
                        <input type="number" class="form-control" id="calories" name="calories" step="0.01" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="protein">Protein (g)</label>
                        <input type="number" class="form-control" id="protein" name="protein" step="0.01" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="carbs">Carbs (g)</label>
                        <input type="number" class="form-control" id="carbs" name="carbs" step="0.01" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="fat">Fat (g)</label>
                        <input type="number" class="form-control" id="fat" name="fat" step="0.01" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Add Food Record</button>
            </form>
        </div>

        <div class="section-divider"></div>

        <!-- View Food Intake History -->
        <div>
            <h3 class="section-title">📋 View Food Intake History</h3>
            <div class="mb-3">
                <input type="text" id="searchInput" class="form-control" placeholder="Search by food name...">
            </div>
            <div id="foodRecords">
                <?php if (empty($foodRecords)): ?>
                    <p class="text-center text-muted">No food records found. Add your first meal!</p>
                <?php else: ?>
                    <?php foreach ($foodRecords as $record): ?>
                        <div class="record-card" data-id="<?php echo $record['id']; ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5><?php echo htmlspecialchars($record['food_name']); ?></h5>
                                    <p class="mb-1">
                                        <strong>Calories:</strong> <?php echo $record['calories']; ?> kcal | 
                                        <strong>Protein:</strong> <?php echo $record['protein']; ?>g | 
                                        <strong>Carbs:</strong> <?php echo $record['carbs']; ?>g | 
                                        <strong>Fat:</strong> <?php echo $record['fat']; ?>g
                                    </p>
                                    <small class="text-muted">Added: <?php echo $record['created_at']; ?></small>
                                </div>
                                <div class="col-md-4 text-right">
                                    <button class="btn btn-warning btn-sm edit-btn" data-id="<?php echo $record['id']; ?>">
                                        ✏️ Update
                                    </button>
                                    <button class="btn btn-danger btn-sm delete-btn" data-id="<?php echo $record['id']; ?>">
                                        🗑️ Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Update Modal -->
    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">✏️ Update Food Intake Record</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="updateFoodForm">
                        <input type="hidden" id="update_id" name="id">
                        <div class="form-group">
                            <label for="update_food_name">Food Name</label>
                            <input type="text" class="form-control" id="update_food_name" name="food_name" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="update_calories">Calories (kcal)</label>
                                <input type="number" class="form-control" id="update_calories" name="calories" step="0.01" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="update_protein">Protein (g)</label>
                                <input type="number" class="form-control" id="update_protein" name="protein" step="0.01" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="update_carbs">Carbs (g)</label>
                                <input type="number" class="form-control" id="update_carbs" name="carbs" step="0.01" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="update_fat">Fat (g)</label>
                                <input type="number" class="form-control" id="update_fat" name="fat" step="0.01" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        // Add Food Record
        document.getElementById('addFoodForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                food_name: document.getElementById('food_name').value,
                calories: document.getElementById('calories').value,
                protein: document.getElementById('protein').value,
                carbs: document.getElementById('carbs').value,
                fat: document.getElementById('fat').value,
                image_url: ''
            };

            $.post('save.php', formData)
                .done(function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Added!',
                        text: 'Food record has been added successfully.'
                    }).then(() => {
                        location.reload();
                    });
                })
                .fail(function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to add record.'
                    });
                });
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const records = document.querySelectorAll('.record-card');
            
            records.forEach(record => {
                const foodName = record.querySelector('h5').textContent.toLowerCase();
                if (foodName.includes(searchTerm)) {
                    record.style.display = '';
                } else {
                    record.style.display = 'none';
                }
            });
        });

        // Delete functionality
        document.getElementById('foodRecords').addEventListener('click', function(e) {
            if (e.target.classList.contains('delete-btn') || e.target.parentElement.classList.contains('delete-btn')) {
                const btn = e.target.classList.contains('delete-btn') ? e.target : e.target.parentElement;
                const recordId = btn.dataset.id;
                
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('delete_food_intake.php', { id: recordId })
                            .done(function() {
                                Swal.fire(
                                    'Deleted!',
                                    'Your food record has been deleted.',
                                    'success'
                                ).then(() => {
                                    location.reload();
                                });
                            })
                            .fail(function() {
                                Swal.fire('Error!', 'Failed to delete record.', 'error');
                            });
                    }
                });
            }

            // Update functionality
            if (e.target.classList.contains('edit-btn') || e.target.parentElement.classList.contains('edit-btn')) {
                const btn = e.target.classList.contains('edit-btn') ? e.target : e.target.parentElement;
                const recordId = btn.dataset.id;
                
                // Fetch record data
                $.get('get_food_intake.php', { id: recordId })
                    .done(function(response) {
                        const data = JSON.parse(response);
                        document.getElementById('update_id').value = data.id;
                        document.getElementById('update_food_name').value = data.food_name;
                        document.getElementById('update_calories').value = data.calories;
                        document.getElementById('update_protein').value = data.protein;
                        document.getElementById('update_carbs').value = data.carbs;
                        document.getElementById('update_fat').value = data.fat;
                        $('#updateModal').modal('show');
                    });
            }
        });

        // Update form submission
        document.getElementById('updateFoodForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                id: document.getElementById('update_id').value,
                food_name: document.getElementById('update_food_name').value,
                calories: document.getElementById('update_calories').value,
                protein: document.getElementById('update_protein').value,
                carbs: document.getElementById('update_carbs').value,
                fat: document.getElementById('update_fat').value
            };

            $.post('update_food_intake.php', formData)
                .done(function(response) {
                    $('#updateModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: 'Food record has been updated successfully.'
                    }).then(() => {
                        location.reload();
                    });
                })
                .fail(function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to update record.'
                    });
                });
        });
    </script>
</body>
</html>
