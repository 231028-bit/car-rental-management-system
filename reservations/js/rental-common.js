let rentalUser = null;
let currentRentalPage = '';
const reservationApi = 'api/';

function rentalRequest(url, form) {
    let options = { cache: 'no-store' };
    if (form) {
        options.method = 'POST';
        options.headers = { 'X-Requested-With': 'XMLHttpRequest' };
        options.body = form;
    }
    return fetch(url, options)
        .catch(function () { throw new Error('Could not connect to Rental Desk. Please try again.'); })
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (!data.success) {
                throw new Error(data.message || 'The request could not be completed.');
            }
            return data;
        });
}

function rentalElement(tag, className, text) {
    let element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
}

function rentalMoney(amount) {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(amount);
}

function rentalDate(value) {
    return new Date(value + 'T12:00:00').toLocaleDateString('en-US', {
        month: 'short', day: 'numeric', year: 'numeric'
    });
}

function bookingNumber(id) {
    return 'BK-' + id;
}

function staffSession() {
    return rentalUser && (rentalUser.role == 'Employee' || rentalUser.role == 'Administrator');
}

function rentalBadge(status) {
    let colors = { Pending: 'label-pending', Confirmed: 'label-blue', Cancelled: 'label-gray', Completed: 'label-completed' };
    return rentalElement('span', 'label ' + (colors[status] || 'label-gray'), status);
}

function rentalLink(text, href, active) {
    let link = rentalElement('a', 'header-link', text);
    link.href = href;
    if (active) {
        link.setAttribute('aria-current', 'page');
    }
    return link;
}

function drawRentalNav() {
    let links = document.getElementById('rentalLinks');
    let account = document.getElementById('rentalAccount');
    links.replaceChildren();
    account.replaceChildren();

    if (rentalUser) {
        links.appendChild(rentalLink('Vehicles', '../frontend/vehicles.html', false));
    }

    if (staffSession()) {
        links.appendChild(rentalLink('Rentals', 'rental-desk.html', currentRentalPage == 'desk'));
    }

    links.appendChild(rentalLink('Find a car', 'find-car.html', currentRentalPage == 'find'));

    if (staffSession()) {
        if (rentalUser.role == 'Administrator') {
            links.appendChild(rentalLink('Users', '../frontend/user-management.html', false));
        }
    } else {
        links.appendChild(rentalLink('My bookings', 'my-bookings.html', currentRentalPage == 'history'));
    }
    if (rentalUser) {
        let profile = rentalLink(rentalUser.role + ' / ' + rentalUser.name, '../frontend/profile.html', false);
        profile.className = 'user-label';
        account.appendChild(profile);
        account.appendChild(rentalLink('Sign out', '../backend/auth/logout.php', false));
    } else {
        let signIn = rentalElement('button', 'header-link', 'Sign in');
        signIn.type = 'button';
        signIn.addEventListener('click', showRentalLogin);
        account.appendChild(signIn);
    }
}

function showRentalLogin() {
    hideMessage('signInMessage');
    let dialog = document.getElementById('rentalLogin');
    if (!dialog.open) {
        dialog.showModal();
    }
}

function startRentalPage(page, ready) {
    currentRentalPage = page;
    let dialog = document.createElement('dialog');
    dialog.id = 'rentalLogin';
    dialog.className = 'rental-dialog';
    dialog.setAttribute('aria-labelledby', 'signInHeading');
    // Only the form layout is static. User and vehicle values are added with textContent.
    dialog.innerHTML = `
        <h2 class="section-title" id="signInHeading">Sign in to Rental Desk</h2>
        <div id="signInMessage" role="status"></div>
        <form id="bookingLoginForm">
            <label class="form-label" for="bookingEmail">Email address</label>
            <input class="form-control mb-3" id="bookingEmail" type="email" name="email" autocomplete="username" required>
            <label class="form-label" for="bookingPassword">Password</label>
            <input class="form-control mb-3" id="bookingPassword" type="password" name="password" autocomplete="current-password" required>
            <div class="rental-buttons">
                <button class="btn btn-primary" type="submit">Sign in</button>
                <button class="btn btn-white" type="button" id="closeLogin">Close</button>
            </div>
        </form>
        <p class="small-text mt-3 mb-0">New customer? <a href="../frontend/register.html" target="_blank" rel="noopener">Create an account in a new tab</a>, then sign in here.</p>`;
    document.body.appendChild(dialog);
    document.getElementById('closeLogin').onclick = function () { dialog.close(); };
    document.getElementById('bookingLoginForm').onsubmit = function (event) {
        event.preventDefault();
        let button = this.querySelector('button[type=submit]');
        button.disabled = true;
        rentalRequest('../backend/auth/login.php', new FormData(this))
            .then(function () { window.location.reload(); })
            .catch(function (error) { showMessage('signInMessage', error.message, 'danger'); })
            .finally(function () { button.disabled = false; });
    };

    fetch('../backend/auth/check_session.php', { cache: 'no-store' })
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (!data.success && data.message != 'Please log in first.') {
                throw new Error(data.message);
            }
            rentalUser = data.success ? data.user : null;
            drawRentalNav();
            if (page == 'history' && staffSession()) {
                window.location.replace('rental-desk.html');
                return;
            }
            if (page == 'desk' && rentalUser && !staffSession()) {
                window.location.replace('my-bookings.html');
                return;
            }
            if (!rentalUser && page != 'find') {
                showMessage('message', 'Sign in to view reservations.', 'info');
                showRentalLogin();
                return;
            }
            ready();
        })
        .catch(function (error) { showMessage('message', error.message || 'Could not load your session.', 'danger'); });
}
