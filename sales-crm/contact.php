<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$contact = sales_crm_contact($store, (string) ($_GET['id'] ?? ''));
if ($contact === null) {
    sales_crm_redirect('/sales-crm/leads.php', ['error' => 'missing']);
}
$company = sales_crm_company($store, $contact['company_id'] ?? null);
$opps = array_values(array_filter($store['opportunities'], fn(array $opp): bool => ($opp['contact_id'] ?? '') === $contact['id']));
$tasks = array_values(array_filter($store['tasks'], fn(array $task): bool => ($task['contact_id'] ?? '') === $contact['id'] && empty($task['completed'])));
$activities = array_values(array_filter($store['activities'], fn(array $row): bool => ($row['contact_id'] ?? '') === $contact['id'] || in_array($contact['id'], $row['contact_ids'] ?? [], true)));
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

sales_crm_render_start(sales_crm_contact_name($contact), 'leads');
?>
      <p class="sales-crm-parent"><a href="/sales-crm/leads.php">← All leads</a></p>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1><?= sales_crm_h(sales_crm_contact_name($contact)) ?></h1>
          <p class="page-lead"><?= sales_crm_h($company['name'] ?? 'No company linked') ?></p>
        </div>
        <?php if (sales_crm_can('create')): ?>
        <a class="sales-crm-action sales-crm-action--create" href="/sales-crm/interact.php?contact_id=<?= rawurlencode($contact['id']) ?>">+ Log interaction</a>
        <?php endif; ?>
      </div>
      <?php sales_crm_notice(is_array($result) ? $result : null); ?>

      <?php if (!empty($contact['shared_wells'])): ?>
      <div class="admin-notice is-pending" role="status">
        Shared Wells contact. Owner, followers, tags, and source stay unchanged. Opportunity creation is blocked until follower isolation is confirmed.
      </div>
      <?php endif; ?>

      <div class="sales-crm-grid">
        <section class="sales-crm-card sales-crm-card--read">
          <div class="sales-crm-card-head"><h2>Contact and account</h2><?= sales_crm_badge('read') ?></div>
          <dl class="detail-list detail-list-inline">
            <div><dt>Email</dt><dd><?= sales_crm_h($contact['email'] ?: '—') ?></dd></div>
            <div><dt>Phone</dt><dd><?= sales_crm_h($contact['phone'] ?: '—') ?></dd></div>
            <div><dt>Contact owner</dt><dd><?= sales_crm_h($contact['owner']) ?></dd></div>
            <div><dt>Business type</dt><dd><?= sales_crm_h(($company['persona'] ?? '') ?: (($contact['persona'] ?? '') ?: '—')) ?></dd></div>
            <div><dt>Company description</dt><dd><?= sales_crm_h(($company['description'] ?? '') ?: '—') ?></dd></div>
            <div><dt>Source</dt><dd><?= sales_crm_h($contact['source']) ?></dd></div>
            <div><dt>Followers</dt><dd><?= sales_crm_h($contact['followers'] === [] ? 'None' : implode(', ', $contact['followers'])) ?></dd></div>
          </dl>
        </section>

        <div>
          <section class="sales-crm-card sales-crm-card--read" id="contact-opportunities">
            <div class="sales-crm-card-head"><h2>Opportunities</h2><?= sales_crm_badge('read') ?></div>
            <?php if ($opps === []): ?>
              <p class="sales-crm-empty">No opportunities for this contact.</p>
            <?php else: ?>
            <ul class="sales-crm-list">
              <?php foreach ($opps as $opp): ?>
              <li>
                <div class="sales-crm-list-main">
                  <strong><?= sales_crm_h($opp['name']) ?></strong>
                  <span><?= sales_crm_h($opp['stage']) ?> · Owner <?= sales_crm_h($opp['owner']) ?></span>
                </div>
                <div class="sales-crm-row-actions">
                  <a class="sales-crm-action sales-crm-action--read" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>">View</a>
                  <?php if (sales_crm_can('update')): ?>
                  <a class="sales-crm-action sales-crm-action--update" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>&amp;mode=edit">Edit</a>
                  <?php endif; ?>
                  <?php if (sales_crm_can('create')): ?>
                  <a class="sales-crm-action sales-crm-action--create" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>&amp;mode=task">+ Task</a>
                  <?php endif; ?>
                </div>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </section>

          <section class="sales-crm-card sales-crm-card--read">
            <div class="sales-crm-card-head"><h2>Next actions</h2><?= sales_crm_badge('read') ?></div>
            <?php if ($tasks === []): ?>
              <p class="sales-crm-empty">No open tasks.</p>
            <?php else: ?>
            <ul class="sales-crm-list">
              <?php foreach ($tasks as $task): ?>
              <li>
                <div class="sales-crm-list-main">
                  <strong><?= sales_crm_h($task['title']) ?></strong>
                  <span><?= $task['due'] !== '' ? 'Due ' . sales_crm_h($task['due']) : 'No due date' ?></span>
                </div>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </section>
        </div>
      </div>

      <section class="sales-crm-card sales-crm-card--read">
        <div class="sales-crm-card-head"><h2>Interaction history</h2><?= sales_crm_badge('read') ?></div>
        <?php if ($activities === []): ?>
          <p class="sales-crm-empty">No interactions recorded.</p>
        <?php else: ?>
        <ul class="sales-crm-list">
          <?php foreach (array_reverse($activities) as $activity): ?>
          <li>
            <div class="sales-crm-list-main">
              <strong><?= sales_crm_h(implode(' · ', array_filter([$activity['channel'], $activity['outcome']], static fn($v): bool => (string) $v !== ''))) ?></strong>
              <?php if (($activity['notes'] ?? '') !== ''): ?><span><?= sales_crm_h($activity['notes']) ?></span><?php endif; ?>
            </div>
            <span><?= sales_crm_h(substr((string) ($activity['at'] ?? ''), 0, 10)) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
<?php
sales_crm_render_end();
