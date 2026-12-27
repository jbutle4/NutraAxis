<?php
require dirname(__DIR__) . '/includes/init.php';

auth_require_module_read('sales');

header('Location: /#sales', true, 302);
exit;
