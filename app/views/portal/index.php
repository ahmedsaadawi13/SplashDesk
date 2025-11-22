<?php
// FILE: /app/views/portal/index.php
?>
<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><?php echo View::escape($tenant['company_name']); ?> - Submit a Support Request</h2>
    </div>
    <div class="card-body">
        <form action="/portal/submit" method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
            <input type="hidden" name="tenant_id" value="<?php echo $tenant['id']; ?>">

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
                <small class="text-muted">We'll use this to contact you about your request</small>
            </div>

            <?php if (!empty($departments)): ?>
            <div class="form-group">
                <label for="department_id" class="form-label">Department</label>
                <select id="department_id" name="department_id" class="form-control">
                    <option value="">General Support</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>"><?php echo View::escape($dept['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="subject" class="form-label required">Subject</label>
                <input type="text" id="subject" name="subject" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="description" class="form-label required">Description</label>
                <textarea id="description" name="description" class="form-control" rows="6" required
                          placeholder="Please describe your issue in detail..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-full">Submit Request</button>
        </form>
    </div>
</div>
