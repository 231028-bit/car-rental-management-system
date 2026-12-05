let allUsers = [];
let loggedInUser = null;
let userForm = document.getElementById('userForm');

checkLogin(startPage);

function startPage(user) {
    if (user.role != 'Administrator') {
        window.location.href = 'profile.html';
        return;
    }

    loggedInUser = user;
    loadUsers();
}

function loadUsers() {
    fetch('../backend/users/get_users.php')
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                allUsers = data.users;
                showUsers();
            } else {
                showMessage('message', data.message, 'danger');
            }
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
        });
}

function showUsers() {
    let search = document.getElementById('search').value.trim().toLowerCase();
    let roleFilter = document.getElementById('roleFilter').value;
    let statusFilter = document.getElementById('statusFilter').value;

    let table = document.getElementById('usersTable');
    table.innerHTML = '';
    let count = 0;

    for (let i = 0; i < allUsers.length; i++) {
        let user = allUsers[i];
        let text = (user.name + ' ' + user.email + ' ' + user.phone).toLowerCase();

        if (search != '' && text.indexOf(search) == -1) {
            continue;
        }
        if (roleFilter != '' && user.role != roleFilter) {
            continue;
        }
        if (statusFilter != '' && user.is_active != statusFilter) {
            continue;
        }

        addUserRow(table, user);
        count++;
    }

    document.getElementById('userCount').textContent = count + ' users';

    if (count == 0) {
        let row = table.insertRow();
        let cell = row.insertCell();
        cell.colSpan = 7;
        cell.className = 'text-center small-text';
        cell.textContent = 'No users found.';
    }
}

// textContent is used instead of innerHTML so user data cannot inject HTML.
function addUserRow(table, user) {
    let row = table.insertRow();
    if (user.is_active == 0) {
        row.className = 'inactive-row';
    }

    row.insertCell().textContent = user.user_id;

    let nameCell = row.insertCell();
    nameCell.textContent = user.name;
    if (user.user_id == loggedInUser.user_id) {
        nameCell.textContent = user.name + ' (you)';
    }

    row.insertCell().textContent = user.email;
    row.insertCell().textContent = user.phone;

    let roleLabel = document.createElement('span');
    roleLabel.className = 'label label-gray';
    roleLabel.textContent = user.role;
    row.insertCell().appendChild(roleLabel);

    let statusLabel = document.createElement('span');
    if (user.is_active == 1) {
        statusLabel.className = 'label label-blue';
        statusLabel.textContent = 'Active';
    } else {
        statusLabel.className = 'label label-red';
        statusLabel.textContent = 'Inactive';
    }
    row.insertCell().appendChild(statusLabel);

    let actionsCell = row.insertCell();
    actionsCell.className = 'text-nowrap';

    let editButton = document.createElement('button');
    editButton.className = 'btn btn-white btn-small me-1';
    editButton.textContent = 'Edit';
    editButton.addEventListener('click', function () {
        openEditForm(user);
    });
    actionsCell.appendChild(editButton);

    if (user.user_id != loggedInUser.user_id) {
        let statusButton = document.createElement('button');
        statusButton.className = 'btn btn-white btn-small';
        if (user.is_active == 1) {
            statusButton.textContent = 'Deactivate';
        } else {
            statusButton.textContent = 'Activate';
        }
        statusButton.addEventListener('click', function () {
            changeStatus(user);
        });
        actionsCell.appendChild(statusButton);
    }
}

function openAddForm() {
    userForm.reset();
    hideMessage('formMessage');
    document.getElementById('userId').value = '';
    document.getElementById('formTitle').textContent = 'Add user';
    document.getElementById('role').disabled = false;
    document.getElementById('passwordFields').style.display = 'flex';
    document.getElementById('userFormCard').style.display = 'block';
}

function openEditForm(user) {
    userForm.reset();
    hideMessage('formMessage');
    document.getElementById('formTitle').textContent = 'Edit user #' + user.user_id;
    document.getElementById('userId').value = user.user_id;
    document.getElementById('name').value = user.name;
    document.getElementById('email').value = user.email;
    document.getElementById('phone').value = user.phone;
    document.getElementById('role').value = user.role;
    document.getElementById('passwordFields').style.display = 'none';

    if (user.user_id == loggedInUser.user_id) {
        document.getElementById('role').disabled = true;
    } else {
        document.getElementById('role').disabled = false;
    }

    document.getElementById('userFormCard').style.display = 'block';
    window.scrollTo(0, 0);
}

function closeForm() {
    document.getElementById('userFormCard').style.display = 'none';
}

userForm.addEventListener('submit', function (event) {
    event.preventDefault();
    hideMessage('formMessage');

    let userId = document.getElementById('userId').value;
    let name = document.getElementById('name').value.trim();
    let email = document.getElementById('email').value.trim();
    let phone = document.getElementById('phone').value.trim();
    let password = document.getElementById('password').value;
    let confirmPassword = document.getElementById('confirmPassword').value;

    let error = validateUserForm(name, email, phone);

    if (error == '' && userId == '') {
        if (password.length < 8) {
            error = 'Password must be at least 8 characters.';
        } else if (password != confirmPassword) {
            error = 'Passwords do not match.';
        }
    }

    if (error != '') {
        showMessage('formMessage', error, 'danger');
        return;
    }

    let url = '../backend/users/create_user.php';
    if (userId != '') {
        url = '../backend/users/update_user.php';
    }

    let saveButton = document.getElementById('saveButton');
    saveButton.disabled = true;

    fetch(url, {
        method: 'POST',
        body: new FormData(userForm)
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            saveButton.disabled = false;

            if (data.success) {
                closeForm();
                showMessage('message', data.message, 'success');
                loadUsers();
            } else {
                showMessage('formMessage', data.message, 'danger');
            }
        })
        .catch(function () {
            saveButton.disabled = false;
            showMessage('formMessage', 'Could not connect to the server.', 'danger');
        });
});

function changeStatus(user) {
    let newStatus = 1;
    let question = 'Activate the account of ' + user.name + '?';

    if (user.is_active == 1) {
        newStatus = 0;
        question = 'Deactivate the account of ' + user.name + '? They will not be able to sign in.';
    }

    if (!confirm(question)) {
        return;
    }

    let formData = new FormData();
    formData.append('user_id', user.user_id);
    formData.append('is_active', newStatus);

    fetch('../backend/users/update_status.php', {
        method: 'POST',
        body: formData
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                showMessage('message', data.message, 'success');
                loadUsers();
            } else {
                showMessage('message', data.message, 'danger');
            }
        })
        .catch(function () {
            showMessage('message', 'Could not connect to the server.', 'danger');
        });
}

document.getElementById('search').addEventListener('input', showUsers);
document.getElementById('roleFilter').addEventListener('change', showUsers);
document.getElementById('statusFilter').addEventListener('change', showUsers);
