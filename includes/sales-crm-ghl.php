<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/** Azure reads GoHighLevel directly. The local prototype keeps its synthetic store. */
function sales_crm_is_live(): bool
{
    return env_runtime_value('WEBSITE_SITE_NAME') !== null;
}

function sales_crm_ghl_config(string $key): string
{
    $runtime = env_runtime_value($key);
    if ($runtime !== null) {
        return trim($runtime);
    }
    $file = env_load(dirname(__DIR__) . '/.env');
    return trim((string) ($file[$key] ?? ''));
}

function sales_crm_ghl_text(mixed $value): string
{
    if (is_array($value)) {
        return implode(', ', array_filter(array_map('sales_crm_ghl_text', $value), static fn(string $v): bool => $v !== ''));
    }
    if (is_string($value) || is_int($value) || is_float($value)) {
        return trim((string) $value);
    }
    return '';
}

function sales_crm_ghl_persona_label(string $value): string
{
    $labels = [
        'wellnessiv_clinic' => 'Wellness/IV Clinic',
        'aestheticsmedspa' => 'Aesthetics/MedSpa',
        'dermatology' => 'Dermatology',
        'obgyn' => 'OB/GYN',
        'urology' => 'Urology',
        'endomethormone' => 'Endo/Met/Hormone',
        'functionalintegrative' => 'Functional/Integrative',
        'naturopathicholistic' => 'Naturopathic/Holistic',
        'general_practice' => 'General Practice',
        'telehealth' => 'Telehealth',
        'chiropractic' => 'Chiropractic',
        'mens_health' => "Men's Health",
        'womens_health' => "Women's Health",
        'sportperformance' => 'Sport/Performance',
        'longevityconcierge' => 'Longevity/Concierge',
        'affiliatepartner' => 'Affiliate/Partner',
        'gpoplatform' => 'GPO/Platform',
        '503a_pharmacy' => '503A Pharmacy',
        'peptide_distributor' => 'Peptide Distributor',
        'other' => 'Other',
    ];
    return $labels[$value] ?? $value;
}

function sales_crm_ghl_shared_text(string $value): bool
{
    return (bool) preg_match('/(^|[^a-z])wells([^a-z]|$)/i', $value);
}

function sales_crm_ghl_date(mixed $value, bool $withTime = false): string
{
    if ($value === null || $value === '' || is_array($value)) {
        return '';
    }
    try {
        $zone = new DateTimeZone('America/Chicago');
        if (is_int($value) || is_float($value) || (is_string($value) && ctype_digit($value))) {
            $seconds = (float) $value;
            if ($seconds > 100000000000) {
                $seconds /= 1000;
            }
            $date = (new DateTimeImmutable('@' . (int) $seconds))->setTimezone($zone);
        } else {
            $value = (string) $value;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value;
            }
            $date = (new DateTimeImmutable($value, $zone))->setTimezone($zone);
        }
        return $date->format($withTime ? 'Y-m-d\TH:i:s' : 'Y-m-d');
    } catch (Throwable $e) {
        return '';
    }
}

/** Build a read request. The only POST requests allowed are GoHighLevel record searches. */
function sales_crm_ghl_request(string $path, array $query = [], ?array $search = null): array
{
    if ($search !== null) {
        if (!in_array($path, ['/objects/custom_objects.sales_activity/records/search'], true)) {
            throw new RuntimeException('GoHighLevel writes are disabled.');
        }
    }
    if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '..') || str_contains($path, '?')) {
        throw new RuntimeException('Invalid GoHighLevel request.');
    }
    return [
        'method' => $search === null ? 'GET' : 'POST',
        'path' => $path,
        'query' => $query,
        'body' => $search,
    ];
}

function sales_crm_ghl_transport(array $requests): array
{
    $token = sales_crm_ghl_config('GHL_CRM_TOKEN');
    $multi = curl_multi_init();
    $handles = [];
    foreach ($requests as $key => $request) {
        $url = 'https://services.leadconnectorhq.com' . $request['path'];
        if ($request['query'] !== []) {
            $url .= '?' . http_build_query($request['query']);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CUSTOMREQUEST => $request['method'],
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Version: 2021-07-28',
                'Accept: application/json',
                'Content-Type: application/json',
            ],
        ]);
        if (in_array($request['method'], ['POST', 'PUT'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request['body'], JSON_THROW_ON_ERROR));
        }
        curl_multi_add_handle($multi, $ch);
        $handles[$key] = $ch;
    }
    do {
        $status = curl_multi_exec($multi, $running);
        if ($running > 0 && $status === CURLM_OK) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running > 0 && $status === CURLM_OK);

    $results = [];
    foreach ($handles as $key => $ch) {
        $raw = curl_multi_getcontent($ch);
        $results[$key] = [
            'status' => curl_errno($ch) === 0 ? (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE) : 0,
            'data' => is_string($raw) ? json_decode($raw, true) : null,
        ];
        curl_multi_remove_handle($multi, $ch);
    }
    curl_multi_close($multi);
    return $results;
}

