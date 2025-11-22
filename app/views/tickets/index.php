<?php
// FILE: /app/views/tickets/index.php
?>
<div class="page-header">
    <div class="d-flex justify-between align-center">
        <h1 class="page-title">Tickets</h1>
        <a href="/tickets/create" class="btn btn-primary">Create Ticket</a>
    </div>
</div>

<!-- Filters -->
<div class="filters">
    <form method="GET" action="/tickets">
        <div class="filters-grid">
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input type="text" id="search" name="search" class="form-control"
                       value="<?php echo View::escape($filters['search']); ?>"
                       placeholder="Ticket #, subject, or email">
            </div>

            <div class="form-group">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="new" <?php echo $filters['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                    <option value="open" <?php echo $filters['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
                    <option value="pending" <?php echo $filters['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="resolved" <?php echo $filters['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="closed" <?php echo $filters['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>

            <div class="form-group">
                <label for="priority" class="form-label">Priority</label>
                <select id="priority" name="priority" class="form-control">
                    <option value="">All Priorities</option>
                    <option value="low" <?php echo $filters['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="normal" <?php echo $filters['priority'] === 'normal' ? 'selected' : ''; ?>>Normal</option>
                    <option value="high" <?php echo $filters['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="urgent" <?php echo $filters['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                </select>
            </div>

            <div class="form-group">
                <label for="department_id" class="form-label">Department</label>
                <select id="department_id" name="department_id" class="form-control">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $filters['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo View::escape($dept['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="assigned_to" class="form-label">Assigned To</label>
                <select id="assigned_to" name="assigned_to" class="form-control">
                    <option value="">All Agents</option>
                    <option value="unassigned" <?php echo $filters['assigned_to'] === 'unassigned' ? 'selected' : ''; ?>>Unassigned</option>
                    <?php foreach ($agents as $agent): ?>
                    <option value="<?php echo $agent['id']; ?>" <?php echo $filters['assigned_to'] == $agent['id'] ? 'selected' : ''; ?>>
                        <?php echo View::escape($agent['first_name'] . ' ' . $agent['last_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary" style="margin-right: 0.5rem;">Filter</button>
                <a href="/tickets" class="btn btn-secondary">Clear</a>
            </div>
        </div>
    </form>
</div>

<!-- Tickets Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($tickets)): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Subject</th>
                    <th>Contact</th>
                    <th>Department</th>
                    <th>Assigned To</th>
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
                    <td><?php echo View::escape($ticket['contact_email']); ?></td>
                    <td><?php echo $ticket['department_name'] ? View::escape($ticket['department_name']) : '-'; ?></td>
                    <td>
                        <?php
                        if ($ticket['assigned_first_name']) {
                            echo View::escape($ticket['assigned_first_name'] . ' ' . $ticket['assigned_last_name']);
                        } else {
                            echo '<span class="text-muted">Unassigned</span>';
                        }
                        ?>
                    </td>
                    <td><span class="badge badge-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                    <td><span class="badge badge-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                    <td><?php echo View::timeAgo($ticket['created_at']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($currentPage > 1): ?>
            <a href="?<?php echo http_build_query(array_merge($filters, ['page' => $currentPage - 1])); ?>">Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == $currentPage): ?>
                <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                <a href="?<?php echo http_build_query(array_merge($filters, ['page' => $i])); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
            <a href="?<?php echo http_build_query(array_merge($filters, ['page' => $currentPage + 1])); ?>">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <p class="text-muted text-center">No tickets found.</p>
        <?php endif; ?>
    </div>
</div>
