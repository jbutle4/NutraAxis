<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$contactId = (string) ($_GET['contact_id'] ?? '');
$opportunityId = (string) ($_GET['opportunity_id'] ?? '');
$contact = sales_crm_contact($store, $contactId);
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

sales_crm_render_start('Log interaction', 'log');
sales_crm_notice(is_array($result) ? $result : null);
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>Log interaction</h1>
          <p class="page-lead">Two taps after the contact is known: channel, then outcome. Notes and follow-up stay optional.</p>
        </div>
      </div>

      <form class="admin-form sales-crm-log" method="post" action="/sales-crm/action.php" data-log-form>
        <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
        <input type="hidden" name="action" value="log_interaction" />
        <input type="hidden" name="request_id" value="<?= sales_crm_h(bin2hex(random_bytes(8))) ?>" />
        <input type="hidden" name="opportunity_id" value="<?= sales_crm_h($opportunityId) ?>" />
        <div class="form-group">
          <label for="contact_id">Contact</label>
          <select class="form-input" id="contact_id" name="contact_id" required>
            <option value="">Choose a contact</option>
            <?php foreach ($store['contacts'] as $row): ?>
            <option value="<?= sales_crm_h($row['id']) ?>" <?= $contactId === $row['id'] ? 'selected' : '' ?>><?= sales_crm_h(sales_crm_contact_name($row)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <fieldset class="form-group--stacked">
          <legend>Channel</legend>
          <div class="sales-crm-choice">
            <?php foreach (['In person', 'Online meeting', 'Phone', 'Email'] as $channel): ?>
            <label><input type="radio" name="channel" value="<?= sales_crm_h($channel) ?>" required /> <?= sales_crm_h($channel) ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <fieldset class="form-group--stacked">
          <legend>Outcome</legend>
          <div class="sales-crm-choice">
            <?php foreach (['Interested', 'Follow up', 'No answer', 'Not a fit'] as $outcome): ?>
            <label><input type="radio" name="outcome" value="<?= sales_crm_h($outcome) ?>" required /> <?= sales_crm_h($outcome) ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="form-group form-group--stacked"><label for="notes">Notes</label><textarea class="form-input" id="notes" name="notes" rows="3"></textarea></div>
        <div class="form-group"><label for="follow_title">Follow-up task</label><input class="form-input" id="follow_title" name="follow_title" placeholder="Optional next action" /></div>
        <div class="form-group"><label for="follow_due">Follow-up due</label><input class="form-input" id="follow_due" name="follow_due" type="date" /></div>
        <div class="form-group"><label for="appointment_start">Appointment</label><input class="form-input" id="appointment_start" name="appointment_start" type="datetime-local" /></div>
        <div class="form-group form-group--stacked">
          <label class="checkbox-label"><input type="checkbox" name="offline" value="1" /> Save appointment as tentative / offline</label>
        </div>
        <div class="form-group form-group--stacked">
          <label class="checkbox-label"><input type="checkbox" name="simulate_fail" value="1" /> Simulate a failed save</label>
        </div>
        <p class="form-hint">Rep <?= sales_crm_h($store['rep']['name']) ?> and time are captured automatically.<?= $contact ? ' Logging for ' . sales_crm_h(sales_crm_contact_name($contact)) . '.' : '' ?></p>
        <button class="btn-primary" type="submit">Save interaction</button>
      </form>
<?php
sales_crm_render_end();
