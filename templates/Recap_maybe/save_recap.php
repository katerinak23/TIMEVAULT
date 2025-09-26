<?php
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['photos'])) {
    $photos = $data['photos'];
    // Save photos to a database or file system
    // Example: Save to JSON file
    file_put_contents("recap.json", json_encode($photos));

    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => "No photos provided"]);
}
?>
