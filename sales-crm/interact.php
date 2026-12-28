<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$draft = $_SESSION['sales_crm_log_draft'] ?? [];
unset($_SESSION['sales_crm_log_draft']);
$contactId = (string) ($draft['contact_id'] ?? ($_GET['contact_id'] ?? ''));
$opportunityId = (string) ($draft['opportunity_id'] ?? ($_GET['opportunity_id'] ?? ''));
$contact = sales_crm_contact($store, $contactId);
$opportunity = sales_crm_opportunity($store, $opportunityId);
if ($opportunity && $contact && (string) ($opportunity['contact_id'] ?? '') !== (string) $contact['id']) {
    $opportunity = null;
    $opportunityId = '';
}
$contactOpportunities = $contact ? sales_crm_contact_opportunities($store, (string) $contact['id']) : [];
$lockOpportunity = $opportunity !== null;
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);
$canCreate = sales_crm_can('create');
$history = ($_GET['mode'] ?? '') === 'history' || !$canCreate;

$query = [];
if ($contact) {
    $query['contact_id'] = $contact['id'];
}
if ($opportunity) {
    $query['opportunity_id'] = $opportunity['id'];
}
$createUrl = '/sales-crm/interact.php' . ($query ? '?' . http_build_query($query) : '');
$historyUrl = '/sales-crm/interact.php?' . http_build_query($query + ['mode' => 'history']);

