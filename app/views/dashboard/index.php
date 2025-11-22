<?php
// FILE: /app/views/dashboard/index.php
?>
<div class="page-header">
    <h1 class="page-title">Dashboard</h1>
</div>

<!-- Subscription Usage (if applicable) -->
<?php if (isset($subscription) && $subscription): ?>
<div class="card mb-3">
    <div class="card-header">Subscription Usage - <?php echo View::escape($subscription['name']); ?> Plan</div>
    <div class="card-body">
        <div class="stats-grid">
            <div>
                <div class="text-small text-muted">Tickets This Month</div>
                <div class="mt-1">
                    <strong><?php echo $subscription['usage']['tickets']['current']; ?></strong> /
                    <?php echo $subscription['usage']['tickets']['limit']; ?>
                    (<?php echo $subscription['usage']['tickets']['percentage']; ?>%)
                </div>
            </div>
            <div>
                <div class="text-small text-muted">Active Agents</div>
                <div class="mt-1">
                    <strong><?php echo $subscription['usage']['agents']['current']; ?></strong> /
                    <?php echo $subscription['usage']['agents']['limit']; ?>
                </div>
            </div>
            <div>
                <div class="text-small text-muted">Storage Used (MB)</div>
                <div class="mt-1">
                    <strong><?php echo $subscription['usage']['storage']['current']; ?></strong> /
                    <?php echo $subscription['usage']['storage']['limit']; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Tickets</div>
        <div class="stat-value"><?php echo $totalTickets; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">New Tickets</div>
        <div class="stat-value"><?php echo $statusCounts['new']; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Open Tickets</div>
        <div class="stat-value"><?php echo $statusCounts['open']; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Total Contacts</div>
        <div class="stat-value"><?php echo $totalContacts; ?></div>
    </div>

    <?php if ($currentUser['role'] === 'agent'): ?>
    <div class="stat-card">
        <div class="stat-label">My Open Tickets</div>
        <div class="stat-value"><?php echo $myTicketsCount; ?></div>
    </div>
    <?php endif; ?>

    <div class="stat-card">
        <div class="stat-label">Avg Resolution Time</div>
        <div class="stat-value"><?php echo $avgResolutionTime; ?>h</div>
    </div>

    <div class="stat-label">Avg First Response Time</div>
        <div class="stat-value"><?php echo $avgFirstResponseTime; ?>h</div>
    </div>
</div>

<!-- Tickets by Status -->
<div class="card">
    <div class="card-header">Tickets by Status</div>
    <div class="card-body">
        <div class="stats-grid">
            <div>
                <span class="badge badge-new">New</span>
                <strong class="ml-2"><?php echo $statusCounts['new']; ?></strong>
            </div>
            <div>
                <span class="badge badge-open">Open</span>
                <strong class="ml-2"><?php echo $statusCounts['open']; ?></strong>
            </div>
            <div>
                <span class="badge badge-pending">Pending</span>
                <strong class="ml-2"><?php echo $statusCounts['pending']; ?></strong>
            </div>
            <div>
                <span class="badge badge-resolved">Resolved</span>
                <strong class="ml-2"><?php echo $statusCounts['resolved']; ?></strong>
            </div>
            <div>
                <span class="badge badge-closed">Closed</span>
                <strong class="ml-2"><?php echo $statusCounts['closed']; ?></strong>
            </div>
        </div>
    </div>
</div>

<!-- Tickets by Priority -->
<div class="card">
    <div class="card-header">Tickets by Priority</div>
    <div class="card-body">
        <div class="stats-grid">
            <div>
                <span class="badge badge-low">Low</span>
                <strong class="ml-2"><?php echo $priorityCounts['low']; ?></strong>
            </div>
            <div>
                <span class="badge badge-normal">Normal</span>
                <strong class="ml-2"><?php echo $priorityCounts['normal']; ?></strong>
            </div>
            <div>
                <span class="badge badge-high">High</span>
                <strong class="ml-2"><?php echo $priorityCounts['high']; ?></strong>
            </div>
            <div>
                <span class="badge badge-urgent">Urgent</span>
                <strong class="ml-2"><?php echo $priorityCounts['urgent']; ?></strong>
            </div>
        </div>
    </div>
</div>

<!-- Recent Tickets -->
<div class="card">
    <div class="card-header">Recent Tickets</div>
    <div class="card-body">
        <?php if (!empty($recentTickets)): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Subject</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentTickets as $ticket): ?>
                <tr>
                    <td>
                        <a href="/tickets/<?php echo $ticket['id']; ?>">
                            <?php echo View::escape($ticket['ticket_number']); ?>
                        </a>
                    </td>
                    <td><?php echo View::escape($ticket['subject']); ?></td>
                    <td><?php echo View::escape($ticket['contact_email']); ?></td>
                    <td><span class="badge badge-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                    <td><span class="badge badge-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                    <td><?php echo View::timeAgo($ticket['created_at']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-muted">No tickets yet.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Activity -->
<div class="card">
    <div class="card-header">Recent Activity</div>
    <div class="card-body">
        <?php if (!empty($recentActivity)): ?>
        <div class="timeline">
            <?php foreach ($recentActivity as $activity): ?>
            <div class="timeline-item">
                <div>
                    <strong><?php echo View::escape($activity['description']); ?></strong>
                    <?php if ($activity['ticket_number']): ?>
                    - <a href="/tickets/<?php echo $activity['ticket_id']; ?>"><?php echo View::escape($activity['ticket_number']); ?></a>
                    <?php endif; ?>
                    <div class="text-small text-muted"><?php echo View::timeAgo($activity['created_at']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="text-muted">No recent activity.</p>
        <?php endif; ?>
    </div>
</div>
