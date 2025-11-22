<?php
// FILE: /app/views/tickets/create.php
?>
<div class="page-header">
    <h1 class="page-title">Create New Ticket</h1>
</div>

<div class="card">
    <div class="card-body">
        <form action="/tickets" method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">

            <div class="form-group">
                <label for="contact_id" class="form-label required">Contact</label>
                <select id="contact_id" name="contact_id" class="form-control" required>
                    <option value="">Select a contact...</option>
                    <?php foreach ($contacts as $contact): ?>
                    <option value="<?php echo $contact['id']; ?>">
                        <?php echo View::escape($contact['first_name'] . ' ' . $contact['last_name'] . ' (' . $contact['email'] . ')'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Can't find the contact? <a href="/contacts/create">Create a new contact</a></small>
            </div>

            <div class="form-group">
                <label for="subject" class="form-label required">Subject</label>
                <input type="text" id="subject" name="subject" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="description" class="form-label required">Description</label>
                <textarea id="description" name="description" class="form-control" rows="6" required></textarea>
            </div>

            <div class="form-group">
                <label for="department_id" class="form-label">Department</label>
                <select id="department_id" name="department_id" class="form-control">
                    <option value="">None</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>"><?php echo View::escape($dept['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="priority" class="form-label">Priority</label>
                <select id="priority" name="priority" class="form-control">
                    <option value="low">Low</option>
                    <option value="normal" selected>Normal</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Tags (optional)</label>
                <div>
                    <?php foreach ($tags as $tag): ?>
                    <label style="display: inline-block; margin-right: 1rem;">
                        <input type="checkbox" name="tag_ids[]" value="<?php echo $tag['id']; ?>">
                        <?php echo View::escape($tag['name']); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create Ticket</button>
                <a href="/tickets" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
