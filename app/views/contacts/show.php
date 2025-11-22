<?php
// FILE: /app/views/contacts/show.php
?>
<div class="page-header">
    <div class="d-flex justify-between align-center">
        <h1 class="page-title"><?php echo View::escape($contact['first_name'] . ' ' . $contact['last_name']); ?></h1>
        <div class="d-flex gap-1">
            <a href="/contacts/<?php echo $contact['id']; ?>/edit" class="btn btn-secondary">Edit</a>
            <a href="/contacts" class="btn btn-secondary">Back to Contacts</a>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem;">
    <!-- Contact Info -->
    <div>
        <div class="card">
            <div class="card-header">Contact Information</div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label">Email</label>
                    <div><?php echo View::escape($contact['email']); ?></div>
                </div>

                <?php if ($contact['phone']): ?>
                <div class="mb-2">
                    <label class="form-label">Phone</label>
                    <div><?php echo View::escape($contact['phone']); ?></div>
                </div>
                <?php endif; ?>

                <?php if ($contact['company']): ?>
                <div class="mb-2">
                    <label class="form-label">Company</label>
                    <div><?php echo View::escape($contact['company']); ?></div>
                </div>
                <?php endif; ?>

                <?php if ($contact['notes']): ?>
                <div class="mb-2">
                    <label class="form-label">Notes</label>
                    <div><?php echo nl2br(View::escape($contact['notes'])); ?></div>
                </div>
                <?php endif; ?>

                <div class="mb-2">
                    <label class="form-label">Created</label>
                    <div><?php echo View::formatDate($contact['created_at']); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tickets -->
    <div>
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-between align-center">
                    <span>Tickets (<?php echo count($tickets); ?>)</span>
                    <a href="/tickets/create" class="btn btn-sm btn-primary">Create Ticket</a>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($tickets)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td>
                                <a href="/tickets/<?php echo $ticket['id']; ?>">
                                    <?php echo View::escape($ticket['ticket_number']); ?>
                                </a>
                            </td>
                            <td><?php echo View::escape($ticket['subject']); ?></td>
                            <td><span class="badge badge-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                            <td><span class="badge badge-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                            <td><?php echo View::timeAgo($ticket['created_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="text-muted text-center">No tickets yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
