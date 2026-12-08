<?php

require_once __DIR__ . '/permissions.php';

const APPROVAL_TOKEN_BYTES = 32;
const APPROVAL_TOKEN_EXPIRY_DAYS = 14;
const APPROVAL_UAT_TESTING_ROLE_NAME = 'Testing Approver';

/**
 * When enabled, all approval action + alert emails route only to users on Testing Approver.
 * Active on UAT data-profile pages, when APPROVAL_UAT_TESTING_ROLE_ONLY=1, or when
 * QBO_ENVIRONMENT=sandbox (unless explicitly disabled via APPROVAL_UAT_TESTING_ROLE_ONLY=0).
 */
function approval_uat_testing_role_routing_enabled(): bool
{
    if (!function_exists('data_profile_is_uat')) {
        require_once __DIR__ . '/data-profile.php';
    }
    if (data_profile_is_uat()) {
        return true;
    }

    $flag = strtolower(trim((string) env('APPROVAL_UAT_TESTING_ROLE_ONLY', '')));
    if (in_array($flag, ['1', 'true', 'yes'], true)) {
        return true;
    }
    if (in_array($flag, ['0', 'false', 'no'], true)) {
        return false;
    }

    return strtolower(trim((string) env('QBO_ENVIRONMENT', ''))) === 'sandbox';
}

function approval_list_testing_role_users(): array
{
    static $cached = null;
    if (is_array($cached)) {
        return $cached;
    }

    $pdo = db();
    $stmt = $pdo->prepare(<<<SQL
        SELECT
            u.UserID,
            u.UserName,
            u.UserLogin,
            r.RoleName
        FROM dbo.[User] u
        INNER JOIN dbo.Role r ON r.RoleID = u.UserAssignedRole
        WHERE r.RoleName = :role_name
          AND u.UserLogin IS NOT NULL
          AND LTRIM(RTRIM(u.UserLogin)) <> ''
        ORDER BY u.UserName
    SQL);
    $stmt->execute(['role_name' => APPROVAL_UAT_TESTING_ROLE_NAME]);
    $cached = approval_filter_valid_email_users($stmt->fetchAll());

    return $cached;
}

/**
 * Alert TO/CC map for UAT approval routing (watchers, status updates, viewed-by).
 *
 * @return array{to: array<string, string>, cc: array<string, string>}
 */
function approval_uat_testing_role_alert_recipients(): array
{
    $to = [];
    foreach (approval_list_testing_role_users() as $row) {
        $email = strtolower(trim((string) ($row['UserLogin'] ?? '')));
        if ($email === '') {
            continue;
        }
        $name = trim((string) ($row['UserName'] ?? ''));
        $to[$email] = $name !== '' ? $name : $email;
    }

    if (!function_exists('mail_normalize_recipient_map')) {
        require_once __DIR__ . '/mail.php';
    }

    return [
        'to' => mail_normalize_recipient_map($to),
        'cc' => [],
    ];
}

function approval_alert_is_uat_routed(string $alertName): bool
{
    static $names = [
        'po-approval-request',
        'po-approval-notice',
        'po-status-update',
        'po-viewed-by-approver',
        'te-approval-request',
        'te-status-update',
        'te-viewed-by-approver',
        'qbo-insert-approval-request',
        'qbo-insert-status-update',
        'qbo-insert-viewed-by-approver',
        'payment-approval-request',
        'payment-status-update',
        'payment-viewed-by-approver',
    ];

    return in_array($alertName, $names, true);
}

const APPROVAL_UAT_EMAIL_SUBJECT_PREFIX = '[UAT TESTING] ';

function approval_uat_email_plain_banner(): string
{
    return "*** UAT TESTING ***\n"
        . "This email is for UAT/sandbox testing only — not a production approval or payment request.\n\n";
}

function approval_uat_email_html_banner(): string
{
    return '<div role="alert" style="margin:0 0 20px;padding:14px 16px;background:#fff3cd;'
        . 'border:2px solid #b45309;color:#7c2d12;font-weight:bold;font-size:15px;text-align:center;">'
        . '*** UAT TESTING ***<br>'
        . '<span style="font-weight:normal;font-size:13px;">'
        . 'This email is for UAT/sandbox testing only — not a production approval or payment request.'
        . '</span></div>';
}

function approval_uat_email_subject(string $subject): string
{
    if (stripos($subject, '[UAT TESTING]') !== false || stripos($subject, '*** UAT TESTING ***') !== false) {
        return $subject;
    }

    return APPROVAL_UAT_EMAIL_SUBJECT_PREFIX . $subject;
}

