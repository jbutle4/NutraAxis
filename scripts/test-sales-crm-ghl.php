<?php

declare(strict_types=1);

putenv('WEBSITE_SITE_NAME=nutraaxisweb');
putenv('GHL_CRM_TOKEN=synthetic-crm-token');
putenv('GHL_CRM_LOCATION_ID=synthetic-location');
putenv('GHL_PIT=synthetic-marketing-token');
$storePath = tempnam(sys_get_temp_dir(), 'crm-ghl-');
file_put_contents($storePath, 'prototype-data');
putenv('SALES_CRM_STORE=' . $storePath);

require dirname(__DIR__) . '/includes/sales-crm.php';

$failures = 0;
function check_ghl(bool $ok, string $message): void
{
    global $failures;
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $message . "\n";
    if (!$ok) {
        $failures++;
    }
}

$location = 'synthetic-location';
$mode = 'normal';
$requests = [];
$today = sales_crm_today();

$opportunity = static function (string $id, string $contact, array $extra = []) use ($location): array {
    return array_merge([
        'id' => $id,
        'name' => 'Synthetic opportunity ' . $id,
        'pipelineId' => SALES_CRM_PIPELINE_ID,
        'pipelineStageId' => 'stage-new',
        'locationId' => $location,
        'contactId' => $contact,
        'assignedTo' => 'user-deal',
        'status' => 'open',
        'monetaryValue' => 125,
        'source' => 'Trade show',
        'forecastExpectedCloseDate' => '2027-01-15',
        'customFields' => [
            ['id' => 'f-source', 'fieldValueString' => 'Direct'],
            ['id' => 'f-event', 'fieldValueString' => 'Synthetic Expo'],
            ['id' => 'f-type', 'fieldValueString' => 'Provider'],
        ],
        'contact' => [
            'id' => $contact,
            'name' => 'Synthetic ' . $contact,
            'email' => $contact . '@example.test',
            'companyName' => 'Synthetic Clinic',
            'tags' => $contact === 'c2' ? ['wells-existing'] : ['nutraaxis-intake-only'],
        ],
        'tasks' => [],
        'calenders' => [],
    ], $extra);
};

$task = ['id' => 't1', 'title' => 'Synthetic follow-up', 'dueDate' => $today, 'completed' => false];
$event = [
    'id' => 'e1',
    'title' => 'Synthetic appointment',
    'contactId' => 'c1',
    'startTime' => (new DateTimeImmutable($today . ' 10:00', new DateTimeZone('America/Chicago')))->format(DATE_ATOM),
    'appointmentStatus' => 'confirmed',
];

