const searchForm = document.getElementById('searchForm');
const startDate = document.getElementById('startDate');
const endDate = document.getElementById('endDate');
const carGrid = document.getElementById('carGrid');
const bookDialog = document.getElementById('bookDialog');
const searchButton = document.getElementById('searchButton');
const editId = new URLSearchParams(window.location.search).get('edit');
let cars = [];
let currentSearch = null;
let chosenCar = null;
let searchNumber = 0;

function showEmptyCars(message) {
    let empty = document.getElementById('emptyResults');
    empty.textContent = message;
    empty.hidden = !message;
}

function clearSearch() {
    searchNumber++;
    currentSearch = null;
    cars = [];
    carGrid.replaceChildren();
    searchButton.disabled = false;
    document.getElementById('resultCount').textContent = 'Available cars';
    showEmptyCars('Search with your selected dates to see available cars.');
}

function updateReturnLimit() {
    if (!startDate.value) {
        endDate.removeAttribute('min');
        return;
    }
    let nextDay = new Date(startDate.value + 'T00:00:00Z');
    nextDay.setUTCDate(nextDay.getUTCDate() + 1);
    endDate.min = nextDay.toISOString().slice(0, 10);
}

function loadCars(useDates) {
    let requestNumber = ++searchNumber;
    let params = new URLSearchParams();
    if (useDates) {
        params.set('start_date', startDate.value);
        params.set('end_date', endDate.value);
    }
    if (editId) {
        params.set('reservation_id', editId);
    }
    hideMessage('message');
    searchButton.disabled = true;
    rentalRequest(reservationApi + 'check_availability.php?' + params.toString())
        .then(function (data) {
            if (requestNumber != searchNumber) { return; }
            currentSearch = data;
            cars = data.vehicles;
            startDate.min = data.today;
            startDate.value = data.start_date;
            endDate.value = data.end_date;
            updateReturnLimit();

            let filter = document.getElementById('typeFilter');
            let previousType = filter.value;
            let types = Array.from(new Set(cars.map(function (car) { return car.car_type; }))).sort();
            filter.replaceChildren(new Option('All types', ''));
            types.forEach(function (type) { filter.add(new Option(type, type)); });
            if (types.includes(previousType)) { filter.value = previousType; }
            renderCars();

            let url = new URL(window.location.href);
            let bookId = url.searchParams.get('book');
            url.searchParams.set('start_date', data.start_date);
            url.searchParams.set('end_date', data.end_date);
            url.searchParams.delete('book');
            history.replaceState(null, '', url);
            if (bookId && rentalUser) {
                let car = cars.find(function (item) { return String(item.vehicle_id) == bookId; });
                if (car) { chooseCar(car); }
                else { showMessage('message', 'That car has just become unavailable. Choose another car below.', 'info'); }
            }
        })
        .catch(function (error) {
            if (requestNumber != searchNumber) { return; }
            clearSearch();
            showMessage('message', error.message, 'danger');
        })
        .finally(function () {
            if (requestNumber == searchNumber) { searchButton.disabled = false; }
        });
}

function renderCars() {
    if (!currentSearch) { return; }
    let type = document.getElementById('typeFilter').value;
    let sort = document.getElementById('sortOrder').value;
    let list = cars.filter(function (car) { return !type || car.car_type == type; });
    list.sort(function (a, b) {
        if (sort == 'price-desc') { return Number(b.price_per_day) - Number(a.price_per_day); }
        if (sort == 'name') { return (a.make + ' ' + a.model).localeCompare(b.make + ' ' + b.model); }
        return Number(a.price_per_day) - Number(b.price_per_day);
    });
    carGrid.replaceChildren();
    document.getElementById('resultCount').textContent = list.length + (list.length == 1 ? ' car available' : ' cars available');
    showEmptyCars(list.length ? '' : 'No cars match these dates and filters. Try a different rental period or vehicle type.');
    list.forEach(function (car) {
        let card = rentalElement('article', 'card car-card', '');
        let body = rentalElement('div', 'card-body', '');
        let top = rentalElement('div', 'rental-split', '');
        top.appendChild(rentalElement('span', 'car-category', car.car_type));
        top.appendChild(rentalElement('span', 'label label-blue', 'Available'));
        let details = rentalElement('div', '', '');
        details.appendChild(rentalElement('h3', '', car.make + ' ' + car.model));
        let detailText = car.year + ' model · Central branch';
        if (currentSearch.booking && car.vehicle_id == currentSearch.booking.vehicle_id) {
            detailText += ' · Current car';
        }
        details.appendChild(rentalElement('div', 'small-text', detailText));
        let actions = rentalElement('div', 'rental-split mt-auto', '');
        let rate = rentalElement('span', 'car-price', rentalMoney(car.price_per_day));
        rate.appendChild(rentalElement('small', '', ' / day'));
        let button = rentalElement('button', 'btn btn-white btn-small', editId ? 'Choose car' : 'Book car');
        button.type = 'button';
        button.onclick = function () { chooseCar(car); };
        actions.append(rate, button);
        body.append(top, details, actions);
        card.appendChild(body);
        carGrid.appendChild(card);
    });
}

