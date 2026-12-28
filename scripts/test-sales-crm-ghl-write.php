<?php

declare(strict_types=1);

putenv('WEBSITE_SITE_NAME=nutraaxisweb');
putenv('GHL_CRM_TOKEN=synthetic-crm-token');
putenv('GHL_CRM_LOCATION_ID=synthetic-location');
putenv('GHL_PIT=synthetic-marketing-token');
$temp = sys_get_temp_dir() . '/crm-write-' . bin2hex(random_bytes(6));
mkdir($temp, 0700, true);
putenv('SALES_CRM_STORE=' . $temp . '/store.json');

require dirname(__DIR__) . '/includes/sales-crm.php';
require dirname(__DIR__) . '/includes/sales-crm-ghl-write.php';
require __DIR__ . '/fixtures/sales-crm-ghl-write.php';

$failures = 0;
function check_write(bool $ok, string $message): void
{
    global $failures;
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $message . "\n";
    if (!$ok) {
        $failures++;
    }
}

function crm_write(string $action, array $input): array
{
    $input += ['request_id' => bin2hex(random_bytes(12))];
    return sales_crm_ghl_write($action, $input);
}

function crm_mutations(): array
{
    return array_values(array_filter($GLOBALS['crm_fixture']['requests'], static function (array $r): bool {
        return $r['method'] !== 'GET'
            && !str_ends_with($r['path'], '/search');
    }));
}

function crm_clear_requests(): void
{
    $GLOBALS['crm_fixture']['requests'] = [];
}

$GLOBALS['sales_crm_ghl_transport'] = 'sales_crm_write_fixture_transport';
sales_crm_write_fixture_reset();

