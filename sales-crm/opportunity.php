<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$opp = sales_crm_opportunity($store, (string) ($_GET['id'] ?? ''));
if ($opp === null) {
    sales_crm_redirect('/sales-crm/opportunities.php');
}
$contact = sales_crm_contact($store, $opp['contact_id'] ?? null);
$company = sales_crm_company($store, $opp['company_id'] ?? null);
$tasks = array_values(array_filter($store['tasks'], fn(array $task): bool => ($task['opportunity_id'] ?? '') === $opp['id']));
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

sales_crm_render_start($opp['name'], 'opps');
sales_crm_notice(is_array($result) ? $result : null);
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1><?= sales_crm_h($opp['name']) ?></h1>
          <p class="page-lead"><?= sales_crm_h($company['name'] ?? '') ?> · <?= sales_crm_h($company['persona'] ?? 'Business type not set') ?></p>
        </div>
        <?php if ($contact): ?>
        <a class="btn-primary" href="/sales-crm/interact.php?contact_id=<?= rawurlencode($contact['id']) ?>&opportunity_id=<?= rawurlencode($opp['id']) ?>">Log interaction</a>
        <?php endif; ?>
      </div>

      <section class="sales-crm-card">
        <h2>Deal</h2>
        <form class="admin-form" method="post" action="/sales-crm/action.php">
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="update_opportunity" />
          <input type="hidden" name="id" value="<?= sales_crm_h($opp['id']) ?>" />
          <div class="form-group">
            <label for="stage">Stage</label>
            <select class="form-input" id="stage" name="stage">
              <?php foreach (sales_crm_stages() as $stage): ?>
              <option value="<?= sales_crm_h($stage) ?>" <?= $opp['stage'] === $stage ? 'selected' : '' ?>><?= sales_crm_h($stage) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label for="value">Value</label><input class="form-input" id="value" name="value" type="number" min="0" step="1" value="<?= sales_crm_h((string) $opp['value']) ?>" /></div>
          <div class="form-group"><label for="close_date">Expected close</label><input class="form-input" id="close_date" name="close_date" type="date" value="<?= sales_crm_h($opp['close_date']) ?>" /></div>
          <div class="form-group">
            <label for="opportunity_type">Opportunity type</label>
            <select class="form-input" id="opportunity_type" name="opportunity_type">
              <?php foreach (['Provider', 'Platform', 'Distribution', 'International', 'White label'] as $type): ?>
              <option value="<?= sales_crm_h($type) ?>" <?= ($opp['opportunity_type'] ?? '') === $type ? 'selected' : '' ?>><?= sales_crm_h($type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <p class="form-hint">Contact owner <?= sales_crm_h($contact['owner'] ?? '—') ?>. Opportunity owner <?= sales_crm_h($opp['owner']) ?>.</p>
          <button class="btn-primary" type="submit">Save opportunity</button>
        </form>
      </section>

      <section class="sales-crm-card">
        <h2>Plan</h2>
        <ul class="sales-crm-list">
          <?php foreach ($tasks as $task): ?>
          <li>
            <strong><?= sales_crm_h($task['title']) ?></strong>
            <span>Due <?= sales_crm_h($task['due']) ?><?= !empty($task['completed']) ? ' · Done' : '' ?></span>
            <?php if (empty($task['completed'])): ?>
            <form method="post" action="/sales-crm/action.php">
              <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
              <input type="hidden" name="action" value="complete_task" />
              <input type="hidden" name="task_id" value="<?= sales_crm_h($task['id']) ?>" />
              <input type="hidden" name="return" value="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>" />
              <button class="btn-secondary" type="submit">Mark done</button>
            </form>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <form class="admin-form" method="post" action="/sales-crm/action.php">
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="add_task" />
          <input type="hidden" name="contact_id" value="<?= sales_crm_h($opp['contact_id']) ?>" />
          <input type="hidden" name="opportunity_id" value="<?= sales_crm_h($opp['id']) ?>" />
          <div class="form-group"><label for="title">To-do</label><input class="form-input" id="title" name="title" required /></div>
          <div class="form-group"><label for="due">Due date</label><input class="form-input" id="due" name="due" type="date" required /></div>
          <button class="btn-primary" type="submit">Add to plan</button>
        </form>
      </section>
<?php
sales_crm_render_end();
