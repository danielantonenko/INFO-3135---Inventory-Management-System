<?php if ($page === 'dashboard'): ?>
    <?php $metrics = [
        ['Equipment units', array_sum(array_column($data['equipment'], 'count')), 'Available to assign', '▣', 'equipment'],
        ['Software licenses', array_sum(array_column($data['software'], 'count')), 'Recorded license count', '◇', 'software'],
        ['Low-stock items', count($low), 'Fewer than 5 available', '↓', 'dashboard#stock'],
        ['Returns to review', count($returns), 'Due within 7 days or overdue', '⇄', 'dashboard#returns'],
    ]; ?>
    <section class="metrics" aria-label="Inventory summary">
        <?php foreach ($metrics as [$label, $value, $note, $icon, $target]): ?>
            <a class="metric" href="?page=<?= e($target) ?>"><span class="metric-label"><?= e($label) ?></span><span class="metric-icon" aria-hidden="true"><?= e($icon) ?></span><strong><?= e($value) ?></strong><span class="muted"><?= e($note) ?></span></a>
        <?php endforeach; ?>
    </section>
    <div class="dashboard-grid">
        <section class="panel" id="stock">
            <div class="panel-heading"><h2>Low Stock</h2><a href="?page=equipment">Equipment →</a></div>
            <?php if (!$low): ?><p class="empty">All inventory is above the low-stock threshold.</p><?php endif; ?>
            <?php foreach ($low as $row): ?>
                <div class="summary-row">
                    <a href="?page=<?= e($row['collection']) ?>&amp;q=<?= e(rawurlencode($row['name'])) ?>"><?= e($row['name']) ?><small><?= e($row['type']) ?></small></a>
                    <span class="badge warn"><?= e($row['count']) ?> left</span>
                </div>
            <?php endforeach; ?>
        </section>
        <section class="panel" id="returns">
            <div class="panel-heading"><h2>Upcoming Returns</h2><a href="?page=assignments">Assignments →</a></div>
            <?php if (!$returns): ?><p class="empty">No equipment returns to review.</p><?php endif; ?>
            <?php foreach ($returns as $row): [$label, $color] = status($row); ?>
                <div class="summary-row">
                    <div><strong><?= e($row['itemName']) ?></strong><small><?= e($row['userName']) ?> · <?= e(displayDate($row['due'])) ?></small></div>
                    <span class="badge <?= e($color) ?>"><?= e($label) ?></span>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
<?php elseif (in_array($page, ['equipment', 'software', 'search'], true)): ?>
    <section class="panel" data-list>
        <div class="filters">
            <label for="item-filter">Filter inventory</label>
            <input id="item-filter" data-filter type="search" placeholder="Search by name or type" value="<?= e($query) ?>">
            <?php if ($page !== 'search'): ?>
                <label for="type-filter">Type</label>
                <select id="type-filter" data-type-filter><option value="">All types</option>
                    <?php $types = array_unique(array_column($data[$page], 'type')); sort($types); foreach ($types as $type): ?>
                        <option><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Name</th><th scope="col">Type</th><th scope="col"><?= $page === 'software' ? 'Licenses' : 'Available' ?></th><th scope="col">Stock</th><?php if ($admin && $page !== 'search'): ?><th scope="col">Actions</th><?php endif; ?></tr></thead>
            <tbody>
                <?php foreach ($page === 'search' ? ['equipment', 'software'] : [$page] as $collection): ?>
                    <?php foreach ($data[$collection] as $id => $row): ?>
                        <tr data-row data-type="<?= e($row['type']) ?>" data-search="<?= e($row['name'] . ' ' . $row['type']) ?>">
                            <td><strong><?= e($row['name']) ?></strong><small><?= $collection === 'equipment' ? 'Equipment' : 'Software' ?> · #<?= e($id) ?></small></td>
                            <td><?= e($row['type']) ?></td><td><?= e($row['count']) ?></td>
                            <td><span class="badge <?= $row['count'] < 5 ? 'warn' : 'good' ?>"><?= $row['count'] < 5 ? 'Low stock' : 'In stock' ?></span></td>
                            <?php if ($admin && $page !== 'search'): ?>
                                <td><div class="row-actions">
                                    <button type="button" class="text-button" data-open="editor" data-item-id="<?= e($id) ?>" data-name="<?= e($row['name']) ?>" data-type="<?= e($row['type']) ?>" data-count="<?= e($row['count']) ?>">Edit</button>
                                    <?php if ($page === 'equipment' && $row['count'] > 0): ?><a href="?page=assignments&amp;item=<?= e($id) ?>">Assign</a><?php endif; ?>
                                    <button type="button" class="text-button remove" data-open="remove-dialog" data-item-id="<?= e($id) ?>" data-name="<?= e($row['name']) ?>">Remove</button>
                                </div></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="empty" data-empty role="status" hidden>No inventory matches your filters.</p>
    </section>
