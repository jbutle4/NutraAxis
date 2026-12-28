<?php

require_once dirname(__DIR__) . '/includes/app.php';

function sales_crm_render_start(string $title, string $active): void
{
    $local = sales_crm_is_local_prototype();
    $pageTitle = $title . ' | NutraAxis Sales';
    $pageDescription = 'NutraAxis sales for leads, opportunities, and follow-up.';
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
    <div class="container page-inner page-no-sticky-top sales-crm-shell">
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
      <p class="sales-crm-hub-links">
        <a class="breadcrumb" href="<?= htmlspecialchars($hubBack['href']) ?>"><?= htmlspecialchars($hubBack['label']) ?></a>
        <?php if (sales_crm_is_live()): ?>
          <span class="sales-crm-prototype">GoHighLevel records · <?= (sales_crm_can('create') || sales_crm_can('update')) ? 'Changes are saved to GoHighLevel' : 'Read-only for your role' ?></span>
        <?php elseif (!$local): ?>
          <span class="sales-crm-prototype">CRM prototype · Sample records · Changes are not sent to GoHighLevel</span>
        <?php endif; ?>
        <a href="/sales/manual/#page-<?= htmlspecialchars($guideAnchor) ?>">User guide for this page</a>
      </p>
      <nav class="sales-crm-nav" aria-label="Sales">
        <a href="/sales-crm/" <?= $active === 'day' ? 'aria-current="page"' : '' ?>>My Day</a>
        <a href="/sales-crm/leads.php" <?= $active === 'leads' ? 'aria-current="page"' : '' ?>>Leads</a>
        <a href="/sales-crm/opportunities.php" <?= $active === 'opps' ? 'aria-current="page"' : '' ?>>Opportunities</a>
        <a href="/sales-crm/interact.php" <?= $active === 'log' ? 'aria-current="page"' : '' ?>>Interactions</a>
        <a href="/sales-crm/mapping.php" <?= $active === 'map' ? 'aria-current="page"' : '' ?>>GoHighLevel Mapping</a>
      </nav>
      <?php foreach (($store['warnings'] ?? []) as $warning): ?>
        <div class="admin-notice is-pending" role="status"><?= sales_crm_h($warning) ?></div>
      <?php endforeach; ?>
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
    $message = (string) ($result['error'] ?? ($result['message'] ?? ($state === 'pending' ? 'Saved as tentative. Confirm when back online.' : 'Saved.')));
    if (!empty($result['duplicate'])) {
        $message = 'Already saved. Retry did not create a duplicate.';
    }
    echo '<div class="admin-notice ' . sales_crm_h($class) . '" role="status">' . sales_crm_h($message);
    if (!empty($result['live']) && empty($result['ok']) && !empty($result['contact_id'])) {
        echo ' <a href="/sales-crm/contact.php?id=' . rawurlencode((string) $result['contact_id']) . '">View saved contact</a>';
    }
    if (!empty($result['live']) && !empty($result['visible_matches'])) {
        foreach ($result['visible_matches'] as $matchId) {
            echo ' <a href="/sales-crm/contact.php?id=' . rawurlencode((string) $matchId) . '">View existing contact</a>';
        }
    }
    if (!empty($result['ok']) && empty($result['duplicate']) && !sales_crm_is_live()) {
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

function sales_crm_can(string $action): bool
{
    if (sales_crm_is_live()) {
        return match ($action) {
            'create' => auth_can_create('ContactsList'),
            'update' => auth_can_update('ContactsList'),
            default => false,
        };
    }
    if (sales_crm_is_local_prototype()) {
        return true;
    }
    return match ($action) {
        'create' => auth_can_create('ContactsList'),
        'update' => auth_can_update('ContactsList'),
        'delete' => auth_can_delete('ContactsList'),
        default => false,
    };
}

/** @param list<array{key: string, label: string, href: string, kind: string}> $tabs */
function sales_crm_tabs(array $tabs, string $active): void
{
    echo '<nav class="sales-crm-tabs" aria-label="Record actions">';
    foreach ($tabs as $tab) {
        echo '<a class="sales-crm-tab sales-crm-tab--' . sales_crm_h($tab['kind']) . '" href="' . sales_crm_h($tab['href']) . '"'
            . ($tab['key'] === $active ? ' aria-current="page"' : '') . '>'
            . sales_crm_h($tab['label']) . '</a>';
    }
    echo '</nav>';
}

function sales_crm_badge(string $kind): string
{
    $labels = ['read' => 'View only', 'create' => 'Create', 'update' => 'Update'];
    return '<span class="sales-crm-badge sales-crm-badge--' . sales_crm_h($kind) . '">' . sales_crm_h($labels[$kind] ?? $kind) . '</span>';
}

function sales_crm_complete_task_form(array $task, string $return): string
{
    if (!empty($task['completed']) || !sales_crm_can('update')) {
        return '';
    }
    return '<form method="post" action="/sales-crm/action.php" class="sales-crm-inline-form">'
        . '<input type="hidden" name="csrf" value="' . sales_crm_h(sales_crm_csrf_token()) . '" />'
        . '<input type="hidden" name="action" value="complete_task" />'
        . '<input type="hidden" name="task_id" value="' . sales_crm_h((string) $task['id']) . '" />'
        . (sales_crm_is_live()
            ? '<input type="hidden" name="contact_id" value="' . sales_crm_h((string) ($task['contact_id'] ?? '')) . '" />'
                . sales_crm_request_field()
            : '')
        . '<input type="hidden" name="return" value="' . sales_crm_h($return) . '" />'
        . '<button class="sales-crm-action sales-crm-action--update" type="submit">Mark done</button></form>';
}

function sales_crm_request_field(array $draft = []): string
{
    if (!sales_crm_is_live()) {
        return '';
    }
    $id = (string) ($draft['request_id'] ?? '');
    if ($id === '') {
        $id = bin2hex(random_bytes(12));
    }
    return '<input type="hidden" name="request_id" value="' . sales_crm_h($id) . '" />';
}

function sales_crm_original_fields(array $values): string
{
    if (!sales_crm_is_live()) {
        return '';
    }
    $html = '';
    foreach ($values as $key => $value) {
        $html .= '<input type="hidden" name="original[' . sales_crm_h((string) $key) . ']" value="' . sales_crm_h((string) $value) . '" />';
    }
    return $html;
}
