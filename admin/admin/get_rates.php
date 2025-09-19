<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if (isset($_GET['bike_id'])) {
    $bike_id = $_GET['bike_id'];
    $bike = get_bike_details($bike_id);
    
    if ($bike) {
        echo json_encode([
            'hourly_rate' => $bike['hourly_rate'],
            'daily_rate' => $bike['daily_rate']
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Bike not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Bike ID is required']);
}
?> 