<?php elseif ($page === 'assignments'): ?>
    <section class="panel" data-list>
        <?php if ($historyUser > 0): ?>
            <div class="panel-heading">
                <h2><?= isset($data['users'][$historyUser]) ? e(nameOf($data['users'][$historyUser])) . ' · Assignment history' : 'User assignment history' ?></h2>
                <a href="?page=assignments">View all assignments</a>
            </div>
        <?php endif; ?>
        <div class="filters">
            <label for="assignment-filter">Filter assignments</label>
            <input id="assignment-filter" data-filter type="search" value="<?= e($query) ?>" placeholder="<?= $admin ? 'Search by equipment or user' : 'Search by equipment' ?>">
            <label for="status-filter">Status</label>
            <select id="status-filter" data-type-filter><option value="">All statuses</option><option>Checked out</option><option>Due soon</option><option>Overdue</option><option>Returned</option></select>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Equipment</th><?php if ($admin): ?><th scope="col">User</th><?php endif; ?><th scope="col">Assigned</th><th scope="col">Expected return</th><th scope="col">Actual return</th><th scope="col">Status</th><?php if ($admin): ?><th scope="col">Actions</th><?php endif; ?></tr></thead>
            <tbody>
                <?php foreach (array_reverse($visibleAssignments, true) as $id => $row): [$label, $color] = status($row); ?>
                    <tr data-row data-type="<?= e($label) ?>" data-search="<?= e($row['itemName'] . ' ' . $row['userName']) ?>">
                        <td><strong><?= e($row['itemName']) ?></strong><small>Assignment #<?= e($id) ?></small></td>
                        <?php if ($admin): ?><td><?= e($row['userName']) ?></td><?php endif; ?>
                        <td><?= e(displayDate($row['assigned'])) ?></td><td><?= e(displayDate($row['due'])) ?></td><td><?= $row['returned'] ? e(displayDate($row['returned'])) : '—' ?></td>
                        <td><span class="badge <?= e($color) ?>"><?= e($label) ?></span></td>
                        <?php if ($admin): ?><td><?php if (!$row['returned']): ?>
                            <form method="post"><?php formFields('return', $id); ?><button class="text-button">Mark returned</button></form>
                        <?php else: ?>—<?php endif; ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="empty" data-empty role="status" hidden>No assignments match your filters.</p>
    </section>
<?php elseif ($page === 'users'): ?>
    <section class="panel" data-list>
        <div class="filters"><label for="user-filter">Filter users</label><input id="user-filter" type="search" data-filter placeholder="Search by name or email"></div>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Name</th><th scope="col">Email address</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($data['users'] as $id => $user): ?>
                    <tr data-row data-search="<?= e(nameOf($user) . ' ' . $user['email']) ?>">
                        <td><strong><?= e(nameOf($user)) ?></strong><small>User #<?= e($id) ?></small></td><td><?= e($user['email']) ?></td>
                        <td><div class="row-actions"><a href="?page=assignments&amp;user=<?= e($id) ?>">Assignment history</a><button type="button" class="text-button remove" data-open="remove-dialog" data-item-id="<?= e($id) ?>" data-name="<?= e(nameOf($user)) ?>">Remove</button></div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="empty" data-empty role="status" hidden>No users match your search.</p>
    </section>
<?php elseif ($page === 'audit'): ?>
    <section class="panel">
        <?php if (!$data['audit']): ?>
            <p class="empty">Inventory, assignment, and account changes will appear here.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th scope="col">Action</th><th scope="col">Performed by</th><th scope="col">Date and time</th></tr></thead>
                <tbody><?php foreach ($data['audit'] as $entry): ?>
                    <tr><td><?= e($entry['action']) ?></td><td><?= e($entry['actor']) ?></td><td><?= e($entry['time']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ($admin): require __DIR__ . '/dialogs.php'; endif; ?>