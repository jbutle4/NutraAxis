<?php

declare(strict_types=1);

/** Synthetic, stateful GoHighLevel responses for CRM write tests. */
function sales_crm_write_fixture_reset(): void
{
    $location = 'synthetic-location';
    $GLOBALS['crm_fixture'] = [
        'sequence' => 0,
        'requests' => [],
        'failures' => [],
        'contacts' => [
            'c1' => [
                'id' => 'c1', 'locationId' => $location, 'firstName' => 'Avery', 'lastName' => 'Test',
                'email' => 'avery@example.test', 'phone' => '+15550101001', 'assignedTo' => 'user-contact',
                'tags' => ['nutraaxis-intake-only'], 'followers' => [], 'source' => 'Direct',
                'businessId' => 'b1', 'companyName' => 'Synthetic Clinic',
            ],
            'c2' => [
                'id' => 'c2', 'locationId' => $location, 'firstName' => 'Casey', 'lastName' => 'Shared',
                'email' => 'casey@example.test', 'phone' => '+15550101002', 'assignedTo' => 'user-contact',
                'tags' => [], 'followers' => ['user-contact'], 'source' => 'Wells warm handoff',
            ],
            'outside' => [
                'id' => 'outside', 'locationId' => $location, 'firstName' => 'Outside', 'lastName' => 'Person',
                'email' => 'outside@example.test', 'phone' => '+15550101003', 'tags' => [],
                'additionalEmails' => [['email' => 'alias@example.test']],
            ],
            'c3' => [
                'id' => 'c3', 'locationId' => $location, 'firstName' => 'Noor', 'lastName' => 'Lead',
                'email' => 'noor@example.test', 'phone' => '+15550101004', 'tags' => ['nutraaxis-intake-only'],
            ],
        ],
        'opportunities' => [
            'o1' => [
                'id' => 'o1', 'name' => 'Synthetic Clinic — Avery Test', 'locationId' => $location,
                'pipelineId' => 'BAIyEPHpYLsKFdlnDLXP', 'pipelineStageId' => 'stage-0', 'status' => 'open',
                'contactId' => 'c1', 'assignedTo' => 'user-robin', 'monetaryValue' => 125,
                'customFields' => [['id' => 'f-source', 'fieldValueString' => 'Direct']],
            ],
            'o2' => [
                'id' => 'o2', 'name' => 'Shared opportunity', 'locationId' => $location,
                'pipelineId' => 'BAIyEPHpYLsKFdlnDLXP', 'pipelineStageId' => 'stage-0', 'status' => 'open',
                'contactId' => 'c2', 'assignedTo' => 'user-robin', 'monetaryValue' => 0,
                'source' => 'Wells warm handoff', 'customFields' => [],
            ],
            'other' => [
                'id' => 'other', 'name' => 'Other pipeline opportunity', 'locationId' => $location,
                'pipelineId' => 'other-pipeline', 'pipelineStageId' => 'other-stage', 'status' => 'open',
                'contactId' => 'outside', 'customFields' => [],
            ],
        ],
        'businesses' => [
            'b1' => ['id' => 'b1', 'locationId' => $location, 'name' => 'Synthetic Clinic', 'description' => '', 'customFields' => []],
        ],
        'tasks' => [],
        'activities' => [],
        'appointments' => [],
        'pipeline_name' => 'NutraAxis – Opportunities',
    ];
}

