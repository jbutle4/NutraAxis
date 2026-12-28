<?php

declare(strict_types=1);

require_once __DIR__ . '/sales-crm-ghl.php';

final class SalesCrmWriteException extends RuntimeException
{
    public function __construct(string $message, public int $httpStatus = 0, public bool $uncertain = false)
    {
        parent::__construct($message);
    }
}

function sales_crm_write_input(array $input, string $key, int $max = 255): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        throw new RuntimeException('The form contains an invalid value.');
    }
    $value = trim((string) $value);
    if (mb_strlen($value) > $max) {
        throw new RuntimeException('One of the fields is too long. Shorten it and try again.');
    }
    return $value;
}

function sales_crm_write_id(string $id): string
{
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
        throw new RuntimeException('The requested CRM record is invalid.');
    }
    return $id;
}

function sales_crm_write_date(string $value, bool $required = false): string
{
    if ($value === '' && !$required) {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('America/Chicago'));
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new RuntimeException('Enter a valid date.');
    }
    return $value;
}

function sales_crm_write_due(string $date): string
{
    return (new DateTimeImmutable($date . ' 12:00:00', new DateTimeZone('America/Chicago')))
        ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
}

function sales_crm_write_phone(string $phone): string
{
    if ($phone === '') {
        return '';
    }
    if (!preg_match('/^\+?[0-9\s().-]+$/', $phone)) {
        throw new RuntimeException('Enter a valid phone number.');
    }
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($phone, '+')) {
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            throw new RuntimeException('Enter a valid phone number.');
        }
        return '+' . $digits;
    }
    if (strlen($digits) === 10) {
        return '+1' . $digits;
    }
    if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
        return '+' . $digits;
    }
    throw new RuntimeException('Enter a 10-digit phone number or include the country code with +.');
}

function sales_crm_phone_key(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
        return substr($digits, 1);
    }
    return $digits;
}

function sales_crm_write_email(string $email): string
{
    $email = strtolower(trim($email));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid email address.');
    }
    return $email;
}

function sales_crm_write_location(): string
{
    return (string) ($GLOBALS['sales_crm_write']['location'] ?? '');
}

function sales_crm_write_get(string $path, array $query = []): array
{
    return sales_crm_ghl_batch(['read' => sales_crm_ghl_request($path, $query)])['read'];
}

function sales_crm_write_send(string $method, string $path, array $body): array
{
    $id = '[A-Za-z0-9_-]+';
    $allowed = [
        'POST' => [
            '#^/contacts/search$#',
            '#^/objects/(business|custom_objects\.sales_activity)/records/search$#',
            '#^/contacts/$#',
            '#^/contacts/bulk/business$#',
            '#^/opportunities/$#',
            '#^/objects/(business|custom_objects\.sales_activity)/records$#',
            '#^/associations/relations$#',
            '#^/contacts/' . $id . '/tasks$#',
            '#^/calendars/events/appointments$#',
        ],
        'PUT' => [
            '#^/contacts/' . $id . '$#',
            '#^/opportunities/' . $id . '$#',
            '#^/contacts/' . $id . '/tasks/' . $id . '/completed$#',
        ],
    ];
    $valid = false;
    foreach (($allowed[$method] ?? []) as $pattern) {
        if (preg_match($pattern, $path)) {
            $valid = true;
            break;
        }
    }
    if (!$valid || !sales_crm_is_live()) {
        throw new RuntimeException('This GoHighLevel operation is not allowed.');
    }
    $location = sales_crm_write_location();
    if ($location === '' || (isset($body['locationId']) && $body['locationId'] !== $location)) {
        throw new RuntimeException('Invalid GoHighLevel location.');
    }
    $request = ['method' => $method, 'path' => $path, 'query' => [], 'body' => $body];
    $transport = $GLOBALS['sales_crm_ghl_transport'] ?? null;
    $responses = is_callable($transport) ? $transport(['write' => $request]) : sales_crm_ghl_transport(['write' => $request]);
    return $responses['write'] ?? ['status' => 0, 'data' => null];
}

function sales_crm_write_search(string $path, array $body, string $key): array
{
    $location = sales_crm_write_location();
    $rows = [];
    for ($page = 1; $page <= 10; $page++) {
        $response = sales_crm_write_send('POST', $path, array_merge($body, [
            'locationId' => $location,
            'page' => $page,
            'pageLimit' => 100,
        ]));
        $status = (int) ($response['status'] ?? 0);
        $data = $response['data'] ?? null;
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            throw new RuntimeException('Unable to check GoHighLevel for existing records. Nothing new was created. Try again.');
        }
        $batch = sales_crm_ghl_list($data, $key);
        foreach ($batch as $row) {
            if (!is_array($row)) {
                throw new RuntimeException('GoHighLevel returned an unexpected search response.');
            }
            if (!sales_crm_ghl_in_location($row, $location)) {
                throw new RuntimeException('GoHighLevel returned a record from another location.');
            }
            $rows[] = $row;
        }
        $total = isset($data['total']) ? (int) $data['total'] : null;
        if (($total !== null && count($rows) >= $total) || ($total === null && count($batch) < 100)) {
            return $rows;
        }
        if ($batch === []) {
            break;
        }
    }
    throw new RuntimeException('GoHighLevel returned too many possible matches. Review the details before saving.');
}

function sales_crm_ghl_mentions_wells(string $value): bool
{
    return (bool) preg_match('/(^|[^a-z])wells([^a-z]|$)/i', $value);
}

