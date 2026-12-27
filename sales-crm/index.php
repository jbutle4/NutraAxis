<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$day = sales_crm_my_day($store);
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

sales_crm_render_start('My Day', 'day');
sales_crm_notice(is_array($result) ? $result : null);
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>My Day</h1>
          <p class="page-lead">Appointments, overdue work, and leads that still need a next action.</p>
        </div>
        <a class="btn-primary" href="/sales-crm/leads.php">Find or capture a lead</a>
      </div>

      <section class="sales-crm-grid">
        <article class="sales-crm-card">
          <h2>Today’s appointments</h2>
          <?php if ($day['appointments'] === []): ?>
          <p class="form-hint">No appointments today.</p>
          <?php else: ?>
          <ul class="sales-crm-list">
            <?php foreach ($day['appointments'] as $appointment): ?>
            <li>
              <strong><?= sales_crm_h($appointment['title']) ?></strong>
              <span><?= sales_crm_h(substr((string) $appointment['start'], 11, 5)) ?></span>
              <?= sales_crm_contact_link($store, $appointment['contact_id'] ?? null) ?>
              <?php if (!empty($appointment['tentative'])): ?><em>Tentative</em><?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </article>

        <article class="sales-crm-card">
          <h2>Overdue tasks</h2>
          <?php if ($day['overdue'] === []): ?>
          <p class="form-hint">No overdue tasks.</p>
          <?php else: ?>
          <ul class="sales-crm-list">
            <?php foreach ($day['overdue'] as $task): ?>
            <li>
              <strong><?= sales_crm_h($task['title']) ?></strong>
              <span>Due <?= sales_crm_h($task['due']) ?></span>
              <?= sales_crm_contact_link($store, $task['contact_id'] ?? null) ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </article>

        <article class="sales-crm-card">
          <h2>Upcoming tasks</h2>
          <ul class="sales-crm-list">
            <?php foreach ($day['upcoming'] as $task): ?>
            <li>
              <strong><?= sales_crm_h($task['title']) ?></strong>
              <span>Due <?= sales_crm_h($task['due']) ?></span>
              <?= sales_crm_contact_link($store, $task['contact_id'] ?? null) ?>
            </li>
            <?php endforeach; ?>
          </ul>
        </article>

        <article class="sales-crm-card">
          <h2>Leads needing attention</h2>
          <?php if ($day['attention'] === []): ?>
          <p class="form-hint">No new leads waiting.</p>
          <?php else: ?>
          <ul class="sales-crm-list">
            <?php foreach ($day['attention'] as $opp): ?>
            <li>
              <a href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>"><?= sales_crm_h($opp['name']) ?></a>
              <span><?= sales_crm_h($opp['stage']) ?></span>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </article>
      </section>

      <section class="sales-crm-card">
        <h2>Pending saves</h2>
        <?php if ($day['pending'] === []): ?>
        <p class="form-hint">Nothing waiting to retry.</p>
        <?php else: ?>
        <ul class="sales-crm-list">
          <?php foreach ($day['pending'] as $pending): ?>
          <li>
            <span><?= sales_crm_h($pending['label'] ?? 'Pending save') ?></span>
            <form method="post" action="/sales-crm/action.php">
              <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
              <input type="hidden" name="action" value="retry" />
              <input type="hidden" name="pending_id" value="<?= sales_crm_h($pending['id']) ?>" />
              <button class="btn-primary" type="submit">Retry</button>
            </form>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>

      <section class="sales-crm-card">
        <h2>Today’s activity</h2>
        <ul class="sales-crm-list">
          <?php foreach (array_slice($day['activities'], 0, 8) as $activity): ?>
          <li>
            <strong><?= sales_crm_h($activity['channel']) ?> · <?= sales_crm_h($activity['outcome']) ?></strong>
            <?= sales_crm_contact_link($store, $activity['contact_id'] ?? null) ?>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
<?php
sales_crm_render_end();
