<?php

declare(strict_types=1);

require_once __DIR__ . '/sales-crm-ghl.php';

const SALES_CRM_PIPELINE_ID = 'BAIyEPHpYLsKFdlnDLXP';
const SALES_CRM_STORE_DIR = 'var/sales-crm';

function sales_crm_stages(): array
{
    return [
        'New Lead',
        'Assigned',
        'Contacted',
        'Qualified Opportunity',
        'Meeting / Demonstration',
        'Proposal / Implementation',
        'Account Activated',
        'First Order',
        'Active Account / Growth',
    ];
}

function sales_crm_personas(): array
{
    return [
        'Wellness/IV Clinic',
        'Aesthetics/MedSpa',
        'Dermatology',
        'Functional/Integrative',
        'General Practice',
        'Telehealth',
        'Longevity/Concierge',
        '503A Pharmacy',
        'Peptide Distributor',
        'Other',
    ];
}

function sales_crm_lead_sources(): array
{
    return ['Trade show', 'Happy Hour', 'Clinic', 'Website', 'Direct', 'Strategic', 'Wells referral', 'Other'];
}

function sales_crm_is_local_prototype(): bool
{
    if (getenv('WEBSITE_SITE_NAME')) {
        return false;
    }

    if (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server') {
        return true;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return str_starts_with($host, 'localhost') || str_starts_with($host, '127.0.0.1');
}

function sales_crm_root(): string
{
    return dirname(__DIR__);
}

function sales_crm_store_path(): string
{
    $override = getenv('SALES_CRM_STORE');
    if (is_string($override) && $override !== '') {
        return $override;
    }

    if (getenv('WEBSITE_SITE_NAME')) {
        // Keep CRM records outside the public web root on Azure App Service.
        return dirname(sales_crm_root()) . '/data/sales-crm/store.json';
    }

    return sales_crm_root() . '/' . SALES_CRM_STORE_DIR . '/store.json';
}

function sales_crm_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('America/Chicago'));
}

function sales_crm_today(): string
{
    return sales_crm_now()->format('Y-m-d');
}

function sales_crm_id(string $prefix): string
{
    return $prefix . '-' . bin2hex(random_bytes(4));
}

function sales_crm_normalize_phone(?string $phone): string
{
    return preg_replace('/\D+/', '', (string) $phone) ?? '';
}

function sales_crm_normalize_email(?string $email): string
{
    return strtolower(trim((string) $email));
}

function sales_crm_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sales_crm_ensure_dir(string $path): void
{
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create sales CRM prototype store.');
    }
}

