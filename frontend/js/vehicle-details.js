checkLogin(loadVehicle);

function loadVehicle() {
    let params = new URLSearchParams(window.location.search);
    let vehicleId = params.get('id');

    if (!vehicleId) {
        showMessage('message', 'No vehicle was selected.', 'danger');
        return;
    }

    fetch('../backend/vehicles/get_vehicle.php?vehicle_id=' + encodeURIComponent(vehicleId))
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                showVehicle(data.vehicle);
            } else {
                showMessage('message', data.message, 'danger');
            }
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
        });
}

function showVehicle(vehicle) {
    document.title = vehicle.make + ' ' + vehicle.model + ' | Rental Desk';
    document.getElementById('vehicleName').textContent = vehicle.make + ' ' + vehicle.model + ' ' + vehicle.year;
    document.getElementById('vehicleSubtitle').textContent = vehicle.car_type + ' · $' + vehicle.price_per_day + ' per day';

    document.getElementById('make').textContent = vehicle.make;
    document.getElementById('model').textContent = vehicle.model;
    document.getElementById('year').textContent = vehicle.year;
    document.getElementById('plateNumber').textContent = vehicle.plate_number;
    document.getElementById('carType').textContent = vehicle.car_type;
    document.getElementById('pricePerDay').textContent = '$' + vehicle.price_per_day;

    let status = document.getElementById('status');
    status.textContent = vehicle.status;
    if (vehicle.status == 'Available') {
        status.className = 'label label-blue';
    } else if (vehicle.status == 'Maintenance') {
        status.className = 'label label-gray';
    } else {
        status.className = 'label label-red';
    }

    document.getElementById('detailsBox').style.display = 'block';
}
