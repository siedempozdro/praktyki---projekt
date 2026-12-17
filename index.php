
<?php

session_start();

require_once "db.php";

/*
|--------------------------------------------------------------------------
| 1. TOKEN CSRF
|--------------------------------------------------------------------------
*/

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

/*
|--------------------------------------------------------------------------
| 2. POBIERANIE DOSTĘPNYCH SAMOCHODÓW PRZEZ PDO
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        cars.id,
        cars.brand,
        cars.model,
        cars.price_per_day,
        cars.category_id,
        categories.name AS category_name
    FROM cars
    INNER JOIN categories
        ON cars.category_id = categories.id
    WHERE cars.availability = 1
    ORDER BY cars.id ASC
";

try {

    $stmt = $pdo->query($sql);
    $cars = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("DrivePoint index error: " . $e->getMessage());

    http_response_code(500);
    exit("Nie udało się pobrać samochodów z bazy danych.");

}

/*
|--------------------------------------------------------------------------
| 3. FUNKCJA ZABEZPIECZAJĄCA TEKST
|--------------------------------------------------------------------------
*/

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DrivePoint - Wypożyczalnia samochodów</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header>

    <div class="header-left">

        <h1>DrivePoint</h1>

        <div class="user-box">

            <?php if (isset($_SESSION["user"])): ?>

                <span>
                    Witaj, <?= e($_SESSION["user"]["name"]) ?>!
                </span>

                <a href="panel.php">Mój panel</a>

                <form action="logout.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <button type="submit">Wyloguj</button>

                </form>

            <?php else: ?>

                <a href="login.php">Zaloguj się</a>
                <a href="register.php">Rejestracja</a>

            <?php endif; ?>

        </div>

    </div>

    <nav>

        <a href="#home">Strona główna</a>
        <a href="#why-us">Dlaczego my?</a>
        <a href="#cars">Samochody</a>
        <a href="#reviews">Opinie</a>
        <a href="#price">Cennik</a>
        <a href="#booking">Rezerwacja</a>
        <a href="#contact">Kontakt</a>

    </nav>

</header>

