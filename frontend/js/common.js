function showMessage(elementId, text, type) {
    let box = document.getElementById(elementId);
    box.className = 'alert alert-' + type;
    box.textContent = text;
}

function hideMessage(elementId) {
    let box = document.getElementById(elementId);
    box.className = '';
    box.textContent = '';
}

function togglePassword(inputId, button) {
    let input = document.getElementById(inputId);

    if (input.type == 'password') {
        input.type = 'text';
        button.textContent = 'Hide';
    } else {
        input.type = 'password';
        button.textContent = 'Show';
    }
}

function validateUserForm(name, email, phone) {
    let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    let phonePattern = /^[0-9+]{7,15}$/;

    if (name == '') {
        return 'Please enter the full name.';
    }
    if (!emailPattern.test(email)) {
        return 'Please enter a valid email address.';
    }
    if (!phonePattern.test(phone)) {
        return 'Phone number must be 7 to 15 digits.';
    }
    return '';
}

function checkLogin(pageFunction) {
    fetch('../backend/auth/check_session.php')
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (!data.success) {
                window.location.href = 'login.html';
                return;
            }

            let user = data.user;
            document.getElementById('userLabel').textContent = user.role + ' / ' + user.name;

            if (user.role == 'Administrator') {
                document.getElementById('usersLink').style.display = 'inline';
            }

            let menu = document.getElementById('usersLink');

            if (!document.getElementById('reservationLink')) {
                if (user.role == 'Customer') {
                    menu.insertAdjacentHTML('beforebegin',
                        '<a id="reservationLink" class="header-link" href="../reservations/find-car.html">Find a car</a> ' +
                        '<a class="header-link" href="../reservations/my-bookings.html">My bookings</a> ');
                } else {
                    menu.insertAdjacentHTML('beforebegin',
                        '<a id="reservationLink" class="header-link" href="../reservations/rental-desk.html">Reservations</a> ');
                }
            }

            pageFunction(user);
        })
        .catch(function (error) {
            console.error(error);
            alert('Could not connect to the server.');
        });
}
