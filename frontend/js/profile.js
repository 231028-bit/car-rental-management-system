let profileForm = document.getElementById('profileForm');
let passwordForm = document.getElementById('passwordForm');

checkLogin(showProfile);

function showProfile(user) {
    document.getElementById('avatar').textContent = user.name.charAt(0).toUpperCase();
    document.getElementById('summaryName').textContent = user.name;
    document.getElementById('summaryEmail').textContent = user.email + ' · ' + user.phone;
    document.getElementById('summaryRole').textContent = user.role;

    document.getElementById('name').value = user.name;
    document.getElementById('email').value = user.email;
    document.getElementById('phone').value = user.phone;
    document.getElementById('role').value = user.role;
}

profileForm.addEventListener('submit', function (event) {
    event.preventDefault();
    hideMessage('profileMessage');

    let name = document.getElementById('name').value.trim();
    let email = document.getElementById('email').value.trim();
    let phone = document.getElementById('phone').value.trim();

    let error = validateUserForm(name, email, phone);
    if (error != '') {
        showMessage('profileMessage', error, 'danger');
        return;
    }

    let saveButton = document.getElementById('saveButton');
    saveButton.disabled = true;

    fetch('../backend/profile/update_profile.php', {
        method: 'POST',
        body: new FormData(profileForm)
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            saveButton.disabled = false;

            if (data.success) {
                showMessage('profileMessage', data.message, 'success');
                checkLogin(showProfile);
            } else {
                showMessage('profileMessage', data.message, 'danger');
            }
        })
        .catch(function () {
            saveButton.disabled = false;
            showMessage('profileMessage', 'Could not connect to the server.', 'danger');
        });
});

passwordForm.addEventListener('submit', function (event) {
    event.preventDefault();
    hideMessage('passwordMessage');

    let currentPassword = document.getElementById('currentPassword').value;
    let newPassword = document.getElementById('newPassword').value;
    let confirmPassword = document.getElementById('confirmPassword').value;

    let error = '';
    if (currentPassword == '') {
        error = 'Please enter your current password.';
    } else if (newPassword.length < 8) {
        error = 'New password must be at least 8 characters.';
    } else if (newPassword != confirmPassword) {
        error = 'Passwords do not match.';
    }

    if (error != '') {
        showMessage('passwordMessage', error, 'danger');
        return;
    }

    let passwordButton = document.getElementById('passwordButton');
    passwordButton.disabled = true;

    fetch('../backend/profile/change_password.php', {
        method: 'POST',
        body: new FormData(passwordForm)
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            passwordButton.disabled = false;

            if (data.success) {
                showMessage('passwordMessage', data.message, 'success');
                passwordForm.reset();
            } else {
                showMessage('passwordMessage', data.message, 'danger');
            }
        })
        .catch(function () {
            passwordButton.disabled = false;
            showMessage('passwordMessage', 'Could not connect to the server.', 'danger');
        });
});
