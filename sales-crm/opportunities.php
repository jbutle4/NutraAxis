<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$stage = trim((string) ($_GET['stage'] ?? ''));
$source = trim((string) ($_GET['source'] ?? ''));
$view = (string) ($_GET['view'] ?? 'list');
$opps = array_values(array_filter($store['opportunities'], static function (array $opp) use ($stage, $source): bool {
    if ($stage !== '' && ($opp['stage'] ?? '') !== $stage) {
        return false;
    }
    if ($source !== '' && ($opp['source'] ?? '') !== $source) {
        return false;
    }
    return true;
}));

sales_crm_render_start('My Opportunities', 'opps');
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>My Opportunities</h1>
          <p class="page-lead">NutraAxis pipeline only. Filter by stage or source, then open a deal to update the plan.</p>
        </div>
      </div>

      <form class="admin-form sales-crm-search" method="get" action="/sales-crm/opportunities.php">
        <div class="form-group">
          <label for="stage">Stage</label>
          <select class="form-input" id="stage" name="stage">
            <option value="">All stages</option>
            <?php foreach (sales_crm_stages() as $item): ?>
            <option value="<?= sales_crm_h($item) ?>" <?= $stage === $item ? 'selected' : '' ?>><?= sales_crm_h($item) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="source">Source</label>
          <select class="form-input" id="source" name="source">
            <option value="">All sources</option>
            <?php foreach (sales_crm_lead_sources() as $item): ?>
            <option value="<?= sales_crm_h($item) ?>" <?= $source === $item ? 'selected' : '' ?>><?= sales_crm_h($item) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="view">View</label>
          <select class="form-input" id="view" name="view">
            <option value="list" <?= $view === 'list' ? 'selected' : '' ?>>List</option>
            <option value="board" <?= $view === 'board' ? 'selected' : '' ?>>Board</option>
          </select>
        </div>
        <button class="btn-primary" type="submit">Apply filters</button>
      </form>

      <?php if ($view === 'board'): ?>
      <div class="sales-crm-board">
        <?php foreach (sales_crm_stages() as $item): ?>
        <section class="sales-crm-board-col">
          <h2><?= sales_crm_h($item) ?></h2>
          <?php foreach ($opps as $opp): ?>
            <?php if (($opp['stage'] ?? '') !== $item) { continue; } ?>
            <a class="sales-crm-board-card" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>">
              <strong><?= sales_crm_h($opp['name']) ?></strong>
              <span><?= sales_crm_h($opp['source']) ?></span>
            </a>
          <?php endforeach; ?>
        </section>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr><th>Opportunity</th><th>Stage</th><th>Source</th><th>Owner</th><th>Next action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($opps as $opp): ?>
            <?php
              $next = null;
              foreach ($store['tasks'] as $task) {
                  if (($task['opportunity_id'] ?? '') === $opp['id'] && empty($task['completed'])) {
                      $next = $task;
                      break;
                  }
              }
            ?>
            <tr>
              <td><a href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>"><?= sales_crm_h($opp['name']) ?></a></td>
              <td><?= sales_crm_h($opp['stage']) ?></td>
              <td><?= sales_crm_h($opp['source']) ?></td>
              <td><?= sales_crm_h($opp['owner']) ?></td>
              <td><?= sales_crm_h($next['title'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
<?php
sales_crm_render_end();