function chooseCar(car) {
    if (!rentalUser) {
        let url = new URL(window.location.href);
        url.searchParams.set('book', car.vehicle_id);
        history.replaceState(null, '', url);
        showRentalLogin();
        return;
    }
    let customer = document.getElementById('customerId');
    if (staffSession() && !editId && !customer.value) {
        showMessage('message', 'Choose the customer you are booking for.', 'info');
        customer.focus();
        return;
    }
    chosenCar = car;
    hideMessage('bookMessage');
    let days = (Date.parse(currentSearch.end_date) - Date.parse(currentSearch.start_date)) / 86400000;
    document.getElementById('bookHeading').textContent = editId ? 'Confirm reservation changes' : 'Confirm reservation';
    document.getElementById('chosenCar').textContent = car.make + ' ' + car.model;
    document.getElementById('chosenStart').textContent = rentalDate(currentSearch.start_date);
    document.getElementById('chosenEnd').textContent = rentalDate(currentSearch.end_date);
    document.getElementById('chosenRate').textContent = rentalMoney(car.price_per_day);
    document.getElementById('chosenDays').textContent = days + (days == 1 ? ' day' : ' days');
    document.getElementById('chosenTotal').textContent = rentalMoney(days * Number(car.price_per_day));
    document.getElementById('confirmBooking').textContent = editId ? 'Save changes' : 'Confirm booking';
    bookDialog.showModal();
}

document.getElementById('confirmBooking').onclick = function () {
    let button = this;
    button.disabled = true;
    let form = new FormData();
    form.set('vehicle_id', chosenCar.vehicle_id);
    form.set('start_date', currentSearch.start_date);
    form.set('end_date', currentSearch.end_date);
    let endpoint = 'create_reservation.php';
    if (editId) {
        endpoint = 'update_reservation.php';
        form.set('reservation_id', editId);
    } else if (staffSession()) {
        form.set('customer_id', document.getElementById('customerId').value);
    }
    rentalRequest(reservationApi + endpoint, form)
        .then(function (data) {
            sessionStorage.setItem('rentalNotice', bookingNumber(data.reservation_id) + ' · ' + data.message);
            window.location.href = staffSession() ? 'rental-desk.html' : 'my-bookings.html';
        })
        .catch(function (error) { showMessage('bookMessage', error.message, 'danger'); })
        .finally(function () { button.disabled = false; });
};
document.getElementById('closeBooking').onclick = function () { bookDialog.close(); };

searchForm.onsubmit = function (event) {
    event.preventDefault();
    loadCars(true);
};
startDate.addEventListener('input', function () { updateReturnLimit(); clearSearch(); });
endDate.addEventListener('input', clearSearch);
document.getElementById('typeFilter').onchange = renderCars;
document.getElementById('sortOrder').onchange = renderCars;

startRentalPage('find', function () {
    let params = new URLSearchParams(window.location.search);
    if (editId) {
        document.title = 'Modify reservation | Rental Desk';
        document.getElementById('pageTitle').textContent = 'Modify reservation ' + bookingNumber(editId);
        document.getElementById('pageSubtitle').textContent = 'Choose new dates or a different available car, then confirm your changes.';
        if (!rentalUser) {
            document.getElementById('searchForm').hidden = true;
            showRentalLogin();
            return;
        }
    } else if (staffSession()) {
        document.getElementById('pageTitle').textContent = 'Create a rental';
        document.getElementById('pageSubtitle').textContent = 'Choose a customer, search available cars, and confirm the reservation.';
        document.getElementById('customerBox').hidden = false;
        rentalRequest(reservationApi + 'get_customers.php')
            .then(function (data) {
                let select = document.getElementById('customerId');
                data.customers.forEach(function (customer) {
                    select.add(new Option(customer.name + ' (#' + customer.user_id + ')', customer.user_id));
                });
                if (!data.customers.length) { select.options[0].text = 'No active customer accounts'; }
            })
            .catch(function (error) { showMessage('message', error.message, 'danger'); });
    }
    let hasDates = params.has('start_date') && params.has('end_date');
    if (hasDates) {
        startDate.value = params.get('start_date');
        endDate.value = params.get('end_date');
    }
    loadCars(hasDates);
});
