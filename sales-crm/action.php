<?php
require dirname(__DIR__) . '/includes/app.php';
require dirname(__DIR__) . '/includes/sales-crm.php';

sales_crm_boot_page();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sales_crm_redirect('/sales-crm/');
}
sales_crm_require_csrf();

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$return = is_string($_POST['return'] ?? null) ? $_POST['return'] : '';
if ($return === '' || !str_starts_with($return, '/sales-crm/')) {
    $return = '/sales-crm/';
}

if (sales_crm_is_live()) {
    require_once dirname(__DIR__) . '/includes/sales-crm-ghl-write.php';
    $permissions = [
        'create_lead' => 'create',
        'add_task' => 'create',
        'log_interaction' => 'create',
        'update_opportunity' => 'update',
        'update_contact' => 'update',
        'complete_task' => 'update',
    ];
    if (!isset($permissions[$action])) {
        http_response_code(400);
        exit('This action is not available in the live Sales CRM.');
    }
    $allowed = $permissions[$action] === 'create'
        ? auth_can_create('ContactsList')
        : auth_can_update('ContactsList');
    if (!$allowed) {
        auth_render_access_denied('You do not have permission to make this change in the Sales CRM.');
        exit;
    }

    $post = [];
    foreach ($_POST as $key => $value) {
        if (is_string($value)) {
            $post[$key] = $value;
        } elseif ($key === 'original' && is_array($value)) {
            $post[$key] = array_filter($value, 'is_string');
        } else {
            http_response_code(400);
            exit('Invalid form data.');
        }
    }
    $result = sales_crm_ghl_write($action, $post);
    $result['live'] = true;
    $id = static fn(string $key): string => rawurlencode((string) ($post[$key] ?? ''));

    switch ($action) {
        case 'create_lead':
            $return = '/sales-crm/leads.php?mode=create';
            if (!empty($result['ok'])) {
                $return = '/sales-crm/contact.php?id=' . rawurlencode((string) $result['contact_id']);
            } else {
                $_SESSION['sales_crm_lead_draft'] = $post;
            }
            break;
        case 'update_opportunity':
            $return = '/sales-crm/opportunity.php?id=' . $id('id');
            if (empty($result['ok'])) {
                $_SESSION['sales_crm_opportunity_draft'] = $post;
                $return .= '&mode=edit';
            }
            break;
        case 'update_contact':
            $return = '/sales-crm/contact.php?id=' . $id('id');
            if (empty($result['ok'])) {
                $_SESSION['sales_crm_contact_draft'] = $post;
                $return .= '&mode=edit';
            }
            break;
        case 'add_task':
            $return = '/sales-crm/opportunity.php?id=' . $id('opportunity_id');
            if (empty($result['ok'])) {
                $_SESSION['sales_crm_task_draft'] = $post;
                $return .= '&mode=task';
            }
            break;
        case 'log_interaction':
            $return = '/sales-crm/contact.php?id=' . $id('contact_id');
            if (empty($result['ok'])) {
                $_SESSION['sales_crm_log_draft'] = $post;
                $return = '/sales-crm/interact.php?' . http_build_query([
                    'contact_id' => $post['contact_id'] ?? '',
                    'opportunity_id' => $post['opportunity_id'] ?? '',
                ]);
            }
            break;
    }
    $_SESSION['sales_crm_result'] = $result;
    sales_crm_redirect($return);
}

if (!sales_crm_is_local_prototype()) {
    $allowed = match ($action) {
        'create_lead', 'add_task', 'log_interaction' => auth_can_create('ContactsList'),
        'update_opportunity', 'complete_task', 'retry', 'undo' => auth_can_update('ContactsList'),
        'reset' => auth_can_delete('ContactsList'),
        default => true,
    };
    if (!empty($_POST['simulate_fail']) && !auth_can_update('ContactsList')) {
        $allowed = false;
    }
    if (!$allowed) {
        auth_render_access_denied('You do not have permission to make this change in the Sales CRM.');
    }
}

if (!empty($_POST['simulate_fail'])) {
    sales_crm_set_fail_next(true);
}

$result = ['ok' => false, 'error' => 'Unknown action.', 'state' => 'failed'];

switch ($action) {
    case 'create_lead':
        $_SESSION['sales_crm_lead_draft'] = $_POST;
        $result = sales_crm_create_lead($_POST);
        if (!empty($result['ok'])) {
            unset($_SESSION['sales_crm_lead_draft']);
            $return = '/sales-crm/contact.php?id=' . rawurlencode((string) $result['contact_id']);
        } else {
            $return = '/sales-crm/leads.php?mode=create';
        }
        break;
    case 'update_opportunity':
        $result = sales_crm_update_opportunity($_POST);
        $return = '/sales-crm/opportunity.php?id=' . rawurlencode((string) ($_POST['id'] ?? ''));
        if (empty($result['ok'])) {
            $_SESSION['sales_crm_opportunity_draft'] = $_POST;
            $return .= '&mode=edit';
        }
        break;
    case 'add_task':
        $result = sales_crm_add_task($_POST);
        $return = '/sales-crm/opportunity.php?id=' . rawurlencode((string) ($_POST['opportunity_id'] ?? ''));
        if (empty($result['ok'])) {
            $_SESSION['sales_crm_task_draft'] = $_POST;
            $return .= '&mode=task';
        }
        break;
    case 'complete_task':
        $result = sales_crm_complete_task((string) ($_POST['task_id'] ?? ''));
        break;
    case 'log_interaction':
        $result = sales_crm_log_interaction($_POST);
        $contactId = (string) ($_POST['contact_id'] ?? '');
        $return = $contactId !== '' ? '/sales-crm/contact.php?id=' . rawurlencode($contactId) : '/sales-crm/interact.php';
        if (empty($result['ok'])) {
            $_SESSION['sales_crm_log_draft'] = $_POST;
            $return = '/sales-crm/interact.php?' . http_build_query([
                'contact_id' => $contactId,
                'opportunity_id' => (string) ($_POST['opportunity_id'] ?? ''),
            ]);
        }
        break;
    case 'retry':
        $result = sales_crm_retry_pending((string) ($_POST['pending_id'] ?? ''));
        $return = '/sales-crm/';
        break;
    case 'undo':
        $result = sales_crm_undo();
        break;
    case 'reset':
        sales_crm_reset();
        $result = ['ok' => true, 'state' => 'saved'];
        $return = '/sales-crm/';
        break;
}

$_SESSION['sales_crm_result'] = $result;
sales_crm_redirect($return);
