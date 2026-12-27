<?php
require dirname(__DIR__) . '/includes/sales-crm.php';
require __DIR__ . '/_layout.php';

$store = sales_crm_boot_page();
$query = trim((string) ($_GET['q'] ?? ''));
$results = sales_crm_search_contacts($store, $query);
$draft = $_SESSION['sales_crm_lead_draft'] ?? [];
$result = $_SESSION['sales_crm_result'] ?? null;
unset($_SESSION['sales_crm_result']);
$match = null;
if ($draft !== []) {
    $match = sales_crm_match_lead($store, $draft);
}

sales_crm_render_start('Find or capture a lead', 'leads');
sales_crm_notice(is_array($result) ? $result : null);
?>
      <div class="admin-header">
        <div>
          <div class="section-label">Sales</div>
          <h1>Find or capture a lead</h1>
          <p class="page-lead">Search first. Match by phone, then email. Review scanned details before save.</p>
        </div>
      </div>

      <search>
        <form class="admin-form sales-crm-search" method="get" action="/sales-crm/leads.php">
          <div class="form-group">
            <label for="q">Search contacts</label>
            <input class="form-input" type="search" id="q" name="q" value="<?= sales_crm_h($query) ?>" placeholder="Name, company, email, or phone" />
          </div>
          <button class="btn-primary" type="submit">Search</button>
        </form>
      </search>

      <section class="sales-crm-card">
        <h2>Matches</h2>
        <ul class="sales-crm-list">
          <?php foreach ($results as $contact): ?>
          <?php $company = sales_crm_company($store, $contact['company_id'] ?? null); ?>
          <li>
            <a href="/sales-crm/contact.php?id=<?= rawurlencode($contact['id']) ?>"><?= sales_crm_h(sales_crm_contact_name($contact)) ?></a>
            <span><?= sales_crm_h($company['name'] ?? 'No company') ?></span>
            <?php if (!empty($contact['shared_wells'])): ?><em>Shared Wells contact</em><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="sales-crm-card">
        <h2>Capture</h2>
        <div class="sales-crm-modes" role="tablist" aria-label="Capture mode">
          <button type="button" data-mode="badge" aria-pressed="true">Badge scan</button>
          <button type="button" data-mode="card" aria-pressed="false">Business card</button>
          <button type="button" data-mode="manual" aria-pressed="false">Manual entry</button>
        </div>
        <div class="sales-crm-scan" data-scan-panel>
          <p class="form-hint">Paste badge or card text, or use a sample. Review the extracted fields before saving.</p>
          <label for="scan-raw">Scanned text</label>
          <textarea class="form-input" id="scan-raw" rows="4"></textarea>
          <div class="sales-crm-actions">
            <button type="button" class="btn-secondary" data-sample-badge>Try sample badge</button>
            <button type="button" class="btn-secondary" data-sample-card>Try sample card</button>
            <button type="button" class="btn-primary" data-apply-scan>Apply scanned details</button>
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
          <input type="hidden" name="request_id" value="<?= sales_crm_h(bin2hex(random_bytes(8))) ?>" />
          <div class="form-group"><label for="first">First name</label><input class="form-input" id="first" name="first" required value="<?= sales_crm_h($draft['first'] ?? '') ?>" autocomplete="given-name" /></div>
          <div class="form-group"><label for="last">Last name</label><input class="form-input" id="last" name="last" required value="<?= sales_crm_h($draft['last'] ?? '') ?>" autocomplete="family-name" /></div>
          <div class="form-group"><label for="company">Clinic or company</label><input class="form-input" id="company" name="company" value="<?= sales_crm_h($draft['company'] ?? '') ?>" autocomplete="organization" /></div>
          <div class="form-group"><label for="email">Email</label><input class="form-input" id="email" name="email" type="email" value="<?= sales_crm_h($draft['email'] ?? '') ?>" autocomplete="email" /></div>
          <div class="form-group"><label for="phone">Phone</label><input class="form-input" id="phone" name="phone" type="tel" value="<?= sales_crm_h($draft['phone'] ?? '') ?>" autocomplete="tel" /></div>
          <div class="form-group">
            <label for="persona">Business type</label>
            <select class="form-input" id="persona" name="persona">
              <option value="">Select persona</option>
              <?php foreach (sales_crm_personas() as $persona): ?>
              <option value="<?= sales_crm_h($persona) ?>" <?= (($draft['persona'] ?? '') === $persona) ? 'selected' : '' ?>><?= sales_crm_h($persona) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group form-group--stacked"><label for="description">Company description</label><textarea class="form-input" id="description" name="description" rows="3"><?= sales_crm_h($draft['description'] ?? '') ?></textarea></div>
          <div class="form-group">
            <label for="source">Lead source</label>
            <select class="form-input" id="source" name="source">
              <?php foreach (sales_crm_lead_sources() as $source): ?>
              <option value="<?= sales_crm_h($source) ?>" <?= (($draft['source'] ?? 'Trade show') === $source) ? 'selected' : '' ?>><?= sales_crm_h($source) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label for="event">Event</label><input class="form-input" id="event" name="event" value="<?= sales_crm_h($draft['event'] ?? $store['event']) ?>" /></div>
          <div class="form-group"><label for="follow_up">Next follow-up</label><input class="form-input" id="follow_up" name="follow_up" type="date" value="<?= sales_crm_h($draft['follow_up'] ?? '') ?>" /></div>
          <div class="form-group form-group--stacked">
            <label class="checkbox-label"><input type="checkbox" name="simulate_fail" value="1" /> Simulate a failed save</label>
          </div>
          <button class="btn-primary" type="submit">Review and save lead</button>
        </form>
      </section>
<?php
sales_crm_render_end();