$GLOBALS['sales_crm_ghl_transport'] = static function (array $batch) use (&$requests, &$mode, $location, $opportunity, $task, $event): array {
    $out = [];
    foreach ($batch as $key => $r) {
        $requests[] = $r;
        $path = $r['path'];
        $status = 200;
        $data = [];
        if ($mode === 'denied') {
            $out[$key] = ['status' => 401, 'data' => ['message' => 'Denied']];
            continue;
        }
        switch ($path) {
            case '/opportunities/pipelines':
                $data = ['pipelines' => [[
                    'id' => SALES_CRM_PIPELINE_ID,
                    'name' => 'NutraAxis – Opportunities',
                    'stages' => [['id' => 'stage-new', 'name' => 'New Lead']],
                ]]];
                break;
            case '/locations/synthetic-location/customFields':
                $data = ['customFields' => [
                    ['id' => 'f-source', 'fieldKey' => 'opportunity.na_lead_source'],
                    ['id' => 'f-event', 'fieldKey' => 'opportunity.na_source_event'],
                    ['id' => 'f-type', 'fieldKey' => 'opportunity.na_opportunity_type'],
                ]];
                break;
            case '/users/':
                $data = ['users' => [
                    ['id' => 'user-deal', 'name' => 'Deal Owner'],
                    ['id' => 'user-contact', 'name' => 'Contact Owner'],
                ]];
                break;
            case '/opportunities/search':
                if ($mode === 'pagination') {
                    if (!isset($r['query']['startAfterId'])) {
                        $rows = [];
                        for ($i = 0; $i < 100; $i++) {
                            $rows[] = $opportunity('p' . $i, 'c' . $i);
                        }
                        $data = ['opportunities' => $rows, 'meta' => ['total' => 101, 'startAfterId' => 'p99', 'startAfter' => 1]];
                    } else {
                        $data = ['opportunities' => [$opportunity('p100', 'c100')], 'meta' => ['total' => 101]];
                    }
                } else {
                    $data = ['opportunities' => [
                        $opportunity('o1', 'c1', ['tasks' => [$task], 'calenders' => [$event]]),
                        $opportunity('o2', 'c1'),
                        $opportunity('o3', 'c2'),
                        $opportunity('other', 'wells', ['pipelineId' => 'other-pipeline']),
                        $opportunity('foreign', 'foreign', ['locationId' => 'other-location']),
                    ], 'meta' => ['total' => 5]];
                }
                break;
            case '/contacts/c1':
                $data = ['contact' => [
                    'id' => 'c1', 'locationId' => $location, 'firstName' => 'Synthetic', 'lastName' => 'Person',
                    'email' => 'c1@example.test', 'businessId' => 'b1', 'assignedTo' => 'user-contact',
                    'followers' => ['user-deal'], 'tags' => [],
                ]];
                break;
            case '/contacts/c1/tasks':
                $data = ['tasks' => [$task]];
                break;
            case '/contacts/c1/appointments':
                $data = ['events' => [$event]];
                break;
            case '/businesses/b1':
                $data = ['business' => [
                    'id' => 'b1', 'locationId' => $location, 'name' => 'Synthetic Clinic',
                    'description' => 'Synthetic description',
                    'customFields' => [['key' => 'account_persona', 'valueString' => 'General Practice']],
                ]];
                break;
            case '/calendars/':
                $data = ['calendars' => [['id' => 'cal1']]];
                break;
            case '/calendars/events':
                $other = array_merge($event, ['id' => 'e2', 'contactId' => 'wells']);
                $data = ['events' => [$event, $other]];
                break;
            case '/objects/custom_objects.sales_activity/records/search':
                if ($mode === 'activity-error') {
                    $status = 403;
                    break;
                }
                $data = ['records' => [
                    [
                        'id' => 'a1', 'locationId' => $location, 'createdAt' => '2026-12-20T15:00:00Z',
                        'properties' => ['activity_type' => ['In-person visit'], 'activity_date_topic' => 'Synthetic visit', 'notes' => 'Synthetic note', 'opportunity' => "Synthetic opportunity\nID: o1"],
                        'relations' => [['objectKey' => 'contact', 'recordId' => 'c1']],
                    ],
                    [
                        'id' => 'a2', 'locationId' => $location, 'createdAt' => '2026-12-21T15:00:00Z',
                        'properties' => ['notes' => 'Unrelated note'],
                        'relations' => [['objectKey' => 'contact', 'recordId' => 'wells']],
                    ],
                ], 'total' => 2];
                break;
            default:
                $status = 404;
        }
        $out[$key] = ['status' => $status, 'data' => $data];
    }
    return $out;
};

function load_ghl_page(string $page, string $id = ''): array
{
    unset($GLOBALS['sales_crm_ghl_store']);
    $_SERVER['SCRIPT_NAME'] = '/sales-crm/' . $page;
    $_GET = $id === '' ? [] : ['id' => $id];
    return sales_crm_load();
}

