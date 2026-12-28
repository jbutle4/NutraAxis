<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$query = trim((string) ($_GET['q'] ?? ''));
$results = sales_crm_search_contacts($store, $query);
$draft = $_SESSION['sales_crm_lead_draft'] ?? [];
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);
$creating = ($_GET['mode'] ?? '') === 'create' || $draft !== [];
// A draft is restored once, so returning to the contact list shows the list.
unset($_SESSION['sales_crm_lead_draft']);
$canCreate = sales_crm_can('create');
$match = null;
if ($draft !== []) {
    $match = sales_crm_match_lead($store, $draft);
}

sales_crm_render_start($creating ? 'Create lead' : 'Leads', 'leads');
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1><?= $creating ? 'Create lead' : 'Leads' ?></h1>
          <p class="page-lead"><?= $creating ? 'Add a contact and its initial opportunity.' : 'Find and review existing contacts.' ?></p>
        </div>
      </div>
      <?php
      $tabs = [['key' => 'read', 'label' => 'View leads', 'href' => '/sales-crm/leads.php', 'kind' => 'read']];
      if ($canCreate) {
          $tabs[] = ['key' => 'create', 'label' => '+ Create lead', 'href' => '/sales-crm/leads.php?mode=create', 'kind' => 'create'];
      }
      sales_crm_tabs($tabs, $creating ? 'create' : 'read');
      sales_crm_notice(is_array($result) ? $result : null);
      ?>

      <?php if (!$creating): ?>
      <section class="sales-crm-card sales-crm-card--read">
        <div class="sales-crm-card-head">
          <h2>Contacts <span class="sales-crm-count"><?= count($results) ?></span></h2>
          <?= sales_crm_badge('read') ?>
        </div>
        <search>
          <form class="admin-form sales-crm-search" method="get" action="/sales-crm/leads.php">
            <div class="form-group sales-crm-search-main">
              <label for="q">Search contacts</label>
              <input class="form-input" type="search" id="q" name="q" value="<?= sales_crm_h($query) ?>" placeholder="Name, company, email, or phone" />
            </div>
            <div class="sales-crm-actions">
              <button class="sales-crm-action sales-crm-action--read" type="submit">Search</button>
              <?php if ($query !== ''): ?><a class="sales-crm-action" href="/sales-crm/leads.php">Clear</a><?php endif; ?>
            </div>
          </form>
        </search>
        <?php if ($results === []): ?>
          <p class="sales-crm-empty">No contacts found.</p>
        <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table sales-crm-table">
            <thead><tr><th>Contact</th><th>Company</th><th>Email / phone</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($results as $contact): ?>
              <?php
                $company = sales_crm_company($store, $contact['company_id'] ?? null);
                $related = array_values(array_filter($store['opportunities'], fn(array $o): bool => ($o['contact_id'] ?? '') === $contact['id']));
              ?>
              <tr>
                <td data-label="Contact"><div>
                  <a class="sales-crm-record-link" href="/sales-crm/contact.php?id=<?= rawurlencode($contact['id']) ?>"><?= sales_crm_h(sales_crm_contact_name($contact)) ?></a>
                  <?php if (!empty($contact['shared_wells'])): ?><em class="sales-crm-shared">Shared Wells contact</em><?php endif; ?>
                </div></td>
                <td data-label="Company"><?= sales_crm_h($company['name'] ?? 'No company') ?></td>
                <td data-label="Email / phone"><div>
                  <?= sales_crm_h($contact['email'] ?: '—') ?>
                  <?php if (!empty($contact['phone'])): ?><span class="sales-crm-secondary"><?= sales_crm_h($contact['phone']) ?></span><?php endif; ?>
                </div></td>
                <td data-label="Actions">
                  <div class="sales-crm-row-actions">
                    <a class="sales-crm-action sales-crm-action--read" href="/sales-crm/contact.php?id=<?= rawurlencode($contact['id']) ?>">View</a>
                    <?php if (sales_crm_can('update') && count($related) === 1): ?>
                      <a class="sales-crm-action sales-crm-action--update" href="/sales-crm/opportunity.php?id=<?= rawurlencode($related[0]['id']) ?>&amp;mode=edit">Edit opportunity</a>
                    <?php elseif (sales_crm_can('update') && count($related) > 1): ?>
                      <a class="sales-crm-action sales-crm-action--update" href="/sales-crm/contact.php?id=<?= rawurlencode($contact['id']) ?>#contact-opportunities">Opportunities</a>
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
      <?php elseif (!$canCreate): ?>
        <section class="sales-crm-card"><p class="sales-crm-empty">Your role does not allow creating leads.</p></section>
      <?php else: ?>
      <section class="sales-crm-card sales-crm-card--create">
        <div class="sales-crm-card-head">
          <h2>New lead</h2>
          <?= sales_crm_badge('create') ?>
        </div>
        <p class="form-hint">The portal checks for an existing contact by phone, then email, before saving.</p>
        <div class="sales-crm-modes" aria-label="Entry method">
          <button type="button" data-mode="manual" aria-pressed="true">Manual entry</button>
          <button type="button" data-mode="badge" aria-pressed="false">Badge scan</button>
          <button type="button" data-mode="card" aria-pressed="false">Business card</button>
        </div>
        <div class="sales-crm-scan" data-scan-panel hidden>
          <p class="form-hint"><?= sales_crm_is_live() ? 'Paste badge or card text. Review the extracted fields before saving.' : 'Paste badge or card text, or use a sample. Review the extracted fields before saving.' ?></p>
          <div class="admin-form">
            <div class="form-group"><label for="scan-raw">Scanned text</label><textarea class="form-input" id="scan-raw" rows="3"></textarea></div>
          </div>
          <div class="sales-crm-actions">
            <?php if (!sales_crm_is_live()): ?>
            <button type="button" class="sales-crm-action" data-sample-badge>Try sample badge</button>
            <button type="button" class="sales-crm-action" data-sample-card>Try sample card</button>
            <?php endif; ?>
            <button type="button" class="sales-crm-action sales-crm-action--create" data-apply-scan>Apply scanned details</button>
          </div>
          <p class="form-hint" data-scan-msg role="status"></p>
        </div>

        <?php if (is_array($match) && ($match['matches'] !== [] || $match['conflict'])): ?>
        <div class="admin-notice <?= $match['conflict'] ? 'is-error' : 'is-pending' ?>" role="status">
          <?= sales_crm_h($match['conflict'] ? $match['reason'] : 'Existing contact found. Open it instead of creating a duplicate.') ?>
          <ul>
            <?php foreach ($match['matches'] as $contact): ?>
            <li><a href="/sales-crm/contact.php?id=<?= rawurlencode($contact['id']) ?>"><?= sales_crm_h(sales_crm_contact_name($contact)) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <form class="admin-form" method="post" action="/sales-crm/action.php" data-lead-form>
          <input type="hidden" name="csrf" value="<?= sales_crm_h(sales_crm_csrf_token()) ?>" />
          <input type="hidden" name="action" value="create_lead" />
          <input type="hidden" name="request_id" value="<?= sales_crm_h(sales_crm_is_live() && !empty($draft['request_id']) ? $draft['request_id'] : bin2hex(random_bytes(8))) ?>" />
          <h3 class="sales-crm-subhead">Contact details</h3>
          <div class="sales-crm-fields">
            <div class="form-group"><label for="first">First name</label><input class="form-input" id="first" name="first" required value="<?= sales_crm_h($draft['first'] ?? '') ?>" autocomplete="given-name" /></div>
            <div class="form-group"><label for="last">Last name</label><input class="form-input" id="last" name="last" required value="<?= sales_crm_h($draft['last'] ?? '') ?>" autocomplete="family-name" /></div>
            <div class="form-group"><label for="email">Email</label><input class="form-input" id="email" name="email" type="email" value="<?= sales_crm_h($draft['email'] ?? '') ?>" autocomplete="email" /></div>
            <div class="form-group"><label for="phone">Phone</label><input class="form-input" id="phone" name="phone" type="tel" value="<?= sales_crm_h($draft['phone'] ?? '') ?>" autocomplete="tel" /></div>
          </div>
          <h3 class="sales-crm-subhead">Company</h3>
          <div class="sales-crm-fields">
            <div class="form-group"><label for="company">Clinic or company</label><input class="form-input" id="company" name="company" value="<?= sales_crm_h($draft['company'] ?? '') ?>" autocomplete="organization" /></div>
            <div class="form-group">
              <label for="persona">Business type</label>
              <select class="form-input" id="persona" name="persona">
                <option value="">Select persona</option>
                <?php foreach ((sales_crm_is_live() && !empty($store['field_options']['account_persona']) ? $store['field_options']['account_persona'] : sales_crm_personas()) as $persona): ?>
                <option value="<?= sales_crm_h($persona) ?>" <?= (($draft['persona'] ?? '') === $persona) ? 'selected' : '' ?>><?= sales_crm_h($persona) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group sales-crm-wide"><label for="description">Company description</label><textarea class="form-input" id="description" name="description" rows="2"><?= sales_crm_h($draft['description'] ?? '') ?></textarea></div>
          </div>
          <h3 class="sales-crm-subhead">Source and follow-up</h3>
          <div class="sales-crm-fields">
            <div class="form-group">
              <label for="source">Lead source</label>
              <select class="form-input" id="source" name="source">
                <?php foreach (sales_crm_lead_sources() as $source): ?>
                <option value="<?= sales_crm_h($source) ?>" <?= (($draft['source'] ?? 'Trade show') === $source) ? 'selected' : '' ?>><?= sales_crm_h($source) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label for="event">Event</label><input class="form-input" id="event" name="event" value="<?= sales_crm_h($draft['event'] ?? $store['event']) ?>" /></div>
            <?php if (sales_crm_is_live()): ?>
            <div class="form-group">
              <label for="opportunity_type">Opportunity type</label>
              <select class="form-input" id="opportunity_type" name="opportunity_type">
                <option value="">Not set</option>
                <?php foreach (($store['field_options']['na_opportunity_type'] ?? ['Provider', 'Platform', 'Distribution', 'International', 'White label']) as $type): ?>
                <option value="<?= sales_crm_h($type) ?>" <?= (($draft['opportunity_type'] ?? '') === $type) ? 'selected' : '' ?>><?= sales_crm_h($type) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>
            <div class="form-group"><label for="follow_up">Next follow-up</label><input class="form-input" id="follow_up" name="follow_up" type="date" value="<?= sales_crm_h($draft['follow_up'] ?? '') ?>" /></div>
          </div>
          <?php if (sales_crm_is_live()): ?>
            <p class="form-hint">New leads start in New Lead and are assigned to Robin Olinto in GoHighLevel.</p>
          <?php else: ?>
          <details class="sales-crm-testing">
            <summary>Testing options</summary>
            <label class="checkbox-label"><input type="checkbox" name="simulate_fail" value="1" /> Simulate a failed save</label>
          </details>
          <?php endif; ?>
          <div class="sales-crm-form-footer">
            <button class="btn-primary sales-crm-save--create" type="submit">Create lead</button>
            <a class="btn-secondary" href="/sales-crm/leads.php">Cancel</a>
          </div>
        </form>
      </section>
      <?php endif; ?>
<?php
sales_crm_render_end();
