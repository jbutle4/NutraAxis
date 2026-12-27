<?php
require dirname(__DIR__, 2) . '/includes/init.php';
require_once dirname(__DIR__, 2) . '/includes/list-page-header.php';
require_once dirname(__DIR__, 2) . '/includes/manuals/sales-manual.php';

auth_require_module_read('sales-manual');

$pageTitle = 'Sales User Guide | NutraAxis Operations';
$pageDescription = 'How to use Sales: CRM, order and sales reports, and territory assignments.';

require dirname(__DIR__, 2) . '/includes/head.php';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
  <main class="page-main">
    <div class="container page-inner mkt-manual">
      <?php portal_manual_render(sales_manual_definition()); ?>
    </div>
  </main>
<?php
require dirname(__DIR__, 2) . '/includes/footer.php';
