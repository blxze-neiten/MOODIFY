
<?php
/**
 * =========================================================
 * MOODIFY - SHARED HEADER
 * File: includes/header.php
 * =========================================================
 */

require_once __DIR__ . '/functions.php';

// Page title
$pageTitle = $pageTitle ?? APP_NAME;

// Current logged-in user
$headerUser = isLoggedIn() ? currentUser() : null;

// Current theme
$headerTheme = $headerUser
    ? currentTheme()
    : DEFAULT_THEME;

if (!in_array($headerTheme, ['light', 'dark', 'system'], true)) {
    $headerTheme = DEFAULT_THEME;
}

// Current page
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

// Navigation active-state helper
if (!function_exists('navActive')) {
    function navActive($file, $currentPage)
    {
        return $file === $currentPage ? 'active' : '';
    }
}

// User display name
$displayName = '';

if ($headerUser) {
    $displayName = $headerUser['full_name']
        ?: $headerUser['username'];
}

?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($headerTheme) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="MOODIFY - Your daily dose of inspiration. Discover motivational quotes based on your mood and feelings.">

    <meta name="author" content="MOODIFY">

    <meta name="theme-color" content="#6c4ab6">

    <!-- CSRF token for secure AJAX requests -->
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">

    <!-- Base URL -->
    <base href="<?= e(BASE_URL) ?>/">

    <title>
        <?= e($pageTitle) ?> | <?= e(APP_NAME) ?>
    </title>


    <!-- =================================================
         FAVICON
    ================================================== -->

    <link rel="icon"
          type="image/png"
          href="<?= e(url('assets/images/favicon.png')) ?>">


    <!-- =================================================
         GOOGLE FONTS
    ================================================== -->

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">


    <!-- =================================================
         BOOTSTRAP 5
    ================================================== -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- =================================================
         FONT AWESOME
    ================================================== -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">


    <!-- =================================================
         MOODIFY CUSTOM CSS
    ================================================== -->

    <link rel="stylesheet"
          href="<?= e(url('assets/css/style.css')) ?>">

</head>


<body>

<!-- =====================================================
     NAVIGATION BAR
===================================================== -->