function approval_uat_email_insert_html_banner(string $htmlBody): string
{
    $banner = approval_uat_email_html_banner();
    if (preg_match('/<body\b[^>]*>/i', $htmlBody, $matches, PREG_OFFSET_CAPTURE)) {
        $insertAt = $matches[0][1] + strlen($matches[0][0]);

        return substr($htmlBody, 0, $insertAt) . $banner . substr($htmlBody, $insertAt);
    }

    return $banner . $htmlBody;
}

/**
 * Apply UAT testing banner + subject prefix to outbound approval emails.
 *
 * @return array{subject: string, plain: string, html: ?string}
 */
function approval_uat_email_format(string $subject, string $plainBody, ?string $htmlBody = null): array
{
    if (!approval_uat_testing_role_routing_enabled()) {
        return [
            'subject' => $subject,
            'plain'   => $plainBody,
            'html'    => $htmlBody,
        ];
    }

    $plainBody = approval_uat_email_plain_banner() . $plainBody;
    if ($htmlBody !== null && trim($htmlBody) !== '') {
        $htmlBody = approval_uat_email_insert_html_banner($htmlBody);
    }

    return [
        'subject' => approval_uat_email_subject($subject),
        'plain'   => $plainBody,
        'html'    => $htmlBody,
    ];
}

const APPROVAL_TYPES = [
    'PO' => [
        'label'            => 'PO Approval',
        'permission'       => 'POApproval',
        'entity_type'      => 'PurchaseOrder',
        'entity_label'     => 'Purchase order',
    ],
    'TE' => [
        'label'            => 'T&E Approval',
        'permission'       => 'TEApproval',
        'entity_type'      => 'TEReport',
        'entity_label'     => 'Expense report',
    ],
    'QBOInsert' => [
        'label'            => 'QBO Insert Approval',
        'permission'       => 'QBOInsertApproval',
        'entity_type'      => 'SupplierInvoice',
        'entity_label'     => 'Supplier invoice',
    ],
    'Payment' => [
        'label'            => 'Payment Approval',
        'permission'       => 'PaymentApproval',
        'entity_type'      => 'POPayment',
        'entity_label'     => 'Payment request / supplier invoice',
        'secondary_type'   => 'SupplierInvoice',
    ],
];

const APPROVAL_STANDARD_ACTIONS = [
    'approve'   => [
        'label'            => 'Approve',
        'result'           => 'Approved',
        'require_comments' => false,
        'viewed_message'   => false,
    ],
    'reject'    => [
        'label'            => 'Reject',
        'result'           => 'Rejected',
        'require_comments' => false,
        'viewed_message'   => false,
    ],
    'send_back' => [
        'label'            => 'Send Back with Comments',
        'result'           => 'Sent Back with Comments',
        'require_comments' => true,
        'viewed_message'   => false,
    ],
    'cancel'    => [
        'label'            => 'Cancel',
        'result'           => 'Viewed by Approver',
        'require_comments' => false,
        'viewed_message'   => true,
    ],
];

function approval_site_url(): string
{
    return rtrim((string) env('SITE_URL', 'https://nutraaxisweb.azurewebsites.net'), '/');
}

function approval_type_config(string $approvalType): ?array
{
    return APPROVAL_TYPES[$approvalType] ?? null;
}

function approval_type_label(string $approvalType): string
{
    return approval_type_config($approvalType)['label'] ?? $approvalType;
}

function approval_permission_column(string $approvalType): ?string
{
    return approval_type_config($approvalType)['permission'] ?? null;
}

function approval_can_read_type(string $approvalType): bool
{
    $column = approval_permission_column($approvalType);

    return $column !== null && auth_can_read($column);
}

function approval_can_act_on_type(string $approvalType): bool
{
    $column = approval_permission_column($approvalType);

    return $column !== null && auth_can_update($column);
}

function approval_query_users_with_role_permission(string $column, string $action = 'U'): array
{
    $action = strtoupper($action);
    if (!isset(PERMISSION_ACTIONS[$action])) {
        return [];
    }

    $pdo = db();
    // Production approval mail excludes Testing Approver (UAT-only). UAT routing uses
    // approval_list_testing_role_users() instead when APPROVAL_UAT_TESTING_ROLE_ONLY / sandbox is on.
    $excludeTesting = !approval_uat_testing_role_routing_enabled();
    $testingClause = $excludeTesting
        ? 'AND r.RoleName <> :testing_role'
        : '';

    $stmt = $pdo->prepare(<<<SQL
        SELECT
            u.UserID,
            u.UserName,
            u.UserLogin,
            r.RoleName
        FROM dbo.[User] u
        INNER JOIN dbo.Role r ON r.RoleID = u.UserAssignedRole
        WHERE r.{$column} LIKE :permission_pattern
          AND u.UserLogin IS NOT NULL
          AND LTRIM(RTRIM(u.UserLogin)) <> ''
          {$testingClause}
        ORDER BY u.UserName
    SQL);
    $params = ['permission_pattern' => '%' . $action . '%'];
    if ($excludeTesting) {
        $params['testing_role'] = APPROVAL_UAT_TESTING_ROLE_NAME;
    }
    $stmt->execute($params);

    return approval_dedupe_users_by_email($stmt->fetchAll());
}

