const deskView = document.body.dataset.view == 'desk';
const manageDialog = document.getElementById('manageDialog');
const rowsPerPage = 6;
let allBookings = [];
let selectedStatus = 'All';
let pageNumber = 1;
let branchToday = '';

function activeToday(row) {
    return row.status == 'Confirmed' && row.start_date <= branchToday && row.end_date > branchToday;
}

function matchesStatus(row, status) {
    if (status == 'All') { return true; }
    if (status == 'Active') { return activeToday(row); }
    return row.status == status;
}

function loadBookings() {
    return rentalRequest(reservationApi + 'get_reservations.php')
        .then(function (data) {
            allBookings = data.reservations;
            branchToday = data.today;
            if (deskView) {
                document.getElementById('activeCount').textContent = allBookings.filter(activeToday).length;
                document.getElementById('pickupCount').textContent = allBookings.filter(function (row) {
                    return row.status == 'Confirmed' && row.start_date == branchToday;
                }).length;
                document.getElementById('returnCount').textContent = allBookings.filter(function (row) {
                    return row.status == 'Confirmed' && row.end_date == branchToday;
                }).length;
                document.getElementById('pendingCount').textContent = allBookings.filter(function (row) {
                    return row.status == 'Pending';
                }).length;
            }
            drawTabs();
            drawBookings();
        })
        .catch(function (error) { showMessage('message', error.message, 'danger'); });
}

function drawTabs() {
    let statuses = ['All', 'Pending', 'Confirmed', 'Completed', 'Cancelled'];
    if (deskView) { statuses.splice(3, 0, 'Active'); }
    let tabs = document.getElementById('statusTabs');
    tabs.replaceChildren();
    statuses.forEach(function (status) {
        let count = allBookings.filter(function (row) { return matchesStatus(row, status); }).length;
        let button = rentalElement('button', '', status + ' (' + count + ')');
        button.type = 'button';
        button.setAttribute('aria-pressed', selectedStatus == status ? 'true' : 'false');
        button.onclick = function () {
            selectedStatus = status;
            pageNumber = 1;
            Array.from(tabs.children).forEach(function (tab) {
                tab.setAttribute('aria-pressed', tab == button ? 'true' : 'false');
            });
            drawBookings();
        };
        tabs.appendChild(button);
    });
}

