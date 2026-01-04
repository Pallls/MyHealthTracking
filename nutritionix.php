<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $food = $_POST['food'];

    // USDA FoodData Central API
    $api_key = "4UbiUgim5niNnTgRysfUD0BVG7S1FqugkezPy4JT";
    $api_url = "https://api.nal.usda.gov/fdc/v1/foods/search?query=" . urlencode($food) . "&api_key=" . $api_key;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    // Parse USDA response and transform it to a simpler format
    $data = json_decode($response, true);
    $result = [];

    if (isset($data['foods']) && count($data['foods']) > 0) {
        foreach ($data['foods'] as $food_item) {
            $nutrients = [];
            
            // Extract nutrients from foodNutrients array
            if (isset($food_item['foodNutrients'])) {
                foreach ($food_item['foodNutrients'] as $nutrient) {
                    $nutrients[$nutrient['nutrientName']] = [
                        'value' => $nutrient['value'] ?? 0,
                        'unit' => $nutrient['unitName'] ?? ''
                    ];
                }
            }

            // Create simplified food object
            $result[] = [
                'food_name' => $food_item['description'] ?? 'Unknown',
                'calories' => $nutrients['Energy']['value'] ?? 0,
                'protein' => $nutrients['Protein']['value'] ?? 0,
                'carbs' => $nutrients['Carbohydrate, by difference']['value'] ?? 0,
                'fat' => $nutrients['Total lipid (fat)']['value'] ?? 0,
                'serving_size' => $food_item['servingSize'] ?? 100,
                'serving_unit' => $food_item['servingSizeUnit'] ?? 'g'
            ];
        }
    }

    echo json_encode(['foods' => $result]);
}
?>