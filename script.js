
document.addEventListener("DOMContentLoaded", function () {

    // ELEMENTY KALKULATORA

    const carSelect = document.getElementById("car-select");
    const rentalDays = document.getElementById("rental-days");
    const calculateButton = document.getElementById("calculate-button");
    const result = document.getElementById("result");

    // ELEMENTY REZERWACJI

    const bookingForm = document.getElementById("booking-form");
    const bookingCar = document.getElementById("booking-car");
    const bookingDays = document.getElementById("booking-days");
    const bookingPrice = document.getElementById("booking-price");
    const selectedCarInfo = document.getElementById("selected-car-info");
    const bookingMessage = document.getElementById("booking-message");
    const startDate = document.getElementById("start-date");

    // PRZYCISKI REZERWACJI

    const reserveButtons = document.querySelectorAll(".reserve-car");


    // FORMATOWANIE CENY

    function formatPrice(price) {
        return Number(price).toLocaleString("pl-PL", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }


    // CENA Z KALKULATORA

    function getCalculatorPrice() {

        if (!carSelect || carSelect.selectedIndex < 0) {
            return 0;
        }

        const selectedOption = carSelect.options[carSelect.selectedIndex];

        return Number(selectedOption.value) || 0;
    }


    // CENA Z FORMULARZA REZERWACJI

    function getBookingPrice() {

        if (!bookingCar || bookingCar.selectedIndex < 0) {
            return 0;
        }

        const selectedOption = bookingCar.options[bookingCar.selectedIndex];

        return Number(selectedOption.dataset.price) || 0;
    }


    // KALKULATOR WYNAJMU

    function calculateRental() {

        if (!carSelect || !rentalDays || !result) {
            return;
        }

        const price = getCalculatorPrice();
        const days = Number(rentalDays.value);

        if (
            price <= 0 ||
            !Number.isInteger(days) ||
            days < 1 ||
            days > 30
        ) {
            result.textContent = "Wprowadź prawidłową liczbę dni (1–30).";
            return;
        }

        const total = price * days;

        result.textContent =
            "Koszt wynajmu: " + formatPrice(total) + " zł";
    }


    if (calculateButton) {
        calculateButton.addEventListener("click", calculateRental);
    }

    if (carSelect) {
        carSelect.addEventListener("change", calculateRental);
    }

    if (rentalDays) {
        rentalDays.addEventListener("input", calculateRental);
    }


    // PODSUMOWANIE REZERWACJI

    function updateBookingSummary() {

        if (!bookingPrice) {
            return;
        }

        const price = getBookingPrice();
        const days = Number(bookingDays ? bookingDays.value : 0);

        if (
            price <= 0 ||
            !Number.isInteger(days) ||
            days < 1 ||
            days > 30
        ) {
            bookingPrice.textContent = "Całkowity koszt: 0 zł";
            return;
        }

        const total = price * days;

        bookingPrice.textContent =
            "Całkowity koszt: " + formatPrice(total) + " zł";
    }


    // ZMIANA SAMOCHODU W FORMULARZU

    if (bookingCar) {

        bookingCar.addEventListener("change", function () {

            updateBookingSummary();

            if (selectedCarInfo) {

                const selectedOption =
                    bookingCar.options[bookingCar.selectedIndex];

                const selectedName = selectedOption
                    ? selectedOption.dataset.name ||
                      selectedOption.textContent.trim()
                    : "";

                selectedCarInfo.textContent = selectedName
                    ? "Wybrany samochód: " + selectedName
                    : "";
            }

        });

    }


    if (bookingDays) {
        bookingDays.addEventListener("input", updateBookingSummary);
    }


    // PRZYCISKI „ZAREZERWUJ” W KATALOGU

    reserveButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const carId = button.dataset.carId;

            if (!bookingCar || !carId) {
                return;
            }

            bookingCar.value = carId;

            bookingCar.dispatchEvent(new Event("change"));

            const bookingSection = document.getElementById("booking");

            if (bookingSection) {
                bookingSection.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        });

    });


    // MINIMALNA DATA REZERWACJI

    if (startDate) {

        const today = new Date();

        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, "0");
        const day = String(today.getDate()).padStart(2, "0");

        startDate.min = year + "-" + month + "-" + day;

    }


    // WALIDACJA FORMULARZA REZERWACJI

    if (bookingForm) {

        bookingForm.addEventListener("submit", function (event) {

            const name = document.getElementById("customer-name");
            const email = document.getElementById("customer-email");

            const days = Number(bookingDays ? bookingDays.value : 0);
            const selectedPrice = getBookingPrice();

            if (!name || name.value.trim().length < 3) {

                event.preventDefault();

                if (bookingMessage) {
                    bookingMessage.textContent =
                        "Imię i nazwisko muszą zawierać co najmniej 3 znaki.";
                }

                return;
            }


            if (
                !email ||
                !email.checkValidity() ||
                email.value.length > 150
            ) {

                event.preventDefault();

                if (bookingMessage) {
                    bookingMessage.textContent =
                        "Wprowadź prawidłowy adres e-mail (maksymalnie 150 znaków).";
                }

                return;
            }


            if (!bookingCar || !bookingCar.value || selectedPrice <= 0) {

                event.preventDefault();

                if (bookingMessage) {
                    bookingMessage.textContent =
                        "Wybierz samochód z listy.";
                }

                return;
            }


            if (
                !Number.isInteger(days) ||
                days < 1 ||
                days > 30
            ) {

                event.preventDefault();

                if (bookingMessage) {
                    bookingMessage.textContent =
                        "Liczba dni musi wynosić od 1 do 30.";
                }

                return;
            }


            if (!startDate || !startDate.value) {

                event.preventDefault();

                if (bookingMessage) {
                    bookingMessage.textContent =
                        "Wybierz datę rozpoczęcia wynajmu.";
                }

                return;
            }


            const selectedDate =
                new Date(startDate.value + "T00:00:00");

            const today = new Date();

            today.setHours(0, 0, 0, 0);

            if (
                Number.isNaN(selectedDate.getTime()) ||
                selectedDate < today
            ) {

                event.preventDefault();

                if (bookingMessage) {
                    bookingMessage.textContent =
                        "Data rezerwacji nie może być wcześniejsza niż dzisiejsza.";
                }

                return;
            }


            if (bookingMessage) {
                bookingMessage.textContent = "";
            }

        });

    }


    // POCZĄTKOWE PODSUMOWANIE

    updateBookingSummary();

});
