<?php
// FILE: /app/views/portal/ticket.php
?>
<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h2>Ticket #<?php echo View::escape($ticket['ticket_number']); ?></h2>
        <div class="mt-1">
            <span class="badge badge-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span>
            <span class="badge badge-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
        </div>
    </div>
    <div class="card-body">
        <h3><?php echo View::escape($ticket['subject']); ?></h3>

        <!-- Original Ticket -->
        <div class="mt-3 mb-3" style="background-color: var(--gray-100); padding: 1rem; border-radius: 6px;">
            <div class="mb-1">
                <strong><?php echo View::escape($contact['first_name'] . ' ' . $contact['last_name']); ?></strong>
                <span class="text-muted">opened this ticket <?php echo View::timeAgo($ticket['created_at']); ?></span>
            </div>
            <p><?php echo nl2br(View::escape($ticket['description'])); ?></p>
        </div>

        <!-- Messages -->
        <?php if (!empty($messages)): ?>
        <h4 class="mt-3 mb-2">Conversation</h4>
        <div class="timeline">
            <?php foreach ($messages as $message): ?>
            <div class="timeline-item">
                <div class="timeline-message">
                    <div class="timeline-author">
                        <?php
                        if ($message['user_id']) {
                            echo 'Support Team';
                        } else {
                            echo View::escape($message['contact_first_name'] . ' ' . $message['contact_last_name']);
                            echo ' <span class="text-muted">(You)</span>';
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
        <?php if (!in_array($ticket['status'], ['closed'])): ?>
        <div class="mt-3">
            <h4>Add a Reply</h4>
            <form action="/portal/ticket/<?php echo $ticket['ticket_number']; ?>/reply" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo View::escape($csrf_token); ?>">
                <input type="hidden" name="email" value="<?php echo View::escape($contact['email']); ?>">

                <div class="form-group">
                    <textarea name="body" class="form-control" rows="4" required
                              placeholder="Type your message here..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Send Reply</button>
            </form>
        </div>
        <?php else: ?>
        <div class="alert alert-info mt-3">
            This ticket has been closed. If you need further assistance, please submit a new ticket.
        </div>
        <?php endif; ?>
    </div>
</div>
