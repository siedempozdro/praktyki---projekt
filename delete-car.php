
<?php

session_start();

require_once "db.php";

/*
|--------------------------------------------------------------------------
| 1. KONTROLA UPRAWNIEŃ ADMINISTRATORA
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "user") !== "admin"
) {
    http_response_code(403);
    exit("Brak dostępu. Ta funkcja jest dostępna tylko dla administratora.");
}

/*
|--------------------------------------------------------------------------
| 2. SPRAWDZENIE METODY ŻĄDANIA
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| 3. SPRAWDZENIE TOKENU CSRF
|--------------------------------------------------------------------------
*/

$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["csrf_token"] ?? "";

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $submittedToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.");
}

/*
|--------------------------------------------------------------------------
| 4. WALIDACJA ID SAMOCHODU
|--------------------------------------------------------------------------
*/

$id = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT
);

if ($id === false || $id === null || $id < 1) {
    header("Location: admin.php?error=invalid_car");
    exit;
}

/*
|--------------------------------------------------------------------------
| 5. ARCHIWIZACJA SAMOCHODU
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();

    /*
     * Blokujemy samochód na czas operacji.
     */

    $check = $pdo->prepare("
        SELECT id, availability
        FROM cars
        WHERE id = :id
        FOR UPDATE
    ");

    $check->execute([
        "id" => $id
    ]);

    $car = $check->fetch(PDO::FETCH_ASSOC);

    if (!$car) {
        $pdo->rollBack();

        header("Location: admin.php?error=car_not_found");
        exit;
    }

    /*
     * Zamiast usuwać rekord, ustawiamy availability = 0.
     * Historia rezerwacji pozostaje bez zmian.
     */

    $archive = $pdo->prepare("
        UPDATE cars
        SET availability = 0
        WHERE id = :id
    ");

    $archive->execute([
        "id" => $id
    ]);

    $pdo->commit();

    header("Location: admin.php?success=car_archived");
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("DrivePoint archive car error: " . $e->getMessage());

    header("Location: admin.php?error=archive_failed");
    exit;
}

?>