function sales_crm_write_context(): array
{
    $token = sales_crm_ghl_config('GHL_CRM_TOKEN');
    $location = sales_crm_ghl_config('GHL_CRM_LOCATION_ID');
    if ($token === '' || $location === '') {
        throw new RuntimeException('The GoHighLevel CRM connection is not configured. Contact an administrator.');
    }
    $data = sales_crm_ghl_batch([
        'pipelines' => sales_crm_ghl_request('/opportunities/pipelines', ['locationId' => $location]),
        'fields' => sales_crm_ghl_request('/locations/' . rawurlencode($location) . '/customFields', ['model' => 'opportunity']),
        'users' => sales_crm_ghl_request('/users/', ['locationId' => $location]),
    ], ['users' => 'Some owner names could not be loaded from GoHighLevel.']);

    $isQa = $location === 'UnmfcELqw7YH1RX1iCOH';
    $matches = [];
    foreach (sales_crm_ghl_list($data['pipelines'], 'pipelines') as $pipeline) {
        if (!is_array($pipeline) || !sales_crm_ghl_in_location($pipeline, $location)) {
            continue;
        }
        if (!$isQa && ($pipeline['id'] ?? '') === SALES_CRM_PIPELINE_ID) {
            $matches[] = $pipeline;
        } elseif ($isQa && in_array($pipeline['name'] ?? '', ['NutraAxis – Opportunities', 'NutraAxis – Provider Sales'], true)) {
            $matches[] = $pipeline;
        }
    }
    if (count($matches) !== 1) {
        throw new RuntimeException('The NutraAxis opportunities pipeline was not found in GoHighLevel.');
    }
    $pipeline = $matches[0];
    if (!$isQa && ($pipeline['name'] ?? '') !== 'NutraAxis – Opportunities') {
        throw new RuntimeException('The GoHighLevel pipeline name has changed. Review the pipeline before saving.');
    }
    $stages = [];
    foreach (($pipeline['stages'] ?? []) as $stage) {
        if (is_array($stage) && !empty($stage['id'])) {
            $stages[sales_crm_ghl_text($stage['name'] ?? '')] = (string) $stage['id'];
        }
    }
    $fields = [];
    foreach (sales_crm_ghl_list($data['fields'], 'customFields') as $field) {
        $key = (string) ($field['fieldKey'] ?? '');
        if (str_starts_with($key, 'opportunity.') && !empty($field['id'])) {
            $fields[substr($key, strlen('opportunity.'))] = $field;
        }
    }
    $users = [];
    $defaultOwner = '';
    $robin = [];
    foreach (($data['users']['users'] ?? []) as $user) {
        if (!is_array($user) || empty($user['id'])) {
            continue;
        }
        $name = sales_crm_ghl_text($user['name'] ?? '');
        if ($name === '') {
            $name = trim(sales_crm_ghl_text($user['firstName'] ?? '') . ' ' . sales_crm_ghl_text($user['lastName'] ?? ''));
        }
        $users[(string) $user['id']] = ['name' => $name, 'email' => strtolower(sales_crm_ghl_text($user['email'] ?? ''))];
        if (strcasecmp($name, 'Robin Olinto') === 0) {
            $robin[] = (string) $user['id'];
        }
    }
    if (count($robin) === 1) {
        $defaultOwner = $robin[0];
    }
    return [
        'location' => $location,
        'pipeline' => (string) $pipeline['id'],
        'stages' => $stages,
        'fields' => $fields,
        'users' => $users,
        'default_owner' => $defaultOwner,
    ];
}

function sales_crm_write_custom(array $record, string $key): string
{
    $field = $GLOBALS['sales_crm_write']['context']['fields'][$key] ?? null;
    return is_array($field) ? sales_crm_ghl_field($record, (string) $field['id']) : '';
}

function sales_crm_write_field(string $key, string $value): array
{
    $field = $GLOBALS['sales_crm_write']['context']['fields'][$key] ?? null;
    if (!is_array($field)) {
        throw new RuntimeException('A required opportunity field is missing in GoHighLevel.');
    }
    $options = $field['picklistOptions'] ?? [];
    if ($value !== '' && is_array($options) && $options !== []) {
        $labels = [];
        foreach ($options as $option) {
            $labels[] = is_array($option) ? sales_crm_ghl_text($option['label'] ?? ($option['value'] ?? '')) : sales_crm_ghl_text($option);
        }
        if (!in_array($value, $labels, true)) {
            throw new RuntimeException('Choose a valid value for ' . sales_crm_ghl_text($field['name'] ?? 'this field') . '.');
        }
    }
    return ['id' => (string) $field['id'], 'field_value' => $value];
}

function sales_crm_write_opportunity(string $id): array
{
    $id = sales_crm_write_id($id);
    $opp = sales_crm_write_get('/opportunities/' . $id)['opportunity'] ?? null;
    $ctx = $GLOBALS['sales_crm_write']['context'];
    if (!is_array($opp) || (string) ($opp['id'] ?? '') !== $id
        || (string) ($opp['locationId'] ?? '') !== $ctx['location']
        || (string) ($opp['pipelineId'] ?? '') !== $ctx['pipeline']) {
        throw new RuntimeException('This opportunity is not in the NutraAxis pipeline.');
    }
    return $opp;
}

function sales_crm_write_contact(string $id): array
{
    $id = sales_crm_write_id($id);
    $contact = sales_crm_write_get('/contacts/' . $id)['contact'] ?? null;
    if (!is_array($contact) || (string) ($contact['id'] ?? '') !== $id
        || (string) ($contact['locationId'] ?? '') !== sales_crm_write_location()) {
        throw new RuntimeException('Unable to verify this contact in GoHighLevel.');
    }
    return $contact;
}

/** Return all opportunities for a contact, verifying that at least one belongs to NutraAxis. */
function sales_crm_write_contact_opportunities(string $contactId, bool $requirePipeline = true): array
{
    $contactId = sales_crm_write_id($contactId);
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $data = sales_crm_write_get('/opportunities/search', [
        'location_id' => $ctx['location'],
        'contact_id' => $contactId,
        'status' => 'all',
        'limit' => 100,
    ]);
    $rows = sales_crm_ghl_list($data, 'opportunities');
    if (isset($data['meta']['total']) && (int) $data['meta']['total'] > count($rows)) {
        throw new RuntimeException('Unable to verify all opportunities for this contact.');
    }
    $found = false;
    $result = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $cid = sales_crm_ghl_text($row['contactId'] ?? ($row['contact']['id'] ?? ''));
        if ($cid !== $contactId || !sales_crm_ghl_in_location($row, $ctx['location'])) {
            continue;
        }
        $result[] = $row;
        if (($row['pipelineId'] ?? '') === $ctx['pipeline']) {
            $found = true;
        }
    }
    if ($requirePipeline && !$found) {
        throw new RuntimeException('This contact is not in the NutraAxis pipeline.');
    }
    return $result;
}

function sales_crm_write_is_shared(array $contact, array $opportunities): bool
{
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $values = [sales_crm_ghl_text($contact['source'] ?? '')];
    foreach ((is_array($contact['tags'] ?? null) ? $contact['tags'] : []) as $tag) {
        $values[] = sales_crm_ghl_text($tag);
    }
    foreach ($opportunities as $opp) {
        if (($opp['pipelineId'] ?? '') !== $ctx['pipeline']) {
            return true;
        }
        $values[] = sales_crm_ghl_text($opp['source'] ?? '');
        $values[] = sales_crm_write_custom($opp, 'na_lead_source');
        if (strcasecmp(sales_crm_write_custom($opp, 'na_wells_referral'), 'Yes') === 0
            || sales_crm_write_custom($opp, 'na_referring_wells_rep') !== ''
            || sales_crm_write_custom($opp, 'na_source_wells_opportunity_id') !== '') {
            return true;
        }
    }
    foreach ($values as $value) {
        if (sales_crm_ghl_mentions_wells($value)) {
            return true;
        }
    }
    return false;
}

function sales_crm_write_values(array $contact, string $primary, string $additional): array
{
    $values = [sales_crm_ghl_text($contact[$primary] ?? '')];
    foreach ((is_array($contact[$additional] ?? null) ? $contact[$additional] : []) as $item) {
        if (is_array($item)) {
            $values[] = sales_crm_ghl_text($item[$primary] ?? ($item['value'] ?? ''));
        } else {
            $values[] = sales_crm_ghl_text($item);
        }
    }
    return array_values(array_filter($values, static fn(string $v): bool => $v !== ''));
}