/**
 * Keep one user row per email login (first wins) so approval mail is not triplicated
 * when duplicate accounts share an inbox.
 *
 * @param list<array<string, mixed>> $rows
 * @return list<array<string, mixed>>
 */
function approval_dedupe_users_by_email(array $rows): array
{
    $seen = [];
    $out = [];
    foreach ($rows as $row) {
        $email = strtolower(trim((string) ($row['UserLogin'] ?? '')));
        if ($email === '' || isset($seen[$email])) {
            continue;
        }
        $seen[$email] = true;
        $out[] = $row;
    }

    return $out;
}

function approval_alert_name_for_type(string $approvalType): ?string
{
    require_once __DIR__ . '/alert-messages.php';

    return match ($approvalType) {
        'QBOInsert' => ALERT_NAME_QBO_INSERT_APPROVAL_REQUEST,
        'Payment'   => ALERT_NAME_PAYMENT_APPROVAL_REQUEST,
        default     => null,
    };
}

function approval_filter_valid_email_users(array $rows): array
{
    return array_values(array_filter(
        $rows,
        static function (array $row): bool {
            $email = strtolower(trim((string) ($row['UserLogin'] ?? '')));

            return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);
        }
    ));
}

function approval_list_alert_subscriber_approvers(string $alertName, string $permissionColumn, string $action = 'U'): array
{
    require_once __DIR__ . '/alert-messages.php';
    if (!alert_tables_available()) {
        return [];
    }

    $action = strtoupper($action);
    if (!isset(PERMISSION_ACTIONS[$action])) {
        return [];
    }

    $pdo = db();
    $stmt = $pdo->prepare(<<<SQL
        SELECT DISTINCT
            u.UserID,
            u.UserName,
            u.UserLogin,
            r.RoleName
        FROM dbo.AlertMessage am
        INNER JOIN dbo.AlertSubscription sub ON sub.alertID = am.alertID
        INNER JOIN dbo.[User] u ON u.UserID = sub.UserID
        INNER JOIN dbo.Role r ON r.RoleID = u.UserAssignedRole
        WHERE am.AlertName = :alert_name
          AND am.AlertStatus = 1
          AND r.{$permissionColumn} LIKE :permission_pattern
          AND u.UserLogin IS NOT NULL
          AND LTRIM(RTRIM(u.UserLogin)) <> ''
        ORDER BY u.UserName
    SQL);
    $stmt->execute([
        'alert_name'           => $alertName,
        'permission_pattern'   => '%' . $action . '%',
    ]);

    return approval_filter_valid_email_users($stmt->fetchAll());
}

function approval_list_alert_subscriber_users(string $alertName): array
{
    require_once __DIR__ . '/alert-messages.php';
    if (!alert_tables_available()) {
        return [];
    }

    $pdo = db();
    $stmt = $pdo->prepare(<<<SQL
        SELECT DISTINCT
            u.UserID,
            u.UserName,
            u.UserLogin,
            r.RoleName
        FROM dbo.AlertMessage am
        INNER JOIN dbo.AlertSubscription sub ON sub.alertID = am.alertID
        INNER JOIN dbo.[User] u ON u.UserID = sub.UserID
        INNER JOIN dbo.Role r ON r.RoleID = u.UserAssignedRole
        WHERE am.AlertName = :alert_name
          AND am.AlertStatus = 1
          AND u.UserLogin IS NOT NULL
          AND LTRIM(RTRIM(u.UserLogin)) <> ''
        ORDER BY u.UserName
    SQL);
    $stmt->execute(['alert_name' => $alertName]);

    return approval_filter_valid_email_users($stmt->fetchAll());
}