<main>

    <!-- STRONA GŁÓWNA -->

    <section id="home">

        <h2>Wynajmij samochód swoich marzeń</h2>

        <p>
            Wybierz samochód idealny dla siebie.
            Odkryj komfort podróżowania z DrivePoint.
        </p>

    </section>

    <!-- DLACZEGO MY -->

    <section id="why-us">

        <h2>Dlaczego akurat my?</h2>

        <p>
            W DrivePoint łączymy komfort, bezpieczeństwo
            i niezawodność. Wybieramy samochody, które
            sprawdzą się zarówno podczas codziennych
            podróży, jak i wyjątkowych okazji.
        </p>

        <ul class="why-us-list">

            <li>Sprawdzone i zadbane samochody</li>
            <li>Przejrzyste ceny bez ukrytych kosztów</li>
            <li>Wygodna i szybka rezerwacja</li>
            <li>Komfort i bezpieczeństwo podróży</li>

        </ul>

    </section>

    <!-- KATALOG SAMOCHODÓW -->

    <section id="cars">

        <h2>Nasza flota samochodów</h2>

        <p class="cars-description">
            Wybierz samochód idealny dla siebie.
        </p>

        <div class="car-grid">

            <?php if (count($cars) > 0): ?>

                <?php foreach ($cars as $car): ?>

                    <?php

                    $image = "";
                    $brand = strtolower($car["brand"]);

                    if ($brand === "bmw") {
                        $image = "images/bmw.webp";
                    } elseif ($brand === "audi") {
                        $image = "images/audi.jpg";
                    } elseif ($brand === "mercedes") {
                        $image = "images/mercedes.jpg";
                    }

                    $carName = $car["brand"] . " " . $car["model"];

                    ?>

                    <div class="car-card">

                        <div class="car-image">

                            <?php if ($image !== ""): ?>

                                <img
                                    src="<?= e($image) ?>"
                                    alt="<?= e($carName) ?>"
                                    class="gallery-image"
                                    loading="lazy"
                                    tabindex="0"
                                    role="button"
                                    aria-label="Powiększ zdjęcie: <?= e($carName) ?>"
                                >

                            <?php else: ?>

                                <div class="car-image-placeholder">
                                    <?= e($carName) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="car-info">

                            <h3><?= e($carName) ?></h3>

                            <p><?= e($car["category_name"]) ?></p>

                            <p class="car-price">
                                <?= number_format(
                                    (float)$car["price_per_day"],
                                    2,
                                    ",",
                                    " "
                                ) ?> zł / dzień
                            </p>

                            <button
                                type="button"
                                class="reserve-car"
                                data-car="<?= e($carName) ?>"
                                data-car-id="<?= (int)$car["id"] ?>"
                                data-price="<?= e($car["price_per_day"]) ?>"
                            >
                                Zarezerwuj
                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Aktualnie nie mamy dostępnych samochodów.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- OPINIE KLIENTÓW -->

    <section id="reviews">

        <h2>Opinie naszych klientów</h2>

        <p class="reviews-description">
            Sprawdź, co mówią o nas osoby, które skorzystały z DrivePoint.
        </p>

        <div class="reviews-grid">

            <div class="review-card">

                <div class="review-stars">★★★★★</div>

                <h3>Świetna obsługa!</h3>

                <p>
                    Samochód był czysty i przygotowany na czas.
                    Cała rezerwacja przebiegła sprawnie.
                </p>

                <span class="review-author">Anna K.</span>

            </div>

            <div class="review-card">

                <div class="review-stars">★★★★★</div>

                <h3>Wygodny wynajem</h3>

                <p>
                    Profesjonalna obsługa i bardzo wygodny
                    proces rezerwacji.
                </p>

                <span class="review-author">Michał R.</span>

            </div>

            <div class="review-card">

                <div class="review-stars">★★★★☆</div>

                <h3>Polecam!</h3>

                <p>
                    Samochód spełnił moje oczekiwania.
                    Chętnie skorzystam ponownie.
                </p>

                <span class="review-author">Piotr W.</span>

            </div>

        </div>

        <p class="reviews-note">
            Przykładowe opinie demonstracyjne.
        </p>

    </section>

    <!-- MODAL ZDJĘĆ -->

    <div
        id="image-modal"
        class="image-modal"
        role="dialog"
        aria-modal="true"
        aria-label="Powiększone zdjęcie samochodu"
        aria-hidden="true"
    >

        <span id="close-modal">&times;</span>

        <img
            id="modal-image"
            src=""
            alt="Powiększone zdjęcie"
        >

    </div>

    <!-- KALKULATOR -->

    <section id="price">

        <h2>Kalkulator wynajmu</h2>

        <p>
            Oblicz koszt wynajmu wybranego samochodu.
        </p>

        <div class="calculator">

            <label for="car-select">
                Wybierz samochód:
            </label>

            <select id="car-select">

                <?php foreach ($cars as $car): ?>

                    <option
                        value="<?= e($car["price_per_day"]) ?>"
                        data-car="<?= e($car["brand"] . " " . $car["model"]) ?>"
                    >

                        <?= e($car["brand"] . " " . $car["model"]) ?>

                        - <?= number_format(
                            (float)$car["price_per_day"],
                            2,
                            ",",
                            " "
                        ) ?> zł/dzień

                    </option>

                <?php endforeach; ?>

            </select>

            <label for="rental-days">
                Liczba dni wynajmu:
            </label>

            <input
                type="number"
                id="rental-days"
                min="1"
                max="30"
                value="1"
            >

            <button type="button" id="calculate-button">
                Oblicz koszt
            </button>

            <h3 id="result">
                Koszt wynajmu: 0 zł
            </h3>

        </div>

    </section>

    <!-- FORMULARZ REZERWACJI -->

    <section id="booking">

        <h2>Rezerwacja samochodu</h2>

        <p id="selected-car-info"></p>

        <p>
            Wypełnij formularz, aby zgłosić rezerwację.
        </p>

        <div class="booking-columns">

            <form
                id="booking-form"
                action="reservation.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <label for="customer-name">
                    Imię i nazwisko:
                </label>

                <input
                    type="text"
                    id="customer-name"
                    name="customer-name"
                    placeholder="Jan Kowalski"
                    minlength="3"
                    maxlength="150"
                    required
                >

                <label for="customer-email">
                    Adres e-mail:
                </label>

                <input
                    type="email"
                    id="customer-email"
                    name="customer-email"
                    placeholder="jan@gmail.com"
                    maxlength="255"
                    required
                >

                <label for="booking-car">
                    Wybierz samochód:
                </label>

                <select
                    id="booking-car"
                    name="booking-car"
                    required
                >

                    <option value="">
                        -- Wybierz samochód --
                    </option>

                    <?php foreach ($cars as $car): ?>

                        <option
                            value="<?= e($car["brand"] . " " . $car["model"]) ?>"
                            data-price="<?= e($car["price_per_day"]) ?>"
                            data-car-id="<?= (int)$car["id"] ?>"
                        >

                            <?= e($car["brand"] . " " . $car["model"]) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="start-date">
                    Data rozpoczęcia wynajmu:
                </label>

                <input
                    type="date"
                    id="start-date"
                    name="start-date"
                    required
                >

                <label for="booking-days">
                    Liczba dni:
                </label>

                <input
                    type="number"
                    id="booking-days"
                    name="booking-days"
                    min="1"
                    max="30"
                    placeholder="Np. 3"
                    required
                >

                <div class="booking-summary">

                    <h3>Podsumowanie wynajmu</h3>

                    <p id="booking-price">
                        Całkowity koszt: 0 zł
                    </p>

                </div>

                <button type="submit">
                    Wyślij rezerwację
                </button>

                <p id="booking-message"></p>

            </form>

            <!-- PODGLĄD ZAJĘTYCH TERMINÓW -->

            <aside id="availability-panel">

                <h3>Terminy rezerwacji</h3>

                <p id="availability-car-name">
                    Wybierz samochód, aby zobaczyć zajęte terminy.
                </p>

                <div class="availability-legend">

                    <span>
                        <i class="availability-dot busy"></i>
                        Zajęty
                    </span>

                    <span>
                        <i class="availability-dot free"></i>
                        Pozostałe terminy
                    </span>

                </div>

                <div id="availability-content" aria-live="polite">
                    Wybierz samochód z listy.
                </div>

            </aside>

        </div>

    </section>

</main>

<footer id="contact">

    <p>
        &copy; 2026 DrivePoint. Wszystkie prawa zastrzeżone.
    </p>

</footer>

<script src="script.js"></script>
<script src="gallery.js"></script>
<script src="availability.js"></script>

</body>
</html>