function sales_crm_write_duplicates(string $phone, string $email, string $exclude = ''): array
{
    $location = sales_crm_write_location();
    $result = ['phone' => [], 'email' => []];
    foreach (['phone' => $phone, 'email' => $email] as $kind => $value) {
        if ($value === '') {
            continue;
        }
        $candidates = sales_crm_write_search('/contacts/search', [
            'filters' => [['field' => $kind, 'operator' => 'eq', 'value' => $value]],
        ], 'contacts');

        // General search also checks additional phone numbers and email addresses.
        $query = $kind === 'phone' ? sales_crm_phone_key($value) : $value;
        if (mb_strlen($query) <= 75) {
            $candidates = array_merge($candidates, sales_crm_write_search('/contacts/search', ['query' => $query], 'contacts'));
        }
        $params = ['locationId' => $location];
        $params[$kind === 'phone' ? 'number' : 'email'] = $value;
        $duplicate = sales_crm_write_get('/contacts/search/duplicate', $params);
        if (!array_key_exists('contact', $duplicate)) {
            throw new RuntimeException('Unable to check GoHighLevel for duplicate contacts. Try again.');
        }
        if (is_array($duplicate['contact']) && !empty($duplicate['contact']['id'])) {
            $candidates[] = $duplicate['contact'];
        }

        foreach ($candidates as $candidate) {
            $id = sales_crm_ghl_text($candidate['id'] ?? '');
            if ($id === '' || $id === $exclude || !sales_crm_ghl_in_location($candidate, $location)) {
                continue;
            }
            $matched = false;
            if ($kind === 'phone') {
                foreach (sales_crm_write_values($candidate, 'phone', 'additionalPhones') as $existing) {
                    if (sales_crm_phone_key($existing) === sales_crm_phone_key($value)) {
                        $matched = true;
                    }
                }
            } else {
                foreach (sales_crm_write_values($candidate, 'email', 'additionalEmails') as $existing) {
                    if (strtolower(trim($existing)) === strtolower($value)) {
                        $matched = true;
                    }
                }
            }
            // The dedicated duplicate lookup is authoritative even if it returns only an ID.
            if (is_array($duplicate['contact']) && (string) ($duplicate['contact']['id'] ?? '') === $id) {
                $matched = true;
            }
            if ($matched) {
                $result[$kind][$id] = $id;
            }
        }
    }
    return [
        'phone' => array_values($result['phone']),
        'email' => array_values($result['email']),
    ];
}

function sales_crm_write_assert_unique(string $phone, string $email, string $exclude = ''): void
{
    $matches = sales_crm_write_duplicates($phone, $email, $exclude);
    $ids = array_values(array_unique(array_merge($matches['phone'], $matches['email'])));
    if ($ids === []) {
        return;
    }
    if ($matches['phone'] !== [] && $matches['email'] !== [] && count($ids) > 1) {
        $message = 'The phone number and email address match different contacts in GoHighLevel.';
    } elseif ($matches['phone'] !== []) {
        $message = 'A contact with this phone number already exists in GoHighLevel.';
    } else {
        $message = 'A contact with this email address already exists in GoHighLevel.';
    }
    $message .= ' No existing contact was changed.';
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $visible = [];
    foreach ($ids as $id) {
        $data = sales_crm_write_get('/opportunities/search', [
            'location_id' => $ctx['location'],
            'pipeline_id' => $ctx['pipeline'],
            'contact_id' => $id,
            'status' => 'all',
            'limit' => 1,
        ]);
        foreach (sales_crm_ghl_list($data, 'opportunities') as $opp) {
            if (is_array($opp) && ($opp['pipelineId'] ?? '') === $ctx['pipeline']
                && sales_crm_ghl_in_location($opp, $ctx['location'])
                && sales_crm_ghl_text($opp['contactId'] ?? '') === $id) {
                $visible[] = $id;
                break;
            }
        }
    }
    if (count($visible) < count($ids)) {
        $message .= ' Review any matching contact outside this pipeline in GoHighLevel.';
    }
    $GLOBALS['sales_crm_write']['matches'] = $visible;
    $e = new SalesCrmWriteException($message, 409);
    throw $e;
}

function sales_crm_write_dir(): string
{
    $dir = dirname(sales_crm_store_path()) . '/ghl-requests';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to prepare the CRM save. Contact an administrator.');
    }
    return $dir;
}

function sales_crm_write_persist(): void
{
    $state = &$GLOBALS['sales_crm_write'];
    $path = $state['journal_path'];
    $tmp = $path . '.tmp';
    $json = json_encode($state['journal'], JSON_THROW_ON_ERROR);
    if (@file_put_contents($tmp, $json, LOCK_EX) === false || !@rename($tmp, $path)) {
        @unlink($tmp);
        throw new RuntimeException('Unable to record the CRM save status. Check GoHighLevel before trying again.');
    }
}

function sales_crm_write_done(string $step): bool
{
    return ($GLOBALS['sales_crm_write']['journal']['steps'][$step]['status'] ?? '') === 'done';
}

function sales_crm_write_saved_id(string $step): string
{
    return (string) ($GLOBALS['sales_crm_write']['journal']['steps'][$step]['id'] ?? '');
}

/**
 * Perform one write and remember its result so a retry continues with the remaining steps.
 * $extract returns the created record ID, or null when no ID is required.
 */