function approval_list_users_for_type(string $approvalType, string $action = 'U'): array
{
    if (approval_uat_testing_role_routing_enabled()) {
        return approval_dedupe_users_by_email(approval_list_testing_role_users());
    }

    $column = approval_permission_column($approvalType);
    if ($column === null) {
        return [];
    }

    $approvers = approval_query_users_with_role_permission($column, $action);
    if ($approvers !== []) {
        return $approvers;
    }

    $alertName = approval_alert_name_for_type($approvalType);
    if ($alertName === null) {
        return [];
    }

    $alertApprovers = approval_list_alert_subscriber_approvers($alertName, $column, $action);
    if ($alertApprovers !== []) {
        return approval_dedupe_users_by_email($alertApprovers);
    }

    return approval_dedupe_users_by_email(approval_list_alert_subscriber_users($alertName));
}

function approval_list_log(
    string $approvalType,
    int $entityId,
    ?string $entityType = null,
    ?int $secondaryEntityId = null
): array {
    $config = approval_type_config($approvalType);
    if ($config === null) {
        return [];
    }

    $entityType = $entityType ?? $config['entity_type'];
    $pdo = db();
    $sql = <<<SQL
        SELECT
            ApprovalID,
            ApprovalType,
            EntityType,
            EntityID,
            SecondaryEntityType,
            SecondaryEntityID,
            ApproverUserID,
            ApproverName,
            ApproverResult,
            ApproverComments,
            LogDate
        FROM dbo.ApprovalLog
        WHERE ApprovalType = :approval_type
          AND EntityType = :entity_type
          AND EntityID = :entity_id
    SQL;
    $params = [
        'approval_type' => $approvalType,
        'entity_type'   => $entityType,
        'entity_id'     => $entityId,
    ];

    if ($secondaryEntityId !== null && !empty($config['secondary_type'])) {
        $sql .= ' AND SecondaryEntityID = :secondary_entity_id';
        $params['secondary_entity_id'] = $secondaryEntityId;
    }

    $sql .= ' ORDER BY LogDate DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return approval_normalize_log_rows($stmt->fetchAll());
}

function approval_normalize_log_rows(array $rows): array
{
    require_once __DIR__ . '/admin.php';

    foreach ($rows as &$row) {
        foreach (['ApproverComments', 'ApproverName', 'ApproverResult'] as $column) {
            if (array_key_exists($column, $row)) {
                $row[$column] = admin_db_to_string($row[$column]);
            }
        }
    }
    unset($row);

    return $rows;
}

function approval_append_log(
    string $approvalType,
    int $entityId,
    string $approverName,
    string $approverResult,
    ?string $approverComments = null,
    ?int $approverUserId = null,
    ?string $entityType = null,
    ?string $secondaryEntityType = null,
    ?int $secondaryEntityId = null
): int {
    $config = approval_type_config($approvalType);
    if ($config === null) {
        throw new InvalidArgumentException('Unknown approval type.');
    }

    $pdo = db();
    $stmt = $pdo->prepare(<<<SQL
        INSERT INTO dbo.ApprovalLog (
            ApprovalType, EntityType, EntityID,
            SecondaryEntityType, SecondaryEntityID,
            ApproverUserID, ApproverName, ApproverResult, ApproverComments, LogDate
        )
        OUTPUT INSERTED.ApprovalID AS inserted_id
        VALUES (
            :approval_type, :entity_type, :entity_id,
            :secondary_entity_type, :secondary_entity_id,
            :approver_user_id, :approver_name, :approver_result, :approver_comments, SYSUTCDATETIME()
        )
    SQL);
    $stmt->execute([
        'approval_type'         => $approvalType,
        'entity_type'           => $entityType ?? $config['entity_type'],
        'entity_id'             => $entityId,
        'secondary_entity_type' => $secondaryEntityType ?? ($config['secondary_type'] ?? null),
        'secondary_entity_id'   => $secondaryEntityId,
        'approver_user_id'      => $approverUserId,
        'approver_name'         => $approverName,
        'approver_result'       => $approverResult,
        'approver_comments'     => $approverComments,
    ]);

    return db_fetch_inserted_int($stmt, 'inserted_id');
}

function approval_first_result_date(string $approvalType, int $entityId, string $result): ?string
{
    $config = approval_type_config($approvalType);
    if ($config === null) {
        return null;
    }

    $pdo = db();
    $stmt = $pdo->prepare(<<<SQL
        SELECT MIN(LogDate) AS first_date
        FROM dbo.ApprovalLog
        WHERE ApprovalType = :approval_type
          AND EntityType = :entity_type
          AND EntityID = :entity_id
          AND ApproverResult = :result
    SQL);
    $stmt->execute([
        'approval_type' => $approvalType,
        'entity_type'   => $config['entity_type'],
        'entity_id'     => $entityId,
        'result'        => $result,
    ]);
    $value = $stmt->fetchColumn();

    return ($value === false || $value === null || $value === '') ? null : (string) $value;
}

