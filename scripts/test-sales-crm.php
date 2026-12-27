#!/usr/bin/env php
<?php

declare(strict_types=1);

$storePath = sys_get_temp_dir() . '/nutraaxis-sales-crm-test.json';
putenv('SALES_CRM_STORE=' . $storePath);
$_ENV['SALES_CRM_STORE'] = $storePath;

require dirname(__DIR__) . '/includes/sales-crm.php';

$failures = 0;

function sales_crm_assert(bool $ok, string $message): void
{
    global $failures;
    if ($ok) {
        echo "PASS  {$message}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$message}\n";
}

sales_crm_reset();

$created = sales_crm_create_lead([
    'first' => 'Eden',
    'last' => 'Walsh',
    'email' => 'eden.walsh@example.test',
    'company' => 'Walsh Direct Care',
    'persona' => 'General Practice',
    'source' => 'Direct',
    'follow_up' => sales_crm_today(),
    'request_id' => 'req-email-only',
]);
sales_crm_assert(!empty($created['ok']), 'email-only lead saves');
$store = sales_crm_load();
$contact = sales_crm_contact($store, $created['contact_id'] ?? '');
sales_crm_assert($contact !== null && ($contact['phone'] ?? '') === '', 'email-only lead has no phone');
$follow = array_values(array_filter($store['tasks'], fn(array $task): bool => ($task['contact_id'] ?? '') === ($created['contact_id'] ?? '')));
sales_crm_assert($follow !== [], 'email-only lead creates a follow-up task');

$retry = sales_crm_create_lead([
    'first' => 'Eden',
    'last' => 'Walsh',
    'email' => 'eden.walsh@example.test',
    'request_id' => 'req-email-only',
]);
sales_crm_assert(!empty($retry['duplicate']), 'retry does not duplicate the email-only lead');

$shared = sales_crm_create_lead([
    'first' => 'Casey',
    'last' => 'Shared',
    'email' => 'casey.shared@example.test',
    'phone' => '5550101888',
    'request_id' => 'req-shared',
]);
sales_crm_assert(empty($shared['ok']) && ($shared['state'] ?? '') === 'conflict', 'shared Wells contact is blocked');

$conflict = sales_crm_match_lead(sales_crm_load(), [
    'phone' => '5550101999',
    'email' => 'dana.two@example.test',
]);
sales_crm_assert(!empty($conflict['conflict']), 'phone and email conflict is flagged');

$stage = sales_crm_update_opportunity([
    'id' => 'syn-op-blair',
    'stage' => 'Contacted',
]);
sales_crm_assert(!empty($stage['ok']), 'stage progression saves');
$store = sales_crm_load();
$blair = sales_crm_opportunity($store, 'syn-op-blair');
sales_crm_assert(($blair['stage'] ?? '') === 'Contacted', 'Blair opportunity moved to Contacted');

$log = sales_crm_log_interaction([
    'contact_id' => 'syn-ct-blair',
    'opportunity_id' => 'syn-op-blair',
    'channel' => 'Email',
    'outcome' => 'Follow up',
    'request_id' => 'req-email-log',
]);
sales_crm_assert(!empty($log['ok']), 'quick email log saves');

$appt = sales_crm_add_appointment([
    'contact_id' => 'syn-ct-avery',
    'opportunity_id' => 'syn-op-avery',
    'title' => 'Northstar follow-up',
    'start' => sales_crm_today() . 'T16:30',
    'offline' => true,
]);
sales_crm_assert(($appt['state'] ?? '') === 'pending', 'offline appointment stays tentative');
$store = sales_crm_load();
$pendingId = $store['pending'][0]['id'] ?? '';
$retried = sales_crm_retry_pending($pendingId);
sales_crm_assert(!empty($retried['ok']), 'offline appointment retry confirms');

sales_crm_set_fail_next(true);
$failed = sales_crm_create_lead([
    'first' => 'Fail',
    'last' => 'Case',
    'email' => 'fail.case@example.test',
    'request_id' => 'req-fail',
]);
sales_crm_assert(($failed['state'] ?? '') === 'failed', 'simulated save failure is reported');
$store = sales_crm_load();
$stillMissing = sales_crm_match_lead($store, ['email' => 'fail.case@example.test']);
sales_crm_assert($stillMissing['matches'] === [], 'failed save does not create a contact');

$badge = sales_crm_parse_badge('LM://SYN-1001|Synthetic Expo 2026|Riley|Patel|Lakeside Clinic');
sales_crm_assert(($badge['first'] ?? '') === 'Riley' && ($badge['company'] ?? '') === 'Lakeside Clinic', 'badge scan parsing preserves capture fields');

if (is_file($storePath)) {
    unlink($storePath);
}

if ($failures > 0) {
    fwrite(STDERR, "{$failures} sales CRM test(s) failed.\n");
    exit(1);
}

echo "All sales CRM prototype tests passed.\n";
