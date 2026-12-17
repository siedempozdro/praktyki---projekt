
<?php

session_start();

require_once "db.php";

/*
|--------------------------------------------------------------------------
| 1. KONTROLA UPRAWNIEŃ
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION["user"]) ||
    !is_array($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "user") !== "admin"
) {
    http_response_code(403);
    exit("Brak dostępu.");
}

/*
|--------------------------------------------------------------------------
| 2. TOKEN CSRF
|--------------------------------------------------------------------------
*/

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

/*
|--------------------------------------------------------------------------
| 3. SPRAWDZENIE ID SAMOCHODU
|--------------------------------------------------------------------------
*/

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit("Nieprawidłowy identyfikator samochodu.");
}

/*
|--------------------------------------------------------------------------
| 4. POBRANIE SAMOCHODU
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare(
        "SELECT id, category_id, brand, model, price_per_day, availability
         FROM cars
         WHERE id = :id
         LIMIT 1"
    );

    $stmt->execute([
        "id" => $id
    ]);

    $car = $stmt->fetch();

} catch (PDOException $e) {
    error_log("DrivePoint car fetch error: " . $e->getMessage());

    http_response_code(500);
    exit("Nie udało się pobrać samochodu.");
}

if (!$car) {
    http_response_code(404);
    exit("Nie znaleziono samochodu.");
}

/*
|--------------------------------------------------------------------------
| 5. POBRANIE KATEGORII
|--------------------------------------------------------------------------
*/

try {
    $categoryStmt = $pdo->query(
        "SELECT id, name
         FROM categories
         ORDER BY name ASC"
    );

    $categories = $categoryStmt->fetchAll();

} catch (PDOException $e) {
    error_log("DrivePoint categories error: " . $e->getMessage());

    http_response_code(500);
    exit("Nie udało się pobrać kategorii.");
}

/*
|--------------------------------------------------------------------------
| 6. OBSŁUGA FORMULARZA
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $submittedToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        exit("Nieprawidłowy token bezpieczeństwa. Odśwież stronę.");
    }

    $categoryId = filter_var(
        $_POST["category_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $brand = trim($_POST["brand"] ?? "");
    $model = trim($_POST["model"] ?? "");
    $priceInput = trim($_POST["price_per_day"] ?? "");

    $availability = filter_var(
        $_POST["availability"] ?? null,
        FILTER_VALIDATE_INT
    );

    /*
    |--------------------------------------------------------------------------
    | 7. ZACHOWANIE DANYCH FORMULARZA
    |--------------------------------------------------------------------------
    */

    $car["category_id"] = $categoryId !== false
        ? $categoryId
        : 0;

    $car["brand"] = $brand;
    $car["model"] = $model;
    $car["price_per_day"] = $priceInput;

    $car["availability"] = $availability !== false
        ? $availability
        : -1;

    /*
    |--------------------------------------------------------------------------
    | 8. WALIDACJA KATEGORII
    |--------------------------------------------------------------------------
    */

    $validCategory = false;

    foreach ($categories as $category) {
        if (
            $categoryId !== false &&
            (int)$category["id"] === $categoryId
        ) {
            $validCategory = true;
            break;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 9. WALIDACJA CENY
    |--------------------------------------------------------------------------
    */

    $price = false;

    if (
        $priceInput !== "" &&
        is_numeric($priceInput)
    ) {
        $price = (float)$priceInput;
    }

    /*
    |--------------------------------------------------------------------------
    | 10. SPRAWDZENIE DANYCH
    |--------------------------------------------------------------------------
    */

    if (!$validCategory) {

        $error = "Wybierz prawidłową kategorię.";

    } elseif (
        $brand === "" ||
        mb_strlen($brand) > 100
    ) {

        $error = "Marka musi zawierać od 1 do 100 znaków.";

    } elseif (
        $model === "" ||
        mb_strlen($model) > 100
    ) {

        $error = "Model musi zawierać od 1 do 100 znaków.";

    } elseif (
        $price === false ||
        !is_finite($price) ||
        $price <= 0 ||
        $price > 99999999
    ) {

        $error = "Podaj prawidłową cenę większą od zera.";

    } elseif (
        !in_array($availability, [0, 1], true)
    ) {

        $error = "Wybierz prawidłowy status dostępności.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | 11. AKTUALIZACJA SAMOCHODU PRZEZ PDO
        |--------------------------------------------------------------------------
        */

        try {
            $update = $pdo->prepare(
                "UPDATE cars
                 SET category_id = :category_id,
                     brand = :brand,
                     model = :model,
                     price_per_day = :price_per_day,
                     availability = :availability
                 WHERE id = :id"
            );

            $update->execute([
                "category_id" => $categoryId,
                "brand" => $brand,
                "model" => $model,
                "price_per_day" => $price,
                "availability" => $availability,
                "id" => $id
            ]);

            header("Location: admin.php");
            exit;

        } catch (PDOException $e) {
            error_log("DrivePoint edit car error: " . $e->getMessage());

            $error = "Nie udało się zapisać zmian. Spróbuj ponownie.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| 12. FUNKCJA ZABEZPIECZAJĄCA TEKST
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edytuj samochód - DrivePoint</title>

    <link rel="stylesheet" href="style.css">

</head>

<body class="edit-car-page">

<div class="edit-car-box">

    <h1>Edytuj samochód</h1>

    <?php if ($error !== ""): ?>

        <p class="error-message">
            <?= e($error) ?>
        </p>

    <?php endif; ?>

    <form method="POST" action="edit-car.php?id=<?= (int)$id ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION["csrf_token"]) ?>"
        >

        <label for="category_id">Kategoria:</label>

        <select name="category_id" id="category_id" required>

            <option value="">
                -- Wybierz kategorię --
            </option>

            <?php foreach ($categories as $category): ?>

                <option
                    value="<?= (int)$category["id"] ?>"
                    <?= (int)$car["category_id"] === (int)$category["id"] ? "selected" : "" ?>
                >
                    <?= e($category["name"]) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <p>

            <label for="brand">Marka:</label>

            <input
                type="text"
                id="brand"
                name="brand"
                value="<?= e($car["brand"]) ?>"
                maxlength="100"
                required
            >

        </p>

        <p>

            <label for="model">Model:</label>

            <input
                type="text"
                id="model"
                name="model"
                value="<?= e($car["model"]) ?>"
                maxlength="100"
                required
            >

        </p>

        <p>

            <label for="price_per_day">Cena za dzień:</label>

            <input
                type="number"
                id="price_per_day"
                name="price_per_day"
                value="<?= e($car["price_per_day"]) ?>"
                min="0.01"
                max="99999999"
                step="0.01"
                required
            >

        </p>

        <label for="availability">Dostępność:</label>

        <select name="availability" id="availability" required>

            <option
                value="1"
                <?= (int)$car["availability"] === 1 ? "selected" : "" ?>
            >
                Dostępny
            </option>

            <option
                value="0"
                <?= (int)$car["availability"] === 0 ? "selected" : "" ?>
            >
                Niedostępny
            </option>

        </select>

        <p>

            <button type="submit">
                Zapisz zmiany
            </button>

            <a href="admin.php">
                Anuluj
            </a>

        </p>

    </form>

</div>

</body>
</html>