function sales_crm_write_step(string $step, string $label, string $method, string $path, array $body, ?callable $extract = null, bool $allowDenied = false): string
{
    $state = &$GLOBALS['sales_crm_write'];
    $previous = $state['journal']['steps'][$step] ?? null;
    if (($previous['status'] ?? '') === 'done') {
        return (string) ($previous['id'] ?? '');
    }
    if (in_array($previous['status'] ?? '', ['inflight', 'uncertain'], true)) {
        throw new SalesCrmWriteException('GoHighLevel did not confirm whether the ' . $label . ' was saved. Check GoHighLevel before creating it again.', 0, true);
    }

    $state['journal']['steps'][$step] = ['status' => 'inflight', 'label' => $label];
    sales_crm_write_persist();
    try {
        $response = sales_crm_write_send($method, $path, $body);
    } catch (Throwable $e) {
        $state['journal']['steps'][$step]['status'] = 'uncertain';
        sales_crm_write_persist();
        throw $e;
    }
    $status = (int) ($response['status'] ?? 0);
    $data = $response['data'] ?? null;
    if ($status >= 200 && $status < 300) {
        $id = '';
        if ($extract !== null) {
            $id = is_array($data) ? sales_crm_ghl_text($extract($data)) : '';
            if ($id === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
                $state['journal']['steps'][$step]['status'] = 'uncertain';
                sales_crm_write_persist();
                throw new SalesCrmWriteException('GoHighLevel did not confirm the ' . $label . '. Check GoHighLevel before trying again.', $status, true);
            }
        }
        $state['journal']['steps'][$step] = ['status' => 'done', 'id' => $id, 'label' => $label];
        sales_crm_write_persist();
        return $id;
    }

    $definite = $status >= 400 && $status < 500 && $status !== 408;
    if (!$definite && $method === 'PUT') {
        // Updates set specific values and can safely be submitted again.
        $definite = true;
    }
    if ($definite) {
        unset($state['journal']['steps'][$step]);
    } else {
        $state['journal']['steps'][$step]['status'] = 'uncertain';
    }
    sales_crm_write_persist();

    if ($allowDenied && in_array($status, [401, 403], true)) {
        $state['journal']['steps'][$step] = ['status' => 'done', 'id' => '', 'label' => $label, 'denied' => true];
        sales_crm_write_persist();
        return '';
    }
    if ($status === 401 || $status === 403) {
        $message = 'GoHighLevel denied permission to save the ' . $label . '.';
    } elseif ($status === 429) {
        $message = 'GoHighLevel is receiving too many requests. Wait a moment and save again.';
    } elseif ($definite) {
        $message = 'GoHighLevel rejected the ' . $label . '. Review the entered details.';
        if ($status === 400 || $status === 409 || $status === 422) {
            $detail = is_array($data) ? sales_crm_ghl_text($data['message'] ?? '') : '';
            if (stripos($detail, 'duplicate') !== false) {
                $message = 'GoHighLevel found a duplicate while saving the ' . $label . '. Review existing records in GoHighLevel.';
            }
        }
    } else {
        $message = 'GoHighLevel did not confirm whether the ' . $label . ' was saved. Check GoHighLevel before trying again.';
    }
    throw new SalesCrmWriteException($message, $status, !$definite);
}

function sales_crm_write_task(string $step, string $contactId, string $title, string $due, string $owner, string $body = ''): string
{
    $payload = [
        'title' => $title,
        'dueDate' => sales_crm_write_due($due),
        'completed' => false,
    ];
    if ($owner !== '') {
        $payload['assignedTo'] = $owner;
    }
    if ($body !== '') {
        $payload['body'] = $body;
    }
    return sales_crm_write_step($step, 'task', 'POST', '/contacts/' . sales_crm_write_id($contactId) . '/tasks', $payload,
        static fn(array $d) => $d['task']['id'] ?? '');
}

function sales_crm_write_create_lead(array $input): array
{
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $first = sales_crm_write_input($input, 'first', 100);
    $last = sales_crm_write_input($input, 'last', 100);
    $email = sales_crm_write_email(sales_crm_write_input($input, 'email'));
    $phone = sales_crm_write_phone(sales_crm_write_input($input, 'phone', 50));
    $company = sales_crm_write_input($input, 'company');
    $persona = sales_crm_write_input($input, 'persona');
    $description = sales_crm_write_input($input, 'description', 5000);
    $source = sales_crm_write_input($input, 'source');
    $event = sales_crm_write_input($input, 'event');
    $follow = sales_crm_write_date(sales_crm_write_input($input, 'follow_up'));
    $type = sales_crm_write_input($input, 'opportunity_type');

    if ($first === '' || $last === '') {
        throw new RuntimeException('First and last name are required.');
    }
    if ($email === '' && $phone === '') {
        throw new RuntimeException('Add an email or phone before saving.');
    }
    if ($company === '' && $description !== '') {
        throw new RuntimeException('Enter a company name to save a company description.');
    }
    if (!isset($ctx['stages']['New Lead'])) {
        throw new RuntimeException('The New Lead stage was not found in GoHighLevel.');
    }
    $owner = $ctx['default_owner'];
    if ($owner === '') {
        throw new RuntimeException('Unable to find the NutraAxis sales representative in GoHighLevel. Try again later.');
    }
    if ($source === '') {
        $source = 'Direct';
    }
    $custom = [sales_crm_write_field('na_lead_source', $source)];
    if ($event !== '') {
        $custom[] = sales_crm_write_field('na_source_event', $event);
    }
    if ($persona !== '') {
        $custom[] = sales_crm_write_field('account_persona', $persona);
    }
    if ($type !== '') {
        $custom[] = sales_crm_write_field('na_opportunity_type', $type);
    }
    if (isset($ctx['fields']['na_lead_classification'])) {
        $custom[] = sales_crm_write_field('na_lead_classification', 'Pending');
    }

    if (!sales_crm_write_done('contact')) {
        sales_crm_write_assert_unique($phone, $email);
    }

    $warnings = [];
    $businessId = '';
    if ($company !== '') {
        if (sales_crm_write_done('company')) {
            $businessId = sales_crm_write_saved_id('company');
        } elseif (!sales_crm_write_done('contact')) {
            $existing = false;
            try {
                $businesses = sales_crm_write_search('/objects/business/records/search', ['query' => $company], 'records');
            } catch (RuntimeException $e) {
                throw new RuntimeException('Unable to check existing companies in GoHighLevel. Try again.');
            }
            foreach ($businesses as $business) {
                $name = sales_crm_ghl_text($business['properties']['name'] ?? '');
                if (strcasecmp(trim($name), $company) === 0) {
                    $existing = true;
                    break;
                }
            }
            if ($existing) {
                if ($description !== '') {
                    throw new RuntimeException('A company with this name already exists in GoHighLevel. Clear the company description to save the lead with the company name only. The existing company will remain unchanged.');
                }
                $warnings[] = 'The company name was saved on the contact; the existing company was left unchanged.';
            } else {
                $properties = ['name' => $company];
                if ($description !== '') {
                    $properties['description'] = $description;
                }
                if ($persona !== '') {
                    $object = sales_crm_write_get('/objects/business', ['locationId' => $ctx['location'], 'fetchProperties' => 'true']);
                    $personaKey = '';
                    foreach (($object['fields'] ?? []) as $field) {
                        if (($field['fieldKey'] ?? '') === 'business.account_persona') {
                            foreach (($field['options'] ?? []) as $option) {
                                if (is_array($option) && ($option['label'] ?? '') === $persona) {
                                    $personaKey = sales_crm_ghl_text($option['key'] ?? '');
                                }
                            }
                        }
                    }
                    if ($personaKey === '') {
                        throw new RuntimeException('Choose a valid business type.');
                    }
                    $properties['account_persona'] = $personaKey;
                }
                $businessId = sales_crm_write_step('company', 'company', 'POST', '/objects/business/records', [
                    'locationId' => $ctx['location'],
                    'properties' => $properties,
                ], static fn(array $d) => $d['record']['id'] ?? '', $description === '');
                if ($businessId === '') {
                    $warnings[] = 'GoHighLevel did not allow creating a company. The company name was saved on the contact and the business type on the opportunity.';
                }
            }
        }
    }

    $contact = [
        'locationId' => $ctx['location'],
        'firstName' => $first,
        'lastName' => $last,
        'source' => $source,
        'assignedTo' => $owner,
    ];
    if (!sales_crm_ghl_mentions_wells($source)) {
        $contact['tags'] = ['nutraaxis-intake-only'];
    }
    if ($email !== '') {
        $contact['email'] = $email;
    }
    if ($phone !== '') {
        $contact['phone'] = $phone;
    }
    if ($company !== '') {
        $contact['companyName'] = $company;
    }
    $contactId = sales_crm_write_step('contact', 'contact', 'POST', '/contacts/', $contact,
        static fn(array $d) => $d['contact']['id'] ?? '');

    if ($businessId !== '') {
        sales_crm_write_step('company_link', 'company link', 'POST', '/contacts/bulk/business', [
            'locationId' => $ctx['location'],
            'ids' => [$contactId],
            'businessId' => $businessId,
        ]);
    }

    $name = $first . ' ' . $last;
    if ($company !== '') {
        $name = $company . ' — ' . $name;
    }
    $opportunityId = sales_crm_write_step('opportunity', 'opportunity', 'POST', '/opportunities/', [
        'pipelineId' => $ctx['pipeline'],
        'locationId' => $ctx['location'],
        'name' => mb_substr($name, 0, 255),
        'pipelineStageId' => $ctx['stages']['New Lead'],
        'status' => 'open',
        'contactId' => $contactId,
        'monetaryValue' => 0,
        'assignedTo' => $owner,
        'customFields' => $custom,
    ], static fn(array $d) => $d['opportunity']['id'] ?? '');

    if ($follow !== '') {
        sales_crm_write_task('task', $contactId, 'Follow up with ' . $first . ' ' . $last, $follow, $owner);
    }
    return [
        'contact_id' => $contactId,
        'opportunity_id' => $opportunityId,
        'message' => trim('Lead saved to GoHighLevel. ' . implode(' ', $warnings)),
    ];
}

