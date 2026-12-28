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
$tasks = array_values(array_filter($store['tasks'], fn(array $task): bool => sales_crm_related_to_opportunity($store, $task, $opp)));
$activities = array_values(array_filter($store['activities'], fn(array $row): bool => sales_crm_related_to_opportunity($store, $row, $opp)));
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);

$base = '/sales-crm/opportunity.php?id=' . rawurlencode($opp['id']);
$mode = (string) ($_GET['mode'] ?? 'view');
if (!in_array($mode, ['view', 'edit', 'task'], true)) {
    $mode = 'view';
}
$edit = $opp;
$editDraft = $_SESSION['sales_crm_opportunity_draft'] ?? null;
unset($_SESSION['sales_crm_opportunity_draft']);
if (!($mode === 'edit' && is_array($editDraft) && (string) ($editDraft['id'] ?? '') === (string) $opp['id'])) {
    $editDraft = [];
}
foreach (['name', 'stage', 'status', 'value', 'close_date', 'opportunity_type', 'owner_id'] as $field) {
    if (isset($editDraft[$field])) {
        $edit[$field] = $editDraft[$field];
    }
}
$live = sales_crm_is_live();
$opportunityTypes = $live ? ($store['field_options']['na_opportunity_type'] ?? []) : ['Provider', 'Platform', 'Distribution', 'International', 'White label'];
if ($live && $opportunityTypes === []) {
    $opportunityTypes = ['Provider', 'Platform', 'Distribution', 'International', 'White label'];
}
$originalValues = [];
if ($live) {
    foreach (['name', 'stage', 'status', 'value', 'close_date', 'opportunity_type', 'owner_id'] as $field) {
        $originalValues[$field] = $opp[$field] ?? '';
    }
    if (isset($editDraft['original']) && is_array($editDraft['original'])) {
        $originalValues = $editDraft['original'];
    }
}
$ownerOptions = $store['owner_options'] ?? [];
$sharedContact = !empty($contact['shared_wells']);
$taskDraft = $_SESSION['sales_crm_task_draft'] ?? [];
unset($_SESSION['sales_crm_task_draft']);
if ((string) ($taskDraft['opportunity_id'] ?? '') !== (string) $opp['id']) {
    $taskDraft = [];
}

