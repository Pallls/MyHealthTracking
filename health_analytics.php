<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch nutrition data for analysis
try {
    // Get total calories for last 7 days
    $query = "SELECT 
                DATE(created_at) as date,
                SUM(calories) as total_calories,
                SUM(protein) as total_protein,
                SUM(carbs) as total_carbs,
                SUM(fat) as total_fat,
                COUNT(*) as meal_count
              FROM nutrition_data 
              WHERE user_id = :user_id 
              AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
              GROUP BY DATE(created_at)
              ORDER BY DATE(created_at) DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
    $weeklyData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get today's intake
    $todayQuery = "SELECT 
                    SUM(calories) as total_calories,
                    SUM(protein) as total_protein,
                    SUM(carbs) as total_carbs,
                    SUM(fat) as total_fat
                   FROM nutrition_data 
                   WHERE user_id = :user_id 
                   AND DATE(created_at) = CURDATE()";
    $todayStmt = $conn->prepare($todayQuery);
    $todayStmt->execute([':user_id' => $user_id]);
    $todayData = $todayStmt->fetch(PDO::FETCH_ASSOC);

    // Get activity data
    $activityQuery = "SELECT COUNT(*) as exercise_count 
                      FROM health_records 
                      WHERE user_id = :user_id 
                      AND type = 'Exercise' 
                      AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $activityStmt = $conn->prepare($activityQuery);
    $activityStmt->execute([':user_id' => $user_id]);
    $activityData = $activityStmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Calculate averages
$avgCalories = !empty($weeklyData) ? array_sum(array_column($weeklyData, 'total_calories')) / count($weeklyData) : 0;
$avgProtein = !empty($weeklyData) ? array_sum(array_column($weeklyData, 'total_protein')) / count($weeklyData) : 0;
$avgCarbs = !empty($weeklyData) ? array_sum(array_column($weeklyData, 'total_carbs')) / count($weeklyData) : 0;
$avgFat = !empty($weeklyData) ? array_sum(array_column($weeklyData, 'total_fat')) / count($weeklyData) : 0;

// Health recommendations logic
$recommendations = [];
$healthAlerts = [];

// Calorie recommendations
$recommendedCalories = 2000; // Standard recommendation
if ($avgCalories < 1200) {
    $recommendations[] = "Your calorie intake is below recommended levels. Consider eating more nutrient-dense foods.";
    $healthAlerts[] = ["type" => "warning", "message" => "Low calorie intake detected!"];
} elseif ($avgCalories > 2500) {
    $recommendations[] = "Your calorie intake is above recommended levels. Consider portion control.";
    $healthAlerts[] = ["type" => "warning", "message" => "High calorie intake detected!"];
} else {
    $recommendations[] = "Your calorie intake is within healthy range. Keep it up!";
}

// Protein recommendations
if ($avgProtein < 50) {
    $recommendations[] = "Increase protein intake. Try adding lean meats, fish, eggs, or legumes to your meals.";
} else {
    $recommendations[] = "Good protein intake! Protein is essential for muscle maintenance.";
}

// Exercise recommendations
$exerciseCount = $activityData['exercise_count'] ?? 0;
if ($exerciseCount < 3) {
    $recommendations[] = "Aim for at least 3-5 exercise sessions per week for optimal health.";
    $healthAlerts[] = ["type" => "info", "message" => "Increase your physical activity!"];
} else {
    $recommendations[] = "Great job staying active! You're meeting exercise recommendations.";
}

// Hydration reminder
$healthAlerts[] = ["type" => "info", "message" => "Remember to drink at least 8 glasses of water today!"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Analytics - MyHealthTracker</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .analytics-container {
            margin-top: 50px;
            max-width: 1200px;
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
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #0056a5;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        .recommendation-card {
            background: #e7f3ff;
            border-left: 4px solid #0056a5;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        .alert-card {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 5px;
            border-left: 4px solid;
        }
        .alert-warning {
            background: #fff3cd;
            border-color: #ffc107;
        }
        .alert-info {
            background: #d1ecf1;
            border-color: #17a2b8;
        }
        .section-title {
            color: #0056a5;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #0056a5;
        }
        .location-card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .location-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .location-type {
            background: #28a745;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            display: inline-block;
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="btn btn-yellow">Back to Dashboard</a>

    <div class="container analytics-container">
        <h1 class="text-center mb-4">Health Analytics & Recommendations</h1>

        <!-- Health Alerts Section -->
        <?php if (!empty($healthAlerts)): ?>
        <div class="mb-4">
            <h3 class="section-title">🔔 Health Alerts</h3>
            <?php foreach ($healthAlerts as $alert): ?>
            <div class="alert-card alert-<?php echo $alert['type']; ?>">
                <strong><?php echo ucfirst($alert['type']); ?>:</strong> <?php echo $alert['message']; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Today's Intake Stats -->
        <div class="mb-4">
            <h3 class="section-title">📊 Today's Dietary Intake</h3>
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-card text-center">
                        <div class="stat-number"><?php echo round($todayData['total_calories'] ?? 0); ?></div>
                        <div class="stat-label">Calories (kcal)</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card text-center">
                        <div class="stat-number"><?php echo round($todayData['total_protein'] ?? 0); ?>g</div>
                        <div class="stat-label">Protein</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card text-center">
                        <div class="stat-number"><?php echo round($todayData['total_carbs'] ?? 0); ?>g</div>
                        <div class="stat-label">Carbohydrates</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card text-center">
                        <div class="stat-number"><?php echo round($todayData['total_fat'] ?? 0); ?>g</div>
                        <div class="stat-label">Fat</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weekly Progress Chart -->
        <div class="mb-4">
            <h3 class="section-title">📈 7-Day Health Progress</h3>
            <div class="stat-card">
                <canvas id="weeklyChart" height="80"></canvas>
            </div>
        </div>

        <!-- Personalized Recommendations -->
        <div class="mb-4">
            <h3 class="section-title">💡 Personalized Health Recommendations</h3>
            <?php foreach ($recommendations as $recommendation): ?>
            <div class="recommendation-card">
                ✓ <?php echo $recommendation; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Reusable Components Integration -->
        <div class="mb-4">
            <h3 class="section-title">🔗 Component Integration</h3>
            <div class="stat-card">
                <h5 class="mb-3">This Health Analytics component reuses existing components:</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="recommendation-card text-center">
                            <h6>📊 CRUD Component</h6>
                            <p class="small mb-2">Food Intake Management</p>
                            <a href="food_intake_crud.php" class="btn btn-sm btn-primary">Manage Food</a>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="recommendation-card text-center">
                            <h6>🗄️ Database Component</h6>
                            <p class="small mb-2">Centralized Data Storage</p>
                            <span class="badge badge-success">Active</span>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="recommendation-card text-center">
                            <h6>📡 Service API</h6>
                            <p class="small mb-2">USDA Nutrition API</p>
                            <a href="nutritionix.html" class="btn btn-sm btn-success">Search Food</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Health Summary Report -->
        <div class="mb-4">
            <h3 class="section-title">📋 Weekly Health Summary Report</h3>
            <div class="stat-card">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Average Daily Intake (7 Days)</h5>
                        <ul>
                            <li><strong>Calories:</strong> <?php echo round($avgCalories); ?> kcal</li>
                            <li><strong>Protein:</strong> <?php echo round($avgProtein, 1); ?>g</li>
                            <li><strong>Carbs:</strong> <?php echo round($avgCarbs, 1); ?>g</li>
                            <li><strong>Fat:</strong> <?php echo round($avgFat, 1); ?>g</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h5>Activity Summary</h5>
                        <ul>
                            <li><strong>Exercise Sessions:</strong> <?php echo $exerciseCount; ?> this week</li>
                            <li><strong>Goal:</strong> 3-5 sessions per week</li>
                            <li><strong>Status:</strong> 
                                <?php if ($exerciseCount >= 3): ?>
                                    <span class="text-success">✓ On Track!</span>
                                <?php else: ?>
                                    <span class="text-warning">⚠ Needs Improvement</span>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        // Weekly Chart
        const weeklyData = <?php echo json_encode(array_reverse($weeklyData)); ?>;
        const labels = weeklyData.map(d => d.date);
        const calories = weeklyData.map(d => parseFloat(d.total_calories));
        const protein = weeklyData.map(d => parseFloat(d.total_protein));

        const ctx = document.getElementById('weeklyChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Calories (kcal)',
                    data: calories,
                    borderColor: '#0056a5',
                    backgroundColor: 'rgba(0, 86, 165, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y'
                }, {
                    label: 'Protein (g)',
                    data: protein,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Calories (kcal)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Protein (g)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        }
                    }
                }
            }
        });

        // Calculate distance between two coordinates (Haversine formula)
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // Radius of Earth in kilometers
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            const distance = R * c;
            return distance.toFixed(2);
        }

        // Find Locations Button - Using OpenStreetMap Overpass API
        document.getElementById('findLocationsBtn').addEventListener('click', function() {
            const btn = this;
            btn.disabled = true;
            btn.textContent = 'Finding locations...';

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const radius = 5000; // Search within 5km radius

                    // Overpass API query for gyms and parks
                    const overpassQuery = `
                        [out:json][timeout:25];
                        (
                          node["leisure"="fitness_centre"](around:${radius},${lat},${lng});
                          node["leisure"="sports_centre"](around:${radius},${lat},${lng});
                          node["amenity"="gym"](around:${radius},${lat},${lng});
                          node["leisure"="park"](around:${radius},${lat},${lng});
                          way["leisure"="fitness_centre"](around:${radius},${lat},${lng});
                          way["leisure"="sports_centre"](around:${radius},${lat},${lng});
                          way["leisure"="park"](around:${radius},${lat},${lng});
                        );
                        out center;
                    `;

                    const overpassUrl = 'https://overpass-api.de/api/interpreter';

                    // Fetch from Overpass API
                    fetch(overpassUrl, {
                        method: 'POST',
                        body: overpassQuery
                    })
                    .then(response => response.json())
                    .then(data => {
                        const locations = [];
                        
                        data.elements.forEach(element => {
                            const elLat = element.lat || element.center?.lat;
                            const elLon = element.lon || element.center?.lon;
                            
                            if (elLat && elLon) {
                                const distance = calculateDistance(lat, lng, elLat, elLon);
                                const name = element.tags?.name || 'Unnamed Location';
                                
                                let type = 'Park';
                                if (element.tags?.leisure === 'fitness_centre' || 
                                    element.tags?.leisure === 'sports_centre' || 
                                    element.tags?.amenity === 'gym') {
                                    type = 'Gym';
                                }
                                
                                locations.push({
                                    name: name,
                                    type: type,
                                    distance: parseFloat(distance),
                                    lat: elLat,
                                    lon: elLon,
                                    address: element.tags?.['addr:street'] || 'Address not available',
                                    phone: element.tags?.phone || '',
                                    website: element.tags?.website || ''
                                });
                            }
                        });

                        // Sort by distance and take top 10
                        locations.sort((a, b) => a.distance - b.distance);
                        const nearestLocations = locations.slice(0, 10);

                        if (nearestLocations.length === 0) {
                            document.getElementById('locationResults').innerHTML = `
                                <div class="alert alert-warning">
                                    No gyms or parks found within 5km radius. Try a different location or increase the search radius.
                                </div>
                            `;
                        } else {
                            let html = '';
                            nearestLocations.forEach(loc => {
                                const bgColor = loc.type === 'Gym' ? '#007bff' : '#28a745';
                                html += `
                                    <div class="location-card">
                                        <span class="location-type" style="background: ${bgColor};">${loc.type}</span>
                                        <span class="badge badge-info float-right">${loc.distance} km away</span>
                                        <h5 class="mt-2">${loc.name}</h5>
                                        <p class="mb-1"><small>📍 ${loc.address}</small></p>
                                        ${loc.phone ? `<p class="mb-1"><small>📞 ${loc.phone}</small></p>` : ''}
                                        ${loc.website ? `<p class="mb-1"><small><a href="${loc.website}" target="_blank">🌐 Website</a></small></p>` : ''}
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=${loc.lat},${loc.lon}" 
                                           target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                            Get Directions
                                        </a>
                                    </div>
                                `;
                            });
                            document.getElementById('locationResults').innerHTML = html;
                        }

                        btn.disabled = false;
                        btn.textContent = 'Refresh Locations';
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Locations Found!',
                            text: `Found ${nearestLocations.length} nearby locations.`,
                            timer: 2000
                        });
                    })
                    .catch(error => {
                        console.error('Error fetching locations:', error);
                        btn.disabled = false;
                        btn.textContent = 'Find Nearby Gyms & Parks';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to fetch nearby locations. Please try again.'
                        });
                    });

                }, function(error) {
                    btn.disabled = false;
                    btn.textContent = 'Find Nearby Gyms & Parks';
                    Swal.fire({
                        icon: 'error',
                        title: 'Location Error',
                        text: 'Please enable location access to find nearby places.'
                    });
                });
            } else {
                btn.disabled = false;
                btn.textContent = 'Find Nearby Gyms & Parks';
                Swal.fire({
                    icon: 'error',
                    title: 'Not Supported',
                    text: 'Geolocation is not supported by your browser.'
                });
            }
        });
    </script>
</body>
</html>
