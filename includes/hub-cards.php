<?php

require_once __DIR__ . '/data-profile.php';

function hub_render_capability_cards(array $items, string $cardClass = 'capability-card capability-card-link', string $gridClass = 'capability-grid'): void
{
    $sections = hub_cards_partition_uat($items);
    $hasProduction = $sections['production'] !== [];
    $hasUat = $sections['uat'] !== [];

    if ($hasProduction) {
        if ($hasUat) {
            echo '<h2 class="hub-section-title hub-production-section-title">Production Systems</h2>';
        }
        hub_render_card_grid($sections['production'], $cardClass, $gridClass);
    }

    if ($hasUat) {
        echo '<h2 class="hub-uat-section-title">UAT / Test Systems</h2>';
        hub_render_card_grid($sections['uat'], $cardClass, $gridClass);
    }
}

function hub_render_function_cards(array $items): void
{
    $sections = hub_cards_partition_uat($items);

    if ($sections['production'] !== []) {
        hub_render_function_card_grid($sections['production']);
    }

    if ($sections['uat'] !== []) {
        echo '<h2 class="hub-uat-section-title">UAT / Test Systems</h2>';
        hub_render_function_card_grid($sections['uat']);
    }
}

function hub_render_card_grid(array $items, string $baseClass, string $gridClass = 'capability-grid'): void
{
    echo '<div class="' . htmlspecialchars($gridClass) . '">';
    foreach ($items as $item) {
        $href = trim((string) ($item['href'] ?? ''));
        $tierClass = hub_card_tier_class($item);
        $isLinked = $href !== '';

        if ($isLinked) {
            echo '<a class="' . htmlspecialchars($baseClass . ' ' . $tierClass) . '" href="' . htmlspecialchars($href) . '">';
        } else {
            echo '<div class="' . htmlspecialchars('capability-card capability-card-static ' . $tierClass) . '">';
        }

        if (!empty($item['icon']) && function_exists('icon_svg')) {
            echo '<div class="function-icon">' . icon_svg((string) $item['icon']) . '</div>';
        }

        echo '<h3>' . htmlspecialchars((string) ($item['title'] ?? '')) . '</h3>';
        echo '<p>' . htmlspecialchars((string) ($item['desc'] ?? '')) . '</p>';

        if ($isLinked) {
            echo '<span class="function-link">Open<svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span>';
            echo '</a>';
        } else {
            echo '<span class="function-link function-link-muted">Coming soon</span>';
            echo '</div>';
        }
    }
    echo '</div>';
}

function hub_render_function_card_grid(array $items, bool $wrap = true): void
{
    if ($wrap) {
        echo '<div class="functions">';
    }

    hub_render_function_card_items($items);

    if ($wrap) {
        echo '</div>';
    }
}

function hub_render_function_card_items(array $items): void
{
    foreach ($items as $item) {
        $href = (string) ($item['href'] ?? '#');
        $external = !empty($item['external']);
        $tierClass = hub_card_tier_class($item);

        echo '<a class="function-card ' . htmlspecialchars($tierClass) . '" href="' . htmlspecialchars($href) . '"';
        if ($external) {
            echo ' target="_blank" rel="noopener noreferrer"';
        }
        echo '>';

        if (!empty($item['icon']) && function_exists('icon_svg')) {
            echo '<div class="function-icon">' . icon_svg((string) $item['icon']) . '</div>';
        }

        echo '<h3>' . htmlspecialchars((string) ($item['title'] ?? '')) . '</h3>';
        echo '<p>' . htmlspecialchars((string) ($item['desc'] ?? '')) . '</p>';
        echo '<span class="function-link">';
        echo $external ? 'Open in new tab' : (string) ($item['cta'] ?? 'Open');
        echo '<svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">';
        if ($external) {
            echo '<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/>';
        } else {
            echo '<path d="M5 12h14M12 5l7 7-7 7"/>';
        }
        echo '</svg></span></a>';
    }
}

/**
 * Marketing & Research hub sections — same layout on /marketing/ and home expand.
 *
 * @param list<array<string, mixed>> $items
 * @return array<string, array{title: string, items: list<array<string, mixed>>}>
 */
function hub_marketing_sections(array $items): array
{
    $sections = [
        'engine'  => ['title' => 'Content Engine', 'items' => []],
        'library' => ['title' => 'Supporting Libraries & Governance', 'items' => []],
        'seo'     => ['title' => 'SEO & Site', 'items' => []],
        'other'   => ['title' => 'Other', 'items' => []],
    ];

    $hasExplicitSection = false;
    foreach ($items as $item) {
        if (isset($item['section']) && (string) $item['section'] !== '') {
            $hasExplicitSection = true;
            break;
        }
    }

    // Older registries without section keys: split research-* vs everything else.
    if (!$hasExplicitSection) {
        $sections = [
            'seo'      => ['title' => 'SEO & Content', 'items' => []],
            'research' => ['title' => 'Research Engine', 'items' => []],
        ];
        foreach ($items as $item) {
            $slug = (string) ($item['slug'] ?? '');
            $key = str_starts_with($slug, 'research-') ? 'research' : 'seo';
            $sections[$key]['items'][] = $item;
        }

        return $sections;
    }

    foreach ($items as $item) {
        $key = (string) ($item['section'] ?? 'other');
        if (!isset($sections[$key])) {
            $key = 'other';
        }
        $sections[$key]['items'][] = $item;
    }

    return $sections;
}

