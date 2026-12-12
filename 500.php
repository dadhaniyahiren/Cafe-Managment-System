<?php
/**
 * 500 Internal Server Error
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/auth/Auth.php';
require_once __DIR__ . '/includes/helpers/utils.php';

$auth = new Auth();
$isLoggedIn = $auth->isLoggedIn();

if ($isLoggedIn) {
    $pageTitle = "500 Internal Server Error";
    include __DIR__ . '/includes/layouts/header.php';
    ?>
    <div class="container-fluid px-4 py-5 text-center">
        <div class="py-5">
            <i class="fas fa-server fa-5x text-danger mb-4"></i>
            <h1 class="display-5 fw-bold text-dark">500 - Server Error</h1>
            <div class="col-lg-6 mx-auto">
                <p class="lead mb-4 text-secondary">Something went wrong on our server. We are looking into the issue. Please try reloading the page or return to the main dashboard.</p>
                <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                    <a href="<?php echo BASE_URL; ?>/dashboard/index.php" class="btn btn-primary btn-lg px-4 gap-3">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/includes/layouts/footer.php';
} else {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>500 - Server Error</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Outfit', sans-serif;
                background-color: #f8fafc;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
            }
        </style>
    </head>
    <body class="bg-light">
        <div class="container text-center py-5">
            <i class="fas fa-exclamation-triangle fa-5x text-danger mb-4"></i>
            <h1 class="display-1 fw-bold text-dark">500</h1>
            <h2>Oops! Server Spill</h2>
            <p class="lead text-secondary mb-4">An internal server error occurred. Please try again later.</p>
            <a href="login.php" class="btn btn-primary btn-lg px-4">Back to Login</a>
        </div>
    </body>
    </html>
    <?php
}
?>
