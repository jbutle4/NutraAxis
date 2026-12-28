<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$day = sales_crm_my_day($store);
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

sales_crm_render_start('My Day', 'day');
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>My Day</h1>
          <p class="page-lead">Your appointments, follow-up tasks, and new leads.</p>
        </div>
        <?php if (sales_crm_can('create')): ?>
        <div class="sales-crm-actions sales-crm-header-actions">
          <a class="sales-crm-action sales-crm-action--create" href="/sales-crm/leads.php?mode=create">+ Create lead</a>
          <a class="sales-crm-action sales-crm-action--create" href="/sales-crm/interact.php">+ Log interaction</a>
        </div>
        <?php endif; ?>
      </div>
      <?php sales_crm_notice(is_array($result) ? $result : null); ?>

      <?php if ($day['pending'] !== []): ?>
      <section class="sales-crm-card sales-crm-card--update">
        <div class="sales-crm-card-head"><h2>Pending saves</h2><?= sales_crm_badge('update') ?></div>
        <ul class="sales-crm-list">
          <?php foreach ($day['pending'] as $pending): ?>
          <li>
            <span class="sales-crm-list-main"><?= sales_crm_h($pending['label'] ?? 'Pending save') ?></span>
            <?php if (sales_crm_can('update')): ?>
            <form method="post" action="/sales-crm/action.php">
              <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
              <input type="hidden" name="action" value="retry" />
              <input type="hidden" name="pending_id" value="<?= sales_crm_h($pending['id']) ?>" />
              <button class="sales-crm-action sales-crm-action--update" type="submit">Retry</button>
            </form>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <section class="sales-crm-grid">
        <article class="sales-crm-card sales-crm-card--read">
          <div class="sales-crm-card-head"><h2>Today’s appointments</h2><?= sales_crm_badge('read') ?></div>
          <?php if ($day['appointments'] === []): ?>
          <p class="sales-crm-empty">No appointments today.</p>
          <?php else: ?>
          <ul class="sales-crm-list">
            <?php foreach ($day['appointments'] as $appointment): ?>
            <li>
              <span class="sales-crm-time"><?= sales_crm_h(substr((string) $appointment['start'], 11, 5)) ?></span>
              <div class="sales-crm-list-main">
                <strong><?= sales_crm_h($appointment['title']) ?></strong>
                <span><?= sales_crm_contact_link($store, $appointment['contact_id'] ?? null) ?></span>
              </div>
              <?php if (!empty($appointment['tentative'])): ?><em>Tentative</em><?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </article>

        <article class="sales-crm-card sales-crm-card--read">
          <div class="sales-crm-card-head"><h2>Leads needing attention</h2><?= sales_crm_badge('read') ?></div>
          <?php if ($day['attention'] === []): ?>
          <p class="sales-crm-empty">No new leads waiting.</p>
          <?php else: ?>
          <ul class="sales-crm-list">
            <?php foreach ($day['attention'] as $opp): ?>
            <li>
              <div class="sales-crm-list-main">
                <a href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>"><?= sales_crm_h($opp['name']) ?></a>
                <span><?= sales_crm_h($opp['stage']) ?></span>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </article>

        <?php foreach (['overdue' => 'Overdue tasks', 'upcoming' => 'Upcoming tasks'] as $key => $heading): ?>
        <article class="sales-crm-card sales-crm-card--<?= sales_crm_can('update') ? 'update' : 'read' ?>">
          <div class="sales-crm-card-head">
            <h2 class="<?= $key === 'overdue' && $day[$key] !== [] ? 'sales-crm-overdue' : '' ?>"><?= sales_crm_h($heading) ?></h2>
            <?= sales_crm_badge(sales_crm_can('update') ? 'update' : 'read') ?>
          </div>
          <?php if ($day[$key] === []): ?>
          <p class="sales-crm-empty"><?= $key === 'overdue' ? 'No overdue tasks.' : 'No upcoming tasks.' ?></p>
          <?php else: ?>
          <ul class="sales-crm-list">
            <?php foreach ($day[$key] as $task): ?>
            <li>
              <div class="sales-crm-list-main">
                <?php if (!empty($task['opportunity_id'])): ?>
                  <a href="/sales-crm/opportunity.php?id=<?= rawurlencode($task['opportunity_id']) ?>"><strong><?= sales_crm_h($task['title']) ?></strong></a>
                <?php else: ?>
                  <strong><?= sales_crm_h($task['title']) ?></strong>
                <?php endif; ?>
                <span><?= $task['due'] !== '' ? 'Due ' . sales_crm_h($task['due']) : 'No due date' ?> · <?= sales_crm_contact_link($store, $task['contact_id'] ?? null) ?></span>
              </div>
              <?= sales_crm_complete_task_form($task, '/sales-crm/') ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </article>
        <?php endforeach; ?>
      </section>

      <section class="sales-crm-card sales-crm-card--read">
        <div class="sales-crm-card-head">
          <h2>Recent activity</h2>
          <a href="/sales-crm/interact.php?mode=history">View all interactions</a>
        </div>
        <?php if ($day['activities'] === []): ?>
          <p class="sales-crm-empty">No interactions recorded.</p>
        <?php else: ?>
        <ul class="sales-crm-list">
          <?php foreach (array_slice($day['activities'], 0, 8) as $activity): ?>
          <li>
            <div class="sales-crm-list-main">
              <strong><?= sales_crm_h(implode(' · ', array_filter([$activity['channel'], $activity['outcome']], static fn($v): bool => (string) $v !== ''))) ?></strong>
              <span><?= sales_crm_contact_link($store, $activity['contact_id'] ?? null) ?></span>
              <span><?= sales_crm_h(sales_crm_activity_opportunity_text($store, $activity)) ?></span>
            </div>
            <span><?= sales_crm_h(substr((string) ($activity['at'] ?? ''), 0, 10)) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
<?php
sales_crm_render_end();