function sales_crm_seed(): array
{
    $today = sales_crm_today();
    $tomorrow = sales_crm_now()->modify('+1 day')->format('Y-m-d');
    $yesterday = sales_crm_now()->modify('-1 day')->format('Y-m-d');

    return [
        'pipeline_id' => SALES_CRM_PIPELINE_ID,
        'pipeline_label' => 'NutraAxis – Opportunities',
        'event' => 'Synthetic Expo 2026',
        'rep' => [
            'id' => 'syn-rep-alex',
            'name' => 'Alex Rivera',
            'email' => 'alex.rivera@example.test',
        ],
        'fail_next_write' => false,
        'processed_requests' => [],
        'undo' => null,
        'companies' => [
            [
                'id' => 'syn-co-northstar',
                'name' => 'Northstar Wellness',
                'persona' => 'Functional/Integrative',
                'description' => 'Independent integrative clinic offering nutrition counseling and wellness visits.',
                'account_type' => 'Core Account',
                'shared_wells' => false,
            ],
            [
                'id' => 'syn-co-harbor',
                'name' => 'Harbor Aesthetics',
                'persona' => 'Aesthetics/MedSpa',
                'description' => 'Med spa focused on aesthetics consults and retail wellness.',
                'account_type' => 'Key Account',
                'shared_wells' => false,
            ],
            [
                'id' => 'syn-co-shared',
                'name' => 'Shared Wells Clinic',
                'persona' => 'General Practice',
                'description' => 'Existing Wells account used only as a shared-contact safety fixture.',
                'account_type' => 'House Account',
                'shared_wells' => true,
            ],
        ],
        'contacts' => [
            [
                'id' => 'syn-ct-avery',
                'first' => 'Avery',
                'last' => 'Chen',
                'email' => 'avery.chen@example.test',
                'phone' => '5550101001',
                'company_id' => 'syn-co-northstar',
                'owner' => 'Alex Rivera',
                'shared_wells' => false,
                'followers' => [],
                'tags' => ['nutraaxis-intake-only'],
                'source' => 'Trade show',
                'persona' => 'Functional/Integrative',
            ],
            [
                'id' => 'syn-ct-blair',
                'first' => 'Blair',
                'last' => 'Nguyen',
                'email' => 'blair.nguyen@example.test',
                'phone' => '',
                'company_id' => 'syn-co-harbor',
                'owner' => 'Alex Rivera',
                'shared_wells' => false,
                'followers' => [],
                'tags' => ['nutraaxis-intake-only'],
                'source' => 'Direct',
                'persona' => 'Aesthetics/MedSpa',
            ],
            [
                'id' => 'syn-ct-shared',
                'first' => 'Casey',
                'last' => 'Shared',
                'email' => 'casey.shared@example.test',
                'phone' => '5550101888',
                'company_id' => 'syn-co-shared',
                'owner' => 'Wells Rep',
                'shared_wells' => true,
                'followers' => ['Wells Rep'],
                'tags' => ['wells-existing'],
                'source' => 'Wells referral',
                'persona' => 'General Practice',
            ],
            [
                'id' => 'syn-ct-dana-one',
                'first' => 'Dana',
                'last' => 'Ortiz',
                'email' => 'dana.one@example.test',
                'phone' => '5550101999',
                'company_id' => 'syn-co-northstar',
                'owner' => 'Alex Rivera',
                'shared_wells' => false,
                'followers' => [],
                'tags' => [],
                'source' => 'Clinic',
                'persona' => 'Functional/Integrative',
            ],
            [
                'id' => 'syn-ct-dana-two',
                'first' => 'Dana',
                'last' => 'Ortiz-Lee',
                'email' => 'dana.two@example.test',
                'phone' => '5550101999',
                'company_id' => 'syn-co-harbor',
                'owner' => 'Alex Rivera',
                'shared_wells' => false,
                'followers' => [],
                'tags' => [],
                'source' => 'Website',
                'persona' => 'Aesthetics/MedSpa',
            ],
        ],
        'opportunities' => [
            [
                'id' => 'syn-op-avery',
                'name' => 'Northstar Wellness — Avery Chen',
                'contact_id' => 'syn-ct-avery',
                'company_id' => 'syn-co-northstar',
                'stage' => 'Contacted',
                'status' => 'open',
                'owner' => 'Alex Rivera',
                'source' => 'Trade show',
                'event' => 'Synthetic Expo 2026',
                'value' => 0,
                'close_date' => '',
                'opportunity_type' => 'Provider',
                'classification' => 'Pending',
            ],
            [
                'id' => 'syn-op-blair',
                'name' => 'Harbor Aesthetics — Blair Nguyen',
                'contact_id' => 'syn-ct-blair',
                'company_id' => 'syn-co-harbor',
                'stage' => 'New Lead',
                'status' => 'open',
                'owner' => 'Alex Rivera',
                'source' => 'Direct',
                'event' => '',
                'value' => 0,
                'close_date' => '',
                'opportunity_type' => '',
                'classification' => 'Pending',
            ],
        ],
        'tasks' => [
            [
                'id' => 'syn-tk-overdue',
                'title' => 'Send Northstar product sheet',
                'body' => 'Follow up after the expo conversation.',
                'due' => $yesterday,
                'assigned_to' => 'Alex Rivera',
                'contact_id' => 'syn-ct-avery',
                'opportunity_id' => 'syn-op-avery',
                'completed' => false,
            ],
            [
                'id' => 'syn-tk-today',
                'title' => 'Call Blair about intro meeting',
                'body' => '',
                'due' => $today,
                'assigned_to' => 'Alex Rivera',
                'contact_id' => 'syn-ct-blair',
                'opportunity_id' => 'syn-op-blair',
                'completed' => false,
            ],
            [
                'id' => 'syn-tk-upcoming',
                'title' => 'Prepare Harbor proposal outline',
                'body' => '',
                'due' => $tomorrow,
                'assigned_to' => 'Alex Rivera',
                'contact_id' => 'syn-ct-blair',
                'opportunity_id' => 'syn-op-blair',
                'completed' => false,
            ],
        ],
        'appointments' => [
            [
                'id' => 'syn-ap-today',
                'title' => 'Northstar intro call',
                'start' => $today . 'T15:00:00',
                'contact_id' => 'syn-ct-avery',
                'opportunity_id' => 'syn-op-avery',
                'status' => 'confirmed',
                'tentative' => false,
            ],
        ],
        'activities' => [
            [
                'id' => 'syn-ac-avery',
                'contact_id' => 'syn-ct-avery',
                'opportunity_id' => 'syn-op-avery',
                'channel' => 'In person',
                'outcome' => 'Interested',
                'notes' => 'Asked for a product sheet.',
                'rep' => 'Alex Rivera',
                'at' => $yesterday . 'T16:10:00',
            ],
        ],
        'pending' => [],
    ];
}