/** Determine whether the user changed a field since opening the form. */
function sales_crm_write_changed(array $input, string $key, string $current, string $submitted): bool
{
    $original = $input['original'] ?? null;
    if (is_array($original) && array_key_exists($key, $original)) {
        $before = sales_crm_write_input($original, $key, 10000);
        if ($key === 'value' && is_numeric($before) && is_numeric($submitted)) {
            $edited = (float) $before !== (float) $submitted;
        } else {
            $edited = $before !== $submitted;
        }
        if (!$edited) {
            return false;
        }
        if ($key === 'value' && is_numeric($before) && is_numeric($current)) {
            $same = (float) $before === (float) $current;
        } else {
            $same = $before === $current;
        }
        if (!$same && $current !== $submitted) {
            throw new SalesCrmWriteException('This record changed in GoHighLevel while you were editing it. Reload the record and review your changes.', 409);
        }
    }
    if ($key === 'value' && is_numeric($current) && is_numeric($submitted)) {
        return (float) $current !== (float) $submitted;
    }
    return $current !== $submitted;
}

function sales_crm_write_update_opportunity(array $input): array
{
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $id = sales_crm_write_id(sales_crm_write_input($input, 'id'));
    $opp = sales_crm_write_opportunity($id);
    $contactId = sales_crm_ghl_text($opp['contactId'] ?? '');
    $shared = false;
    if ($contactId !== '') {
        $contact = sales_crm_write_contact($contactId);
        $shared = sales_crm_write_is_shared($contact, sales_crm_write_contact_opportunities($contactId));
    }

    $stageNames = array_flip($ctx['stages']);
    $current = [
        'name' => sales_crm_ghl_text($opp['name'] ?? ''),
        'stage' => (string) ($stageNames[(string) ($opp['pipelineStageId'] ?? '')] ?? ''),
        'status' => sales_crm_ghl_text($opp['status'] ?? ''),
        'value' => is_numeric($opp['monetaryValue'] ?? null) ? (string) (float) $opp['monetaryValue'] : '0',
        'close_date' => sales_crm_ghl_date($opp['forecastExpectedCloseDate'] ?? '') ?: sales_crm_ghl_date(sales_crm_write_custom($opp, 'forecast_expected_close_date')),
        'opportunity_type' => sales_crm_write_custom($opp, 'na_opportunity_type'),
        'owner_id' => sales_crm_ghl_text($opp['assignedTo'] ?? ''),
    ];

    $payload = [];
    $custom = [];
    foreach ($current as $key => $before) {
        if (!array_key_exists($key, $input)) {
            continue;
        }
        $value = sales_crm_write_input($input, $key);
        if (!sales_crm_write_changed($input, $key, $before, $value)) {
            continue;
        }
        switch ($key) {
            case 'name':
                if ($value === '') {
                    throw new RuntimeException('Opportunity name is required.');
                }
                $payload['name'] = $value;
                break;
            case 'stage':
                if (!isset($ctx['stages'][$value]) || !in_array($value, sales_crm_stages(), true)) {
                    throw new RuntimeException('Unknown stage.');
                }
                $payload['pipelineStageId'] = $ctx['stages'][$value];
                break;
            case 'status':
                if (!in_array($value, ['open', 'won', 'lost', 'abandoned'], true)) {
                    throw new RuntimeException('Choose a valid opportunity status.');
                }
                $payload['status'] = $value;
                break;
            case 'value':
                if ($value === '' || !is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
                    throw new RuntimeException('Enter a value of zero or more.');
                }
                $payload['monetaryValue'] = (float) $value;
                break;
            case 'close_date':
                if ($value === '') {
                    throw new RuntimeException('Choose an expected close date. To remove an existing date, edit the opportunity in GoHighLevel.');
                }
                $payload['forecastExpectedCloseDate'] = sales_crm_write_date($value, true);
                break;
            case 'opportunity_type':
                if ($value === '') {
                    throw new RuntimeException('Choose an opportunity type.');
                }
                $custom[] = sales_crm_write_field('na_opportunity_type', $value);
                break;
            case 'owner_id':
                if ($shared) {
                    throw new RuntimeException('The opportunity owner of a shared Wells contact cannot be changed here until follower isolation is confirmed.');
                }
                if ($value === '' || !isset($ctx['users'][$value])) {
                    throw new RuntimeException('Choose a valid opportunity owner.');
                }
                $allowedOwners = sales_crm_write_allowed_owners();
                if (!isset($allowedOwners[$value])) {
                    throw new RuntimeException('Choose a NutraAxis opportunity owner.');
                }
                $payload['assignedTo'] = $value;
                break;
        }
    }
    if ($custom !== []) {
        $payload['customFields'] = $custom;
    }
    if ($payload === []) {
        return ['opportunity_id' => $id, 'message' => 'No changes to save.'];
    }
    sales_crm_write_step('opportunity', 'opportunity', 'PUT', '/opportunities/' . $id, $payload);
    return ['opportunity_id' => $id, 'message' => 'Opportunity saved to GoHighLevel.'];
}