/**
 * Render Marketing cards like /marketing/ (mint capability cards, section titles, 6-up grid).
 *
 * @param list<array<string, mixed>> $items
 */
function hub_render_marketing_home_cards(array $items): void
{
    if ($items === []) {
        return;
    }

    $prepared = [];
    foreach ($items as $item) {
        $href = (string) ($item['href'] ?? '');
        if ($href !== '' && function_exists('auth_is_logged_in') && !auth_is_logged_in()) {
            $item['href'] = auth_login_url($href);
        }
        $prepared[] = $item;
    }

    $first = true;
    foreach (hub_marketing_sections($prepared) as $section) {
        if ($section['items'] === []) {
            continue;
        }
        $titleClass = 'hub-section-title';
        if (!$first) {
            $titleClass .= ' hub-section-title--spaced';
        }
        $first = false;
        echo '<h2 class="' . htmlspecialchars($titleClass) . '">' . htmlspecialchars($section['title']) . '</h2>';
        hub_render_card_grid(
            $section['items'],
            'capability-card capability-card-link',
            'capability-grid capability-grid--six'
        );
    }
}

/** @return array<string, array{title: string, items: list<array<string, mixed>>}> */
function hub_sales_sections(array $items): array
{
    $sections = [
        'crm'         => ['title' => 'CRM — GoHighLevel', 'items' => []],
        'reporting'   => ['title' => 'Sales & Order Reporting', 'items' => []],
        'uat'         => ['title' => 'UAT / Test Systems', 'items' => []],
        'territories' => ['title' => 'Sales Territories', 'items' => []],
        'guide'       => ['title' => 'User Guide', 'items' => []],
    ];
    foreach ($items as $item) {
        if (($item['slug'] ?? '') === 'sales-crm') {
            $pages = [
                ['My Day', '/sales-crm/', 'Review appointments, follow-up tasks, and new leads. CRM prototype with simulated GoHighLevel.', 'calendar'],
                ['Leads', '/sales-crm/leads.php', 'Find contacts and capture new leads. CRM prototype with simulated GoHighLevel.', 'sales'],
                ['Opportunities', '/sales-crm/opportunities.php', 'Review the sales pipeline and update opportunity stages and plans. CRM prototype with simulated GoHighLevel.', 'chart'],
                ['Log Interaction', '/sales-crm/interact.php', 'Record calls, meetings, and emails, and schedule follow-ups. CRM prototype with simulated GoHighLevel.', 'clipboard'],
                ['GoHighLevel Mapping', '/sales-crm/mapping.php', 'See how CRM fields correspond to GoHighLevel contacts, companies, opportunities, and activities.', 'links'],
            ];
            require_once __DIR__ . '/sales-crm-ghl.php';
            if (sales_crm_is_live()) {
                $pages = [
                    ['My Day', '/sales-crm/', 'Review appointments, follow-up tasks, and new leads from GoHighLevel.', 'calendar'],
                    ['Leads', '/sales-crm/leads.php', 'Find, create, and update NutraAxis contacts in GoHighLevel.', 'sales'],
                    ['Opportunities', '/sales-crm/opportunities.php', 'Review and update the NutraAxis sales pipeline in GoHighLevel.', 'chart'],
                    ['Log Interaction', '/sales-crm/interact.php', 'Record and review calls, meetings, and emails in GoHighLevel.', 'clipboard'],
                    ['GoHighLevel Mapping', '/sales-crm/mapping.php', 'See how CRM fields correspond to GoHighLevel contacts, companies, opportunities, and activities.', 'links'],
                ];
            }
            foreach ($pages as [$title, $href, $desc, $icon]) {
                $sections['crm']['items'][] = array_merge($item, [
                    'title' => $title,
                    'href'  => $href,
                    'desc'  => $desc,
                    'icon'  => $icon,
                ]);
            }
            continue;
        }
        $key = (string) ($item['section'] ?? 'reporting');
        if (!isset($sections[$key])) {
            $key = 'reporting';
        }
        $sections[$key]['items'][] = $item;
    }

    return $sections;
}

/** Render the same Sales sections on Operations home and the Sales hub. */
function hub_render_sales_cards(array $items): void
{
    $first = true;
    foreach (hub_sales_sections($items) as $key => $section) {
        if ($section['items'] === []) {
            continue;
        }
        $id = $key === 'reporting' ? 'sales-reporting' : 'sales-' . $key;
        if ($key === 'uat') {
            $titleClass = 'hub-uat-section-title';
        } else {
            $titleClass = 'hub-section-title' . ($first ? '' : ' hub-section-title--spaced');
        }
        $first = false;
        echo '<section id="' . htmlspecialchars($id) . '">';
        echo '<h2 class="' . $titleClass . '">' . htmlspecialchars($section['title']) . '</h2>';
        hub_render_card_grid($section['items'], 'capability-card capability-card-link', 'capability-grid');
        echo '</section>';
    }
}
