<?php
// FILE: /app/views/contacts/index.php
?>
<div class="page-header">
    <div class="d-flex justify-between align-center">
        <h1 class="page-title">Contacts</h1>
        <a href="/contacts/create" class="btn btn-primary">Create Contact</a>
    </div>
</div>

<!-- Search -->
<div class="filters">
    <form method="GET" action="/contacts">
        <div class="d-flex gap-2">
            <input type="text" name="search" class="form-control" placeholder="Search by name, email, or company..."
                   value="<?php echo View::escape($search); ?>" style="flex: 1;">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search): ?>
            <a href="/contacts" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Contacts Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($contacts)): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Company</th>
                    <th>Tickets</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contacts as $contact): ?>
                <tr>
                    <td>
                        <a href="/contacts/<?php echo $contact['id']; ?>">
                            <?php echo View::escape($contact['first_name'] . ' ' . $contact['last_name']); ?>
                        </a>
                    </td>
                    <td><?php echo View::escape($contact['email']); ?></td>
                    <td><?php echo $contact['phone'] ? View::escape($contact['phone']) : '-'; ?></td>
                    <td><?php echo $contact['company'] ? View::escape($contact['company']) : '-'; ?></td>
                    <td><?php echo isset($contact['ticket_count']) ? $contact['ticket_count'] : 0; ?></td>
                    <td><?php echo View::formatDate($contact['created_at'], 'M j, Y'); ?></td>
                    <td>
                        <a href="/contacts/<?php echo $contact['id']; ?>" class="btn btn-sm btn-secondary">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($currentPage > 1): ?>
            <a href="?page=<?php echo $currentPage - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == $currentPage): ?>
                <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
            <a href="?page=<?php echo $currentPage + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <p class="text-muted text-center">No contacts found.</p>
        <?php endif; ?>
    </div>
</div>
