
<?php
/**
 * =========================================================
 * MOODIFY - USER REGISTRATION
 * File: register.php
 * =========================================================
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

// Redirect already authenticated users
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(url('admin/index.php'));
    }

    redirect(url('dashboard.php'));
}

$pageTitle = 'Create Your MOODIFY Account';

$error = '';

$username = '';
$fullName = '';
$email = '';


// =========================================================
// PROCESS REGISTRATION FORM
// =========================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {

        $error = 'Your session has expired. Please refresh the page and try again.';

    } else {

        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $termsAccepted = isset($_POST['terms']);


        // Check required fields
        if (
            $username === '' ||
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {

            $error = 'Please complete all the required fields.';

        } elseif (!$termsAccepted) {

            $error = 'Please accept the terms and conditions to continue.';

        } elseif ($password !== $confirmPassword) {

            $error = 'Your passwords do not match. Please try again.';

        } else {

            // Register user through the authentication system
            $result = registerUser(
                $username,
                $fullName,
                $email,
                $password
            );

            if (!empty($result['success'])) {

                setFlash(
                    'success',
                    'Your account has been created successfully. You can now log in.'
                );

                redirect(url('login.php'));

            } else {

                $error = $result['message'] ?? 'Registration failed. Please try again.';
            }
        }
    }
}


// =========================================================
// LOAD PAGE
// =========================================================

require_once __DIR__ . '/includes/header.php';

?>

<?php showFlash(); ?>


<!-- =====================================================
     REGISTRATION SECTION
===================================================== -->

<section class="auth-section">
    <div class="container">

        <div class="row justify-content-center align-items-center">

            <div class="col-lg-6 col-md-8">

                <div class="auth-card">

                    <!-- Heading -->

                    <div class="auth-heading text-center">

                        <div class="auth-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>

                        <h1>Create Your Account</h1>

                        <p>
                            Join MOODIFY and make inspiration part
                            of your everyday life.
                        </p>

                    </div>


                    <!-- Error message -->

                    <?php if ($error !== ''): ?>

                        <div class="alert alert-danger" role="alert">

                            <i class="fas fa-exclamation-circle me-2"></i>

                            <?= e($error) ?>

                        </div>

                    <?php endif; ?>


                    <!-- Registration form -->

                    <form
                        method="POST"
                        action="<?= e(url('register.php')) ?>"
                        id="registerForm"
                    >

                        <?= csrfField() ?>


                        <!-- Username -->

                        <div class="mb-3">

                            <label for="username" class="form-label">
                                Username
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="fas fa-user"></i>
                                </span>

                                <input
                                    type="text"
                                    name="username"
                                    id="username"
                                    class="form-control"
                                    placeholder="Choose a username"
                                    value="<?= e($username) ?>"
                                    minlength="3"
                                    maxlength="50"
                                    pattern="[A-Za-z0-9_]+"
                                    title="Use only letters, numbers, and underscores."
                                    autocomplete="username"
                                    required
                                >

                            </div>

                            <small class="form-text text-muted">
                                Use letters, numbers, and underscores only.
                            </small>

                        </div>


                        <!-- Full name -->

                        <div class="mb-3">

                            <label for="full_name" class="form-label">
                                Full Name
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="fas fa-id-card"></i>
                                </span>

                                <input
                                    type="text"
                                    name="full_name"
                                    id="full_name"
                                    class="form-control"
                                    placeholder="Enter your full name"
                                    value="<?= e($fullName) ?>"
                                    maxlength="120"
                                    autocomplete="name"
                                    required
                                >

                            </div>

                        </div>


                        <!-- Email -->

                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email Address
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="fas fa-envelope"></i>
                                </span>

                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    class="form-control"
                                    placeholder="Enter your email address"
                                    value="<?= e($email) ?>"
                                    maxlength="150"
                                    autocomplete="email"
                                    required
                                >

                            </div>

                        </div>


                        <!-- Password -->

                        <div class="mb-3">

                            <label for="password" class="form-label">
                                Password
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>

                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    class="form-control"
                                    placeholder="Create a password"
                                    minlength="<?= (int) PASSWORD_MIN_LENGTH ?>"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="input-group-text"
                                    data-toggle-password="password"
                                    aria-label="Show or hide password"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>

                            </div>

                            <small class="form-text text-muted">
                                Your password must contain at least
                                <?= (int) PASSWORD_MIN_LENGTH ?> characters.
                            </small>

                        </div>


                        <!-- Confirm password -->

                        <div class="mb-3">

                            <label for="confirm_password" class="form-label">
                                Confirm Password
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>

                                <input
                                    type="password"
                                    name="confirm_password"
                                    id="confirm_password"
                                    class="form-control"
                                    placeholder="Enter your password again"
                                    minlength="<?= (int) PASSWORD_MIN_LENGTH ?>"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="input-group-text"
                                    data-toggle-password="confirm_password"
                                    aria-label="Show or hide password"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>

                            </div>

                        </div>


                        <!-- Terms and conditions -->

                        <div class="form-check mb-4">

                            <input
                                type="checkbox"
                                name="terms"
                                id="terms"
                                class="form-check-input"
                                value="1"
                                <?= isset($_POST['terms']) ? 'checked' : '' ?>
                                required
                            >

                            <label class="form-check-label" for="terms">

                                I agree to use MOODIFY responsibly
                                and respect its terms and conditions.

                            </label>

                        </div>


                        <!-- Submit button -->

                        <button
                            type="submit"
                            class="btn btn-primary btn-lg w-100"
                        >

                            <i class="fas fa-user-plus me-2"></i>

                            Create Account

                        </button>

                    </form>


                    <!-- Login link -->

                    <div class="auth-footer text-center mt-4">

                        <p>
                            Already have an account?

                            <a href="<?= e(url('login.php')) ?>">
                                Sign In
                            </a>
                        </p>

                    </div>


                    <!-- Homepage link -->

                    <div class="text-center mt-3">

                        <a
                            href="<?= e(url('index.php')) ?>"
                            class="back-home-link"
                        >

                            <i class="fas fa-arrow-left me-2"></i>

                            Back to Homepage

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>
</section>


<?php
require_once __DIR__ . '/includes/footer.php';
?>
