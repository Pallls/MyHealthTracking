<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$userId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Tracker - MyHealthTracker</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .activity-container {
            margin-top: 50px;
            max-width: 900px;
        }
        .record-item {
            background-color: #fff;
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        .btn-blue {
            background-color: #0056a5;
            color: #fff;
            border: none;
        }
        .btn-blue:hover {
            background-color: #004080;
            color: #fff;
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
        .btn-red {
            background-color: #dc3545;
            color: #fff;
        }
        .btn-red:hover {
            background-color: #b52d3a;
        }
        .add-form-card {
            background-color: #fff;
            border: 1px solid #ccc;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .section-divider {
            border-top: 2px solid #0056a5;
            margin: 30px 0;
        }
    </style>
</head>
<body>
    <!-- Yellow Back to Dashboard Button (Fixed Position) -->
    <a href="dashboard.php" class="btn btn-yellow">Back to Dashboard</a>

    <div class="container">
        <div class="activity-container mx-auto">
            <h1 class="text-center mb-4">Activity Tracker</h1>

            <!-- Add Activity Form Section -->
            <div class="add-form-card">
                <h3 class="mb-3">Add New Activity</h3>
                <form id="add-record-form">
                    <input type="hidden" id="user_id" value="<?php echo $userId; ?>" name="user_id">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="type">Type</label>
                            <select id="type" name="type" class="form-control" required>
                                <option value="Appointment">Appointment</option>
                                <option value="Medication">Medication</option>
                                <option value="Exercise">Exercise</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="date">Date</label>
                            <input type="date" id="date" name="date" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="time">Time</label>
                            <input type="time" id="time" name="time" class="form-control" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-blue btn-block">Add Activity</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3" placeholder="Enter details..." required></textarea>
                    </div>
                </form>
            </div>

            <!-- Section Divider -->
            <div class="section-divider"></div>

            <!-- View Activities Section -->
            <h3 class="mb-3">Your Activities</h3>
            <div class="mb-3">
                <input type="text" id="searchInput" class="form-control" placeholder="Search activities by type, description, or date">
            </div>
            <div id="records">
                <p class="text-center">Loading activities...</p>
            </div>
        </div>
    </div>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        // Add Activity Form Submission
        document.getElementById("add-record-form").addEventListener("submit", function (e) {
            e.preventDefault();

            const formData = {
                user_id: document.getElementById("user_id").value,
                type: document.getElementById("type").value,
                description: document.getElementById("description").value,
                date: document.getElementById("date").value,
                time: document.getElementById("time").value,
            };

            $.post("create_record.php", formData)
                .done(function (response) {
                    if (response.trim() === "success") {
                        Swal.fire({
                            icon: "success",
                            title: "Activity Added Successfully",
                            text: "Your activity has been saved.",
                            confirmButtonText: "OK"
                        }).then(() => {
                            // Clear form
                            document.getElementById("add-record-form").reset();
                            // Refresh the activities list
                            fetchRecords();
                        });
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: response
                        });
                    }
                })
                .fail(function () {
                    Swal.fire({
                        icon: "error",
                        title: "Server Error",
                        text: "An error occurred. Please try again later."
                    });
                });
        });

        // Fetch and Display Activities
        const searchInput = document.getElementById('searchInput');
        const recordsDiv = document.getElementById('records');

        function fetchRecords(query = "") {
            fetch(`fetch_records.php?user_id=<?php echo $userId; ?>&query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    recordsDiv.innerHTML = "";

                    if (data.length === 0) {
                        recordsDiv.innerHTML = "<p class='text-center'>No activities found.</p>";
                    } else {
                        data.forEach(record => {
                            recordsDiv.innerHTML += `
                                <div class="record-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h5>${record.type}</h5>
                                            <p><strong>Description:</strong> ${record.description}</p>
                                            <p><strong>Date:</strong> ${record.date} | <strong>Time:</strong> ${record.time}</p>
                                        </div>
                                        <div>
                                            <a href="update_record.php?id=${record.id}" class="btn btn-primary btn-sm">Update</a>
                                            <button class="btn btn-red btn-sm delete-btn" data-id="${record.id}">Delete</button>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                    }
                })
                .catch(error => {
                    console.error('Error fetching records:', error);
                    recordsDiv.innerHTML = "<p class='text-center text-danger'>Error loading activities. Please try again later.</p>";
                });
        }

        // Initial fetch
        fetchRecords();

        // Search functionality
        searchInput.addEventListener('input', function () {
            const query = searchInput.value;
            fetchRecords(query);
        });

        // Delete functionality with event delegation
        recordsDiv.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('delete-btn')) {
                const recordId = e.target.dataset.id;
                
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
                        // Delete the record
                        fetch(`delete_record.php?id=${recordId}`)
                            .then(response => response.text())
                            .then(data => {
                                Swal.fire(
                                    'Deleted!',
                                    'Your activity has been deleted.',
                                    'success'
                                );
                                fetchRecords();
                            })
                            .catch(error => {
                                Swal.fire(
                                    'Error!',
                                    'Failed to delete the activity.',
                                    'error'
                                );
                            });
                    }
                });
            }
        });
    </script>
</body>
</html>