function sales_crm_load(): array
{
    if (sales_crm_is_live()) {
        return sales_crm_ghl_load();
    }
    $path = sales_crm_store_path();
    $override = getenv('SALES_CRM_STORE');
    if (getenv('WEBSITE_SITE_NAME') && !(is_string($override) && $override !== '')) {
        $legacy = sales_crm_root() . '/' . SALES_CRM_STORE_DIR . '/store.json';
        if (is_file($legacy)) {
            if (!is_file($path)) {
                sales_crm_ensure_dir($path);
                if (!copy($legacy, $path)) {
                    throw new RuntimeException('Unable to move sales CRM prototype store.');
                }
            }
            if (!unlink($legacy)) {
                throw new RuntimeException('Unable to remove the previous sales CRM prototype store.');
            }
        }
    }
    if (!is_file($path)) {
        $store = sales_crm_seed();
        sales_crm_save($store);
        return $store;
    }

    $raw = file_get_contents($path);
    $store = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($store)) {
        $store = sales_crm_seed();
        sales_crm_save($store);
    }

    return $store;
}

function sales_crm_save(array $store): void
{
    if (sales_crm_is_live()) {
        throw new RuntimeException('The prototype store is disabled in the live Sales CRM.');
    }
    $path = sales_crm_store_path();
    sales_crm_ensure_dir($path);
    $json = json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($path, $json, LOCK_EX) === false) {
        throw new RuntimeException('Unable to save sales CRM prototype store.');
    }
}

function sales_crm_reset(): array
{
    $store = sales_crm_seed();
    sales_crm_save($store);
    return $store;
}

function sales_crm_find(array $rows, string $id): ?array
{
    foreach ($rows as $row) {
        if (($row['id'] ?? '') === $id) {
            return $row;
        }
    }

    return null;
}

function sales_crm_company(array $store, ?string $id): ?array
{
    return $id ? sales_crm_find($store['companies'], $id) : null;
}

function sales_crm_contact(array $store, ?string $id): ?array
{
    return $id ? sales_crm_find($store['contacts'], $id) : null;
}

function sales_crm_opportunity(array $store, ?string $id): ?array
{
    return $id ? sales_crm_find($store['opportunities'], $id) : null;
}

/** GoHighLevel tasks belong to contacts. Tagged interactions belong to the saved opportunity. */
function sales_crm_related_to_opportunity(array $store, array $row, array $opp): bool
{
    $savedOpportunity = (string) ($row['opportunity_id'] ?? '');
    if ($savedOpportunity !== '' && array_key_exists('channel', $row)) {
        return $savedOpportunity === (string) ($opp['id'] ?? '');
    }
    if (!empty($store['live'])) {
        $cid = (string) ($opp['contact_id'] ?? '');
        if ($cid === '') {
            return false;
        }
        return (string) ($row['contact_id'] ?? '') === $cid
            || in_array($cid, $row['contact_ids'] ?? [], true);
    }
    return $savedOpportunity === (string) ($opp['id'] ?? '');
}

function sales_crm_contact_opportunities(array $store, string $contactId): array
{
    return array_values(array_filter(
        $store['opportunities'] ?? [],
        static fn(array $opp): bool => (string) ($opp['contact_id'] ?? '') === $contactId
    ));
}

function sales_crm_opportunity_field_value(string $name, string $id): string
{
    return trim($name) . "\nID: " . trim($id);
}

/** @return array{id: string, name: string} */
function sales_crm_parse_opportunity_field(string $value): array
{
    $value = trim($value);
    if ($value === '') {
        return ['id' => '', 'name' => ''];
    }
    if (preg_match('/(?:^|\n)ID:\s*([A-Za-z0-9_-]+)\s*$/', $value, $match)) {
        $name = trim((string) preg_replace('/(?:^|\n)ID:\s*[A-Za-z0-9_-]+\s*$/', '', $value));
        return ['id' => $match[1], 'name' => $name];
    }
    return ['id' => '', 'name' => $value];
}

function sales_crm_activity_opportunity_text(array $store, array $activity): string
{
    $id = trim((string) ($activity['opportunity_id'] ?? ''));
    $name = trim((string) ($activity['opportunity_name'] ?? ''));
    if ($name === '' && $id !== '') {
        $opp = sales_crm_opportunity($store, $id);
        $name = trim((string) ($opp['name'] ?? ''));
    }
    if ($id === '' && $name === '') {
        return 'No opportunity';
    }
    if ($name !== '' && $id !== '') {
        return $name . ' · ' . $id;
    }
    return $name !== '' ? $name : $id;
}

function sales_crm_contact_name(array $contact): string
{
    return trim(($contact['first'] ?? '') . ' ' . ($contact['last'] ?? ''));
}