function sales_crm_write_pipeline_opportunities(): array
{
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $query = [
        'location_id' => $ctx['location'],
        'pipeline_id' => $ctx['pipeline'],
        'status' => 'all',
        'limit' => 100,
    ];
    $all = [];
    $seen = [];
    for ($page = 1; $page <= 100; $page++) {
        $data = sales_crm_write_get('/opportunities/search', $query);
        $rows = sales_crm_ghl_list($data, 'opportunities');
        foreach ($rows as $row) {
            if (is_array($row) && ($row['pipelineId'] ?? '') === $ctx['pipeline'] && sales_crm_ghl_in_location($row, $ctx['location'])) {
                $all[] = $row;
            }
        }
        if (count($rows) < 100 || (isset($data['meta']['total']) && $page * 100 >= (int) $data['meta']['total'])) {
            return $all;
        }
        $after = sales_crm_ghl_text($data['meta']['startAfterId'] ?? '');
        if ($after === '' || isset($seen[$after])) {
            break;
        }
        $seen[$after] = true;
        $query['startAfterId'] = $after;
        if (isset($data['meta']['startAfter'])) {
            $query['startAfter'] = $data['meta']['startAfter'];
        }
    }
    throw new RuntimeException('Unable to load all opportunities from GoHighLevel.');
}

function sales_crm_write_allowed_owners(): array
{
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $allowed = [];
    if ($ctx['default_owner'] !== '') {
        $allowed[$ctx['default_owner']] = $ctx['users'][$ctx['default_owner']]['name'];
    }
    foreach (sales_crm_write_pipeline_opportunities() as $opp) {
        $owner = sales_crm_ghl_text($opp['assignedTo'] ?? '');
        if ($owner !== '' && isset($ctx['users'][$owner])) {
            $allowed[$owner] = $ctx['users'][$owner]['name'];
        }
    }
    $user = function_exists('auth_user') ? auth_user() : null;
    $email = is_array($user) ? strtolower(sales_crm_ghl_text($user['email'] ?? ($user['Email'] ?? ''))) : '';
    if ($email !== '') {
        foreach ($ctx['users'] as $id => $candidate) {
            if ($candidate['email'] === $email) {
                $allowed[$id] = $candidate['name'];
            }
        }
    }
    return $allowed;
}

function sales_crm_write_update_contact(array $input): array
{
    $id = sales_crm_write_id(sales_crm_write_input($input, 'id'));
    $opportunities = sales_crm_write_contact_opportunities($id);
    $contact = sales_crm_write_contact($id);
    if (sales_crm_write_is_shared($contact, $opportunities)) {
        throw new RuntimeException('This contact is shared with Wells or another pipeline. Its contact details remain unchanged until follower isolation is confirmed.');
    }
    $map = ['first' => 'firstName', 'last' => 'lastName', 'email' => 'email', 'phone' => 'phone'];
    $payload = [];
    $final = [];
    foreach ($map as $key => $api) {
        $before = sales_crm_ghl_text($contact[$api] ?? '');
        $final[$key] = $before;
        if (!array_key_exists($key, $input)) {
            continue;
        }
        $value = sales_crm_write_input($input, $key, in_array($key, ['first', 'last'], true) ? 100 : 255);
        if (!sales_crm_write_changed($input, $key, $before, $value)) {
            continue;
        }
        if ($key === 'email') {
            $value = sales_crm_write_email($value);
        } elseif ($key === 'phone') {
            $value = sales_crm_write_phone($value);
        } elseif ($value === '' && $key === 'first') {
            throw new RuntimeException('First name is required.');
        }
        $final[$key] = $value;
        if ($value !== $before) {
            $payload[$api] = $value === '' ? null : $value;
        }
    }
    if ($final['email'] === '' && $final['phone'] === '') {
        throw new RuntimeException('Add an email or phone before saving.');
    }
    if ($payload === []) {
        return ['contact_id' => $id, 'message' => 'No changes to save.'];
    }
    sales_crm_write_assert_unique(
        isset($payload['phone']) ? (string) $payload['phone'] : '',
        isset($payload['email']) ? (string) $payload['email'] : '',
        $id
    );
    sales_crm_write_step('contact', 'contact', 'PUT', '/contacts/' . $id, $payload);
    return ['contact_id' => $id, 'message' => 'Contact saved to GoHighLevel.'];
}

function sales_crm_write_add_task(array $input): array
{
    $opp = sales_crm_write_opportunity(sales_crm_write_input($input, 'opportunity_id'));
    $contactId = sales_crm_write_id(sales_crm_ghl_text($opp['contactId'] ?? ''));
    $submitted = sales_crm_write_input($input, 'contact_id');
    if ($submitted !== '' && $submitted !== $contactId) {
        throw new RuntimeException('The selected contact does not belong to this opportunity.');
    }
    sales_crm_write_contact($contactId);
    $title = sales_crm_write_input($input, 'title');
    $due = sales_crm_write_date(sales_crm_write_input($input, 'due'), true);
    $body = sales_crm_write_input($input, 'body', 5000);
    if ($title === '') {
        throw new RuntimeException('Task title and due date are required.');
    }
    $owner = sales_crm_ghl_text($opp['assignedTo'] ?? '') ?: $GLOBALS['sales_crm_write']['context']['default_owner'];
    $taskId = sales_crm_write_task('task', $contactId, $title, $due, $owner, $body);
    return ['task_id' => $taskId, 'message' => 'Task saved to GoHighLevel.'];
}