function approval_list_recent(array $filters = []): array
{
    $pdo = db();
    $sql = <<<SQL
        SELECT
            l.ApprovalID,
            l.ApprovalType,
            l.EntityType,
            l.EntityID,
            l.SecondaryEntityType,
            l.SecondaryEntityID,
            l.ApproverName,
            l.ApproverResult,
            l.ApproverComments,
            l.LogDate
        FROM dbo.ApprovalLog l
        WHERE 1 = 1
    SQL;
    $params = [];

    if (!empty($filters['approval_type'])) {
        $sql .= ' AND l.ApprovalType = :approval_type';
        $params['approval_type'] = $filters['approval_type'];
    }

    if (!empty($filters['result'])) {
        $sql .= ' AND l.ApproverResult = :result';
        $params['result'] = $filters['result'];
    }

    $allowedTypes = $filters['allowed_types'] ?? null;
    if (is_array($allowedTypes)) {
        if ($allowedTypes === []) {
            return [];
        }

        $placeholders = [];
        foreach (array_values($allowedTypes) as $index => $type) {
            $key = 'allowed_type_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $type;
        }
        $sql .= ' AND l.ApprovalType IN (' . implode(', ', $placeholders) . ')';
    }

    $sql .= ' ORDER BY l.LogDate DESC';

    if (!empty($filters['limit'])) {
        $sql .= ' OFFSET 0 ROWS FETCH NEXT ' . (int) $filters['limit'] . ' ROWS ONLY';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return approval_normalize_log_rows($stmt->fetchAll());
}

function approval_pending_row(
    string $approvalType,
    string $entityType,
    int $entityId,
    mixed $submittedAt,
    ?string $submitterName,
    ?string $secondaryEntityType = null,
    ?int $secondaryEntityId = null,
    ?string $ledgerProfile = null
): array {
    $submitterName = trim((string) ($submitterName ?? ''));

    return [
        'ApprovalID'          => null,
        'ApprovalType'        => $approvalType,
        'EntityType'          => $entityType,
        'EntityID'            => $entityId,
        'SecondaryEntityType' => $secondaryEntityType,
        'SecondaryEntityID'   => $secondaryEntityId,
        'LedgerProfile'       => $ledgerProfile,
        'ApproverName'        => '—',
        'ApproverResult'      => 'Pending approval',
        'ApproverComments'    => $submitterName !== '' ? 'Submitted by ' . $submitterName : 'Awaiting approver action',
        'LogDate'             => $submittedAt,
        'IsPending'           => true,
    ];
}

function approval_list_pending_entries(array $filters = []): array
{
    $allowedTypes = $filters['allowed_types'] ?? null;
    if (is_array($allowedTypes) && $allowedTypes === []) {
        return [];
    }

    $typeFilter = (string) ($filters['approval_type'] ?? '');
    $includeType = static function (string $type) use ($allowedTypes, $typeFilter): bool {
        if ($typeFilter !== '' && $typeFilter !== $type) {
            return false;
        }

        return !is_array($allowedTypes) || in_array($type, $allowedTypes, true);
    };

    $entries = [];

    if ($includeType('PO') && approval_can_read_type('PO')) {
        require_once __DIR__ . '/po-approval.php';
        require_once __DIR__ . '/procurement-ledger.php';
        foreach (po_list_pending_approvals() as $row) {
            $entries[] = approval_pending_row(
                'PO',
                'PurchaseOrder',
                (int) $row['POID'],
                $row['ModifiedDate'] ?? $row['CreateDate'] ?? null,
                (string) ($row['CreatedByName'] ?? ''),
                null,
                null,
                po_has_ledger_profile_column() ? po_order_ledger_profile($row) : null
            );
        }
    }

    if ($includeType('TE') && !app_approval_type_nav_hidden('TE') && approval_can_read_type('TE')) {
        require_once __DIR__ . '/te-approval.php';
        foreach (te_list_pending_approvals() as $row) {
            $entries[] = approval_pending_row(
                'TE',
                'TEReport',
                (int) $row['ReportID'],
                $row['SubmittedAt'] ?? null,
                (string) ($row['EmployeeName'] ?? '')
            );
        }
    }

    if ($includeType('QBOInsert') && approval_can_read_type('QBOInsert')) {
        require_once __DIR__ . '/qbo-insert-approval.php';
        require_once __DIR__ . '/procurement-ledger.php';
        foreach (qbo_insert_list_pending() as $row) {
            $entries[] = approval_pending_row(
                'QBOInsert',
                'SupplierInvoice',
                (int) $row['SupplierInvoiceID'],
                $row['ModifiedDate'] ?? $row['TxnDate'] ?? null,
                (string) ($row['CreatedByName'] ?? ''),
                null,
                null,
                supplier_invoice_has_ledger_profile_column() ? procurement_row_ledger_profile($row) : null
            );
        }
    }

    if ($includeType('Payment') && approval_can_read_type('Payment')) {
        require_once __DIR__ . '/payment-approval.php';
        require_once __DIR__ . '/procurement-ledger.php';
        foreach (payment_approval_list_pending_payments() as $row) {
            $entries[] = approval_pending_row(
                'Payment',
                'POPayment',
                (int) $row['PaymentID'],
                $row['PaymentDate'] ?? null,
                (string) ($row['CreatedByName'] ?? ''),
                'SupplierInvoice',
                !empty($row['SupplierInvoiceID']) ? (int) $row['SupplierInvoiceID'] : null,
                null
            );
        }
    }

    return $entries;
}

function approval_list_combined(array $filters = []): array
{
    $status = (string) ($filters['status'] ?? 'all');
    if ($status === 'pending') {
        return approval_list_pending_entries($filters);
    }

    if ($status === 'completed') {
        return approval_list_recent($filters);
    }

    $pending = approval_list_pending_entries($filters);
    $historyLimit = !empty($filters['limit']) ? (int) $filters['limit'] : null;
    $historyFilters = $filters;
    if ($historyLimit !== null) {
        $historyFilters['limit'] = max($historyLimit, 200);
    }

    $history = approval_list_recent($historyFilters);
    $combined = array_merge($pending, $history);

    usort($combined, static function (array $a, array $b): int {
        $dateA = $a['LogDate'] ?? '';
        $dateB = $b['LogDate'] ?? '';
        if ($dateA instanceof DateTimeInterface) {
            $dateA = $dateA->format('Y-m-d H:i:s');
        }
        if ($dateB instanceof DateTimeInterface) {
            $dateB = $dateB->format('Y-m-d H:i:s');
        }

        return strcmp((string) $dateB, (string) $dateA);
    });

    if ($historyLimit !== null) {
        $combined = array_slice($combined, 0, $historyLimit);
    }

    return $combined;
}

function approval_index_url(?string $type = null, ?string $status = null, ?string $notice = null): string
{
    $params = [];
    if ($type !== null && $type !== '') {
        $params['type'] = $type;
    }
    if ($status !== null && $status !== '' && $status !== 'all') {
        $params['status'] = $status;
    }
    if ($notice !== null && $notice !== '') {
        $params['notice'] = $notice;
    }

    $query = http_build_query($params);

    return '/approvals/' . ($query !== '' ? '?' . $query : '');
}

function approval_count_pending_for_user(): int
{
    $total = 0;
    foreach (approval_queue_links_for_user() as $link) {
        $total += (int) ($link['pending'] ?? 0);
    }

    return $total;
}

function approval_pending_href(string $approvalType, int $entityId, array $row = []): ?string
{
    if ($approvalType === 'Payment' && ($row['EntityType'] ?? '') === 'SupplierInvoice') {
        return '/accounting/supplier-invoices/approve.php?id=' . $entityId;
    }

    return match ($approvalType) {
        'PO'        => '/po-management/approve.php?id=' . $entityId,
        'TE'        => '/travel-expense/approve.php?id=' . $entityId,
        'QBOInsert' => '/accounting/supplier-invoices/approve.php?id=' . $entityId,
        'Payment'   => '/accounting/invoice-payments/approve.php?id=' . $entityId,
        default     => null,
    };
}

function approval_format_log_row_for_display(array $row): array
{
    $approvalType = (string) ($row['ApprovalType'] ?? '');
    $entityType = (string) ($row['EntityType'] ?? '');
    $entityId = (int) ($row['EntityID'] ?? 0);
    $reference = approval_type_label($approvalType) . ' #' . $entityId;
    $supplier = '—';
    $amount = '—';

    if ($approvalType === 'PO') {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT po.PONumber, s.SupplierName, ISNULL(po.TotalDue, po.Subtotal) AS Amount
             FROM dbo.PurchaseOrder po
             LEFT JOIN dbo.Supplier s ON s.SupplierID = po.SupplierID
             WHERE po.POID = :id'
        );
        $stmt->execute(['id' => $entityId]);
        $entity = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($entity)) {
            $poNumber = trim((string) ($entity['PONumber'] ?? ''));
            if ($poNumber !== '') {
                $reference = $poNumber;
            }
            $name = trim((string) ($entity['SupplierName'] ?? ''));
            if ($name !== '') {
                $supplier = $name;
            }
            if ($entity['Amount'] !== null && $entity['Amount'] !== '') {
                $amount = '$' . number_format((float) $entity['Amount'], 2);
            }
        }
    } elseif ($approvalType === 'TE') {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT ReportNumber FROM dbo.TEReport WHERE ReportID = :id');
        $stmt->execute(['id' => $entityId]);
        $reportNumber = $stmt->fetchColumn();
        if ($reportNumber !== false && $reportNumber !== '') {
            $reference = (string) $reportNumber;
        }
    } elseif ($approvalType === 'Payment' && $entityType === 'POPayment') {
        $pdo = db();
        $secondaryId = (int) ($row['SecondaryEntityID'] ?? 0);
        $stmt = $pdo->prepare(
            'SELECT si.DocNumber, s.SupplierName, p.PaymentAmount AS Amount
             FROM dbo.POPayment p
             LEFT JOIN dbo.PurchaseOrder po ON po.POID = p.POID
             LEFT JOIN dbo.SupplierInvoice si ON si.SupplierInvoiceID = COALESCE(p.SupplierInvoiceID, :secondary_id)
             LEFT JOIN dbo.Supplier s ON s.SupplierID = COALESCE(po.SupplierID, si.SupplierID)
             WHERE p.PaymentID = :id'
        );
        $stmt->execute([
            'id'           => $entityId,
            'secondary_id' => $secondaryId > 0 ? $secondaryId : null,
        ]);
        $entity = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($entity)) {
            $docNumber = trim((string) ($entity['DocNumber'] ?? ''));
            if ($docNumber !== '') {
                $reference = $docNumber;
            }
            $name = trim((string) ($entity['SupplierName'] ?? ''));
            if ($name !== '') {
                $supplier = $name;
            }
            if ($entity['Amount'] !== null && $entity['Amount'] !== '') {
                $amount = '$' . number_format((float) $entity['Amount'], 2);
            }
        }
    } elseif ($approvalType === 'Payment' || $approvalType === 'QBOInsert') {
        $pdo = db();
        $invoiceId = (int) ($row['SecondaryEntityID'] ?? $entityId);
        $stmt = $pdo->prepare(
            'SELECT si.DocNumber, s.SupplierName, si.TotalAmt AS Amount
             FROM dbo.SupplierInvoice si
             LEFT JOIN dbo.Supplier s ON s.SupplierID = si.SupplierID
             WHERE si.SupplierInvoiceID = :id'
        );
        $stmt->execute(['id' => $invoiceId]);
        $entity = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($entity)) {
            $docNumber = trim((string) ($entity['DocNumber'] ?? ''));
            if ($docNumber !== '') {
                $reference = $docNumber;
            }
            $name = trim((string) ($entity['SupplierName'] ?? ''));
            if ($name !== '') {
                $supplier = $name;
            }
            if ($entity['Amount'] !== null && $entity['Amount'] !== '') {
                $amount = '$' . number_format((float) $entity['Amount'], 2);
            }
        }
    }

    return [
        'reference' => $reference,
        'supplier'  => $supplier,
        'amount'    => $amount,
        'href'      => approval_entity_href($approvalType, $entityId, $row),
    ];
}