function sales_crm_search_contacts(array $store, string $query): array
{
    $q = strtolower(trim($query));
    if ($q === '') {
        return $store['contacts'];
    }

    $phone = sales_crm_normalize_phone($query);
    $hits = [];
    foreach ($store['contacts'] as $contact) {
        $company = sales_crm_company($store, $contact['company_id'] ?? null);
        $hay = strtolower(sales_crm_contact_name($contact) . ' ' . ($contact['email'] ?? '') . ' ' . ($company['name'] ?? ''));
        $phoneHit = $phone !== '' && str_contains(sales_crm_normalize_phone($contact['phone'] ?? ''), $phone);
        if ($phoneHit || str_contains($hay, $q)) {
            $hits[] = $contact;
        }
    }

    return $hits;
}

function sales_crm_match_lead(array $store, array $input): array
{
    $phone = sales_crm_normalize_phone($input['phone'] ?? '');
    $email = sales_crm_normalize_email($input['email'] ?? '');
    $phoneMatches = [];
    $emailMatches = [];

    foreach ($store['contacts'] as $contact) {
        if ($phone !== '' && sales_crm_normalize_phone($contact['phone'] ?? '') === $phone) {
            $phoneMatches[] = $contact;
        }
        if ($email !== '' && sales_crm_normalize_email($contact['email'] ?? '') === $email) {
            $emailMatches[] = $contact;
        }
    }

    $matches = $phoneMatches !== [] ? $phoneMatches : $emailMatches;
    $conflict = false;
    $reason = '';

    if (count($phoneMatches) > 1) {
        $conflict = true;
        $reason = 'More than one contact shares this phone number.';
        $matches = $phoneMatches;
    } elseif ($phoneMatches !== [] && $emailMatches !== []) {
        $phoneIds = array_column($phoneMatches, 'id');
        $emailIds = array_column($emailMatches, 'id');
        if ($phoneIds !== $emailIds) {
            $conflict = true;
            $reason = 'Phone and email match different contacts.';
            $matches = array_values(array_unique(array_merge($phoneMatches, $emailMatches), SORT_REGULAR));
        }
    }

    return [
        'matches' => $matches,
        'conflict' => $conflict,
        'reason' => $reason,
        'matched_by' => $phoneMatches !== [] ? 'phone' : ($emailMatches !== [] ? 'email' : ''),
    ];
}

function sales_crm_request_seen(array $store, string $requestId): bool
{
    return $requestId !== '' && in_array($requestId, $store['processed_requests'] ?? [], true);
}

function sales_crm_mark_request(array &$store, string $requestId): void
{
    if ($requestId === '') {
        return;
    }
    $store['processed_requests'][] = $requestId;
    $store['processed_requests'] = array_values(array_unique($store['processed_requests']));
}

function sales_crm_maybe_fail(array &$store): ?array
{
    if (!empty($store['fail_next_write'])) {
        $store['fail_next_write'] = false;
        sales_crm_save($store);
        return ['ok' => false, 'error' => 'Simulated GHL save failed. Your edits are still on this screen.', 'state' => 'failed'];
    }

    return null;
}

function sales_crm_snapshot_undo(array $store, string $label): array
{
    $copy = $store;
    unset($copy['undo']);
    return ['label' => $label, 'store' => $copy];
}