try {
    $s = load_ghl_page('index.php');
    check_ghl(array_column($s['opportunities'], 'id') === ['o1', 'o2', 'o3'], 'only NutraAxis opportunities in the configured location are shown');
    check_ghl(array_column($s['contacts'], 'id') === ['c1', 'c2'], 'only contacts linked to those opportunities are shown');
    check_ghl(!empty($s['contacts'][1]['shared_wells']), 'shared Wells contacts are identified');
    $o = $s['opportunities'][0];
    check_ghl($o['source'] === 'Direct' && $o['event'] === 'Synthetic Expo' && $o['opportunity_type'] === 'Provider'
        && $o['value'] === 125.0 && $o['close_date'] === '2027-01-15', 'opportunity fields are mapped');
    check_ghl(count($s['tasks']) === 1 && count($s['appointments']) === 1, 'tasks and appointments are deduplicated and scoped');
    check_ghl($s['appointments'][0]['start'] === $today . 'T10:00:00', 'appointments use Central time');
    check_ghl(array_column($s['activities'], 'id') === ['a1'], 'only related Sales Activity records are shown');
    check_ghl(($s['activities'][0]['opportunity_id'] ?? '') === 'o1' && ($s['activities'][0]['opportunity_name'] ?? '') === 'Synthetic opportunity', 'interaction opportunity name and ID are read back');
    check_ghl(sales_crm_related_to_opportunity($s, $s['tasks'][0], $s['opportunities'][1]), 'contact tasks appear on related opportunities');
    check_ghl(count(sales_crm_my_day($s)['appointments']) === 1, 'My Day shows today appointments');

    $s = load_ghl_page('contact.php', 'c1');
    check_ghl($s['contacts'][0]['owner'] === 'Contact Owner' && $s['opportunities'][0]['owner'] === 'Deal Owner', 'contact and opportunity owners remain distinct');
    check_ghl($s['companies'][0]['persona'] === 'General Practice' && $s['companies'][0]['description'] === 'Synthetic description', 'company details are mapped');

    $requests = [];
    load_ghl_page('contact.php', 'wells');
    check_ghl(!in_array('/contacts/wells', array_column($requests, 'path'), true), 'contacts outside the pipeline are not fetched');

    $mode = 'pagination';
    $s = load_ghl_page('opportunities.php');
    check_ghl(count($s['opportunities']) === 101, 'all opportunity pages are loaded');

    $mode = 'activity-error';
    $s = load_ghl_page('interact.php');
    check_ghl(count($s['warnings']) === 1 && count($s['opportunities']) === 3, 'partial failures show a warning');

    $mode = 'denied';
    $failed = false;
    try {
        load_ghl_page('leads.php');
    } catch (RuntimeException $e) {
        $failed = str_contains($e->getMessage(), 'denied access');
    }
    check_ghl($failed, 'API denial shows an error without falling back to sample data');

    $mode = 'normal';
    load_ghl_page('leads.php');
    $blocked = 0;
    foreach ([
        static fn() => sales_crm_save([]),
        static fn() => sales_crm_reset(),
        static fn() => sales_crm_create_lead(['first' => 'Synthetic', 'last' => 'Lead', 'email' => 'new-lead@example.test']),
        static fn() => sales_crm_update_opportunity(['id' => 'o1']),
        static fn() => sales_crm_ghl_request('/contacts/', [], ['firstName' => 'Synthetic']),
    ] as $write) {
        try {
            $write();
        } catch (RuntimeException $e) {
            $blocked++;
        }
    }
    check_ghl($blocked === 5 && file_get_contents($storePath) === 'prototype-data', 'writes are blocked and prototype data is unchanged');

    $safe = true;
    foreach ($requests as $r) {
        if ($r['method'] !== 'GET' && !($r['method'] === 'POST' && $r['path'] === '/objects/custom_objects.sales_activity/records/search')) {
            $safe = false;
        }
    }
    check_ghl($safe, 'only read requests are sent');

    putenv('GHL_CRM_TOKEN');
    $missing = false;
    try {
        load_ghl_page('leads.php');
    } catch (RuntimeException $e) {
        $missing = str_contains($e->getMessage(), 'not configured');
    }
    check_ghl($missing, 'missing CRM token does not use the marketing token');
} finally {
    @unlink($storePath);
}

exit($failures === 0 ? 0 : 1);