function sales_crm_write_complete_task(array $input): array
{
    $taskId = sales_crm_write_id(sales_crm_write_input($input, 'task_id'));
    $contactId = sales_crm_write_input($input, 'contact_id');
    if ($contactId === '') {
        $ctx = $GLOBALS['sales_crm_write']['context'];
        $query = [
            'location_id' => $ctx['location'],
            'pipeline_id' => $ctx['pipeline'],
            'status' => 'all',
            'limit' => 100,
            'getTasks' => 'true',
        ];
        $seen = [];
        for ($page = 0; $page < 100; $page++) {
            $data = sales_crm_write_get('/opportunities/search', $query);
            $rows = sales_crm_ghl_list($data, 'opportunities');
            foreach ($rows as $opp) {
                if (!is_array($opp) || ($opp['pipelineId'] ?? '') !== $ctx['pipeline'] || !sales_crm_ghl_in_location($opp, $ctx['location'])) {
                    continue;
                }
                foreach (($opp['tasks'] ?? []) as $task) {
                    if (is_array($task) && (string) ($task['id'] ?? '') === $taskId) {
                        $contactId = sales_crm_ghl_text($opp['contactId'] ?? '');
                        break 2;
                    }
                }
            }
            $after = sales_crm_ghl_text($data['meta']['startAfterId'] ?? '');
            if (count($rows) < 100 || $after === '' || isset($seen[$after])) {
                break;
            }
            $seen[$after] = true;
            $query['startAfterId'] = $after;
            if (isset($data['meta']['startAfter'])) {
                $query['startAfter'] = $data['meta']['startAfter'];
            }
        }
    }
    if ($contactId === '') {
        throw new RuntimeException('Task not found in the NutraAxis pipeline.');
    }
    sales_crm_write_contact_opportunities($contactId);
    sales_crm_write_contact($contactId);
    $data = sales_crm_write_get('/contacts/' . $contactId . '/tasks');
    foreach (sales_crm_ghl_list($data, 'tasks') as $task) {
        if (!is_array($task) || (string) ($task['id'] ?? '') !== $taskId || !empty($task['deleted'])) {
            continue;
        }
        if (!empty($task['completed'])) {
            return ['message' => 'Task is already completed in GoHighLevel.'];
        }
        sales_crm_write_step('task', 'task', 'PUT', '/contacts/' . $contactId . '/tasks/' . $taskId . '/completed', ['completed' => true]);
        return ['message' => 'Task marked done in GoHighLevel.'];
    }
    throw new RuntimeException('Task not found for this contact.');
}

function sales_crm_ghl_calendars(array $calendars): array
{
    $result = [];
    foreach ($calendars as $calendar) {
        if (!is_array($calendar) || empty($calendar['id']) || (isset($calendar['isActive']) && !$calendar['isActive'])) {
            continue;
        }
        $name = sales_crm_ghl_text($calendar['name'] ?? '');
        if ($name === '' || sales_crm_ghl_mentions_wells($name)) {
            continue;
        }
        $result[(string) $calendar['id']] = $name;
    }
    return $result;
}

function sales_crm_write_log_interaction(array $input): array
{
    $ctx = $GLOBALS['sales_crm_write']['context'];
    $contactId = sales_crm_write_id(sales_crm_write_input($input, 'contact_id'));
    $opportunityId = sales_crm_write_input($input, 'opportunity_id');
    $opportunities = sales_crm_write_contact_opportunities($contactId, false);
    sales_crm_write_contact($contactId);

    $pipelineOpportunities = [];
    foreach ($opportunities as $candidate) {
        if (($candidate['pipelineId'] ?? '') === $ctx['pipeline']) {
            $pipelineOpportunities[] = $candidate;
        }
    }
    $opp = null;
    if ($opportunityId !== '') {
        foreach ($pipelineOpportunities as $candidate) {
            if ((string) ($candidate['id'] ?? '') === $opportunityId) {
                $opp = $candidate;
                break;
            }
        }
        if ($opp === null) {
            throw new RuntimeException('The selected opportunity does not belong to this contact.');
        }
    } elseif ($pipelineOpportunities !== []) {
        throw new RuntimeException('Choose an opportunity for this interaction.');
    } elseif ($opportunities !== []) {
        throw new RuntimeException('This contact is not in the NutraAxis pipeline.');
    }
    $owner = $opp !== null
        ? (sales_crm_ghl_text($opp['assignedTo'] ?? '') ?: $ctx['default_owner'])
        : $ctx['default_owner'];

    $channels = [
        'In person' => 'inperson_visit',
        'Online meeting' => 'virtual__phone_call',
        'Phone' => 'virtual__phone_call',
        'Email' => 'email__text_advancing_deal',
    ];
    $channel = sales_crm_write_input($input, 'channel');
    $outcome = sales_crm_write_input($input, 'outcome');
    $notes = sales_crm_write_input($input, 'notes', 10000);
    if (!isset($channels[$channel]) || !in_array($outcome, ['Interested', 'Follow up', 'No answer', 'Not a fit'], true)) {
        throw new RuntimeException('Choose a channel and outcome.');
    }
    $followTitle = sales_crm_write_input($input, 'follow_title');
    $followDue = sales_crm_write_input($input, 'follow_due');
    if (($followTitle === '') !== ($followDue === '')) {
        throw new RuntimeException('Enter both a follow-up task and its due date.');
    }
    if ($followDue !== '') {
        sales_crm_write_date($followDue, true);
    }

    $appointmentStart = sales_crm_write_input($input, 'appointment_start');
    $appointment = null;
    if ($appointmentStart !== '') {
        $zone = new DateTimeZone('America/Chicago');
        $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $appointmentStart, $zone);
        if (!$start || $start->format('Y-m-d\TH:i') !== $appointmentStart) {
            throw new RuntimeException('Enter a valid appointment time.');
        }
        $calendarId = sales_crm_write_input($input, 'calendar_id');
        $calendars = sales_crm_ghl_calendars(sales_crm_ghl_list(sales_crm_write_get('/calendars/', ['locationId' => $ctx['location']]), 'calendars'));
        if ($calendarId === '' || !isset($calendars[$calendarId])) {
            throw new RuntimeException('Choose a calendar for the appointment.');
        }
        $offline = !empty($input['offline']);
        $appointment = [
            'calendarId' => $calendarId,
            'locationId' => $ctx['location'],
            'contactId' => $contactId,
            'startTime' => $start->format(DATE_ATOM),
            'endTime' => $start->modify('+30 minutes')->format(DATE_ATOM),
            'title' => 'NutraAxis follow-up',
            'appointmentStatus' => $offline ? 'new' : 'confirmed',
            'toNotify' => false,
        ];
    } elseif (!empty($input['offline'])) {
        throw new RuntimeException('Enter an appointment time or clear the tentative appointment option.');
    }

    $associations = sales_crm_ghl_list(sales_crm_write_get('/associations/', ['locationId' => $ctx['location']]), 'associations');
    $association = null;
    foreach ($associations as $candidate) {
        if (is_array($candidate) && ($candidate['key'] ?? '') === 'sales_activity_contact'
            && ($candidate['firstObjectKey'] ?? '') === 'contact'
            && ($candidate['secondObjectKey'] ?? '') === 'custom_objects.sales_activity'
            && !empty($candidate['id'])) {
            $association = $candidate;
            break;
        }
    }
    if ($association === null) {
        throw new RuntimeException('The Sales Activity connection to contacts was not found in GoHighLevel.');
    }

    $now = sales_crm_now();
    $user = function_exists('auth_user') ? auth_user() : null;
    $recorder = '';
    if (is_array($user)) {
        foreach (['name', 'Name', 'FullName', 'display_name', 'DisplayName', 'username', 'Username', 'UserName', 'email', 'Email'] as $key) {
            $recorder = sales_crm_ghl_text($user[$key] ?? '');
            if ($recorder !== '') {
                break;
            }
        }
    }
    $details = array_filter([$notes], static fn(string $v): bool => $v !== '');
    if ($followTitle !== '') {
        $details[] = 'Follow-up task: ' . $followTitle . ' (' . $followDue . ')';
    }
    $details[] = 'Recorded in NutraAxis Operations' . ($recorder !== '' ? ' by ' . $recorder : '') . ' on ' . $now->format('Y-m-d H:i T') . '.';
    $properties = [
        'activity_date_topic' => $now->format('Y-m-d') . ' - ' . $channel . ' - ' . $outcome,
        'activity_type' => [$channels[$channel]],
        'notes' => implode("\n\n", $details),
    ];
    if ($opp !== null) {
        $properties['opportunity'] = sales_crm_opportunity_field_value(
            sales_crm_ghl_text($opp['name'] ?? ''),
            (string) ($opp['id'] ?? '')
        );
    }

    $activityId = sales_crm_write_step('activity', 'interaction', 'POST', '/objects/custom_objects.sales_activity/records', [
        'locationId' => $ctx['location'],
        'properties' => $properties,
    ], static fn(array $d) => $d['record']['id'] ?? '');

    sales_crm_write_step('activity_link', 'interaction link', 'POST', '/associations/relations', [
        'locationId' => $ctx['location'],
        'associationId' => (string) $association['id'],
        'firstRecordId' => $contactId,
        'secondRecordId' => $activityId,
    ]);

    if ($followTitle !== '') {
        sales_crm_write_task('task', $contactId, $followTitle, $followDue, $owner);
    }
    if ($appointment !== null) {
        sales_crm_write_step('appointment', 'appointment', 'POST', '/calendars/events/appointments', $appointment,
            static fn(array $d) => $d['id'] ?? ($d['event']['id'] ?? ''));
    }
    return [
        'activity_id' => $activityId,
        'contact_id' => $contactId,
        'message' => $appointment !== null && !empty($input['offline'])
            ? 'Interaction saved to GoHighLevel with a tentative appointment.'
            : 'Interaction saved to GoHighLevel.',
    ];
}