/**
 * Execute read requests in small batches.
 * Optional requests return null and add a warning when they fail.
 */
function sales_crm_ghl_batch(array $requests, array $optional = []): array
{
    $results = [];
    foreach (array_chunk($requests, 6, true) as $chunk) {
        $pending = $chunk;
        for ($attempt = 0; $attempt < 3 && $pending !== []; $attempt++) {
            foreach ($pending as $request) {
                // Revalidate at the transport boundary.
                sales_crm_ghl_request(
                    $request['path'],
                    $request['query'],
                    $request['method'] === 'POST' ? ($request['body'] ?? []) : null
                );
                if (!in_array($request['method'], ['GET', 'POST'], true)) {
                    throw new RuntimeException('GoHighLevel writes are disabled.');
                }
            }
            if (microtime(true) - ($GLOBALS['sales_crm_ghl_started'] ?? microtime(true)) > 45) {
                throw new RuntimeException('GoHighLevel took too long to respond. Please reload the page.');
            }
            $transport = $GLOBALS['sales_crm_ghl_transport'] ?? null;
            $responses = is_callable($transport) ? $transport($pending) : sales_crm_ghl_transport($pending);
            $retry = [];
            foreach ($pending as $key => $request) {
                $response = $responses[$key] ?? ['status' => 0, 'data' => null];
                $status = (int) ($response['status'] ?? 0);
                if ($status >= 200 && $status < 300 && is_array($response['data'] ?? null)) {
                    $results[$key] = $response['data'];
                    continue;
                }
                if ($status === 429 && $attempt < 2) {
                    $retry[$key] = $request;
                    continue;
                }
                if (isset($optional[$key])) {
                    $results[$key] = null;
                    $warning = $optional[$key];
                    if (!in_array($warning, $GLOBALS['sales_crm_ghl_warnings'] ?? [], true)) {
                        $GLOBALS['sales_crm_ghl_warnings'][] = $warning;
                    }
                    continue;
                }
                if ($status === 401 || $status === 403) {
                    throw new RuntimeException('GoHighLevel denied access to CRM records. Check the CRM token permissions.');
                }
                if ($status === 429) {
                    throw new RuntimeException('GoHighLevel is receiving too many requests. Wait a moment and reload the page.');
                }
                throw new RuntimeException('Unable to load CRM records from GoHighLevel. Please reload the page.');
            }
            $pending = $retry;
            if ($pending !== [] && !is_callable($transport)) {
                sleep(2 * ($attempt + 1));
            }
        }
    }
    return $results;
}

function sales_crm_ghl_list(?array $data, string $key): array
{
    if ($data === null || !isset($data[$key]) || !is_array($data[$key]) || !array_is_list($data[$key])) {
        throw new RuntimeException('GoHighLevel returned an unexpected response. Please reload the page.');
    }
    return $data[$key];
}

function sales_crm_ghl_in_location(array $record, string $location): bool
{
    return !isset($record['locationId']) || (string) $record['locationId'] === $location;
}

function sales_crm_ghl_field(array $record, string $field): string
{
    $fields = $record['customFields'] ?? [];
    if (!is_array($fields)) {
        return '';
    }
    foreach ($fields as $row) {
        if (!is_array($row)) {
            continue;
        }
        if ((string) ($row['id'] ?? '') !== $field && (string) ($row['key'] ?? '') !== $field) {
            continue;
        }
        foreach (['fieldValueString', 'fieldValueArray', 'fieldValueDate', 'fieldValueNumber', 'value', 'valueString', 'valueArray', 'valueDate', 'valueNumber'] as $key) {
            if (array_key_exists($key, $row)) {
                return sales_crm_ghl_text($row[$key]);
            }
        }
    }
    return '';
}

