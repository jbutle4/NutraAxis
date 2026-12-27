<?php

require_once dirname(__DIR__) . '/includes/app.php';

function sales_crm_render_start(string $title, string $active): void
{
    $local = sales_crm_is_local_prototype();
    $pageTitle = $title . ' | NutraAxis Sales';
    $pageDescription = 'NutraAxis sales prototype for leads, opportunities, and follow-up.';
    $pageStylesheets = ['/assets/css/sales-crm.css'];
    $bodyClass = 'sales-crm-body';
    $store = sales_crm_load();
    $rep = $store['rep']['name'] ?? 'Sales rep';

    if ($local) {
        require dirname(__DIR__) . '/includes/head.php';
        ?>
  <header class="sales-crm-top">
    <div class="sales-crm-top-inner">
      <a class="sales-crm-brand" href="/sales-crm/">NutraAxis Sales</a>
      <span class="sales-crm-rep"><?= sales_crm_h($rep) ?></span>
    </div>
    <p class="sales-crm-banner" role="status">Local prototype. Synthetic records and simulated GoHighLevel. No live writes.</p>
  </header>
        <?php
    } else {
        $activeSlug = 'sales-crm';
        require dirname(__DIR__) . '/includes/head.php';
        require dirname(__DIR__) . '/includes/header.php';
    }
    ?>
  <main class="page-main">
    <div class="container page-inner sales-crm-shell">
      <?php
      $hubBack = app_module_hub_back_link('sales-crm');
      $guideAnchors = [
          'day'     => 'sales-crm',
          'leads'   => 'sales-crm-leads',
          'opps'    => 'sales-crm-opportunities',
          'log'     => 'sales-crm-interact',
          'map'     => 'sales-crm-mapping',
      ];
      $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
      $guideAnchor = match ($script) {
          'contact.php'     => 'sales-crm-contact',
          'opportunity.php' => 'sales-crm-opportunity',
          default           => $guideAnchors[$active] ?? 'sales-crm',
      };
      ?>
      <?php if (!$local): ?>
        <div class="status-banner" role="status" style="margin-bottom: 16px;">
          <div>CRM prototype with sample records and simulated GoHighLevel. Changes are saved only in this portal and are not sent to GoHighLevel.</div>
        </div>
      <?php endif; ?>
      <p class="sales-crm-hub-links">
        <a class="breadcrumb" href="<?= htmlspecialchars($hubBack['href']) ?>"><?= htmlspecialchars($hubBack['label']) ?></a>
        <a href="/sales/manual/#page-<?= htmlspecialchars($guideAnchor) ?>">User guide for this page</a>
      </p>
      <nav class="sales-crm-nav" aria-label="Sales">
        <a href="/sales-crm/" <?= $active === 'day' ? 'aria-current="page"' : '' ?>>My Day</a>
        <a href="/sales-crm/leads.php" <?= $active === 'leads' ? 'aria-current="page"' : '' ?>>Leads</a>
        <a href="/sales-crm/opportunities.php" <?= $active === 'opps' ? 'aria-current="page"' : '' ?>>Opportunities</a>
        <a href="/sales-crm/interact.php" <?= $active === 'log' ? 'aria-current="page"' : '' ?>>Log</a>
        <a href="/sales-crm/mapping.php" <?= $active === 'map' ? 'aria-current="page"' : '' ?>>Mapping</a>
      </nav>
    <?php
}

function sales_crm_render_end(): void
{
    $local = sales_crm_is_local_prototype();
    ?>
    </div>
  </main>
  <script src="/assets/js/sales-crm.js?v=<?= (int) @filemtime(dirname(__DIR__) . '/assets/js/sales-crm.js') ?>"></script>
    <?php
    if ($local) {
        echo "</body></html>\n";
        return;
    }
    require dirname(__DIR__) . '/includes/footer.php';
}

function sales_crm_notice(?array $result): void
{
    if ($result === null) {
        return;
    }
    $state = (string) ($result['state'] ?? '');
    $class = $state === 'saved' ? 'is-success' : ($state === 'pending' ? 'is-pending' : 'is-error');
    $message = (string) ($result['error'] ?? ($state === 'pending' ? 'Saved as tentative. Confirm when back online.' : 'Saved.'));
    if (!empty($result['duplicate'])) {
        $message = 'Already saved. Retry did not create a duplicate.';
    }
    echo '<div class="admin-notice ' . sales_crm_h($class) . '" role="status">' . sales_crm_h($message);
    if (!empty($result['ok']) && empty($result['duplicate'])) {
        echo ' <form method="post" action="/sales-crm/action.php" class="sales-crm-inline-form">';
        echo '<input type="hidden" name="csrf" value="' . sales_crm_h(sales_crm_csrf_token()) . '" />';
        echo '<input type="hidden" name="action" value="undo" />';
        echo '<button type="submit" class="btn-secondary">Undo</button></form>';
    }
    echo '</div>';
}

function sales_crm_contact_link(array $store, ?string $contactId): string
{
    $contact = sales_crm_contact($store, $contactId);
    if ($contact === null) {
        return 'Unknown contact';
    }

    return '<a href="/sales-crm/contact.php?id=' . rawurlencode($contact['id']) . '">' . sales_crm_h(sales_crm_contact_name($contact)) . '</a>';
}