function sales_crm_create_lead(array $input): array
{
    $store = sales_crm_load();
    $requestId = trim((string) ($input['request_id'] ?? ''));
    if (sales_crm_request_seen($store, $requestId)) {
        return ['ok' => true, 'duplicate' => true, 'state' => 'saved'];
    }

    $fail = sales_crm_maybe_fail($store);
    if ($fail !== null) {
        return $fail;
    }

    $first = trim((string) ($input['first'] ?? ''));
    $last = trim((string) ($input['last'] ?? ''));
    $email = sales_crm_normalize_email($input['email'] ?? '');
    $phone = sales_crm_normalize_phone($input['phone'] ?? '');
    if ($first === '' || $last === '') {
        return ['ok' => false, 'error' => 'First and last name are required.', 'state' => 'failed'];
    }
    if ($email === '' && $phone === '') {
        return ['ok' => false, 'error' => 'Add an email or phone before saving.', 'state' => 'failed'];
    }

    $match = sales_crm_match_lead($store, ['email' => $email, 'phone' => $phone]);
    if ($match['conflict']) {
        return ['ok' => false, 'error' => $match['reason'] . ' Review the matches. Nothing was merged.', 'state' => 'conflict', 'match' => $match];
    }
    if ($match['matches'] !== []) {
        $existing = $match['matches'][0];
        if (!empty($existing['shared_wells'])) {
            return [
                'ok' => false,
                'error' => 'This is a shared Wells contact. The sales UI will not overwrite it or create a NutraAxis opportunity until follower isolation is confirmed.',
                'state' => 'conflict',
                'contact_id' => $existing['id'],
                'match' => $match,
            ];
        }

        return [
            'ok' => false,
            'error' => 'An existing contact matches. Open that record instead of creating a duplicate.',
            'state' => 'conflict',
            'contact_id' => $existing['id'],
            'match' => $match,
        ];
    }

    $undo = sales_crm_snapshot_undo($store, 'Lead created');
    $companyName = trim((string) ($input['company'] ?? ''));
    $companyId = null;
    if ($companyName !== '') {
        $companyId = sales_crm_id('syn-co');
        $store['companies'][] = [
            'id' => $companyId,
            'name' => $companyName,
            'persona' => trim((string) ($input['persona'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'account_type' => '',
            'shared_wells' => false,
        ];
    }

    $contactId = sales_crm_id('syn-ct');
    $store['contacts'][] = [
        'id' => $contactId,
        'first' => $first,
        'last' => $last,
        'email' => $email,
        'phone' => $phone,
        'company_id' => $companyId,
        'owner' => $store['rep']['name'],
        'shared_wells' => false,
        'followers' => [],
        'tags' => ['nutraaxis-intake-only'],
        'source' => trim((string) ($input['source'] ?? 'Direct')),
        'persona' => trim((string) ($input['persona'] ?? '')),
    ];

    $oppId = sales_crm_id('syn-op');
    $store['opportunities'][] = [
        'id' => $oppId,
        'name' => trim($companyName . ' — ' . $first . ' ' . $last, ' —'),
        'contact_id' => $contactId,
        'company_id' => $companyId,
        'stage' => 'New Lead',
        'status' => 'open',
        'owner' => $store['rep']['name'],
        'source' => trim((string) ($input['source'] ?? 'Direct')),
        'event' => trim((string) ($input['event'] ?? $store['event'])),
        'value' => 0,
        'close_date' => '',
        'opportunity_type' => trim((string) ($input['opportunity_type'] ?? 'Provider')),
        'classification' => 'Pending',
    ];

    $follow = trim((string) ($input['follow_up'] ?? ''));
    if ($follow !== '') {
        $store['tasks'][] = [
            'id' => sales_crm_id('syn-tk'),
            'title' => 'Follow up with ' . $first . ' ' . $last,
            'body' => '',
            'due' => $follow,
            'assigned_to' => $store['rep']['name'],
            'contact_id' => $contactId,
            'opportunity_id' => $oppId,
            'completed' => false,
        ];
    }

    sales_crm_mark_request($store, $requestId);
    $store['undo'] = $undo;
    sales_crm_save($store);

    return [
        'ok' => true,
        'state' => 'saved',
        'contact_id' => $contactId,
        'opportunity_id' => $oppId,
    ];
}

function sales_crm_update_opportunity(array $input): array
{
    $store = sales_crm_load();
    $fail = sales_crm_maybe_fail($store);
    if ($fail !== null) {
        return $fail;
    }

    $id = (string) ($input['id'] ?? '');
    foreach ($store['opportunities'] as &$opp) {
        if (($opp['id'] ?? '') !== $id) {
            continue;
        }
        $undo = sales_crm_snapshot_undo($store, 'Opportunity updated');
        $stage = (string) ($input['stage'] ?? $opp['stage']);
        if (!in_array($stage, sales_crm_stages(), true)) {
            return ['ok' => false, 'error' => 'Unknown stage.', 'state' => 'failed'];
        }
        $opp['stage'] = $stage;
        $opp['status'] = (string) ($input['status'] ?? $opp['status']);
        $opp['value'] = (float) ($input['value'] ?? $opp['value']);
        $opp['close_date'] = trim((string) ($input['close_date'] ?? $opp['close_date']));
        $opp['opportunity_type'] = trim((string) ($input['opportunity_type'] ?? $opp['opportunity_type']));
        $opp['classification'] = trim((string) ($input['classification'] ?? $opp['classification']));
        $store['undo'] = $undo;
        sales_crm_save($store);
        return ['ok' => true, 'state' => 'saved', 'opportunity_id' => $id];
    }
    unset($opp);

    return ['ok' => false, 'error' => 'Opportunity not found.', 'state' => 'failed'];
}

function sales_crm_add_task(array $input): array
{
    $store = sales_crm_load();
    $fail = sales_crm_maybe_fail($store);
    if ($fail !== null) {
        return $fail;
    }

    $title = trim((string) ($input['title'] ?? ''));
    $due = trim((string) ($input['due'] ?? ''));
    if ($title === '' || $due === '') {
        return ['ok' => false, 'error' => 'Task title and due date are required.', 'state' => 'failed'];
    }

    $undo = sales_crm_snapshot_undo($store, 'Task added');
    $taskId = sales_crm_id('syn-tk');
    $store['tasks'][] = [
        'id' => $taskId,
        'title' => $title,
        'body' => trim((string) ($input['body'] ?? '')),
        'due' => $due,
        'assigned_to' => $store['rep']['name'],
        'contact_id' => (string) ($input['contact_id'] ?? ''),
        'opportunity_id' => (string) ($input['opportunity_id'] ?? ''),
        'completed' => false,
    ];
    $store['undo'] = $undo;
    sales_crm_save($store);

    return ['ok' => true, 'state' => 'saved', 'task_id' => $taskId];
}

function sales_crm_complete_task(string $taskId): array
{
    $store = sales_crm_load();
    foreach ($store['tasks'] as &$task) {
        if (($task['id'] ?? '') !== $taskId) {
            continue;
        }
        $undo = sales_crm_snapshot_undo($store, 'Task completed');
        $task['completed'] = true;
        $store['undo'] = $undo;
        sales_crm_save($store);
        return ['ok' => true, 'state' => 'saved'];
    }
    unset($task);

    return ['ok' => false, 'error' => 'Task not found.', 'state' => 'failed'];
}

function sales_crm_log_interaction(array $input): array
{
    $store = sales_crm_load();
    $requestId = trim((string) ($input['request_id'] ?? ''));
    if (sales_crm_request_seen($store, $requestId)) {
        return ['ok' => true, 'duplicate' => true, 'state' => 'saved'];
    }

    $fail = sales_crm_maybe_fail($store);
    if ($fail !== null) {
        return $fail;
    }

    $contactId = (string) ($input['contact_id'] ?? '');
    $contact = sales_crm_contact($store, $contactId);
    if ($contact === null) {
        return ['ok' => false, 'error' => 'Choose a contact before logging an interaction.', 'state' => 'failed'];
    }

    $channel = (string) ($input['channel'] ?? '');
    $outcome = trim((string) ($input['outcome'] ?? ''));
    if (!in_array($channel, ['In person', 'Online meeting', 'Phone', 'Email'], true) || $outcome === '') {
        return ['ok' => false, 'error' => 'Choose a channel and outcome.', 'state' => 'failed'];
    }

    $oppId = (string) ($input['opportunity_id'] ?? '');
    $contactOpps = sales_crm_contact_opportunities($store, $contactId);
    $opp = $oppId !== '' ? sales_crm_opportunity($store, $oppId) : null;
    if ($oppId !== '' && ($opp === null || (string) ($opp['contact_id'] ?? '') !== $contactId)) {
        return ['ok' => false, 'error' => 'The selected opportunity does not belong to this contact.', 'state' => 'failed'];
    }
    if ($oppId === '' && $contactOpps !== []) {
        return ['ok' => false, 'error' => 'Choose an opportunity for this interaction.', 'state' => 'failed'];
    }

    $undo = sales_crm_snapshot_undo($store, 'Interaction logged');
    $activityId = sales_crm_id('syn-ac');
    $store['activities'][] = [
        'id' => $activityId,
        'contact_id' => $contactId,
        'opportunity_id' => $oppId,
        'opportunity_name' => (string) ($opp['name'] ?? ''),
        'channel' => $channel,
        'outcome' => $outcome,
        'notes' => trim((string) ($input['notes'] ?? '')),
        'rep' => $store['rep']['name'],
        'at' => sales_crm_now()->format('Y-m-d\TH:i:s'),
    ];

    $followTitle = trim((string) ($input['follow_title'] ?? ''));
    $followDue = trim((string) ($input['follow_due'] ?? ''));
    if ($followTitle !== '' && $followDue !== '') {
        $store['tasks'][] = [
            'id' => sales_crm_id('syn-tk'),
            'title' => $followTitle,
            'body' => '',
            'due' => $followDue,
            'assigned_to' => $store['rep']['name'],
            'contact_id' => $contactId,
            'opportunity_id' => $oppId,
            'completed' => false,
        ];
    }

    $apptStart = trim((string) ($input['appointment_start'] ?? ''));
    if ($apptStart !== '') {
        $appointmentId = sales_crm_id('syn-ap');
        $offline = !empty($input['offline']);
        $store['appointments'][] = [
            'id' => $appointmentId,
            'title' => trim((string) ($input['appointment_title'] ?? 'Follow-up appointment')),
            'start' => $apptStart,
            'contact_id' => $contactId,
            'opportunity_id' => $oppId,
            'status' => $offline ? 'tentative' : 'confirmed',
            'tentative' => $offline,
        ];
        if ($offline) {
            $store['pending'][] = [
                'id' => sales_crm_id('syn-pd'),
                'kind' => 'appointment',
                'record_id' => $appointmentId,
                'label' => 'Tentative appointment waiting to confirm',
            ];
        }
    }

    sales_crm_mark_request($store, $requestId);
    $store['undo'] = $undo;
    sales_crm_save($store);

    return ['ok' => true, 'state' => 'saved', 'activity_id' => $activityId];
}

function sales_crm_add_appointment(array $input): array
{
    $store = sales_crm_load();
    $fail = sales_crm_maybe_fail($store);
    if ($fail !== null) {
        return $fail;
    }

    $start = trim((string) ($input['start'] ?? ''));
    $contactId = (string) ($input['contact_id'] ?? '');
    if ($start === '' || sales_crm_contact($store, $contactId) === null) {
        return ['ok' => false, 'error' => 'Appointment time and contact are required.', 'state' => 'failed'];
    }

    $undo = sales_crm_snapshot_undo($store, 'Appointment saved');
    $id = sales_crm_id('syn-ap');
    $offline = !empty($input['offline']);
    $store['appointments'][] = [
        'id' => $id,
        'title' => trim((string) ($input['title'] ?? 'Appointment')),
        'start' => $start,
        'contact_id' => $contactId,
        'opportunity_id' => (string) ($input['opportunity_id'] ?? ''),
        'status' => $offline ? 'tentative' : 'confirmed',
        'tentative' => $offline,
    ];
    if ($offline) {
        $store['pending'][] = [
            'id' => sales_crm_id('syn-pd'),
            'kind' => 'appointment',
            'record_id' => $id,
            'label' => 'Tentative appointment waiting to confirm',
        ];
    }
    $store['undo'] = $undo;
    sales_crm_save($store);

    return ['ok' => true, 'state' => $offline ? 'pending' : 'saved', 'appointment_id' => $id];
}

function sales_crm_retry_pending(string $pendingId): array
{
    $store = sales_crm_load();
    $fail = sales_crm_maybe_fail($store);
    if ($fail !== null) {
        return $fail;
    }

    foreach ($store['pending'] as $index => $pending) {
        if (($pending['id'] ?? '') !== $pendingId) {
            continue;
        }
        if (($pending['kind'] ?? '') === 'appointment') {
            foreach ($store['appointments'] as &$appointment) {
                if (($appointment['id'] ?? '') === ($pending['record_id'] ?? '')) {
                    $appointment['tentative'] = false;
                    $appointment['status'] = 'confirmed';
                }
            }
            unset($appointment);
        }
        array_splice($store['pending'], $index, 1);
        sales_crm_save($store);
        return ['ok' => true, 'state' => 'saved'];
    }

    return ['ok' => false, 'error' => 'Pending item not found.', 'state' => 'failed'];
}

function sales_crm_undo(): array
{
    $store = sales_crm_load();
    if (empty($store['undo']['store']) || !is_array($store['undo']['store'])) {
        return ['ok' => false, 'error' => 'Nothing to undo.', 'state' => 'failed'];
    }

    $restored = $store['undo']['store'];
    $restored['undo'] = null;
    sales_crm_save($restored);

    return ['ok' => true, 'state' => 'saved', 'label' => $store['undo']['label'] ?? 'Undone'];
}

function sales_crm_set_fail_next(bool $fail): void
{
    $store = sales_crm_load();
    $store['fail_next_write'] = $fail;
    sales_crm_save($store);
}

function sales_crm_my_day(array $store): array
{
    $today = sales_crm_today();
    $appointments = [];
    foreach ($store['appointments'] as $appointment) {
        if (str_starts_with((string) ($appointment['start'] ?? ''), $today)) {
            $appointments[] = $appointment;
        }
    }

    $overdue = [];
    $upcoming = [];
    foreach ($store['tasks'] as $task) {
        if (!empty($task['completed'])) {
            continue;
        }
        if (($task['due'] ?? '') !== '' && ($task['due'] ?? '') < $today) {
            $overdue[] = $task;
        } else {
            $upcoming[] = $task;
        }
    }

    $attention = [];
    foreach ($store['opportunities'] as $opp) {
        if (($opp['stage'] ?? '') === 'New Lead' && (!sales_crm_is_live() || ($opp['status'] ?? 'open') === 'open')) {
            $attention[] = $opp;
        }
    }

    return [
        'appointments' => $appointments,
        'overdue' => $overdue,
        'upcoming' => $upcoming,
        'attention' => $attention,
        'pending' => $store['pending'] ?? [],
        'activities' => array_reverse($store['activities'] ?? []),
    ];
}

function sales_crm_parse_badge(string $raw): array
{
    $raw = trim($raw);
    if (preg_match('#^https?://#i', $raw)) {
        throw new InvalidArgumentException('This is a web link. Scan the QR on a conference badge.');
    }

    $parts = array_map('trim', explode('|', $raw));
    if (count($parts) >= 5 && str_starts_with($parts[0], 'LM://')) {
        return [
            'first' => $parts[2] ?? '',
            'last' => $parts[3] ?? '',
            'company' => $parts[4] ?? '',
            'event' => $parts[1] ?? '',
            'source' => 'Trade show',
            'badge_id' => substr($parts[0], 5),
        ];
    }

    if (stripos($raw, 'BEGIN:VCARD') !== false) {
        $line = static function (string $key) use ($raw): string {
            if (preg_match('/^' . preg_quote($key, '/') . '[^:]*:(.*)$/mi', $raw, $m)) {
                return trim($m[1]);
            }
            return '';
        };
        $n = explode(';', $line('N'));
        return [
            'first' => $n[1] ?? '',
            'last' => $n[0] ?? '',
            'company' => $line('ORG'),
            'email' => $line('EMAIL'),
            'phone' => $line('TEL'),
            'source' => 'Direct',
        ];
    }

    throw new InvalidArgumentException('Unsupported scan. Use an LM badge, vCard, or manual entry.');
}

function sales_crm_mapping(): array
{
    return [
        ['ui' => 'Contact name, email, phone', 'ghl' => 'Contact firstName, lastName, email, phone', 'notes' => 'Match phone first, then email. Email-only records are allowed.'],
        ['ui' => 'Company name', 'ghl' => 'Contact companyName and Company / business record', 'notes' => 'Existing companies are left unchanged when creating a lead.'],
        ['ui' => 'Business type', 'ghl' => 'Company Account Persona', 'notes' => 'Clinic specialty. Copied to contact and opportunity by existing GHL workflows.'],
        ['ui' => 'Company description', 'ghl' => 'Company Description', 'notes' => 'Free-text business description. Writes need businesses.write.'],
        ['ui' => 'Lead source / event', 'ghl' => 'Opportunity NA Lead Source, NA Source Event, Opportunity Source', 'notes' => 'Keep these available for reporting.'],
        ['ui' => 'Opportunity stage', 'ghl' => 'Pipeline BAIyEPHpYLsKFdlnDLXP stages', 'notes' => 'Reuse the existing nine-stage pipeline. Do not recreate it.'],
        ['ui' => 'Opportunity owner', 'ghl' => 'Opportunity assignedTo', 'notes' => 'Keep contact owner and opportunity owner distinct.'],
        ['ui' => 'Plan / to-do', 'ghl' => 'Contact task title, dueDate, assignedTo, completed', 'notes' => 'API tasks attach to the contact. Show them on the opportunity Plan list.'],
        ['ui' => 'Appointment', 'ghl' => 'Calendar event', 'notes' => 'A booking is not a completed visit. Offline bookings stay tentative.'],
        ['ui' => 'Log Interaction', 'ghl' => 'Sales Activity object plus optional task or appointment', 'notes' => 'Fields: Activity Type, Notes, Next Action, Next Action Date, Opportunity. The Opportunity field stores the opportunity name and ID.'],
        ['ui' => 'New NutraAxis contact tag', 'ghl' => 'nutraaxis-intake-only', 'notes' => 'Apply only to new NutraAxis contacts, never to a shared Wells contact.'],
    ];
}

function sales_crm_boot_page(): array
{
    if (sales_crm_is_local_prototype()) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return sales_crm_load();
    }

    require_once __DIR__ . '/init.php';
    auth_require_module_read('sales-crm');
    auth_start_session();
    sales_crm_csrf_token();
    if (!sales_crm_is_live()) {
        return sales_crm_load();
    }

    header('Cache-Control: private, no-store');
    try {
        return sales_crm_load();
    } catch (RuntimeException $e) {
        http_response_code(503);
        $GLOBALS['sales_crm_ghl_store'] = [
            'live' => true,
            'rep' => ['name' => 'Sales'],
            'warnings' => [],
        ];
        require_once dirname(__DIR__) . '/sales-crm/_layout.php';
        $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $active = match ($page) {
            'leads.php', 'contact.php' => 'leads',
            'opportunities.php', 'opportunity.php' => 'opps',
            'interact.php' => 'log',
            'mapping.php' => 'map',
            default => 'day',
        };
        sales_crm_render_start('Sales CRM', $active);
        echo '<div class="admin-header"><div><div class="section-label">Sales</div><h1>Sales CRM</h1></div></div>';
        echo '<div class="admin-notice is-error" role="alert">' . sales_crm_h($e->getMessage()) . '</div>';
        sales_crm_render_end();
        exit;
    }
}

function sales_crm_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['sales_crm_csrf'])) {
        $_SESSION['sales_crm_csrf'] = bin2hex(random_bytes(16));
    }

    return (string) $_SESSION['sales_crm_csrf'];
}

function sales_crm_require_csrf(): void
{
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if ($token === '' || !hash_equals(sales_crm_csrf_token(), $token)) {
        http_response_code(400);
        exit('Invalid form token.');
    }
}

function sales_crm_redirect(string $path, array $query = []): void
{
    $url = $path . ($query !== [] ? '?' . http_build_query($query) : '');
    header('Location: ' . $url, true, 303);
    exit;
}