sales_crm_render_start($opp['name'], 'opps');
?>
      <p class="sales-crm-parent"><a href="/sales-crm/opportunities.php">← All opportunities</a></p>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1><?= sales_crm_h($opp['name']) ?></h1>
          <p class="page-lead"><?= sales_crm_h($company['name'] ?? 'No company linked') ?> · <?= sales_crm_h($opp['stage']) ?></p>
        </div>
        <?php if ($contact && sales_crm_can('create')): ?>
        <a class="sales-crm-action sales-crm-action--create" href="/sales-crm/interact.php?contact_id=<?= rawurlencode($contact['id']) ?>&amp;opportunity_id=<?= rawurlencode($opp['id']) ?>">+ Log interaction</a>
        <?php endif; ?>
      </div>

      <?php
      $tabs = [['key' => 'view', 'label' => 'View details', 'href' => $base, 'kind' => 'read']];
      if (sales_crm_can('update')) {
          $tabs[] = ['key' => 'edit', 'label' => 'Update opportunity', 'href' => $base . '&mode=edit', 'kind' => 'update'];
      }
      if (sales_crm_can('create')) {
          $tabs[] = ['key' => 'task', 'label' => '+ Create task', 'href' => $base . '&mode=task', 'kind' => 'create'];
      }
      sales_crm_tabs($tabs, $mode);
      sales_crm_notice(is_array($result) ? $result : null);
      ?>

      <?php if ($mode === 'view'): ?>
      <div class="sales-crm-grid">
        <section class="sales-crm-card sales-crm-card--read">
          <div class="sales-crm-card-head"><h2>Opportunity details</h2><?= sales_crm_badge('read') ?></div>
          <dl class="detail-list detail-list-inline">
            <div><dt>Stage</dt><dd><?= sales_crm_h($opp['stage']) ?></dd></div>
            <div><dt>Value</dt><dd>$<?= sales_crm_h(number_format((float) $opp['value'], 0)) ?></dd></div>
            <div><dt>Expected close</dt><dd><?= sales_crm_h($opp['close_date'] !== '' ? $opp['close_date'] : 'Not set') ?></dd></div>
            <div><dt>Opportunity type</dt><dd><?= sales_crm_h(($opp['opportunity_type'] ?? '') !== '' ? $opp['opportunity_type'] : 'Not set') ?></dd></div>
            <?php if (sales_crm_is_live()): ?>
            <div><dt>Status</dt><dd><?= sales_crm_h(ucfirst($opp['status'])) ?></dd></div>
            <div><dt>Lead source</dt><dd><?= sales_crm_h($opp['source'] !== '' ? $opp['source'] : 'Not set') ?></dd></div>
            <div><dt>Source event</dt><dd><?= sales_crm_h($opp['event'] !== '' ? $opp['event'] : 'Not set') ?></dd></div>
            <?php if ($opp['opportunity_source'] !== '' && $opp['opportunity_source'] !== $opp['source']): ?>
            <div><dt>Opportunity source</dt><dd><?= sales_crm_h($opp['opportunity_source']) ?></dd></div>
            <?php endif; ?>
            <?php endif; ?>
            <div><dt>Contact</dt><dd><?= sales_crm_contact_link($store, $opp['contact_id'] ?? null) ?></dd></div>
            <div><dt>Business type</dt><dd><?= sales_crm_h(($company['persona'] ?? '') !== '' ? $company['persona'] : 'Not set') ?></dd></div>
            <div><dt>Contact owner</dt><dd><?= sales_crm_h($contact['owner'] ?? '—') ?></dd></div>
            <div><dt>Opportunity owner</dt><dd><?= sales_crm_h($opp['owner']) ?></dd></div>
          </dl>
        </section>

        <div>
          <section class="sales-crm-card sales-crm-card--read">
            <div class="sales-crm-card-head"><h2>Follow-up plan</h2><?= sales_crm_badge('read') ?></div>
            <?php if ($tasks === []): ?>
              <p class="sales-crm-empty">No tasks yet.</p>
            <?php else: ?>
            <ul class="sales-crm-list">
              <?php foreach ($tasks as $task): ?>
              <li class="<?= !empty($task['completed']) ? 'sales-crm-done' : '' ?>">
                <div class="sales-crm-list-main">
                  <strong><?= sales_crm_h($task['title']) ?></strong>
                  <span><?= $task['due'] !== '' ? 'Due ' . sales_crm_h($task['due']) : 'No due date' ?></span>
                </div>
                <span class="sales-crm-status"><?= !empty($task['completed']) ? 'Done' : 'Open' ?></span>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </section>
          <section class="sales-crm-card sales-crm-card--read">
            <div class="sales-crm-card-head"><h2>Interaction history</h2><?= sales_crm_badge('read') ?></div>
            <?php if (sales_crm_is_live()): ?>
              <p class="form-hint">GoHighLevel records interactions on the contact.</p>
            <?php endif; ?>
            <?php if ($activities === []): ?>
              <p class="sales-crm-empty"><?= sales_crm_is_live() ? 'No interactions recorded for this contact.' : 'No interactions recorded for this opportunity.' ?></p>
            <?php else: ?>
            <ul class="sales-crm-list">
              <?php foreach (array_reverse($activities) as $activity): ?>
              <li>
                <div class="sales-crm-list-main">
                  <strong><?= sales_crm_h(implode(' · ', array_filter([$activity['channel'], $activity['outcome']], static fn($v): bool => (string) $v !== ''))) ?></strong>
                  <?php if (($activity['notes'] ?? '') !== ''): ?><span><?= sales_crm_h($activity['notes']) ?></span><?php endif; ?>
                  <span><?= sales_crm_h(substr((string) ($activity['at'] ?? ''), 0, 10)) ?></span>
                </div>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </section>
        </div>
      </div>

      <?php elseif ($mode === 'edit' && sales_crm_can('update')): ?>
      <section class="sales-crm-card sales-crm-card--update">
        <div class="sales-crm-card-head"><h2>Update opportunity</h2><?= sales_crm_badge('update') ?></div>
        <form class="admin-form" method="post" action="/sales-crm/action.php">
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="update_opportunity" />
          <input type="hidden" name="id" value="<?= sales_crm_h($opp['id']) ?>" />
          <?= sales_crm_request_field($editDraft) ?>
          <?= sales_crm_original_fields($originalValues) ?>
          <?php if ($live && $sharedContact): ?>
            <p class="form-hint">Shared Wells contact. Saving changes only this NutraAxis opportunity. Contact details, owners, followers, tags, and source remain unchanged.</p>
          <?php endif; ?>
          <div class="sales-crm-fields">
            <?php if ($live): ?>
            <div class="form-group"><label for="name">Opportunity name</label><input class="form-input" id="name" name="name" maxlength="255" required value="<?= sales_crm_h($edit['name']) ?>" /></div>
            <?php endif; ?>
            <div class="form-group">
              <label for="stage">Stage</label>
              <select class="form-input" id="stage" name="stage">
                <?php if ($live && !in_array($edit['stage'], sales_crm_stages(), true)): ?>
                <option value="<?= sales_crm_h($edit['stage']) ?>" selected><?= sales_crm_h($edit['stage']) ?></option>
                <?php endif; ?>
                <?php foreach (sales_crm_stages() as $stage): ?>
                <option value="<?= sales_crm_h($stage) ?>" <?= $edit['stage'] === $stage ? 'selected' : '' ?>><?= sales_crm_h($stage) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label for="value">Value</label><input class="form-input" id="value" name="value" type="number" min="0" step="<?= $live ? '0.01' : '1' ?>" value="<?= sales_crm_h((string) $edit['value']) ?>" /></div>
            <div class="form-group"><label for="close_date">Expected close</label><input class="form-input" id="close_date" name="close_date" type="date" value="<?= sales_crm_h($edit['close_date']) ?>" /></div>
            <div class="form-group">
              <label for="opportunity_type">Opportunity type</label>
              <select class="form-input" id="opportunity_type" name="opportunity_type">
                <?php if ($live && (($opp['opportunity_type'] ?? '') === '' || ($edit['opportunity_type'] ?? '') === '')): ?>
                <option value="" <?= ($edit['opportunity_type'] ?? '') === '' ? 'selected' : '' ?>>Not set</option>
                <?php endif; ?>
                <?php foreach ($opportunityTypes as $type): ?>
                <option value="<?= sales_crm_h($type) ?>" <?= ($edit['opportunity_type'] ?? '') === $type ? 'selected' : '' ?>><?= sales_crm_h($type) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if ($live): ?>
            <div class="form-group">
              <label for="status">Status</label>
              <select class="form-input" id="status" name="status">
                <?php foreach (['open', 'won', 'lost', 'abandoned'] as $status): ?>
                <option value="<?= $status ?>" <?= ($edit['status'] ?? '') === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if (!$sharedContact): ?>
            <div class="form-group">
              <label for="owner_id">Opportunity owner</label>
              <select class="form-input" id="owner_id" name="owner_id">
                <?php if (($opp['owner_id'] ?? '') === ''): ?>
                <option value="" <?= ($edit['owner_id'] ?? '') === '' ? 'selected' : '' ?>>Unassigned</option>
                <?php elseif (!isset($ownerOptions[$opp['owner_id']])): ?>
                <option value="<?= sales_crm_h($opp['owner_id']) ?>" <?= ($edit['owner_id'] ?? '') === $opp['owner_id'] ? 'selected' : '' ?>><?= sales_crm_h($opp['owner']) ?></option>
                <?php endif; ?>
                <?php foreach ($ownerOptions as $ownerId => $ownerName): ?>
                <option value="<?= sales_crm_h((string) $ownerId) ?>" <?= ($edit['owner_id'] ?? '') === (string) $ownerId ? 'selected' : '' ?>><?= sales_crm_h($ownerName) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>
            <?php endif; ?>
          </div>
          <div class="sales-crm-form-footer">
            <button class="btn-primary sales-crm-save--update" type="submit">Save changes</button>
            <a class="btn-secondary" href="<?= sales_crm_h($base) ?>">Cancel</a>
          </div>
        </form>
      </section>

      <section class="sales-crm-card sales-crm-card--update">
        <div class="sales-crm-card-head"><h2>Update tasks</h2><?= sales_crm_badge('update') ?></div>
        <?php $openTasks = array_values(array_filter($tasks, fn(array $task): bool => empty($task['completed']))); ?>
        <?php if ($openTasks === []): ?>
          <p class="sales-crm-empty">No open tasks.</p>
        <?php else: ?>
        <ul class="sales-crm-list">
          <?php foreach ($openTasks as $task): ?>
          <li>
            <div class="sales-crm-list-main">
              <strong><?= sales_crm_h($task['title']) ?></strong>
              <span><?= $task['due'] !== '' ? 'Due ' . sales_crm_h($task['due']) : 'No due date' ?></span>
            </div>
            <?= sales_crm_complete_task_form($task, $base . '&mode=edit') ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>

      <?php elseif ($mode === 'task' && sales_crm_can('create')): ?>
      <section class="sales-crm-card sales-crm-card--create">
        <div class="sales-crm-card-head"><h2>Create follow-up task</h2><?= sales_crm_badge('create') ?></div>
        <form class="admin-form" method="post" action="/sales-crm/action.php">
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="add_task" />
          <?= sales_crm_request_field($taskDraft) ?>
          <input type="hidden" name="contact_id" value="<?= sales_crm_h($opp['contact_id']) ?>" />
          <input type="hidden" name="opportunity_id" value="<?= sales_crm_h($opp['id']) ?>" />
          <div class="sales-crm-fields">
            <div class="form-group"><label for="title">To-do</label><input class="form-input" id="title" name="title" required value="<?= sales_crm_h($taskDraft['title'] ?? '') ?>" /></div>
            <div class="form-group"><label for="due">Due date</label><input class="form-input" id="due" name="due" type="date" required value="<?= sales_crm_h($taskDraft['due'] ?? '') ?>" /></div>
            <?php if ($live): ?>
            <div class="form-group sales-crm-wide"><label for="body">Details</label><textarea class="form-input" id="body" name="body" rows="2"><?= sales_crm_h($taskDraft['body'] ?? '') ?></textarea></div>
            <?php endif; ?>
          </div>
          <div class="sales-crm-form-footer">
            <button class="btn-primary sales-crm-save--create" type="submit">Create task</button>
            <a class="btn-secondary" href="<?= sales_crm_h($base) ?>">Cancel</a>
          </div>
        </form>
      </section>
      <?php else: ?>
        <section class="sales-crm-card"><p class="sales-crm-empty">Your role does not allow this action. <a href="<?= sales_crm_h($base) ?>">View opportunity details</a></p></section>
      <?php endif; ?>
<?php
sales_crm_render_end();
