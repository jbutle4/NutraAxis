<?php

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/hub-cards.php';

function module_hub_render(string $hubSlug, string $activeSlug): void
{
    auth_require_module_read($hubSlug);

    $hub = get_module($hubSlug);
    if ($hub === null) {
        http_response_code(404);
        exit('Module hub not found.');
    }

    $areas = auth_filter_hub_submodules(
        $hubSlug === 'sales-reporting' ? app_sales_submodules() : app_hub_submodules($hubSlug)
    );
    $back = $hubSlug === 'sales-reporting'
        ? ['href' => '/sales/', 'label' => 'Back to Sales']
        : ['href' => '/', 'label' => 'Back to Operations Home'];

    $pageTitle = ($hub['title'] ?? 'Applications') . ' | NutraAxis Operations';
    $pageDescription = (string) ($hub['desc'] ?? '');

    require __DIR__ . '/head.php';
    require __DIR__ . '/header.php';

    echo '  <main class="page-main">';
    echo '    <div class="container page-inner">';
    render_list_page_header([
        'back_href'  => $back['href'],
        'back_label' => $back['label'],
        'category'   => (string) ($hub['label'] ?? 'Operations'),
        'title'      => (string) ($hub['headline'] ?? $hub['title'] ?? ''),
        'lead'       => (string) ($hub['lead'] ?? $hub['desc'] ?? ''),
    ]);

    if ($areas === []) {
        echo '      <div class="status-banner">';
        echo '        <div>';
        echo '          <strong>No applications assigned</strong>';
        echo '          <p>Your role does not include access to any modules in this area. Contact a site administrator.</p>';
        echo '        </div>';
        echo '      </div>';
    } elseif ($hubSlug === 'sales') {
        foreach (hub_sales_sections($areas) as $key => $section) {
            if ($section['items'] === []) {
                continue;
            }
            $id = $key === 'reporting' ? 'sales-reporting' : 'sales-' . $key;
            $titleClass = $key === 'uat' ? 'hub-uat-section-title' : 'hub-section-title hub-section-title--spaced';
            echo '<section id="' . htmlspecialchars($id) . '">';
            echo '<h2 class="' . $titleClass . '">' . htmlspecialchars($section['title']) . '</h2>';
            hub_render_card_grid($section['items'], 'capability-card capability-card-link', 'capability-grid capability-grid--six');
            echo '</section>';
        }
    } else {
        hub_render_capability_cards($areas, 'capability-card capability-card-link', 'capability-grid capability-grid--six');
    }

    echo '    </div>';
    echo '  </main>';

    require __DIR__ . '/footer.php';
}
