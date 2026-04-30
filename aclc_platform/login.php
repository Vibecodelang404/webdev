<?php
session_start();

// Redirect if already logged in based on their role
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: index.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACLC Portal Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-page">

    <div class="card shadow-lg login-card">
        <div class="brand-header">
            <h3 class="mb-1 fw-bold"><i class="bi bi-building me-2"></i>ACLC PLATFORM</h3>
            <small id="formSubtitle" class="opacity-75">School Portal</small>
        </div>
        <div class="card-body p-4">

            <div id="loginFormContainer">
                <form method="POST" action="api/auth.php" id="loginForm">
                    <input type="hidden" name="action" value="login">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">
                            <i class="bi bi-person-fill me-1"></i>USN (Student Number)
                        </label>
                        <input type="text" name="username" class="form-control" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-muted small fw-bold">
                            <i class="bi bi-lock-fill me-1"></i>Password
                        </label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Access Portal
                    </button>
                </form>
                <div class="text-center">
                    <span class="text-muted small">Don't have account? </span>
                    <button type="button" class="btn btn-link p-0 small fw-bold text-decoration-none" onclick="toggleForms()">Sign up here</button>
                </div>
            </div>

            <div id="registerFormContainer" class="d-none">
                <form method="POST" action="api/auth.php" id="registerForm">
                    <input type="hidden" name="action" value="register">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="bi bi-person-badge-fill me-1"></i>USN</label>
                        <input type="text" name="reg_usn" class="form-control" placeholder="e.g 1900123123" required maxlength="11" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'')">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold"><i class="bi bi-person-vcard me-1"></i>First Name</label>
                            <input type="text" name="reg_firstname" class="form-control" placeholder="First Name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold"><i class="bi bi-person-vcard-fill me-1"></i>Last Name</label>
                            <input type="text" name="reg_lastname" class="form-control" placeholder="Last Name" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="bi bi-envelope-fill me-1"></i>Email</label>
                        <input type="email" name="reg_email" class="form-control" placeholder="Email address..." required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold"><i class="bi bi-mortarboard-fill me-1"></i>Year Level</label>
                            <select name="reg_year" class="form-select" required>
                                <option value="" disabled selected>Select Year</option>
                                <option value="Grade 11">Grade 11</option>
                                <option value="Grade 12">Grade 12</option>
                                <option value="1st Year">1st Year</option>
                                <option value="2nd Year">2nd Year</option>
                                <option value="3rd Year">3rd Year</option>
                                <option value="4th Year">4th Year</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold"><i class="bi bi-diagram-3-fill me-1"></i>Section</label>
                            <input type="text" name="reg_section" class="form-control" placeholder="Section..." required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="bi bi-shield-lock-fill me-1"></i>Password</label>
                        <input type="password" name="reg_password" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-muted small fw-bold"><i class="bi bi-shield-check me-1"></i>Confirm Password</label>
                        <input type="password" name="reg_confirm" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-bold mb-3">
                        <i class="bi bi-person-plus-fill me-2"></i>Create Account
                    </button>
                </form>
                <div class="text-center">
                    <span class="text-muted small">Already have an account? </span>
                    <button type="button" class="btn btn-link p-0 small fw-bold text-decoration-none" onclick="toggleForms()">Login here</button>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle between Login and Sign Up forms
        function toggleForms() {
            const loginForm = document.getElementById('loginFormContainer');
            const registerForm = document.getElementById('registerFormContainer');
            const subtitle = document.getElementById('formSubtitle');

            if (loginForm.classList.contains('d-none')) {
                loginForm.classList.remove('d-none');
                registerForm.classList.add('d-none');
                subtitle.innerText = "School Portal";
            } else {
                loginForm.classList.add('d-none');
                registerForm.classList.remove('d-none');
                subtitle.innerText = "Student Registration";
            }
        }

        function showAuthError(message, keepRegisterOpen = false) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: message || 'Please try again.',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Try Again',
                heightAuto: false
            }).then(() => {
                if (keepRegisterOpen && document.getElementById('registerFormContainer').classList.contains('d-none')) {
                    toggleForms();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');

            if (loginForm) {
                loginForm.addEventListener('submit', function(event) {
                    event.preventDefault();
                    const formData = new FormData(loginForm);

                    fetch('api/auth.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                action: 'login',
                                username: formData.get('username'),
                                password: formData.get('password')
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (!data.success) {
                                showAuthError(data.message || 'Invalid USN or password.');
                                return;
                            }

                            const role = data.user?.role || 'student';
                            const redirectUrl = role === 'admin' ? 'admin.php' : 'index.php';
                            Swal.fire({
                                icon: 'success',
                                title: 'Welcome to the ACLC Platform!',
                                text: 'Authentication Successful',
                                showConfirmButton: false,
                                timer: 1500,
                                timerProgressBar: true,
                                allowOutsideClick: false,
                                heightAuto: false
                            }).then(() => {
                                window.location.href = redirectUrl;
                            });
                        })
                        .catch(() => showAuthError('Unable to connect to the API.'));
                });
            }

            if (registerForm) {
                registerForm.addEventListener('submit', function(event) {
                    event.preventDefault();
                    const formData = new FormData(registerForm);

                    if (formData.get('reg_password') !== formData.get('reg_confirm')) {
                        showAuthError('Passwords do not match.', true);
                        return;
                    }

                    fetch('api/auth.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                action: 'register',
                                username: formData.get('reg_usn'),
                                first_name: formData.get('reg_firstname'),
                                last_name: formData.get('reg_lastname'),
                                email: formData.get('reg_email'),
                                year_level: formData.get('reg_year'),
                                section: formData.get('reg_section'),
                                password: formData.get('reg_password'),
                                confirm_password: formData.get('reg_confirm')
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (!data.success) {
                                showAuthError(data.message || 'Registration failed.', true);
                                return;
                            }

                            Swal.fire({
                                icon: 'success',
                                title: 'Registration Successful!',
                                text: 'Account created successfully! Please wait for admin approval before logging in.',
                                confirmButtonColor: '#003580',
                                confirmButtonText: 'Go to Login',
                                heightAuto: false
                            }).then(() => {
                                registerForm.reset();
                                if (document.getElementById('loginFormContainer').classList.contains('d-none')) {
                                    toggleForms();
                                }
                            });
                        })
                        .catch(() => showAuthError('Unable to connect to the API.', true));
                });
            }
        });
    </script>

</body>

</html>
