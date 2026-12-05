let registerForm = document.getElementById('registerForm');
let registerButton = document.getElementById('registerButton');

registerForm.addEventListener('submit', function (event) {
    event.preventDefault();
    hideMessage('message');

    let name = document.getElementById('name').value.trim();
    let email = document.getElementById('email').value.trim();
    let phone = document.getElementById('phone').value.trim();
    let password = document.getElementById('password').value;
    let confirmPassword = document.getElementById('confirmPassword').value;

    let error = validateUserForm(name, email, phone);
    if (error == '' && password.length < 8) {
        error = 'Password must be at least 8 characters.';
    }
    if (error == '' && password != confirmPassword) {
        error = 'Passwords do not match.';
    }
    if (error != '') {
        showMessage('message', error, 'danger');
        return;
    }

    registerButton.disabled = true;
    registerButton.textContent = 'Creating account...';

    fetch('../backend/auth/register.php', {
        method: 'POST',
        body: new FormData(registerForm)
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                showMessage('message', data.message, 'success');
                registerForm.reset();
            } else {
                showMessage('message', data.message, 'danger');
            }
            registerButton.disabled = false;
            registerButton.textContent = 'Create account';
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
            registerButton.disabled = false;
            registerButton.textContent = 'Create account';
        });
});