try {
    $lead = [
        'request_id' => 'lead-request-1',
        'first' => 'New', 'last' => 'Lead', 'email' => 'new@example.test',
        'company' => 'New Synthetic Company', 'persona' => 'General Practice',
        'description' => 'Synthetic description', 'source' => 'Trade show',
        'event' => 'Synthetic Expo', 'follow_up' => '2027-02-01',
    ];
    $r = crm_write('create_lead', $lead);
    check_write(!empty($r['ok']), 'email-only lead is created' . (empty($r['ok']) ? ': ' . $r['error'] : ''));
    $cid = $r['contact_id'] ?? '';
    $oid = $r['opportunity_id'] ?? '';
    $f = $GLOBALS['crm_fixture'];
    $c = $f['contacts'][$cid] ?? [];
    $o = $f['opportunities'][$oid] ?? [];
    check_write(($c['tags'] ?? []) === ['nutraaxis-intake-only'] && !empty($c['businessId']), 'new contact receives intake tag and company link');
    check_write(($o['pipelineId'] ?? '') === SALES_CRM_PIPELINE_ID && ($o['pipelineStageId'] ?? '') === 'stage-0'
        && ($o['assignedTo'] ?? '') === 'user-robin', 'new opportunity uses existing pipeline, New Lead, and default sales representative');
    check_write(sales_crm_ghl_field($o, 'f-source') === 'Trade show' && sales_crm_ghl_field($o, 'f-event') === 'Synthetic Expo'
        && sales_crm_ghl_field($o, 'f-type') === '', 'source and event are saved without inventing an opportunity type');
    check_write(count($f['tasks']) === 1, 'initial follow-up task is created');

    crm_clear_requests();
    $r = crm_write('create_lead', $lead);
    check_write(!empty($r['duplicate']) && crm_mutations() === [], 'repeated submission does not create duplicates');

    foreach ([
        'phone' => ['phone' => '(555) 010-1001', 'email' => 'different@example.test'],
        'email' => ['email' => 'AVERY@example.test'],
        'additional email' => ['email' => 'alias@example.test'],
        'outside pipeline' => ['phone' => '5550101003'],
        'conflicting identifiers' => ['phone' => '5550101001', 'email' => 'casey@example.test'],
    ] as $label => $identity) {
        crm_clear_requests();
        $r = crm_write('create_lead', array_merge(['first' => 'Duplicate', 'last' => 'Test'], $identity));
        check_write(empty($r['ok']) && ($r['state'] ?? '') === 'conflict' && crm_mutations() === [], 'duplicate blocked by ' . $label);
        if ($label === 'outside pipeline') {
            check_write(($r['visible_matches'] ?? []) === [] && !str_contains(json_encode($r), 'Outside'), 'outside contact details are not disclosed');
        }
    }

    crm_clear_requests();
    $GLOBALS['crm_fixture']['failures']['POST /contacts/search'] = 500;
    $r = crm_write('create_lead', ['first' => 'Search', 'last' => 'Failure', 'email' => 'search@example.test']);
    check_write(empty($r['ok']) && crm_mutations() === [], 'failed duplicate check prevents creation');

    $before = $GLOBALS['crm_fixture']['contacts']['c1'];
    crm_clear_requests();
    $r = crm_write('update_opportunity', [
        'id' => 'o1', 'stage' => 'Contacted', 'value' => '125.00', 'opportunity_type' => '',
        'original' => ['stage' => 'New Lead', 'value' => '125', 'opportunity_type' => ''],
    ]);
    $writes = crm_mutations();
    check_write(!empty($r['ok']) && count($writes) === 1 && $writes[0]['body'] === ['pipelineStageId' => 'stage-2'], 'opportunity update sends only changed fields');
    check_write($GLOBALS['crm_fixture']['contacts']['c1'] === $before, 'opportunity update preserves contact and its owner');

    crm_clear_requests();
    $r = crm_write('update_opportunity', ['id' => 'o1', 'stage' => 'Assigned', 'original' => ['stage' => 'New Lead']]);
    check_write(empty($r['ok']) && crm_mutations() === [], 'concurrent opportunity change is not overwritten');

    foreach ([
        ['id' => 'other', 'stage' => 'Contacted'],
        ['id' => 'o1', 'stage' => 'Unknown'],
        ['id' => 'o1', 'value' => '-5'],
        ['id' => 'o1', 'close_date' => '2027-02-30'],
    ] as $i => $input) {
        crm_clear_requests();
        $r = crm_write('update_opportunity', $input);
        check_write(empty($r['ok']) && crm_mutations() === [], 'invalid or out-of-scope opportunity update blocked (' . ($i + 1) . ')');
    }

    $sharedBefore = $GLOBALS['crm_fixture']['contacts']['c2'];
    crm_clear_requests();
    $r = crm_write('update_contact', ['id' => 'c2', 'first' => 'Changed']);
    $r2 = crm_write('update_opportunity', ['id' => 'o2', 'owner_id' => 'user-contact']);
    check_write(empty($r['ok']) && empty($r2['ok']) && crm_mutations() === [], 'shared Wells contact details and owner are protected');
    $r = crm_write('update_opportunity', ['id' => 'o2', 'stage' => 'Contacted']);
    check_write(!empty($r['ok']) && $GLOBALS['crm_fixture']['contacts']['c2'] === $sharedBefore, 'existing shared-contact opportunity can progress without changing the contact');

    crm_clear_requests();
    $r = crm_write('update_contact', ['id' => 'c1', 'email' => 'casey@example.test', 'original' => ['email' => 'avery@example.test']]);
    check_write(empty($r['ok']) && crm_mutations() === [], 'contact edit cannot take another contact email');
    $r = crm_write('update_contact', ['id' => 'c1', 'last' => 'Updated', 'original' => ['last' => 'Test']]);
    $writes = crm_mutations();
    check_write(!empty($r['ok']) && count($writes) === 1 && $writes[0]['body'] === ['lastName' => 'Updated'], 'contact edit changes only submitted contact details');

    $r = crm_write('add_task', ['opportunity_id' => 'o1', 'contact_id' => 'c1', 'title' => 'Synthetic task', 'due' => '2027-02-02']);
    $taskId = $r['task_id'] ?? '';
    check_write(!empty($r['ok']) && ($GLOBALS['crm_fixture']['tasks'][$taskId]['assignedTo'] ?? '') === 'user-robin', 'task is assigned to opportunity owner');
    crm_clear_requests();
    $r = crm_write('complete_task', ['task_id' => $taskId, 'contact_id' => 'c2']);
    check_write(empty($r['ok']) && crm_mutations() === [], 'task cannot be completed through another contact');
    $r = crm_write('complete_task', ['task_id' => $taskId, 'contact_id' => 'c1']);
    check_write(!empty($r['ok']) && !empty($GLOBALS['crm_fixture']['tasks'][$taskId]['completed']), 'task is marked completed');

    $interaction = [
        'request_id' => 'interaction-request-1', 'contact_id' => 'c1', 'opportunity_id' => 'o1',
        'channel' => 'Phone', 'outcome' => 'Interested', 'notes' => 'Synthetic notes',
        'follow_title' => 'Synthetic next step', 'follow_due' => '2027-02-03',
        'appointment_start' => '2027-02-04T10:30', 'calendar_id' => 'cal1', 'offline' => '1',
    ];
    $GLOBALS['crm_fixture']['failures']['POST /associations/relations'] = 429;
    $r = crm_write('log_interaction', $interaction);
    check_write(empty($r['ok']) && count($GLOBALS['crm_fixture']['activities']) === 1, 'partial interaction failure retains the created activity');
    $r = crm_write('log_interaction', $interaction);
    $f = $GLOBALS['crm_fixture'];
    $activity = array_values($f['activities'])[0] ?? [];
    check_write(!empty($r['ok']) && count($f['activities']) === 1
        && ($activity['relations'][0]['recordId'] ?? '') === 'c1', 'retry links the existing interaction without duplicating it');
    check_write(($activity['properties']['opportunity'] ?? '') === "Synthetic Clinic — Avery Test\nID: o1", 'interaction stores the opportunity name and ID');

    crm_clear_requests();
    $missing = array_merge($interaction, ['request_id' => 'interaction-request-missing', 'opportunity_id' => '']);
    $r = crm_write('log_interaction', $missing);
    check_write(empty($r['ok']) && crm_mutations() === [], 'contact with an opportunity must choose one');

    crm_clear_requests();
    $r = crm_write('log_interaction', [
        'request_id' => 'interaction-no-opportunity', 'contact_id' => 'c3', 'opportunity_id' => '',
        'channel' => 'Phone', 'outcome' => 'Follow up', 'notes' => 'No opportunity yet',
    ]);
    $open = null;
    foreach ($GLOBALS['crm_fixture']['activities'] as $row) {
        if (($row['properties']['notes'] ?? '') !== '' && str_contains((string) $row['properties']['notes'], 'No opportunity yet')) {
            $open = $row;
        }
    }
    check_write(!empty($r['ok']) && is_array($open) && !isset($open['properties']['opportunity']), 'contact without an opportunity can log an interaction');
    $appointment = array_values($f['appointments'])[0] ?? [];
    check_write(($appointment['appointmentStatus'] ?? '') === 'new' && ($appointment['toNotify'] ?? null) === false
        && ($appointment['startTime'] ?? '') === '2027-02-04T10:30:00-06:00', 'tentative appointment uses Central time and disables notifications');

    crm_clear_requests();
    $bad = array_merge($interaction, ['request_id' => 'interaction-request-2', 'calendar_id' => 'cal-wells']);
    $r = crm_write('log_interaction', $bad);
    check_write(empty($r['ok']) && crm_mutations() === [], 'Wells calendar cannot be used for appointments');

    $partial = ['request_id' => 'partial-request-1', 'first' => 'Partial', 'last' => 'Lead', 'email' => 'partial@example.test'];
    $GLOBALS['crm_fixture']['failures']['POST /opportunities/'] = 400;
    $r = crm_write('create_lead', $partial);
    $partialContact = $r['contact_id'] ?? '';
    $count = count($GLOBALS['crm_fixture']['contacts']);
    $r = crm_write('create_lead', $partial);
    check_write(!empty($r['ok']) && ($r['contact_id'] ?? '') === $partialContact
        && count($GLOBALS['crm_fixture']['contacts']) === $count, 'partial lead resumes with the already created contact');

    $timeout = ['request_id' => 'timeout-request-1', 'opportunity_id' => 'o1', 'title' => 'Uncertain task', 'due' => '2027-02-05'];
    $GLOBALS['crm_fixture']['failures']['POST /contacts/c1/tasks'] = 0;
    $r = crm_write('add_task', $timeout);
    crm_clear_requests();
    $r2 = crm_write('add_task', $timeout);
    check_write(empty($r['ok']) && empty($r2['ok']) && crm_mutations() === [], 'uncertain write is not repeated automatically');

    $GLOBALS['crm_fixture']['failures']['POST /objects/business/records'] = 403;
    $r = crm_write('create_lead', ['first' => 'Company', 'last' => 'Fallback', 'email' => 'fallback@example.test', 'company' => 'Restricted Company']);
    check_write(!empty($r['ok']) && ($GLOBALS['crm_fixture']['contacts'][$r['contact_id'] ?? '']['companyName'] ?? '') === 'Restricted Company'
        && str_contains($r['message'] ?? '', 'did not allow'), 'missing company permission saves company name on contact and reports it');

    $businessBefore = $GLOBALS['crm_fixture']['businesses']['b1'];
    $r = crm_write('create_lead', ['first' => 'Existing', 'last' => 'Company', 'email' => 'existing-company@example.test', 'company' => 'Synthetic Clinic']);
    check_write(!empty($r['ok']) && $GLOBALS['crm_fixture']['businesses']['b1'] === $businessBefore
        && empty($GLOBALS['crm_fixture']['contacts'][$r['contact_id'] ?? '']['businessId']), 'existing company is neither duplicated nor changed');

    crm_clear_requests();
    $GLOBALS['crm_fixture']['pipeline_name'] = 'Renamed pipeline';
    $r = crm_write('update_opportunity', ['id' => 'o1', 'stage' => 'Assigned']);
    check_write(empty($r['ok']) && crm_mutations() === [], 'unexpected pipeline name blocks writes');
    $GLOBALS['crm_fixture']['pipeline_name'] = 'NutraAxis – Opportunities';

    foreach (['reset', 'undo', 'retry'] as $action) {
        $r = crm_write($action, []);
        check_write(empty($r['ok']), $action . ' remains unavailable in live CRM');
    }

    putenv('GHL_CRM_TOKEN');
    crm_clear_requests();
    $r = crm_write('update_opportunity', ['id' => 'o1', 'stage' => 'Assigned']);
    check_write(empty($r['ok']) && $GLOBALS['crm_fixture']['requests'] === [], 'missing CRM token does not use marketing credentials');
    check_write(!file_exists($temp . '/store.json'), 'live writes do not create a prototype store');
} finally {
    foreach (glob($temp . '/ghl-requests/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($temp . '/ghl-requests');
    @rmdir($temp);
}

exit($failures === 0 ? 0 : 1);