function drawBookings() {
    let search = document.getElementById('searchBookings').value.trim().toLowerCase().replace(/^#/, '');
    let matches = allBookings.filter(function (row) {
        let text = [bookingNumber(row.reservation_id), row.make, row.model, row.plate_number];
        if (deskView) { text.push(row.customer_name); }
        return matchesStatus(row, selectedStatus) && text.join(' ').toLowerCase().includes(search);
    });
    let lastPage = Math.max(1, Math.ceil(matches.length / rowsPerPage));
    pageNumber = Math.min(pageNumber, lastPage);
    let first = (pageNumber - 1) * rowsPerPage;
    let last = Math.min(first + rowsPerPage, matches.length);
    let table = document.getElementById('bookingsTable');
    table.replaceChildren();
    matches.slice(first, last).forEach(function (row) {
        let tr = table.insertRow();
        tr.insertCell().textContent = bookingNumber(row.reservation_id);
        if (deskView) { tr.insertCell().textContent = row.customer_name; }
        tr.insertCell().textContent = row.make + ' ' + row.model;
        tr.insertCell().textContent = rentalDate(row.start_date) + ' – ' + rentalDate(row.end_date);
        tr.insertCell().textContent = rentalMoney(row.estimated_total);
        let status = tr.insertCell();
        status.appendChild(rentalBadge(row.status));
        if (deskView && row.status == 'Confirmed' && row.end_date == branchToday) {
            status.appendChild(rentalElement('div', 'small-text', 'Due today'));
        }
        let label = 'View';
        if (row.actions.can_confirm) { label = 'Review request'; }
        else if (row.actions.can_complete) { label = 'Manage return'; }
        else if (row.actions.can_edit || row.actions.can_cancel) { label = 'Manage'; }
        let button = rentalElement('button', 'btn btn-white btn-small', label);
        button.type = 'button';
        button.setAttribute('aria-label', label + ' ' + bookingNumber(row.reservation_id));
        button.onclick = function () { openBooking(row); };
        tr.insertCell().appendChild(button);
    });
    if (matches.length == 0) {
        let cell = table.insertRow().insertCell();
        cell.colSpan = deskView ? 7 : 6;
        cell.className = 'rental-empty';
        cell.textContent = allBookings.length ? 'No reservations match this search or filter.' : 'No reservations yet.';
    }
    document.getElementById('pageLabel').textContent = matches.length
        ? 'Showing ' + (first + 1) + '–' + last + ' of ' + matches.length
        : '0 reservations';
    document.getElementById('previousPage').disabled = pageNumber <= 1;
    document.getElementById('nextPage').disabled = pageNumber >= lastPage;
}

function addDetail(list, label, value) {
    list.append(rentalElement('dt', '', label), rentalElement('dd', '', value));
}

function openBooking(row) {
    document.getElementById('manageHeading').textContent = 'Reservation ' + bookingNumber(row.reservation_id);
    let details = document.getElementById('bookingDetails');
    details.replaceChildren();
    if (deskView) { addDetail(details, 'Customer', row.customer_name); }
    addDetail(details, 'Vehicle', row.make + ' ' + row.model);
    addDetail(details, 'License plate', row.plate_number);
    addDetail(details, 'Pick-up', rentalDate(row.start_date));
    addDetail(details, 'Return', rentalDate(row.end_date));
    addDetail(details, 'Status', row.status);
    addDetail(details, 'Current daily rate', rentalMoney(row.price_per_day));
    addDetail(details, 'Estimated total', rentalMoney(row.estimated_total));

    hideMessage('actionMessage');
    let actions = document.getElementById('manageActions');
    actions.replaceChildren();
    if (row.actions.can_confirm) { addStatusButton(actions, row, 'Confirm request', 'Confirmed'); }
    if (row.actions.can_complete) { addStatusButton(actions, row, 'Complete return', 'Completed'); }
    if (row.actions.can_edit) {
        let link = rentalElement('a', 'btn btn-white btn-small', 'Modify reservation');
        link.href = 'find-car.html?edit=' + encodeURIComponent(row.reservation_id);
        actions.appendChild(link);
    }
    if (row.actions.can_cancel) { addStatusButton(actions, row, 'Cancel reservation', 'Cancelled'); }
    manageDialog.showModal();
}

function addStatusButton(actions, row, label, status) {
    let style = status == 'Cancelled' ? 'btn btn-outline-danger btn-small' : 'btn btn-primary btn-small';
    let button = rentalElement('button', style, label);
    button.type = 'button';
    button.onclick = function () {
        if (!window.confirm(label + ' for ' + bookingNumber(row.reservation_id) + '?')) { return; }
        actions.inert = true;
        let form = new FormData();
        form.set('reservation_id', row.reservation_id);
        let endpoint = 'cancel_reservation.php';
        if (deskView) {
            endpoint = 'update_status.php';
            form.set('status', status);
        }
        rentalRequest(reservationApi + endpoint, form)
            .then(function (data) {
                manageDialog.close();
                showMessage('message', bookingNumber(row.reservation_id) + ' · ' + data.message, 'success');
                return loadBookings();
            })
            .catch(function (error) {
                manageDialog.close();
                showMessage('message', error.message, 'danger');
                return loadBookings();
            })
            .finally(function () { actions.inert = false; });
    };
    actions.appendChild(button);
}

document.getElementById('closeManage').onclick = function () { manageDialog.close(); };
document.getElementById('searchBookings').oninput = function () { pageNumber = 1; drawBookings(); };
document.getElementById('previousPage').onclick = function () { pageNumber--; drawBookings(); };
document.getElementById('nextPage').onclick = function () { pageNumber++; drawBookings(); };
startRentalPage(deskView ? 'desk' : 'history', function () {
    let notice = sessionStorage.getItem('rentalNotice');
    if (notice) {
        sessionStorage.removeItem('rentalNotice');
        showMessage('message', notice, 'success');
    }
    loadBookings();
});