function sales_crm_ghl_activities(string $location): array
{
    $records = [];
    for ($page = 1; $page <= 50; $page++) {
        $response = sales_crm_ghl_batch(
            ['activities' => sales_crm_ghl_request('/objects/custom_objects.sales_activity/records/search', [], [
                'locationId' => $location,
                'page' => $page,
                'pageLimit' => 100,
            ])],
            ['activities' => 'Some interaction history could not be loaded from GoHighLevel.']
        );
        $data = $response['activities'];
        if ($data === null) {
            return $records;
        }
        if (!isset($data['records']) || !is_array($data['records'])) {
            $GLOBALS['sales_crm_ghl_warnings'][] = 'Some interaction history could not be loaded from GoHighLevel.';
            return $records;
        }
        foreach ($data['records'] as $record) {
            if (is_array($record) && sales_crm_ghl_in_location($record, $location)) {
                $records[] = $record;
            }
        }
        $count = count($data['records']);
        if ($count < 100 || (isset($data['total']) && $page * 100 >= (int) $data['total'])) {
            return $records;
        }
    }
    $GLOBALS['sales_crm_ghl_warnings'][] = 'Only part of the interaction history could be loaded from GoHighLevel.';
    return $records;
}

function sales_crm_ghl_load(): array
{
    if (isset($GLOBALS['sales_crm_ghl_store'])) {
        return $GLOBALS['sales_crm_ghl_store'];
    }
    $GLOBALS['sales_crm_ghl_started'] = microtime(true);
    $GLOBALS['sales_crm_ghl_warnings'] = [];

    $token = sales_crm_ghl_config('GHL_CRM_TOKEN');
    $location = sales_crm_ghl_config('GHL_CRM_LOCATION_ID');
    if ($token === '' || $location === '') {
        throw new RuntimeException('The GoHighLevel CRM connection is not configured. Contact an administrator.');
    }
    if (!function_exists('curl_multi_init') && !isset($GLOBALS['sales_crm_ghl_transport'])) {
        throw new RuntimeException('The server cannot connect to GoHighLevel because the PHP cURL extension is missing.');
    }

    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $store = [
        'live' => true,
        'pipeline_id' => SALES_CRM_PIPELINE_ID,
        'pipeline_label' => '',
        'event' => '',
        'rep' => ['id' => '', 'name' => 'Sales', 'email' => ''],
        'companies' => [],
        'contacts' => [],
        'opportunities' => [],
        'tasks' => [],
        'appointments' => [],
        'activities' => [],
        'pending' => [],
        'warnings' => [],
    ];
    if ($page === 'mapping.php' || $page === 'action.php') {
        $GLOBALS['sales_crm_ghl_store'] = $store;
        return $store;
    }

    $pipelineId = SALES_CRM_PIPELINE_ID;
    $isQa = $location === 'UnmfcELqw7YH1RX1iCOH';
    $initial = [
        'pipelines' => sales_crm_ghl_request('/opportunities/pipelines', ['locationId' => $location]),
        'fields' => sales_crm_ghl_request('/locations/' . rawurlencode($location) . '/customFields', ['model' => 'opportunity']),
        'users' => sales_crm_ghl_request('/users/', ['locationId' => $location]),
    ];
    $oppQuery = [
        'location_id' => $location,
        'pipeline_id' => $pipelineId,
        'status' => 'all',
        'limit' => 100,
        'getTasks' => 'true',
        'getCalendarEvents' => 'true',
    ];
    if (!$isQa) {
        $initial['opportunities'] = sales_crm_ghl_request('/opportunities/search', $oppQuery);
    }
    $data = sales_crm_ghl_batch($initial, ['users' => 'Some owner names could not be loaded from GoHighLevel.']);

    $pipeline = null;
    foreach (sales_crm_ghl_list($data['pipelines'], 'pipelines') as $candidate) {
        if (($candidate['id'] ?? '') === $pipelineId) {
            $pipeline = $candidate;
            break;
        }
    }
    if ($pipeline === null && $isQa) {
        $matches = array_values(array_filter(
            $data['pipelines']['pipelines'],
            static fn(array $p): bool => in_array($p['name'] ?? '', ['NutraAxis – Opportunities', 'NutraAxis – Provider Sales'], true)
        ));
        if (count($matches) === 1) {
            $pipeline = $matches[0];
            $pipelineId = (string) $pipeline['id'];
        }
    }
    if ($pipeline === null) {
        throw new RuntimeException('The NutraAxis opportunities pipeline was not found in GoHighLevel.');
    }
    $store['pipeline_id'] = $pipelineId;
    $store['pipeline_label'] = sales_crm_ghl_text($pipeline['name'] ?? '');
    $stages = [];
    foreach ($pipeline['stages'] ?? [] as $stage) {
        $stages[(string) $stage['id']] = sales_crm_ghl_text($stage['name'] ?? '');
    }
    $store['stages'] = array_values($stages);

    $oppQuery['pipeline_id'] = $pipelineId;
    $opportunities = [];
    $seenCursors = [];
    for ($pageNumber = 1; ; $pageNumber++) {
        if ($pageNumber > 100) {
            throw new RuntimeException('GoHighLevel returned too many opportunity pages to display.');
        }
        if ($pageNumber === 1 && isset($data['opportunities'])) {
            $response = $data['opportunities'];
        } else {
            $response = sales_crm_ghl_batch(['opportunities' => sales_crm_ghl_request('/opportunities/search', $oppQuery)])['opportunities'];
        }
        $rows = sales_crm_ghl_list($response, 'opportunities');
        foreach ($rows as $row) {
            if (is_array($row) && !empty($row['id'])
                && ($row['pipelineId'] ?? '') === $pipelineId
                && sales_crm_ghl_in_location($row, $location)) {
                $opportunities[(string) $row['id']] = $row;
            }
        }
        if (count($rows) < 100) {
            break;
        }
        $meta = $response['meta'] ?? [];
        if (isset($meta['total']) && count($rows) > 0 && $pageNumber * 100 >= (int) $meta['total']) {
            break;
        }
        $afterId = sales_crm_ghl_text($meta['startAfterId'] ?? '');
        if ($afterId === '' || isset($seenCursors[$afterId])) {
            throw new RuntimeException('Unable to load all opportunities from GoHighLevel. Please reload the page.');
        }
        $seenCursors[$afterId] = true;
        $oppQuery['startAfterId'] = $afterId;
        if (isset($meta['startAfter'])) {
            $oppQuery['startAfter'] = $meta['startAfter'];
        }
    }

    $fields = [];
    foreach (sales_crm_ghl_list($data['fields'], 'customFields') as $field) {
        $key = (string) ($field['fieldKey'] ?? '');
        if ($key !== '') {
            $fields[$key] = (string) ($field['id'] ?? '');
        }
    }
    $custom = static function (array $row, string $key) use ($fields): string {
        $id = $fields['opportunity.' . $key] ?? '';
        return $id !== '' ? sales_crm_ghl_field($row, $id) : '';
    };

    $users = [];
    foreach (($data['users']['users'] ?? []) as $user) {
        if (!is_array($user) || empty($user['id'])) {
            continue;
        }
        $name = sales_crm_ghl_text($user['name'] ?? '');
        if ($name === '') {
            $name = trim(sales_crm_ghl_text($user['firstName'] ?? '') . ' ' . sales_crm_ghl_text($user['lastName'] ?? ''));
        }
        $users[(string) $user['id']] = $name !== '' ? $name : 'Assigned user';
    }
    $store['owner_options'] = [];
    foreach (($data['users']['users'] ?? []) as $user) {
        if (!is_array($user) || empty($user['id'])) {
            continue;
        }
        $uid = (string) $user['id'];
        $used = false;
        foreach ($opportunities as $opportunity) {
            if ((string) ($opportunity['assignedTo'] ?? '') === $uid) {
                $used = true;
                break;
            }
        }
        $portalUser = function_exists('auth_user') && !sales_crm_is_local_prototype() ? auth_user() : null;
        $portalEmail = is_array($portalUser) ? strtolower(sales_crm_ghl_text($portalUser['email'] ?? ($portalUser['Email'] ?? ''))) : '';
        if ($used || strcasecmp($users[$uid] ?? '', 'Robin Olinto') === 0
            || ($portalEmail !== '' && strtolower(sales_crm_ghl_text($user['email'] ?? '')) === $portalEmail)) {
            $store['owner_options'][$uid] = $users[$uid];
        }
    }
    foreach (sales_crm_ghl_list($data['fields'], 'customFields') as $field) {
        $key = (string) ($field['fieldKey'] ?? '');
        if (in_array($key, ['opportunity.na_opportunity_type', 'opportunity.account_persona', 'opportunity.na_lead_source'], true)
            && isset($field['picklistOptions']) && is_array($field['picklistOptions'])) {
            $options = [];
            foreach ($field['picklistOptions'] as $option) {
                $label = is_array($option) ? sales_crm_ghl_text($option['label'] ?? ($option['value'] ?? '')) : sales_crm_ghl_text($option);
                if ($label !== '') {
                    $options[] = $label;
                }
            }
            $store['field_options'][substr($key, strlen('opportunity.'))] = $options;
        }
    }
    $owner = static function (mixed $id) use ($users): string {
        $id = sales_crm_ghl_text($id);
        return $id === '' ? 'Unassigned' : ($users[$id] ?? 'Assigned user');
    };

    $contacts = [];
    foreach ($opportunities as $opp) {
        $cid = sales_crm_ghl_text($opp['contactId'] ?? ($opp['contact']['id'] ?? ''));
        if ($cid !== '' && !isset($contacts[$cid])) {
            $embedded = is_array($opp['contact'] ?? null) ? $opp['contact'] : [];
            $name = sales_crm_ghl_text($embedded['name'] ?? '');
            $contacts[$cid] = [
                'id' => $cid,
                'firstName' => $name !== '' ? $name : (sales_crm_ghl_text($embedded['email'] ?? '') ?: 'Unnamed contact'),
                'lastName' => '',
                'email' => $embedded['email'] ?? '',
                'phone' => $embedded['phone'] ?? '',
                'companyName' => $embedded['companyName'] ?? '',
                'tags' => $embedded['tags'] ?? [],
            ];
        }
    }

    // Fetch full details only for the contact being viewed, keeping list pages within API rate limits.
    $detailContact = '';
    $requestedId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
    if ($page === 'contact.php' && isset($contacts[$requestedId])) {
        $detailContact = $requestedId;
    } elseif ($page === 'opportunity.php' && isset($opportunities[$requestedId])) {
        $detailContact = sales_crm_ghl_text($opportunities[$requestedId]['contactId'] ?? '');
    }
    $detail = [];
    if ($detailContact !== '') {
        $base = '/contacts/' . rawurlencode($detailContact);
        $detail = sales_crm_ghl_batch([
            'contact' => sales_crm_ghl_request($base),
            'tasks' => sales_crm_ghl_request($base . '/tasks'),
            'appointments' => sales_crm_ghl_request($base . '/appointments'),
        ], [
            'tasks' => 'Some tasks could not be loaded from GoHighLevel.',
            'appointments' => 'Some appointments could not be loaded from GoHighLevel.',
        ]);
        $full = $detail['contact']['contact'] ?? null;
        if (!is_array($full) || (string) ($full['id'] ?? '') !== $detailContact || !sales_crm_ghl_in_location($full, $location)) {
            throw new RuntimeException('Unable to load this contact from GoHighLevel.');
        }
        if (trim(sales_crm_ghl_text($full['firstName'] ?? '') . sales_crm_ghl_text($full['lastName'] ?? '')) === '') {
            $full['firstName'] = $contacts[$detailContact]['firstName'];
            $full['lastName'] = '';
        }
        $contacts[$detailContact] = $full;
    }

    $companies = [];
    foreach ($contacts as $cid => $contact) {
        $cid = (string) $cid;
        $businessId = sales_crm_ghl_text($contact['businessId'] ?? '');
        $companyName = sales_crm_ghl_text($contact['companyName'] ?? '');
        $companyId = null;
        $tags = array_values(array_filter(array_map('sales_crm_ghl_text', is_array($contact['tags'] ?? null) ? $contact['tags'] : [])));
        $shared = false;
        foreach ($tags as $tag) {
            if (preg_match('/(^|[^a-z])wells([^a-z]|$)/i', $tag)) {
                $shared = true;
            }
        }
        if ($businessId !== '' || $companyName !== '') {
            $companyId = $businessId !== '' ? $businessId : 'contact-company-' . $cid;
            if (!isset($companies[$companyId])) {
                $companies[$companyId] = [
                    'id' => $companyId,
                    'name' => $companyName !== '' ? $companyName : 'Unnamed company',
                    'persona' => '',
                    'description' => '',
                    'account_type' => '',
                    'shared_wells' => $shared,
                ];
            }
        }
        $persona = '';
        foreach (($contact['customFields'] ?? []) as $field) {
            if (is_array($field) && in_array($field['key'] ?? '', ['account_persona', 'contact.account_persona'], true)) {
                $persona = sales_crm_ghl_text($field['value'] ?? ($field['valueString'] ?? ''));
            }
        }
        $store['contacts'][] = [
            'id' => $cid,
            'first' => sales_crm_ghl_text($contact['firstName'] ?? ''),
            'last' => sales_crm_ghl_text($contact['lastName'] ?? ''),
            'email' => sales_crm_ghl_text($contact['email'] ?? ''),
            'phone' => sales_crm_ghl_text($contact['phone'] ?? ''),
            'company_id' => $companyId,
            'owner' => $owner($contact['assignedTo'] ?? ''),
            'edit_first' => $cid === $detailContact ? sales_crm_ghl_text($detail['contact']['contact']['firstName'] ?? '') : '',
            'edit_last' => $cid === $detailContact ? sales_crm_ghl_text($detail['contact']['contact']['lastName'] ?? '') : '',
            'shared_wells' => $shared,
            'followers' => array_values(array_map($owner, is_array($contact['followers'] ?? null) ? $contact['followers'] : [])),
            'tags' => $tags,
            'source' => sales_crm_ghl_text($contact['source'] ?? ''),
            'persona' => $persona,
        ];
    }

    if ($detailContact !== '') {
        $businessId = sales_crm_ghl_text($contacts[$detailContact]['businessId'] ?? '');
        if ($businessId !== '') {
            $businessData = sales_crm_ghl_batch(
                ['business' => sales_crm_ghl_request('/businesses/' . rawurlencode($businessId))],
                ['business' => 'Company details could not be loaded from GoHighLevel.']
            );
            $business = $businessData['business']['business'] ?? null;
            if (is_array($business) && sales_crm_ghl_in_location($business, $location) && (string) ($business['id'] ?? '') === $businessId) {
                $companies[$businessId]['name'] = sales_crm_ghl_text($business['name'] ?? '') ?: $companies[$businessId]['name'];
                $companies[$businessId]['description'] = sales_crm_ghl_text($business['description'] ?? '');
                $companies[$businessId]['persona'] = sales_crm_ghl_persona_label(
                    sales_crm_ghl_field($business, 'account_persona')
                    ?: sales_crm_ghl_field($business, 'business.account_persona')
                );
            }
        }
    }

    $contactCompanies = [];
    foreach ($store['contacts'] as $contact) {
        $contactCompanies[$contact['id']] = $contact['company_id'];
    }

    $tasks = [];
    $appointments = [];
    $addTask = static function (mixed $task, string $cid, string $oid) use (&$tasks, $owner): void {
        if (!is_array($task) || empty($task['id']) || !empty($task['deleted'])) {
            return;
        }
        $id = (string) $task['id'];
        $tasks[$id] = [
            'id' => $id,
            'title' => sales_crm_ghl_text($task['title'] ?? ''),
            'body' => sales_crm_ghl_text($task['body'] ?? ''),
            'due' => sales_crm_ghl_date($task['dueDate'] ?? ''),
            'assigned_to' => $owner($task['assignedTo'] ?? ''),
            'contact_id' => $cid,
            'opportunity_id' => sales_crm_ghl_text($task['opportunityId'] ?? '') ?: $oid,
            'completed' => !empty($task['completed']),
        ];
    };
    $addAppointment = static function (mixed $event, string $cid, string $oid) use (&$appointments): void {
        if (!is_array($event) || empty($event['id']) || !empty($event['deleted'])) {
            return;
        }
        $status = strtolower(sales_crm_ghl_text($event['appointmentStatus'] ?? ($event['appoinmentStatus'] ?? ($event['status'] ?? ''))));
        if (in_array($status, ['cancelled', 'canceled', 'invalid'], true)) {
            return;
        }
        $id = (string) $event['id'];
        $appointments[$id] = [
            'id' => $id,
            'title' => sales_crm_ghl_text($event['title'] ?? '') ?: 'Appointment',
            'start' => sales_crm_ghl_date($event['startTime'] ?? '', true),
            'contact_id' => $cid,
            'opportunity_id' => $oid,
            'status' => $status,
            'tentative' => in_array($status, ['new', 'tentative', 'pending'], true),
        ];
    };

    foreach ($opportunities as $oid => $opp) {
        $oid = (string) $oid;
        $cid = sales_crm_ghl_text($opp['contactId'] ?? ($opp['contact']['id'] ?? ''));
        $companyId = $contactCompanies[$cid] ?? null;
        $close = $opp['forecastExpectedCloseDate'] ?? '';
        if ($close === '' || $close === null) {
            $close = $custom($opp, 'forecast_expected_close_date');
        }
        $store['opportunities'][] = [
            'id' => $oid,
            'name' => sales_crm_ghl_text($opp['name'] ?? '') ?: 'Unnamed opportunity',
            'contact_id' => $cid,
            'company_id' => $companyId,
            'stage' => $stages[(string) ($opp['pipelineStageId'] ?? '')] ?? 'Unknown stage',
            'status' => sales_crm_ghl_text($opp['status'] ?? ''),
            'owner' => $owner($opp['assignedTo'] ?? ''),
            'owner_id' => sales_crm_ghl_text($opp['assignedTo'] ?? ''),
            'source' => $custom($opp, 'na_lead_source') ?: sales_crm_ghl_text($opp['source'] ?? ''),
            'opportunity_source' => sales_crm_ghl_text($opp['source'] ?? ''),
            'event' => $custom($opp, 'na_source_event'),
            'value' => is_numeric($opp['monetaryValue'] ?? null) ? (float) $opp['monetaryValue'] : 0,
            'close_date' => sales_crm_ghl_date($close),
            'opportunity_type' => $custom($opp, 'na_opportunity_type'),
            'classification' => $custom($opp, 'na_lead_classification'),
        ];
        if ($companyId !== null && $companies[$companyId]['persona'] === '' && $detailContact === '') {
            $companies[$companyId]['persona'] = $custom($opp, 'account_persona');
        }
        if ($cid !== '' && !($cid === $detailContact && is_array($detail['tasks']['tasks'] ?? null))) {
            foreach ((is_array($opp['tasks'] ?? null) ? $opp['tasks'] : []) as $task) {
                $addTask($task, $cid, $oid);
            }
        }
        if ($cid !== '' && !($cid === $detailContact && is_array($detail['appointments']['events'] ?? null))) {
            $events = $opp['calendarEvents'] ?? ($opp['calenders'] ?? []);
            foreach ((is_array($events) ? $events : []) as $event) {
                $addAppointment($event, $cid, $oid);
            }
        }
    }

    if ($detailContact !== '') {
        $firstOpp = '';
        foreach ($store['opportunities'] as $opp) {
            if ($opp['contact_id'] === $detailContact) {
                $firstOpp = $opp['id'];
                break;
            }
        }
        foreach (($detail['tasks']['tasks'] ?? []) as $task) {
            $addTask($task, $detailContact, $firstOpp);
        }
        foreach (($detail['appointments']['events'] ?? []) as $event) {
            $addAppointment($event, $detailContact, $firstOpp);
        }
    }

    // My Day also reads the calendars for today, limited to contacts in the NutraAxis pipeline.
    if ($page === 'index.php' || $page === '') {
        $calendarData = sales_crm_ghl_batch(
            ['calendars' => sales_crm_ghl_request('/calendars/', ['locationId' => $location])],
            ['calendars' => 'Some appointments could not be loaded from GoHighLevel.']
        );
        $start = sales_crm_now()->setTime(0, 0);
        $end = $start->modify('+1 day');
        $calendarRequests = [];
        $calendarWarnings = [];
        foreach (($calendarData['calendars']['calendars'] ?? []) as $calendar) {
            if (!is_array($calendar) || empty($calendar['id'])) {
                continue;
            }
            $key = (string) $calendar['id'];
            $calendarRequests[$key] = sales_crm_ghl_request('/calendars/events', [
                'locationId' => $location,
                'calendarId' => $key,
                'startTime' => $start->getTimestamp() * 1000,
                'endTime' => $end->getTimestamp() * 1000 - 1,
            ]);
            $calendarWarnings[$key] = 'Some appointments could not be loaded from GoHighLevel.';
        }
        $oppByContact = [];
        foreach ($store['opportunities'] as $opp) {
            if (!isset($oppByContact[$opp['contact_id']])) {
                $oppByContact[$opp['contact_id']] = $opp['id'];
            }
        }
        foreach (sales_crm_ghl_batch($calendarRequests, $calendarWarnings) as $calendarEvents) {
            foreach (($calendarEvents['events'] ?? []) as $event) {
                if (!is_array($event) || !sales_crm_ghl_in_location($event, $location)) {
                    continue;
                }
                $cid = sales_crm_ghl_text($event['contactId'] ?? '');
                if ($cid !== '' && isset($contacts[$cid])) {
                    $addAppointment($event, $cid, $oppByContact[$cid] ?? '');
                }
            }
        }
    }

    if (in_array($page, ['index.php', '', 'contact.php', 'opportunity.php', 'interact.php'], true)) {
        foreach (sales_crm_ghl_activities($location) as $record) {
            $relatedContacts = [];
            $relatedCompanies = [];
            foreach (($record['relations'] ?? []) as $relation) {
                if (!is_array($relation)) {
                    continue;
                }
                $rid = sales_crm_ghl_text($relation['recordId'] ?? '');
                if (($relation['objectKey'] ?? '') === 'contact' && isset($contacts[$rid])) {
                    $relatedContacts[] = $rid;
                } elseif (($relation['objectKey'] ?? '') === 'business' && $rid !== '') {
                    foreach ($store['contacts'] as $contact) {
                        if (($contact['company_id'] ?? '') === $rid && !str_starts_with($rid, 'contact-company-')) {
                            $relatedCompanies[] = $contact['id'];
                        }
                    }
                }
            }
            $linked = array_values(array_unique($relatedContacts !== [] ? $relatedContacts : $relatedCompanies));
            if ($linked === []) {
                continue;
            }
            $props = is_array($record['properties'] ?? null) ? $record['properties'] : [];
            $channel = sales_crm_ghl_text($props['activity_type'] ?? '') ?: 'Sales activity';
            $topic = sales_crm_ghl_text($props['activity_date_topic'] ?? '');
            $notes = sales_crm_ghl_text($props['notes'] ?? '');
            $next = sales_crm_ghl_text($props['next_action'] ?? '');
            if ($next !== '') {
                $nextDate = sales_crm_ghl_date($props['next_action_date'] ?? '');
                $notes = trim($notes . "\n" . 'Next action: ' . $next . ($nextDate !== '' ? ' (' . $nextDate . ')' : ''));
            }
            $at = sales_crm_ghl_date($record['createdAt'] ?? '', true);
            if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:\b|$)/', $topic, $m)) {
                $at = $m[1];
            }
            $displayContact = in_array($detailContact, $linked, true) ? $detailContact : $linked[0];
            $savedOpportunity = sales_crm_parse_opportunity_field(sales_crm_ghl_text($props['opportunity'] ?? ''));
            $store['activities'][] = [
                'id' => sales_crm_ghl_text($record['id'] ?? ''),
                'contact_id' => $displayContact,
                'contact_ids' => $linked,
                'opportunity_id' => $savedOpportunity['id'],
                'opportunity_name' => $savedOpportunity['name'],
                'channel' => $channel,
                'outcome' => $topic,
                'notes' => $notes,
                'rep' => '',
                'at' => $at,
            ];
        }
    }

    $sharedContacts = [];
    foreach ($opportunities as $opp) {
        $cid = sales_crm_ghl_text($opp['contactId'] ?? ($opp['contact']['id'] ?? ''));
        $source = sales_crm_ghl_text($opp['source'] ?? '');
        if (sales_crm_ghl_shared_text($source)
            || sales_crm_ghl_shared_text($custom($opp, 'na_lead_source'))
            || strcasecmp($custom($opp, 'na_wells_referral'), 'Yes') === 0
            || $custom($opp, 'na_referring_wells_rep') !== ''
            || $custom($opp, 'na_source_wells_opportunity_id') !== '') {
            $sharedContacts[$cid] = true;
        }
    }
    foreach ($store['contacts'] as &$contactRow) {
        if (isset($sharedContacts[$contactRow['id']]) || sales_crm_ghl_shared_text((string) $contactRow['source'])) {
            $contactRow['shared_wells'] = true;
        }
    }
    unset($contactRow);

    // Contacts can also belong to opportunities in another pipeline.
    if ($detailContact !== '' && !isset($sharedContacts[$detailContact])) {
        $related = sales_crm_ghl_batch(['related' => sales_crm_ghl_request('/opportunities/search', [
            'location_id' => $location,
            'contact_id' => $detailContact,
            'status' => 'all',
            'limit' => 100,
        ])], ['related' => 'Unable to check whether this contact is shared with another pipeline.'])['related'];
        foreach (($related['opportunities'] ?? []) as $row) {
            if (is_array($row) && sales_crm_ghl_text($row['contactId'] ?? '') === $detailContact
                && sales_crm_ghl_in_location($row, $location) && ($row['pipelineId'] ?? '') !== $pipelineId) {
                foreach ($store['contacts'] as &$contactRow) {
                    if ($contactRow['id'] === $detailContact) {
                        $contactRow['shared_wells'] = true;
                    }
                }
                unset($contactRow);
            }
        }
    }

    if ($page === 'interact.php' && ($_GET['mode'] ?? '') !== 'history') {
        $calendarData = sales_crm_ghl_batch(
            ['calendars' => sales_crm_ghl_request('/calendars/', ['locationId' => $location])],
            ['calendars' => 'Calendars could not be loaded from GoHighLevel.']
        );
        $store['calendars'] = [];
        foreach (($calendarData['calendars']['calendars'] ?? []) as $calendar) {
            if (!is_array($calendar) || empty($calendar['id']) || (isset($calendar['isActive']) && !$calendar['isActive'])) {
                continue;
            }
            $name = sales_crm_ghl_text($calendar['name'] ?? '');
            if ($name !== '' && !sales_crm_ghl_shared_text($name)) {
                $store['calendars'][(string) $calendar['id']] = $name;
            }
        }
    }

    usort($tasks, static fn(array $a, array $b): int => strcmp($a['due'] ?: '9999-12-31', $b['due'] ?: '9999-12-31'));
    usort($appointments, static fn(array $a, array $b): int => strcmp($a['start'], $b['start']));
    usort($store['activities'], static fn(array $a, array $b): int => strcmp($a['at'], $b['at']));

    $store['companies'] = array_values($companies);
    $store['tasks'] = array_values($tasks);
    $store['appointments'] = array_values($appointments);
    $store['warnings'] = array_values(array_unique($GLOBALS['sales_crm_ghl_warnings']));
    $GLOBALS['sales_crm_ghl_store'] = $store;
    return $store;
}