function approval_entity_href(string $approvalType, int $entityId, array $row = []): ?string
{
    if ($approvalType === 'Payment' && ($row['EntityType'] ?? '') === 'SupplierInvoice') {
        return '/accounting/supplier-invoices/view.php?id=' . $entityId;
    }

    return match ($approvalType) {
        'PO'        => '/po-management/view.php?id=' . $entityId,
        'TE'        => '/travel-expense/view.php?id=' . $entityId,
        'QBOInsert' => '/accounting/supplier-invoices/view.php?id=' . $entityId,
        'Payment'   => '/accounting/invoice-payments/edit.php?id=' . $entityId,
        default     => null,
    };
}

function approval_types_for_user(): array
{
    $types = [];
    foreach (array_keys(APPROVAL_TYPES) as $approvalType) {
        if (app_approval_type_nav_hidden($approvalType)) {
            continue;
        }

        if (approval_can_read_type($approvalType)) {
            $types[] = $approvalType;
        }
    }

    return $types;
}

function approval_require_any(): void
{
    auth_require_login();
    if (approval_types_for_user() !== []) {
        return;
    }
    auth_render_access_denied('You do not have permission to view approvals.');
}

function approval_queue_links_for_user(): array
{
    $links = [];

    if (approval_can_read_type('PO')) {
        require_once __DIR__ . '/po-approval.php';
        $links[] = [
            'label'   => 'PO Approval',
            'type'    => 'PO',
            'href'    => approval_index_url('PO', 'pending'),
            'pending' => po_count_pending_approvals(),
        ];
    }

    if (approval_can_read_type('TE') && !app_approval_type_nav_hidden('TE')) {
        require_once __DIR__ . '/te-approval.php';
        $links[] = [
            'label'   => 'T&E Approval',
            'type'    => 'TE',
            'href'    => approval_index_url('TE', 'pending'),
            'pending' => te_count_pending_approvals(),
        ];
    }

    if (approval_can_read_type('QBOInsert')) {
        require_once __DIR__ . '/qbo-insert-approval.php';
        $links[] = [
            'label'   => 'QBO Insert',
            'type'    => 'QBOInsert',
            'href'    => approval_index_url('QBOInsert', 'pending'),
            'pending' => qbo_insert_count_pending(),
        ];
    }

    if (approval_can_read_type('Payment')) {
        require_once __DIR__ . '/payment-approval.php';
        $links[] = [
            'label'   => 'Payment Approval',
            'type'    => 'Payment',
            'href'    => approval_index_url('Payment', 'pending'),
            'pending' => payment_approval_count_pending(),
        ];
    }

    return $links;
}

