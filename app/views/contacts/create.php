<?php
// FILE: /app/views/contacts/create.php
?>
<div class="page-header">
    <h1 class="page-title">Create New Contact</h1>
</div>

<div class="card">
    <div class="card-body">
        <form action="/contacts" method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">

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
                <label for="phone" class="form-label">Phone</label>
                <input type="text" id="phone" name="phone" class="form-control">
            </div>

            <div class="form-group">
                <label for="company" class="form-label">Company</label>
                <input type="text" id="company" name="company" class="form-control">
            </div>

            <div class="form-group">
                <label for="notes" class="form-label">Notes</label>
                <textarea id="notes" name="notes" class="form-control" rows="4"></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create Contact</button>
                <a href="/contacts" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
