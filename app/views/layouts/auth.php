<?php
// FILE: /app/views/layouts/auth.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SplashDesk - Login</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">SplashDesk</div>

            <?php
            // Display flash messages
            $flash = null;
            if (isset($_SESSION['flash'])) {
                $flash = $_SESSION['flash'];
                unset($_SESSION['flash']);
            }

            if ($flash):
            ?>
                <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'error' : $flash['type']; ?>">
                    <?php echo View::escape($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php echo $content; ?>
        </div>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