sales_crm_render_start('Interactions', 'log');
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>Interactions</h1>
          <p class="page-lead"><?= $history ? 'Review recorded calls, meetings, and emails.' : 'Record a call, meeting, or email with a contact.' ?></p>
        </div>
      </div>
      <?php
      $tabs = [];
      if ($canCreate) {
          $tabs[] = ['key' => 'create', 'label' => '+ Log interaction', 'href' => $createUrl, 'kind' => 'create'];
      }
      $tabs[] = ['key' => 'history', 'label' => 'View history', 'href' => $historyUrl, 'kind' => 'read'];
      sales_crm_tabs($tabs, $history ? 'history' : 'create');
      sales_crm_notice(is_array($result) ? $result : null);
      ?>

      <?php if ($history): ?>
      <?php
        $activities = array_reverse($store['activities'] ?? []);
        if ($opportunity) {
            $activities = array_values(array_filter($activities, fn(array $a): bool => sales_crm_related_to_opportunity($store, $a, $opportunity)));
        } elseif ($contact) {
            $activities = array_values(array_filter($activities, fn(array $a): bool => ($a['contact_id'] ?? '') === $contact['id'] || in_array($contact['id'], $a['contact_ids'] ?? [], true)));
        }
      ?>
      <section class="sales-crm-card sales-crm-card--read">
        <div class="sales-crm-card-head">
          <h2>Interaction history <span class="sales-crm-count"><?= count($activities) ?></span></h2>
          <?= sales_crm_badge('read') ?>
        </div>
        <?php if ($contact || $opportunity): ?>
          <p class="sales-crm-history-scope">Showing <?php if ($opportunity): ?><a class="sales-crm-opportunity-name" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opportunity['id']) ?>"><strong><?= sales_crm_h($opportunity['name']) ?></strong></a><?php else: ?><strong><?= sales_crm_h(sales_crm_contact_name($contact)) ?></strong><?php endif; ?>. <a href="/sales-crm/interact.php?mode=history">Show all interactions</a></p>
        <?php endif; ?>
        <?php if ($activities === []): ?>
          <p class="sales-crm-empty">No interactions recorded.</p>
        <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table sales-crm-table">
            <thead><tr><th>Date</th><th>Contact</th><th>Opportunity</th><th>Interaction</th><th>Notes</th></tr></thead>
            <tbody>
            <?php foreach ($activities as $activity): ?>
              <tr>
                <td data-label="Date"><?= sales_crm_h(substr((string) ($activity['at'] ?? ''), 0, 10)) ?></td>
                <td data-label="Contact"><?= sales_crm_contact_link($store, $activity['contact_id'] ?? null) ?></td>
                <td data-label="Opportunity"><?= sales_crm_h(sales_crm_activity_opportunity_text($store, $activity)) ?></td>
                <td data-label="Interaction"><div><?= sales_crm_h($activity['channel']) ?><span class="sales-crm-secondary"><?= sales_crm_h($activity['outcome']) ?></span></div></td>
                <td data-label="Notes"><?= sales_crm_h(($activity['notes'] ?? '') !== '' ? $activity['notes'] : '—') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>
      <?php else: ?>
      <section class="sales-crm-card sales-crm-card--create">
        <div class="sales-crm-card-head"><h2>New interaction</h2><?= sales_crm_badge('create') ?></div>
        <form class="admin-form sales-crm-log" method="post" action="/sales-crm/action.php" data-log-form>
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="log_interaction" />
          <input type="hidden" name="request_id" value="<?= sales_crm_h(sales_crm_is_live() && !empty($draft['request_id']) ? $draft['request_id'] : bin2hex(random_bytes(8))) ?>" />
          <div class="form-group">
            <label for="contact_id">Contact</label>
            <select class="form-input" id="contact_id" name="contact_id" required>
              <option value="">Choose a contact</option>
              <?php foreach ($store['contacts'] as $row): ?>
              <option value="<?= sales_crm_h($row['id']) ?>" <?= $contactId === $row['id'] ? 'selected' : '' ?>><?= sales_crm_h(sales_crm_contact_name($row)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group sales-crm-related-opportunity" data-locked-opportunity <?= $lockOpportunity ? '' : 'hidden' ?>>
            <label>Opportunity</label>
            <div class="form-static">
              <?php if ($opportunity): ?>
              <a class="sales-crm-opportunity-name" href="/sales-crm/opportunity.php?id=<?= rawurlencode($opportunity['id']) ?>"><strong><?= sales_crm_h($opportunity['name']) ?></strong></a>
              <span class="sales-crm-opportunity-id">ID: <?= sales_crm_h($opportunity['id']) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="form-group" data-opportunity-choice <?= $lockOpportunity ? 'hidden' : '' ?>>
            <label for="opportunity_id">Opportunity</label>
            <select class="form-input" id="opportunity_id" name="opportunity_id" <?= $lockOpportunity ? 'disabled' : '' ?> <?= !$lockOpportunity && $contactOpportunities !== [] ? 'required' : '' ?>>
              <option value=""><?= $contactOpportunities === [] ? 'No opportunity' : 'Choose an opportunity' ?></option>
              <?php foreach ($store['opportunities'] as $row): ?>
              <option value="<?= sales_crm_h($row['id']) ?>" data-contact="<?= sales_crm_h($row['contact_id'] ?? '') ?>" <?= $opportunityId === $row['id'] ? 'selected' : '' ?> <?= $contact && ($row['contact_id'] ?? '') !== $contact['id'] ? 'hidden' : '' ?>><?= sales_crm_h($row['name']) ?> · <?= sales_crm_h($row['id']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if ($lockOpportunity): ?>
          <input type="hidden" name="opportunity_id" value="<?= sales_crm_h($opportunityId) ?>" data-locked-opportunity-id />
          <?php endif; ?>

          <fieldset class="sales-crm-fieldset">
            <legend>Channel</legend>
            <div class="sales-crm-choice">
              <?php foreach (['In person', 'Online meeting', 'Phone', 'Email'] as $channel): ?>
              <label><input type="radio" name="channel" value="<?= sales_crm_h($channel) ?>" required <?= ($draft['channel'] ?? '') === $channel ? 'checked' : '' ?> /> <?= sales_crm_h($channel) ?></label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <fieldset class="sales-crm-fieldset">
            <legend>Outcome</legend>
            <div class="sales-crm-choice">
              <?php foreach (['Interested', 'Follow up', 'No answer', 'Not a fit'] as $outcome): ?>
              <label><input type="radio" name="outcome" value="<?= sales_crm_h($outcome) ?>" required <?= ($draft['outcome'] ?? '') === $outcome ? 'checked' : '' ?> /> <?= sales_crm_h($outcome) ?></label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <div class="form-group"><label for="notes">Notes</label><textarea class="form-input" id="notes" name="notes" rows="3" placeholder="Optional"><?= sales_crm_h($draft['notes'] ?? '') ?></textarea></div>

          <?php $hasFollowUp = !empty($draft['follow_title']) || !empty($draft['follow_due']) || !empty($draft['appointment_start']); ?>
          <details class="sales-crm-optional" <?= $hasFollowUp ? 'open' : '' ?>>
            <summary>Add a follow-up task or appointment <span>(optional)</span></summary>
            <div class="sales-crm-fields">
              <div class="form-group"><label for="follow_title">Follow-up task</label><input class="form-input" id="follow_title" name="follow_title" placeholder="Optional next action" value="<?= sales_crm_h($draft['follow_title'] ?? '') ?>" /></div>
              <div class="form-group"><label for="follow_due">Follow-up due</label><input class="form-input" id="follow_due" name="follow_due" type="date" value="<?= sales_crm_h($draft['follow_due'] ?? '') ?>" /></div>
              <div class="form-group"><label for="appointment_start"><?= sales_crm_is_live() ? 'Appointment (Central time)' : 'Appointment' ?></label><input class="form-input" id="appointment_start" name="appointment_start" type="datetime-local" value="<?= sales_crm_h($draft['appointment_start'] ?? '') ?>" /></div>
              <?php if (sales_crm_is_live()): ?>
              <div class="form-group">
                <label for="calendar_id">Appointment calendar</label>
                <select class="form-input" id="calendar_id" name="calendar_id">
                  <option value="">Choose a calendar</option>
                  <?php foreach (($store['calendars'] ?? []) as $calendarId => $calendarName): ?>
                  <option value="<?= sales_crm_h((string) $calendarId) ?>" <?= (($draft['calendar_id'] ?? '') === (string) $calendarId) ? 'selected' : '' ?>><?= sales_crm_h($calendarName) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <?php endif; ?>
              <div class="form-group form-group--stacked">
                <label class="checkbox-label"><input type="checkbox" name="offline" value="1" <?= !empty($draft['offline']) ? 'checked' : '' ?> /> Save appointment as tentative / offline</label>
              </div>
            </div>
          </details>

          <?php if (sales_crm_is_live()): ?>
          <p class="form-hint">The interaction is saved to this contact in GoHighLevel. The opportunity name and ID are saved on the interaction.</p>
          <?php else: ?>
          <details class="sales-crm-testing">
            <summary>Testing options</summary>
            <label class="checkbox-label"><input type="checkbox" name="simulate_fail" value="1" /> Simulate a failed save</label>
          </details>
          <p class="form-hint">Rep <?= sales_crm_h($store['rep']['name']) ?> and time are captured automatically.</p>
          <?php endif; ?>
          <div class="sales-crm-form-footer">
            <button class="btn-primary sales-crm-save--create" type="submit">Save interaction</button>
            <a class="btn-secondary" href="<?= sales_crm_h($opportunity ? '/sales-crm/opportunity.php?id=' . rawurlencode($opportunity['id']) : ($contact ? '/sales-crm/contact.php?id=' . rawurlencode($contact['id']) : '/sales-crm/')) ?>">Cancel</a>
          </div>
        </form>
      </section>
      <script>
      (() => {
        const form = document.querySelector('[data-log-form]');
        if (!form) return;
        const contact = form.querySelector('#contact_id');
        const choice = form.querySelector('[data-opportunity-choice]');
        const select = form.querySelector('#opportunity_id');
        const locked = form.querySelector('[data-locked-opportunity]');
        const lockedId = form.querySelector('[data-locked-opportunity-id]');
        const lockedContact = <?= json_encode($lockOpportunity ? (string) ($opportunity['contact_id'] ?? '') : '') ?>;
        const sync = () => {
          const contactId = contact.value;
          const keepLock = lockedContact !== '' && contactId === lockedContact;
          if (locked) locked.hidden = !keepLock;
          if (choice) choice.hidden = keepLock;
          if (lockedId) lockedId.disabled = !keepLock;
          if (!select) return;
          select.disabled = keepLock;
          let visible = 0;
          [...select.options].forEach((option) => {
            if (!option.value) return;
            const show = contactId !== '' && option.dataset.contact === contactId;
            option.hidden = !show;
            if (show) visible += 1;
            if (!show && option.selected) option.selected = false;
          });
          select.required = !keepLock && visible > 0;
          const empty = select.querySelector('option[value=""]');
          if (empty) empty.textContent = visible > 0 ? 'Choose an opportunity' : 'No opportunity';
        };
        contact.addEventListener('change', sync);
        sync();
      })();
      </script>
      <?php endif; ?>
<?php
sales_crm_render_end();
