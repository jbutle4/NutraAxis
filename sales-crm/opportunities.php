<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$stage = trim((string) ($_GET['stage'] ?? ''));
$source = trim((string) ($_GET['source'] ?? ''));
$view = ($_GET['view'] ?? 'list') === 'board' ? 'board' : 'list';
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
          <p class="page-lead"><?= sales_crm_is_live() ? 'Review and update the NutraAxis pipeline in GoHighLevel.' : 'Review the NutraAxis pipeline or edit an existing opportunity.' ?></p>
        </div>
        <?php if (sales_crm_can('create')): ?>
        <a class="sales-crm-action sales-crm-action--create" href="/sales-crm/leads.php?mode=create">+ Create lead</a>
        <?php endif; ?>
      </div>

      <section class="sales-crm-card sales-crm-card--read">
        <div class="sales-crm-card-head">
          <h2>Pipeline <span class="sales-crm-count"><?= count($opps) ?></span></h2>
          <?= sales_crm_badge('read') ?>
        </div>
        <form class="admin-form sales-crm-search sales-crm-filters" method="get" action="/sales-crm/opportunities.php">
          <div class="form-group">
            <label for="stage">Stage</label>
            <select class="form-input" id="stage" name="stage">
              <option value="">All stages</option>
              <?php foreach (($store['stages'] ?? sales_crm_stages()) as $item): ?>
              <option value="<?= sales_crm_h($item) ?>" <?= $stage === $item ? 'selected' : '' ?>><?= sales_crm_h($item) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="source">Source</label>
            <select class="form-input" id="source" name="source">
              <option value="">All sources</option>
              <?php foreach (sales_crm_is_live() ? array_values(array_unique(array_filter(array_column($store['opportunities'], 'source'), static fn(string $v): bool => $v !== ''))) : sales_crm_lead_sources() as $item): ?>
              <option value="<?= sales_crm_h($item) ?>" <?= $source === $item ? 'selected' : '' ?>><?= sales_crm_h($item) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="view">Display</label>
            <select class="form-input" id="view" name="view">
              <option value="list" <?= $view === 'list' ? 'selected' : '' ?>>List</option>
              <option value="board" <?= $view === 'board' ? 'selected' : '' ?>>Board</option>
            </select>
          </div>
          <div class="sales-crm-actions">
            <button class="sales-crm-action sales-crm-action--read" type="submit">Apply filters</button>
            <?php if ($stage !== '' || $source !== '' || $view !== 'list'): ?>
              <a class="sales-crm-action" href="/sales-crm/opportunities.php">Clear</a>
            <?php endif; ?>
          </div>
        </form>

        <?php if ($opps === []): ?>
          <p class="sales-crm-empty">No opportunities match these filters.</p>
        <?php elseif ($view === 'board'): ?>
        <div class="sales-crm-board">
          <?php foreach (($store['stages'] ?? sales_crm_stages()) as $item): ?>
          <?php $column = array_values(array_filter($opps, fn(array $opp): bool => ($opp['stage'] ?? '') === $item)); ?>
          <section class="sales-crm-board-col">
            <h2><?= sales_crm_h($item) ?> <span class="sales-crm-count"><?= count($column) ?></span></h2>
            <?php foreach ($column as $opp): ?>
              <div class="sales-crm-board-card">
                <a href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>"><strong><?= sales_crm_h($opp['name']) ?></strong></a>
                <span class="sales-crm-secondary"><?= sales_crm_h($opp['source']) ?></span>
                <div class="sales-crm-row-actions">
                  <a class="sales-crm-action sales-crm-action--read" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>">View</a>
                  <?php if (sales_crm_can('update')): ?>
                  <a class="sales-crm-action sales-crm-action--update" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>&amp;mode=edit">Edit</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </section>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table sales-crm-table">
            <thead>
              <tr><th>Opportunity</th><th>Stage</th><th>Source</th><th>Owner</th><th>Next action</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($opps as $opp): ?>
              <?php
                $next = null;
                foreach ($store['tasks'] as $task) {
                    if (sales_crm_related_to_opportunity($store, $task, $opp) && empty($task['completed'])) {
                        $next = $task;
                        break;
                    }
                }
              ?>
              <tr>
                <td data-label="Opportunity"><a class="sales-crm-record-link" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>"><?= sales_crm_h($opp['name']) ?></a></td>
                <td data-label="Stage"><span class="sales-crm-status"><?= sales_crm_h($opp['stage']) ?></span></td>
                <td data-label="Source"><?= sales_crm_h($opp['source']) ?></td>
                <td data-label="Owner"><?= sales_crm_h($opp['owner']) ?></td>
                <td data-label="Next action"><?= sales_crm_h($next['title'] ?? '—') ?></td>
                <td data-label="Actions">
                  <div class="sales-crm-row-actions">
                    <a class="sales-crm-action sales-crm-action--read" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>">View</a>
                    <?php if (sales_crm_can('update')): ?>
                    <a class="sales-crm-action sales-crm-action--update" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opp['id']) ?>&amp;mode=edit">Edit</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>
<?php
sales_crm_render_end();
