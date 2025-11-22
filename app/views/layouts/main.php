<?php
// FILE: /app/views/layouts/main.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SplashDesk - Support Ticket System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container-fluid">
            <div class="header-content">
                <a href="/dashboard" class="logo">SplashDesk</a>

                <?php if ($currentUser): ?>
                <nav>
                    <ul class="nav">
                        <li><a href="/dashboard">Dashboard</a></li>
                        <li><a href="/tickets">Tickets</a></li>
                        <li><a href="/contacts">Contacts</a></li>
                    </ul>
                </nav>

                <div class="user-menu">
                    <span class="user-name"><?php echo View::escape($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></span>
                    <span class="text-muted">|</span>
                    <a href="/logout">Logout</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="app-layout">
        <?php if ($currentUser): ?>
        <aside class="sidebar">
            <ul class="sidebar-nav">
                <li><a href="/dashboard">Dashboard</a></li>
                <li><a href="/tickets">All Tickets</a></li>
                <li><a href="/tickets?assigned_to=<?php echo $currentUser['id']; ?>">My Tickets</a></li>
                <li><a href="/tickets?status=new">New Tickets</a></li>
                <li><a href="/tickets?status=open">Open Tickets</a></li>
                <li><a href="/contacts">Contacts</a></li>
            </ul>
        </aside>
        <?php endif; ?>

        <main class="main-content">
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
        </main>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
