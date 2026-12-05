let loginForm = document.getElementById('loginForm');
let loginButton = document.getElementById('loginButton');

loginForm.addEventListener('submit', function (event) {
    event.preventDefault();
    hideMessage('message');

    let email = document.getElementById('email').value.trim();
    let password = document.getElementById('password').value;

    if (email == '' || password == '') {
        showMessage('message', 'Please enter your email and password.', 'danger');
        return;
    }

    loginButton.disabled = true;
    loginButton.textContent = 'Signing in...';

    fetch('../backend/auth/login.php', {
        method: 'POST',
        body: new FormData(loginForm)
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                showMessage('message', data.message, 'danger');
                loginButton.disabled = false;
                loginButton.textContent = 'Sign in';
            }
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
            loginButton.disabled = false;
            loginButton.textContent = 'Sign in';
        });
});
