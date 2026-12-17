
document.addEventListener("DOMContentLoaded", function () {
    const bookingCar = document.getElementById("booking-car");
    const panel = document.getElementById("availability-content");
    const carName = document.getElementById("availability-car-name");

    if (!bookingCar || !panel || !carName) {
        return;
    }

    function formatDate(dateString) {
        const parts = dateString.split("-");

        if (parts.length !== 3) {
            return dateString;
        }

        return parts[2] + "." + parts[1] + "." + parts[0];
    }

    function showMessage(message) {
        panel.replaceChildren();

        const paragraph = document.createElement("p");
        paragraph.textContent = message;

        panel.appendChild(paragraph);
    }

    function addCell(row, value, className) {
        const cell = document.createElement("td");
        cell.textContent = value;

        if (className) {
            cell.className = className;
        }

        row.appendChild(cell);
    }

    async function loadAvailability() {
        const selectedOption = bookingCar.options[bookingCar.selectedIndex];
        const carId = selectedOption
            ? selectedOption.dataset.carId
            : "";

        if (!carId) {
            carName.textContent = "Nie wybrano samochodu.";
            showMessage("Wybierz samochód z listy.");
            return;
        }

        carName.textContent = "Sprawdzam terminy dla: " + bookingCar.value;
        showMessage("Pobieranie terminów...");

        try {
            const response = await fetch(
                "availability.php?car_id=" + encodeURIComponent(carId),
                {
                    method: "GET",
                    cache: "no-store",
                    headers: {
                        "Accept": "application/json"
                    }
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Nie udało się pobrać terminów.");
            }

            carName.textContent = "Zajęte terminy: " + data.car;
            panel.replaceChildren();

            if (!data.reservations || data.reservations.length === 0) {
                const paragraph = document.createElement("p");
                paragraph.className = "availability-empty";
                paragraph.textContent = "Brak aktywnych rezerwacji. Samochód nie ma obecnie zajętych terminów.";
                panel.appendChild(paragraph);
                return;
            }

            const wrapper = document.createElement("div");
            wrapper.className = "availability-table-wrapper";

            const table = document.createElement("table");
            table.className = "availability-table";

            const thead = document.createElement("thead");
            const headerRow = document.createElement("tr");

            ["Od", "Do", "Status"].forEach(function (heading) {
                const th = document.createElement("th");
                th.textContent = heading;
                headerRow.appendChild(th);
            });

            thead.appendChild(headerRow);
            table.appendChild(thead);

            const tbody = document.createElement("tbody");

            data.reservations.forEach(function (reservation) {
                const row = document.createElement("tr");

                addCell(row, formatDate(reservation.start_date));
                addCell(row, formatDate(reservation.end_date));

                const statusText = reservation.status === "confirmed"
                    ? "Potwierdzona"
                    : "Oczekująca";

                addCell(
                    row,
                    statusText,
                    reservation.status === "confirmed"
                        ? "status-confirmed"
                        : "status-pending"
                );

                tbody.appendChild(row);
            });

            table.appendChild(tbody);
            wrapper.appendChild(table);
            panel.appendChild(wrapper);

        } catch (error) {
            carName.textContent = "Nie udało się sprawdzić terminów.";
            showMessage(error.message || "Wystąpił błąd połączenia z serwerem.");
        }
    }

    bookingCar.addEventListener("change", loadAvailability);

    // Gdy użytkownik wejdzie w formularz z przycisku przy samochodzie.
    // Obecny script.js zmienia select i wywołuje zdarzenie change,
    // więc tabela odświeży się automatycznie.
    if (bookingCar.value) {
        loadAvailability();
    }
});
