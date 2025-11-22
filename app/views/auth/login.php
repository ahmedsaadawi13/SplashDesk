<?php
// FILE: /app/views/auth/login.php
?>
<h2 class="text-center mb-3">Login to SplashDesk</h2>

<form action="/login" method="POST" data-validate>
    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">

    <div class="form-group">
        <label for="email" class="form-label required">Email</label>
        <input type="email" id="email" name="email" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="password" class="form-label required">Password</label>
        <input type="password" id="password" name="password" class="form-control" required>
    </div>

    <button type="submit" class="btn btn-primary w-full">Login</button>
</form>

<p class="text-center mt-3 text-small">
    Don't have an account? <a href="/register">Register here</a>
</p>

<div class="mt-3 text-small text-center text-muted">
    <p><strong>Demo Accounts:</strong></p>
    <p>Tenant Admin: admin@techcorp.example / password</p>
    <p>Platform Admin: admin@splashdesk.com / password</p>
</div>