function approval_submission_intro_text(bool $isResubmit): string
{
    return $isResubmit
        ? 'A request was resubmitted for your approval in NutraAxis Operations.'
        : 'A request was submitted for your approval in NutraAxis Operations.';
}

function approval_plain_attachment_note(array $attachments): string
{
    $names = [];
    foreach ($attachments as $attachment) {
        if (!is_array($attachment)) {
            continue;
        }
        $name = trim((string) ($attachment['filename'] ?? ''));
        if ($name !== '') {
            $names[] = $name;
        }
    }

    if ($names === []) {
        return '';
    }

    return "\n\nAttachments included:\n- " . implode("\n- ", $names);
}

/**
 * @return list<array{filename:string,content:string,content_type:string}>
 */
function approval_mail_attachment_from_row(array $row): ?array
{
    require_once __DIR__ . '/attachment-storage.php';

    $resolved = attachment_storage_resolve_content($row);
    if (!$resolved['ok'] || ($resolved['content'] ?? '') === '') {
        return null;
    }

    $filename = trim((string) ($row['FileName'] ?? 'attachment.bin'));
    if ($filename === '') {
        $filename = 'attachment.bin';
    }

    return [
        'filename'     => $filename,
        'content'      => (string) $resolved['content'],
        'content_type' => (string) ($resolved['content_type'] ?: 'application/octet-stream'),
    ];
}

