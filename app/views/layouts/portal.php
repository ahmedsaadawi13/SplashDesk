<?php
// FILE: /app/views/layouts/portal.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Portal - SplashDesk</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">SplashDesk Portal</div>
            </div>
        </div>
    </div>

    <div class="container" style="margin-top: 2rem;">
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

    <script src="/js/app.js"></script>
</body>
</html>
