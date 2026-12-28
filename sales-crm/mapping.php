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
          <p class="page-lead"><?= sales_crm_is_live() ? 'These GoHighLevel fields supply the records displayed in the Sales CRM.' : 'The prototype writes to a simulated store. These are the live GoHighLevel targets for the later integration.' ?></p>
        </div>
      </div>
      <section class="sales-crm-card sales-crm-card--read">
        <div class="sales-crm-card-head"><h2>Field mapping</h2><?= sales_crm_badge('read') ?></div>
        <div class="admin-table-wrap">
          <table class="admin-table sales-crm-table">
            <thead>
              <tr>
                <th>Sales UI</th>
                <th>GoHighLevel</th>
                <th>Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach (sales_crm_mapping() as $row): ?>
              <tr>
                <td data-label="Sales UI"><?= sales_crm_h($row['ui']) ?></td>
                <td data-label="GoHighLevel"><?= sales_crm_h($row['ghl']) ?></td>
                <td data-label="Notes"><?= sales_crm_h($row['notes']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
      <?php if (sales_crm_can('delete')): ?>
      <section class="sales-crm-card sales-crm-card--reset">
        <div class="sales-crm-card-head"><h2>Reset prototype data</h2></div>
        <p class="form-hint">Restore the original sample records. This removes all changes made in the CRM prototype.</p>
        <form method="post" action="/sales-crm/action.php" class="sales-crm-reset">
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="reset" />
          <button class="sales-crm-action sales-crm-action--reset" type="submit">Reset synthetic records</button>
        </form>
      </section>
      <?php endif; ?>
<?php
sales_crm_render_end();