function sales_crm_ghl_write(string $action, array $input): array
{
    $handlers = [
        'create_lead' => 'sales_crm_write_create_lead',
        'update_opportunity' => 'sales_crm_write_update_opportunity',
        'update_contact' => 'sales_crm_write_update_contact',
        'add_task' => 'sales_crm_write_add_task',
        'complete_task' => 'sales_crm_write_complete_task',
        'log_interaction' => 'sales_crm_write_log_interaction',
    ];
    if (!isset($handlers[$action]) || !sales_crm_is_live()) {
        return ['ok' => false, 'state' => 'failed', 'error' => 'This action is not available in the live Sales CRM.'];
    }

    $lock = null;
    $GLOBALS['sales_crm_write'] = [];
    $GLOBALS['sales_crm_ghl_started'] = microtime(true);
    try {
        $requestId = sales_crm_write_input($input, 'request_id', 100);
        if (!preg_match('/^[A-Za-z0-9_-]{8,100}$/', $requestId)) {
            throw new RuntimeException('This form has expired. Reload the page and try again.');
        }
        $location = sales_crm_ghl_config('GHL_CRM_LOCATION_ID');
        $dir = sales_crm_write_dir();
        $lock = @fopen($dir . '/' . hash('sha256', $location) . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Another CRM change is being saved. Wait a moment and try again.');
        }

        $user = function_exists('auth_user') ? auth_user() : null;
        $userId = is_array($user) ? sales_crm_ghl_text($user['id'] ?? ($user['Id'] ?? ($user['UserID'] ?? ($user['email'] ?? '')))) : '';
        $path = $dir . '/' . hash('sha256', $location . '|' . $userId . '|' . $requestId) . '.json';

        $content = $input;
        unset($content['csrf'], $content['request_id'], $content['return'], $content['action'], $content['simulate_fail']);
        $fingerprint = hash('sha256', json_encode([$action, $content], JSON_THROW_ON_ERROR));

        $journal = ['action' => $action, 'fingerprint' => $fingerprint, 'steps' => [], 'created' => time()];
        if (is_file($path)) {
            $stored = json_decode((string) file_get_contents($path), true);
            if (!is_array($stored)) {
                throw new RuntimeException('Unable to read the previous save status. Check GoHighLevel before trying again.');
            }
            if (!empty($stored['result']['ok'])) {
                return array_merge($stored['result'], ['duplicate' => true]);
            }
            if (($stored['steps'] ?? []) !== []) {
                if (($stored['fingerprint'] ?? '') !== $fingerprint) {
                    throw new RuntimeException('Part of this form was already saved or could not be confirmed. Restore the previous entries to continue, or review the saved records in GoHighLevel.');
                }
                $journal = $stored;
            }
        }

        $GLOBALS['sales_crm_write'] = [
            'location' => $location,
            'journal_path' => $path,
            'journal' => $journal,
            'matches' => [],
        ];
        $GLOBALS['sales_crm_write']['context'] = sales_crm_write_context();
        $result = array_merge(['ok' => true, 'state' => 'saved'], $handlers[$action]($input));
        $GLOBALS['sales_crm_write']['journal']['result'] = $result;
        sales_crm_write_persist();

        foreach (glob($dir . '/*.json') ?: [] as $old) {
            if ($old !== $path && (int) @filemtime($old) < time() - 7 * 86400) {
                @unlink($old);
            }
        }
        return $result;
    } catch (Throwable $e) {
        $state = $GLOBALS['sales_crm_write'];
        $saved = [];
        $uncertain = $e instanceof SalesCrmWriteException && $e->uncertain;
        foreach (($state['journal']['steps'] ?? []) as $step) {
            if (($step['status'] ?? '') === 'done' && empty($step['denied'])) {
                $saved[] = (string) ($step['label'] ?? 'record');
            }
            if (in_array($step['status'] ?? '', ['inflight', 'uncertain'], true)) {
                $uncertain = true;
            }
        }
        $message = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to save to GoHighLevel.';
        if ($saved !== []) {
            $message .= ' Already saved: ' . implode(', ', array_unique($saved)) . '.';
            if (!$uncertain) {
                $message .= ' Submit the same form again to continue.';
            }
        }
        $result = [
            'ok' => false,
            'state' => $saved !== [] || $uncertain ? 'pending' : (($e instanceof SalesCrmWriteException && $e->httpStatus === 409) ? 'conflict' : 'failed'),
            'error' => $message,
            'live' => true,
            'retain_request' => !empty($state['journal']['steps']),
            'visible_matches' => $state['matches'] ?? [],
        ];
        if (!empty($state['journal']['steps'])) {
            foreach (['contact', 'opportunity'] as $key) {
                $id = (string) ($state['journal']['steps'][$key]['id'] ?? '');
                if ($id !== '' && $action === 'create_lead') {
                    $result[$key . '_id'] = $id;
                }
            }
        }
        return $result;
    } finally {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        unset($GLOBALS['sales_crm_write']);
    }
}
