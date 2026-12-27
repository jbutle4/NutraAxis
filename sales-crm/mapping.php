<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

sales_crm_boot_page();
sales_crm_render_start('Field mapping', 'map');
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>Field-to-GHL mapping</h1>
          <p class="page-lead">The prototype writes to a simulated store. These are the live GoHighLevel targets for the later integration.</p>
        </div>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr><th>Sales UI</th><th>GoHighLevel</th><th>Notes</th></tr>
          </thead>
          <tbody>
            <?php foreach (sales_crm_mapping() as $row): ?>
            <tr>
              <td><?= sales_crm_h($row['ui']) ?></td>
              <td><?= sales_crm_h($row['ghl']) ?></td>
              <td><?= sales_crm_h($row['notes']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <form method="post" action="/sales-crm/action.php" class="sales-crm-reset">
        <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
        <input type="hidden" name="action" value="reset" />
        <button class="btn-secondary" type="submit">Reset synthetic records</button>
      </form>
<?php
sales_crm_render_end();
