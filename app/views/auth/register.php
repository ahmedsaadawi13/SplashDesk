<?php
// FILE: /app/views/auth/register.php
?>
<h2 class="text-center mb-3">Create Your Account</h2>

<form action="/register" method="POST" data-validate>
    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">

    <div class="form-group">
        <label for="company_name" class="form-label required">Company Name</label>
        <input type="text" id="company_name" name="company_name" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="subdomain" class="form-label required">Subdomain</label>
        <input type="text" id="subdomain" name="subdomain" class="form-control" placeholder="yourcompany" required>
        <small class="text-muted">Your company URL will be: yourcompany.splashdesk.com</small>
    </div>

    <div class="form-group">
        <label for="first_name" class="form-label required">First Name</label>
        <input type="text" id="first_name" name="first_name" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="last_name" class="form-label required">Last Name</label>
        <input type="text" id="last_name" name="last_name" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="email" class="form-label required">Email</label>
        <input type="email" id="email" name="email" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="password" class="form-label required">Password</label>
        <input type="password" id="password" name="password" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="confirm_password" class="form-label required">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
    </div>

    <button type="submit" class="btn btn-primary w-full">Create Account</button>
</form>

<p class="text-center mt-3 text-small">
    Already have an account? <a href="/login">Login here</a>
</p>
