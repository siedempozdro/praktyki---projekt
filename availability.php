
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

require_once "db.php";

$carId = filter_input(INPUT_GET, "car_id", FILTER_VALIDATE_INT);

if (!$carId || $carId < 1) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nieprawidłowy samochód."
    ]);
    exit;
}

try {
    // Sprawdzenie, czy samochód istnieje i jest dostępny.
    $carStmt = $pdo->prepare("
        SELECT id, brand, model
        FROM cars
        WHERE id = :id AND availability = 1
        LIMIT 1
    ");

    $carStmt->execute(["id" => $carId]);
    $car = $carStmt->fetch();

    if (!$car) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Nie znaleziono dostępnego samochodu."
        ]);
        exit;
    }

    // Pobranie aktywnych rezerwacji. Bez danych osobowych klientów.
    $reservationsStmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(start_date, '%Y-%m-%d') AS start_date,
            DATE_FORMAT(
                DATE_SUB(
                    DATE_ADD(start_date, INTERVAL days DAY),
                    INTERVAL 1 DAY
                ),
                '%Y-%m-%d'
            ) AS end_date,
            status
        FROM reservations
        WHERE car_id = :car_id
          AND status IN ('pending', 'confirmed')
          AND DATE_ADD(start_date, INTERVAL days DAY) >= CURDATE()
        ORDER BY start_date ASC
    ");

    $reservationsStmt->execute(["car_id" => $carId]);

    echo json_encode([
        "success" => true,
        "car" => $car["brand"] . " " . $car["model"],
        "reservations" => $reservationsStmt->fetchAll()
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log("DrivePoint availability error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Nie udało się pobrać terminów."
    ]);
}