<nav class="navbar navbar-expand-lg navbar-light moodify-navbar sticky-top">

    <div class="container">

        <!-- BRAND LOGO -->

        <a class="navbar-brand fw-bold"
           href="<?= e(url('index.php')) ?>">

            <span class="brand-icon">
                <i class="fas fa-brain"></i>
            </span>

            MOODIFY

        </a>


        <!-- MOBILE MENU BUTTON -->

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#moodifyNavbar"
            aria-controls="moodifyNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >

            <span class="navbar-toggler-icon"></span>

        </button>


        <!-- NAVIGATION LINKS -->

        <div class="collapse navbar-collapse" id="moodifyNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center">


                <!-- HOME -->

                <li class="nav-item">

                    <a
                        class="nav-link <?= e(navActive('index.php', $currentPage)) ?>"
                        href="<?= e(url('index.php')) ?>"
                    >

                        <i class="fas fa-home me-1"></i>
                        Home

                    </a>

                </li>


                <!-- EXPLORE QUOTES -->

                <li class="nav-item">

                    <a
                        class="nav-link <?= e(navActive('quotes.php', $currentPage)) ?>"
                        href="<?= e(url('quotes.php')) ?>"
                    >

                        <i class="fas fa-quote-right me-1"></i>
                        Explore Quotes

                    </a>

                </li>


                <!-- MOOD SELECTION -->

                <li class="nav-item">

                    <a
                        class="nav-link <?= e(navActive('mood.php', $currentPage)) ?>"
                        href="<?= e(url('mood.php')) ?>"
                    >

                        <i class="fas fa-heart me-1"></i>
                        My Mood

                    </a>

                </li>


                <?php if ($headerUser): ?>


                    <!-- USER DASHBOARD -->

                    <li class="nav-item">

                        <a
                            class="nav-link <?= e(navActive('dashboard.php', $currentPage)) ?>"
                            href="<?= e(url('dashboard.php')) ?>"
                        >

                            <i class="fas fa-tachometer-alt me-1"></i>
                            Dashboard

                        </a>

                    </li>


                    <!-- USER FAVORITES -->

                    <li class="nav-item">

                        <a
                            class="nav-link <?= e(navActive('favorites.php', $currentPage)) ?>"
                            href="<?= e(url('favorites.php')) ?>"
                            aria-label="My favorite quotes"
                            title="My Favorites"
                        >

                            <i class="fas fa-bookmark"></i>

                            <span class="d-lg-none ms-1">
                                My Favorites
                            </span>

                        </a>

                    </li>


                    <!-- ACCOUNT DROPDOWN -->

                    <li class="nav-item dropdown ms-lg-2">

                        <a
                            class="nav-link dropdown-toggle user-menu-link"
                            href="#"
                            id="userDropdown"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >

                            <i class="fas fa-user-circle me-1"></i>

                            <?= e($displayName) ?>

                        </a>


                        <ul
                            class="dropdown-menu dropdown-menu-end"
                            aria-labelledby="userDropdown"
                        >


                            <!-- ACCOUNT DETAILS -->

                            <li>

                                <span class="dropdown-item-text">

                                    <strong>
                                        <?= e($displayName) ?>
                                    </strong>

                                    <br>

                                    <small class="text-muted">
                                        <?= e($headerUser['email']) ?>
                                    </small>

                                </span>

                            </li>


                            <li>
                                <hr class="dropdown-divider">
                            </li>


                            <!-- DASHBOARD -->

                            <li>

                                <a
                                    class="dropdown-item"
                                    href="<?= e(url('dashboard.php')) ?>"
                                >

                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Dashboard

                                </a>

                            </li>


                            <!-- FAVORITES -->

                            <li>

                                <a
                                    class="dropdown-item"
                                    href="<?= e(url('favorites.php')) ?>"
                                >

                                    <i class="fas fa-bookmark me-2"></i>
                                    My Favorites

                                </a>

                            </li>


                            <!-- MOOD HISTORY -->

                            <li>

                                <a
                                    class="dropdown-item"
                                    href="<?= e(url('mood-history.php')) ?>"
                                >

                                    <i class="fas fa-history me-2"></i>
                                    Mood History

                                </a>

                            </li>


                            <?php if (isAdmin()): ?>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <!-- ADMIN DASHBOARD -->

                                <li>

                                    <a
                                        class="dropdown-item"
                                        href="<?= e(url('admin/index.php')) ?>"
                                    >

                                        <i class="fas fa-user-shield me-2"></i>
                                        Admin Dashboard

                                    </a>

                                </li>

                            <?php endif; ?>


                            <li>
                                <hr class="dropdown-divider">
                            </li>


                            <!-- SECURE LOGOUT FORM -->

                            <li>

                                <form
                                    method="POST"
                                    action="<?= e(url('logout.php')) ?>"
                                    class="d-inline"
                                >

                                    <?= csrfField() ?>

                                    <button
                                        type="submit"
                                        class="dropdown-item"
                                    >

                                        <i class="fas fa-sign-out-alt me-2"></i>

                                        Logout

                                    </button>

                                </form>

                            </li>

                        </ul>

                    </li>


                <?php else: ?>


                    <!-- LOGIN -->

                    <li class="nav-item">

                        <a
                            class="nav-link <?= e(navActive('login.php', $currentPage)) ?>"
                            href="<?= e(url('login.php')) ?>"
                        >

                            <i class="fas fa-sign-in-alt me-1"></i>
                            Login

                        </a>

                    </li>


                    <!-- REGISTER -->

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-primary btn-sm px-3"
                            href="<?= e(url('register.php')) ?>"
                        >

                            <i class="fas fa-user-plus me-1"></i>
                            Get Started

                        </a>

                    </li>


                <?php endif; ?>


            </ul>

        </div>

    </div>

</nav>


<!-- =====================================================
     MAIN CONTENT START
     Closed by includes/footer.php
===================================================== -->

<main class="moodify-main">