function sales_crm_write_fixture_transport(array $batch): array
{
    $out = [];
    foreach ($batch as $key => $request) {
        $f = &$GLOBALS['crm_fixture'];
        $f['requests'][] = $request;
        $method = $request['method'];
        $path = $request['path'];
        $body = $request['body'] ?? [];
        $query = $request['query'] ?? [];
        $route = $method . ' ' . $path;
        if (isset($f['failures'][$route])) {
            $status = $f['failures'][$route];
            unset($f['failures'][$route]);
            $out[$key] = ['status' => $status, 'data' => ['message' => 'Synthetic failure']];
            unset($f);
            continue;
        }
        $status = 200;
        $data = [];
        $newId = static function (string $prefix) use (&$f): string {
            return $prefix . (++$f['sequence']);
        };
        $mapFields = static function (array $fields): array {
            return array_map(static fn(array $field): array => [
                'id' => $field['id'], 'fieldValueString' => $field['field_value'] ?? '',
            ], $fields);
        };

        if ($route === 'GET /opportunities/pipelines') {
            $stages = [];
            foreach (['New Lead', 'Assigned', 'Contacted', 'Qualified Opportunity', 'Meeting / Demonstration', 'Proposal / Implementation', 'Account Activated', 'First Order', 'Active Account / Growth'] as $i => $name) {
                $stages[] = ['id' => 'stage-' . $i, 'name' => $name];
            }
            $data = ['pipelines' => [['id' => 'BAIyEPHpYLsKFdlnDLXP', 'name' => $f['pipeline_name'], 'stages' => $stages]]];
        } elseif ($route === 'GET /locations/synthetic-location/customFields') {
            $data = ['customFields' => [
                ['id' => 'f-source', 'fieldKey' => 'opportunity.na_lead_source', 'name' => 'NA Lead Source', 'picklistOptions' => ['Wells referral', 'Trade show', 'Happy Hour', 'Clinic', 'Website', 'Direct', 'Strategic', 'Other']],
                ['id' => 'f-event', 'fieldKey' => 'opportunity.na_source_event'],
                ['id' => 'f-type', 'fieldKey' => 'opportunity.na_opportunity_type', 'name' => 'NA Opportunity Type', 'picklistOptions' => ['Provider', 'Platform', 'Distribution', 'International', 'White label']],
                ['id' => 'f-persona', 'fieldKey' => 'opportunity.account_persona', 'name' => 'Account Persona', 'picklistOptions' => ['General Practice', '503A Pharmacy', 'Other']],
                ['id' => 'f-class', 'fieldKey' => 'opportunity.na_lead_classification', 'picklistOptions' => ['Pending']],
            ]];
        } elseif ($route === 'GET /users/') {
            $data = ['users' => [
                ['id' => 'user-robin', 'name' => 'Robin Olinto', 'email' => 'robin@example.test'],
                ['id' => 'user-contact', 'name' => 'Contact Owner', 'email' => 'test@example.test'],
            ]];
        } elseif ($route === 'GET /opportunities/search') {
            $rows = [];
            foreach ($f['opportunities'] as $opp) {
                if (isset($query['pipeline_id']) && $opp['pipelineId'] !== $query['pipeline_id']) {
                    continue;
                }
                if (isset($query['contact_id']) && $opp['contactId'] !== $query['contact_id']) {
                    continue;
                }
                $contact = $f['contacts'][$opp['contactId']] ?? [];
                $opp['contact'] = [
                    'id' => $opp['contactId'],
                    'name' => trim(($contact['firstName'] ?? '') . ' ' . ($contact['lastName'] ?? '')),
                    'email' => $contact['email'] ?? '',
                    'phone' => $contact['phone'] ?? '',
                    'companyName' => $contact['companyName'] ?? '',
                    'tags' => $contact['tags'] ?? [],
                ];
                $opp['tasks'] = array_values(array_filter($f['tasks'], static fn(array $t): bool => $t['contactId'] === $opp['contactId']));
                $rows[] = $opp;
            }
            $data = ['opportunities' => $rows, 'meta' => ['total' => count($rows)]];
        } elseif ($route === 'POST /contacts/search') {
            $rows = [];
            foreach ($f['contacts'] as $contact) {
                $haystack = strtolower(json_encode([
                    $contact['email'] ?? '', $contact['phone'] ?? '',
                    $contact['additionalEmails'] ?? [], $contact['additionalPhones'] ?? [],
                ]));
                $needle = strtolower((string) ($body['query'] ?? ($body['filters'][0]['value'] ?? '')));
                if ($needle !== '' && str_contains($haystack, $needle)) {
                    $rows[] = $contact;
                }
            }
            $data = ['contacts' => $rows, 'total' => count($rows)];
        } elseif ($route === 'GET /contacts/search/duplicate') {
            $data = ['contact' => null];
            foreach ($f['contacts'] as $contact) {
                if ((isset($query['email']) && ($contact['email'] ?? '') === $query['email'])
                    || (isset($query['number']) && ($contact['phone'] ?? '') === $query['number'])) {
                    $data = ['contact' => $contact];
                    break;
                }
            }
        } elseif ($route === 'POST /contacts/') {
            $id = $newId('contact');
            $f['contacts'][$id] = array_merge($body, ['id' => $id]);
            $data = ['contact' => $f['contacts'][$id]];
            $status = 201;
        } elseif ($route === 'POST /contacts/bulk/business') {
            foreach ($body['ids'] as $id) {
                $f['contacts'][$id]['businessId'] = $body['businessId'];
            }
            $data = ['success' => true];
        } elseif ($route === 'GET /objects/business') {
            $data = ['fields' => [[
                'fieldKey' => 'business.account_persona',
                'options' => [
                    ['key' => 'general_practice', 'label' => 'General Practice'],
                    ['key' => '503a_pharmacy', 'label' => '503A Pharmacy'],
                    ['key' => 'other', 'label' => 'Other'],
                ],
            ]]];
        } elseif ($route === 'POST /objects/business/records/search') {
            $rows = [];
            foreach ($f['businesses'] as $business) {
                if (stripos($business['name'], (string) ($body['query'] ?? '')) !== false) {
                    $rows[] = ['id' => $business['id'], 'locationId' => $business['locationId'], 'properties' => ['name' => $business['name']]];
                }
            }
            $data = ['records' => $rows, 'total' => count($rows)];
        } elseif ($route === 'POST /objects/business/records') {
            $id = $newId('business');
            $props = $body['properties'];
            $f['businesses'][$id] = [
                'id' => $id, 'locationId' => $body['locationId'], 'name' => $props['name'],
                'description' => $props['description'] ?? '',
                'customFields' => isset($props['account_persona']) ? [['key' => 'account_persona', 'valueString' => $props['account_persona']]] : [],
            ];
            $data = ['record' => $f['businesses'][$id]];
        } elseif ($route === 'POST /opportunities/') {
            $id = $newId('opportunity');
            $body['customFields'] = $mapFields($body['customFields'] ?? []);
            $f['opportunities'][$id] = array_merge($body, ['id' => $id]);
            $data = ['opportunity' => $f['opportunities'][$id]];
        } elseif (preg_match('#^/opportunities/([A-Za-z0-9_-]+)$#', $path, $m) && isset($f['opportunities'][$m[1]])) {
            $id = $m[1];
            if ($method === 'PUT') {
                if (isset($body['customFields'])) {
                    $fields = [];
                    foreach (array_merge($f['opportunities'][$id]['customFields'], $mapFields($body['customFields'])) as $field) {
                        $fields[$field['id']] = $field;
                    }
                    $body['customFields'] = array_values($fields);
                }
                $f['opportunities'][$id] = array_merge($f['opportunities'][$id], $body);
            }
            $data = ['opportunity' => $f['opportunities'][$id]];
        } elseif (preg_match('#^/contacts/([A-Za-z0-9_-]+)$#', $path, $m) && isset($f['contacts'][$m[1]])) {
            $id = $m[1];
            if ($method === 'PUT') {
                $f['contacts'][$id] = array_merge($f['contacts'][$id], $body);
            }
            $data = ['contact' => $f['contacts'][$id]];
        } elseif (preg_match('#^/contacts/([A-Za-z0-9_-]+)/tasks$#', $path, $m)) {
            $cid = $m[1];
            if ($method === 'POST') {
                $id = $newId('task');
                $f['tasks'][$id] = array_merge($body, ['id' => $id, 'contactId' => $cid]);
                $data = ['task' => $f['tasks'][$id]];
            } else {
                $data = ['tasks' => array_values(array_filter($f['tasks'], static fn(array $t): bool => $t['contactId'] === $cid))];
            }
        } elseif (preg_match('#^/contacts/([A-Za-z0-9_-]+)/tasks/([A-Za-z0-9_-]+)/completed$#', $path, $m) && $method === 'PUT') {
            $f['tasks'][$m[2]]['completed'] = $body['completed'];
            $data = ['task' => $f['tasks'][$m[2]]];
        } elseif (preg_match('#^/contacts/([A-Za-z0-9_-]+)/appointments$#', $path, $m)) {
            $data = ['events' => array_values(array_filter($f['appointments'], static fn(array $a): bool => $a['contactId'] === $m[1]))];
        } elseif (preg_match('#^/businesses/([A-Za-z0-9_-]+)$#', $path, $m) && isset($f['businesses'][$m[1]])) {
            $data = ['business' => $f['businesses'][$m[1]]];
        } elseif ($route === 'GET /associations/') {
            $data = ['associations' => [[
                'id' => 'association-contact', 'key' => 'sales_activity_contact',
                'firstObjectKey' => 'contact', 'secondObjectKey' => 'custom_objects.sales_activity',
            ]]];
        } elseif ($route === 'POST /objects/custom_objects.sales_activity/records') {
            $id = $newId('activity');
            $f['activities'][$id] = [
                'id' => $id, 'locationId' => $body['locationId'], 'properties' => $body['properties'],
                'relations' => [], 'createdAt' => gmdate('c'),
            ];
            $data = ['record' => $f['activities'][$id]];
        } elseif ($route === 'POST /associations/relations') {
            $f['activities'][$body['secondRecordId']]['relations'][] = ['objectKey' => 'contact', 'recordId' => $body['firstRecordId']];
            $data = ['id' => 'relation'];
        } elseif ($route === 'POST /objects/custom_objects.sales_activity/records/search') {
            $data = ['records' => array_values($f['activities']), 'total' => count($f['activities'])];
        } elseif ($route === 'GET /calendars/') {
            $data = ['calendars' => [
                ['id' => 'cal1', 'name' => 'Synthetic Sales Calendar', 'isActive' => true],
                ['id' => 'cal-wells', 'name' => 'Wells Calendar', 'isActive' => true],
            ]];
        } elseif ($route === 'GET /calendars/events') {
            $data = ['events' => array_values($f['appointments'])];
        } elseif ($route === 'POST /calendars/events/appointments') {
            $id = $newId('appointment');
            $f['appointments'][$id] = array_merge($body, ['id' => $id]);
            $data = $f['appointments'][$id];
        } else {
            $status = 404;
        }
        $out[$key] = ['status' => $status, 'data' => $data];
        unset($f);
    }
    return $out;
}
