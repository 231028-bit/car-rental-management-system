let allVehicles = [];
let loggedInUser = null;
let vehicleForm = document.getElementById('vehicleForm');

checkLogin(startPage);

function startPage(user) {
    loggedInUser = user;

    // Employees and administrators manage vehicles.
    // Customers only get available vehicles, so they do not need the status filter.
    if (user.role != 'Customer') {
        document.getElementById('addButton').style.display = 'inline-block';
        document.getElementById('deleteNote').style.display = 'block';
        document.getElementById('statusFilterBox').style.display = 'block';
        document.getElementById('pageSubtitle').textContent = 'Add, update and remove vehicles, and keep their status up to date.';
    }

    loadVehicles();
}

function loadVehicles() {
    fetch('../backend/vehicles/get_vehicles.php')
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                allVehicles = data.vehicles;
                showVehicles();
            } else {
                showMessage('message', data.message, 'danger');
            }
        })
        .catch(function (error) {
    console.error(error);
    showMessage('message', 'Could not connect to the server', 'danger');
});
}

function showVehicles() {
    let search = document.getElementById('search').value.trim().toLowerCase();
    let typeFilter = document.getElementById('typeFilter').value;
    let statusFilter = document.getElementById('statusFilter').value;
    let maxPrice = document.getElementById('maxPrice').value;

    let table = document.getElementById('vehiclesTable');
    table.innerHTML = '';
    let count = 0;

    for (let i = 0; i < allVehicles.length; i++) {
        let vehicle = allVehicles[i];
        let text = (vehicle.make + ' ' + vehicle.model + ' ' + vehicle.plate_number).toLowerCase();

        if (search != '' && text.indexOf(search) == -1) {
            continue;
        }
        if (typeFilter != '' && vehicle.car_type != typeFilter) {
            continue;
        }
        if (statusFilter != '' && vehicle.status != statusFilter) {
            continue;
        }
        if (maxPrice != '' && Number(vehicle.price_per_day) > Number(maxPrice)) {
            continue;
        }

        addVehicleRow(table, vehicle);
        count++;
    }

    document.getElementById('vehicleCount').textContent = count + ' vehicles';

    if (count == 0) {
        let row = table.insertRow();
        let cell = row.insertCell();
        cell.colSpan = 8;
        cell.className = 'text-center small-text';
        cell.textContent = 'No vehicles found.';
    }
}

function getStatusLabel(status) {
    let label = document.createElement('span');
    label.textContent = status;

    if (status == 'Available') {
        label.className = 'label label-blue';
    } else if (status == 'Maintenance') {
        label.className = 'label label-gray';
    } else {
        label.className = 'label label-red';
    }
    return label;
}

// textContent is used instead of innerHTML so vehicle data cannot inject HTML.
function addVehicleRow(table, vehicle) {
    let row = table.insertRow();

    row.insertCell().textContent = vehicle.vehicle_id;
    row.insertCell().textContent = vehicle.make + ' ' + vehicle.model;
    row.insertCell().textContent = vehicle.year;
    row.insertCell().textContent = vehicle.plate_number;

    let typeLabel = document.createElement('span');
    typeLabel.className = 'label label-gray';
    typeLabel.textContent = vehicle.car_type;
    row.insertCell().appendChild(typeLabel);

    row.insertCell().textContent = '$' + vehicle.price_per_day;
    row.insertCell().appendChild(getStatusLabel(vehicle.status));

    let actionsCell = row.insertCell();
    actionsCell.className = 'text-nowrap';

    let detailsLink = document.createElement('a');
    detailsLink.className = 'btn btn-white btn-small me-1';
    detailsLink.textContent = 'Details';
    detailsLink.href = 'vehicle-details.html?id=' + vehicle.vehicle_id;
    actionsCell.appendChild(detailsLink);

    if (loggedInUser.role != 'Customer') {
        let editButton = document.createElement('button');
        editButton.className = 'btn btn-white btn-small me-1';
        editButton.textContent = 'Edit';
        editButton.addEventListener('click', function () {
            openEditForm(vehicle);
        });
        actionsCell.appendChild(editButton);

        let duplicateButton = document.createElement('button');
        duplicateButton.className = 'btn btn-white btn-small me-1';
        duplicateButton.textContent = 'Duplicate';
        duplicateButton.addEventListener('click', function () {
            openDuplicateForm(vehicle);
        });
        actionsCell.appendChild(duplicateButton);

        let deleteButton = document.createElement('button');
        deleteButton.className = 'btn btn-white btn-small';
        deleteButton.textContent = 'Delete';
        deleteButton.addEventListener('click', function () {
            deleteVehicle(vehicle);
        });
        actionsCell.appendChild(deleteButton);
    }
}