function approval_attachment_row_is_pdf(array $row): bool
{
    $name = strtolower((string) ($row['FileName'] ?? ''));
    $type = strtolower((string) ($row['ContentType'] ?? ''));
    $kind = (string) ($row['AttachmentKind'] ?? '');

    if (str_ends_with($name, '.pdf') || str_contains($type, 'pdf')) {
        return true;
    }

    return in_array($kind, ['SourcePDF', 'SignedPDF', 'InvoicePDF'], true);
}

/**
 * @return list<array{filename:string,content:string,content_type:string}>
 */
function approval_collect_po_pdf_attachments(int $poId): array
{
    if ($poId <= 0) {
        return [];
    }

    require_once __DIR__ . '/po-attachments.php';

    $attachments = [];
    foreach (po_list_attachments($poId) as $meta) {
        if (!approval_attachment_row_is_pdf($meta)) {
            continue;
        }
        $full = po_get_attachment((int) ($meta['AttachmentID'] ?? 0));
        if ($full === null) {
            continue;
        }
        $mailAttachment = approval_mail_attachment_from_row($full);
        if ($mailAttachment !== null) {
            $attachments[] = $mailAttachment;
        }
    }

    return $attachments;
}

/**
 * Collect PO PDFs plus supplier-invoice PDFs for payment-approval emails.
 *
 * @return list<array{filename:string,content:string,content_type:string}>
 */
function approval_collect_submission_attachments(int $poId, int $invoiceId): array
{
    $attachments = approval_collect_po_pdf_attachments($poId);
    if ($invoiceId <= 0) {
        return $attachments;
    }

    require_once __DIR__ . '/supplier-invoice-attachments.php';

    foreach (supplier_invoice_list_attachments($invoiceId) as $meta) {
        if (!approval_attachment_row_is_pdf($meta)) {
            continue;
        }
        $full = supplier_invoice_get_attachment((int) ($meta['AttachmentID'] ?? 0));
        if ($full === null) {
            continue;
        }
        $mailAttachment = approval_mail_attachment_from_row($full);
        if ($mailAttachment !== null) {
            $attachments[] = $mailAttachment;
        }
    }

    return $attachments;
}
