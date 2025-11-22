<?php
// FILE: /app/views/tickets/show.php
?>
<div class="page-header">
    <div class="d-flex justify-between align-center">
        <div>
            <h1 class="page-title">Ticket #<?php echo View::escape($ticket['ticket_number']); ?></h1>
            <p class="text-muted"><?php echo View::escape($ticket['subject']); ?></p>
        </div>
        <a href="/tickets" class="btn btn-secondary">Back to Tickets</a>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
    <!-- Main Content -->
    <div>
        <!-- Ticket Description -->
        <div class="card">
            <div class="card-header">
                <strong><?php echo View::escape($ticket['contact_first_name'] . ' ' . $ticket['contact_last_name']); ?></strong>
                <span class="text-muted">opened this ticket <?php echo View::timeAgo($ticket['created_at']); ?></span>
            </div>
            <div class="card-body">
                <p><?php echo nl2br(View::escape($ticket['description'])); ?></p>
            </div>
        </div>

        <!-- Messages / Timeline -->
        <?php if (!empty($messages)): ?>
        <div class="timeline mt-3">
            <?php foreach ($messages as $message): ?>
            <div class="timeline-item">
                <div class="timeline-message">
                    <div class="timeline-author">
                        <?php
                        if ($message['user_id']) {
                            echo View::escape($message['user_first_name'] . ' ' . $message['user_last_name']);
                            if ($message['type'] === 'internal_note') {
                                echo ' <span class="badge" style="background: #fbbf24; color: #78350f;">Internal Note</span>';
                            }
                        } else {
                            echo View::escape($message['contact_first_name'] . ' ' . $message['contact_last_name']);
                            echo ' <span class="text-muted">(Customer)</span>';
                        }
                        ?>
                    </div>
                    <p><?php echo nl2br(View::escape($message['body'])); ?></p>
                    <div class="timeline-date"><?php echo View::timeAgo($message['created_at']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Reply Form -->
        <div class="card mt-3">
            <div class="card-header">Add Reply</div>
            <div class="card-body">
                <form action="/tickets/<?php echo $ticket['id']; ?>/message" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                    <input type="hidden" id="message_type" name="type" value="reply">

                    <div class="form-group">
                        <textarea name="body" class="form-control" rows="5" required placeholder="Type your reply..."></textarea>
                    </div>

                    <div class="d-flex justify-between align-center">
                        <label>
                            <input type="checkbox" id="internal_note" name="internal_note_check">
                            Internal Note (not visible to customer)
                        </label>
                        <button type="submit" class="btn btn-primary">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div>
        <!-- Ticket Properties -->
        <div class="card">
            <div class="card-header">Ticket Properties</div>
            <div class="card-body">
                <!-- Status -->
                <form action="/tickets/<?php echo $ticket['id']; ?>/status" method="POST" class="mb-2">
                    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control" onchange="this.form.submit()">
                        <option value="new" <?php echo $ticket['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                        <option value="open" <?php echo $ticket['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
                        <option value="pending" <?php echo $ticket['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="resolved" <?php echo $ticket['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </form>

                <!-- Priority -->
                <form action="/tickets/<?php echo $ticket['id']; ?>/priority" method="POST" class="mb-2">
                    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-control" onchange="this.form.submit()">
                        <option value="low" <?php echo $ticket['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                        <option value="normal" <?php echo $ticket['priority'] === 'normal' ? 'selected' : ''; ?>>Normal</option>
                        <option value="high" <?php echo $ticket['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="urgent" <?php echo $ticket['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                    </select>
                </form>

                <!-- Assigned To -->
                <form action="/tickets/<?php echo $ticket['id']; ?>/assign" method="POST" class="mb-2">
                    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                    <label class="form-label">Assigned To</label>
                    <select name="assigned_to" class="form-control" onchange="this.form.submit()">
                        <option value="">Unassigned</option>
                        <?php foreach ($agents as $agent): ?>
                        <option value="<?php echo $agent['id']; ?>" <?php echo $ticket['assigned_to'] == $agent['id'] ? 'selected' : ''; ?>>
                            <?php echo View::escape($agent['first_name'] . ' ' . $agent['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <!-- Department -->
                <div class="mb-2">
                    <label class="form-label">Department</label>
                    <div><?php echo $ticket['department_name'] ? View::escape($ticket['department_name']) : 'None'; ?></div>
                </div>

                <!-- Source -->
                <div class="mb-2">
                    <label class="form-label">Source</label>
                    <div><?php echo ucfirst($ticket['source']); ?></div>
                </div>
            </div>
        </div>

        <!-- Contact Info -->
        <div class="card">
            <div class="card-header">Contact Information</div>
            <div class="card-body">
                <p>
                    <strong><?php echo View::escape($ticket['contact_first_name'] . ' ' . $ticket['contact_last_name']); ?></strong><br>
                    <?php echo View::escape($ticket['contact_email']); ?><br>
                    <?php if ($ticket['contact_phone']): ?>
                    <?php echo View::escape($ticket['contact_phone']); ?><br>
                    <?php endif; ?>
                    <?php if ($ticket['contact_company']): ?>
                    <?php echo View::escape($ticket['contact_company']); ?>
                    <?php endif; ?>
                </p>
                <a href="/contacts/<?php echo $ticket['contact_id']; ?>" class="btn btn-sm btn-secondary">View Contact</a>
            </div>
        </div>

        <!-- Tags -->
        <div class="card">
            <div class="card-header">Tags</div>
            <div class="card-body">
                <?php if (!empty($tags)): ?>
                <div class="mb-2">
                    <?php foreach ($tags as $tag): ?>
                    <form action="/tickets/<?php echo $ticket['id']; ?>/tags/<?php echo $tag['id']; ?>/remove" method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                        <span class="badge" style="background-color: <?php echo View::escape($tag['color']); ?>; color: white;">
                            <?php echo View::escape($tag['name']); ?>
                            <button type="submit" style="background: none; border: none; color: white; cursor: pointer; padding: 0 0 0 5px;">&times;</button>
                        </span>
                    </form>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form action="/tickets/<?php echo $ticket['id']; ?>/tags" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                    <select name="tag_id" class="form-control form-control-sm mb-1">
                        <option value="">Select tag...</option>
                        <?php foreach ($allTags as $tag): ?>
                        <option value="<?php echo $tag['id']; ?>"><?php echo View::escape($tag['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-secondary">Add Tag</button>
                </form>
            </div>
        </div>
    </div>
</div>