function openAddForm() {
    vehicleForm.reset();
    hideMessage('formMessage');
    document.getElementById('vehicleId').value = '';
    document.getElementById('formTitle').textContent = 'Add vehicle';
    document.getElementById('vehicleFormCard').style.display = 'block';
}

function openDuplicateForm(vehicle) {
    fetch('../backend/vehicles/duplicate_vehicle.php?vehicle_id=' + encodeURIComponent(vehicle.vehicle_id))
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (!data.success) {
                showMessage('message', data.message, 'danger');
                return;
            }
            openEditForm(data.vehicle);
            document.getElementById('vehicleId').value = '';
            document.getElementById('formTitle').textContent = 'Duplicate vehicle - enter a new plate number';
            document.getElementById('plateNumber').focus();
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
        });
}

function openEditForm(vehicle) {
    vehicleForm.reset();
    hideMessage('formMessage');
    document.getElementById('formTitle').textContent = 'Edit vehicle #' + vehicle.vehicle_id;
    document.getElementById('vehicleId').value = vehicle.vehicle_id;
    document.getElementById('make').value = vehicle.make;
    document.getElementById('model').value = vehicle.model;
    document.getElementById('year').value = vehicle.year;
    document.getElementById('plateNumber').value = vehicle.plate_number;
    document.getElementById('carType').value = vehicle.car_type;
    document.getElementById('pricePerDay').value = vehicle.price_per_day;
    document.getElementById('status').value = vehicle.status;
    document.getElementById('vehicleFormCard').style.display = 'block';
    window.scrollTo(0, 0);
}

function closeForm() {
    document.getElementById('vehicleFormCard').style.display = 'none';
}

function validateVehicleForm(make, model, year, plateNumber, pricePerDay) {
    let maxYear = new Date().getFullYear() + 1;

    if (make == '') {
        return 'Please enter the make.';
    }
    if (model == '') {
        return 'Please enter the model.';
    }
    if (!/^[0-9]{4}$/.test(year) || year < 1990 || year > maxYear) {
        return 'Year must be between 1990 and ' + maxYear + '.';
    }
    if (plateNumber == '') {
        return 'Please enter the plate number.';
    }
    if (pricePerDay == '' || Number(pricePerDay) <= 0) {
        return 'Price per day must be a number greater than 0.';
    }
    return '';
}

vehicleForm.addEventListener('submit', function (event) {
    event.preventDefault();
    hideMessage('formMessage');

    let vehicleId = document.getElementById('vehicleId').value;
    let make = document.getElementById('make').value.trim();
    let model = document.getElementById('model').value.trim();
    let year = document.getElementById('year').value.trim();
    let plateNumber = document.getElementById('plateNumber').value.trim();
    let pricePerDay = document.getElementById('pricePerDay').value.trim();

    let error = validateVehicleForm(make, model, year, plateNumber, pricePerDay);
    if (error != '') {
        showMessage('formMessage', error, 'danger');
        return;
    }

    let url = '../backend/vehicles/create_vehicle.php';
    if (vehicleId != '') {
        url = '../backend/vehicles/update_vehicle.php';
    }

    let saveButton = document.getElementById('saveButton');
    saveButton.disabled = true;

    fetch(url, {
        method: 'POST',
        body: new FormData(vehicleForm)
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            saveButton.disabled = false;

            if (data.success) {
                closeForm();
                showMessage('message', data.message, 'success');
                loadVehicles();
            } else {
                showMessage('formMessage', data.message, 'danger');
            }
        })
        .catch(function () {
            saveButton.disabled = false;
            showMessage('formMessage', 'Could not connect to the server.', 'danger');
        });
});

function deleteVehicle(vehicle) {
    let question = 'Delete ' + vehicle.make + ' ' + vehicle.model + ' (' + vehicle.plate_number + ')? This cannot be undone.';

    if (!confirm(question)) {
        return;
    }

    let formData = new FormData();
    formData.append('vehicle_id', vehicle.vehicle_id);

    fetch('../backend/vehicles/delete_vehicle.php', {
        method: 'POST',
        body: formData
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                closeForm();
                showMessage('message', data.message, 'success');
                loadVehicles();
            } else {
                showMessage('message', data.message, 'danger');
            }
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
        });
}

document.getElementById('search').addEventListener('input', showVehicles);
document.getElementById('typeFilter').addEventListener('change', showVehicles);
document.getElementById('statusFilter').addEventListener('change', showVehicles);
document.getElementById('maxPrice').addEventListener('input', showVehicles);
