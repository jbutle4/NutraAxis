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
$activities = array_values(array_filter($store['activities'], fn(array $row): bool => ($row['contact_id'] ?? '') === $contact['id']));
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

sales_crm_render_start(sales_crm_contact_name($contact), 'leads');
sales_crm_notice(is_array($result) ? $result : null);
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1><?= sales_crm_h(sales_crm_contact_name($contact)) ?></h1>
          <p class="page-lead"><?= sales_crm_h($company['name'] ?? 'No company linked') ?></p>
        </div>
        <a class="btn-primary" href="/sales-crm/interact.php?contact_id=<?= rawurlencode($contact['id']) ?>">Log interaction</a>
      </div>

      <?php if (!empty($contact['shared_wells'])): ?>
      <div class="admin-notice is-error" role="status">
        Shared Wells contact. Owner, followers, tags, and source stay unchanged. Opportunity creation is blocked until follower isolation is confirmed.
      </div>
      <?php endif; ?>

      <section class="sales-crm-card">
        <h2>Contact and account</h2>
        <dl class="detail-list detail-list-inline">
          <div><dt>Email</dt><dd><?= sales_crm_h($contact['email'] ?: '—') ?></dd></div>
          <div><dt>Phone</dt><dd><?= sales_crm_h($contact['phone'] ?: '—') ?></dd></div>
          <div><dt>Contact owner</dt><dd><?= sales_crm_h($contact['owner']) ?></dd></div>
          <div><dt>Business type</dt><dd><?= sales_crm_h($company['persona'] ?? $contact['persona'] ?? '—') ?></dd></div>
          <div><dt>Company description</dt><dd><?= sales_crm_h($company['description'] ?? '—') ?></dd></div>
          <div><dt>Source</dt><dd><?= sales_crm_h($contact['source']) ?></dd></div>
          <div><dt>Followers</dt><dd><?= sales_crm_h($contact['followers'] === [] ? 'None' : implode(', ', $contact['followers'])) ?></dd></div>
        </dl>
      </section>

      <section class="sales-crm-card">
        <h2>Opportunities</h2>
        <ul class="sales-crm-list">
          <?php foreach ($opps as $opp): ?>
          <li>
            <a href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>"><?= sales_crm_h($opp['name']) ?></a>
            <span><?= sales_crm_h($opp['stage']) ?></span>
            <span>Owner <?= sales_crm_h($opp['owner']) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="sales-crm-card">
        <h2>Next actions</h2>
        <ul class="sales-crm-list">
          <?php foreach ($tasks as $task): ?>
          <li>
            <strong><?= sales_crm_h($task['title']) ?></strong>
            <span>Due <?= sales_crm_h($task['due']) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="sales-crm-card">
        <h2>Interaction history</h2>
        <ul class="sales-crm-list">
          <?php foreach (array_reverse($activities) as $activity): ?>
          <li>
            <strong><?= sales_crm_h($activity['channel']) ?> · <?= sales_crm_h($activity['outcome']) ?></strong>
            <span><?= sales_crm_h($activity['notes']) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
<?php
sales_crm_render_end();
