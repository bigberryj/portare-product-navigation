<?php
/**
 * Plugin Name: Portare Product Navigation
 * Description: Previous/Next navigation following the main pages in the Products menu.
 * Version: 0.1.2
 * Requires PHP: 7.4
 * License: MIT
 */
if (!defined('ABSPATH')) { exit; }

/** Return only local, unfragmented menu-page paths. */
function ppn_path($url) {
    $parts = wp_parse_url($url);
    if ($parts === false || !empty($parts['fragment']) || !empty($parts['query'])) { return ''; }
    if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), array('https', 'http'), true)) { return ''; }
    if (isset($parts['host']) && strtolower($parts['host']) !== strtolower(wp_parse_url(home_url('/'), PHP_URL_HOST))) { return ''; }
    if (!empty($parts['user']) || !empty($parts['pass'])) { return ''; }
    $path = '/' . trim($parts['path'] ?? '', '/') . '/';
    return $path === '//' ? '' : $path;
}

/** Immediate Products children only; submenu sections never become steps. */
function ppn_sequence($items) {
    if (!is_array($items)) { return array(); }
    usort($items, static function ($a, $b) { return (int)$a->menu_order <=> (int)$b->menu_order; });
    $roots = array_values(array_filter($items, static function ($item) {
        return (int)$item->menu_item_parent === 0 && strtolower(trim(wp_strip_all_tags($item->title))) === 'products';
    }));
    if (count($roots) !== 1) { return array(); }
    $result = array();
    foreach ($items as $item) {
        if ((int)$item->menu_item_parent !== (int)$roots[0]->ID) { continue; }
        $path = ppn_path($item->url);
        if ($path === '' || isset($result[$path])) { continue; }
        $result[$path] = array('path' => $path, 'title' => wp_strip_all_tags($item->title), 'url' => home_url($path));
    }
    return array_values($result);
}

function ppn_neighbors($items, $path) {
    $index = array_search($path, array_column($items, 'path'), true);
    $count = count($items);
    if ($index === false || $count < 2) { return array(); }
    return array('previous' => $items[($index + $count - 1) % $count], 'next' => $items[($index + 1) % $count]);
}

function ppn_current() {
    static $links = null;
    if ($links !== null) { return $links; }
    $links = array();
    if (is_admin() || !is_singular() || is_preview() || is_feed()) { return $links; }
    // This site's desktop fallback and mobile menu both use Main Menu.
    $items = wp_get_nav_menu_items('main-menu');
    $links = ppn_neighbors(ppn_sequence($items), ppn_path(get_permalink(get_queried_object_id())));
    return $links;
}

add_action('wp_enqueue_scripts', static function () {
    if (!ppn_current()) { return; }
    wp_enqueue_style('portare-product-navigation', plugins_url('assets/navigation.css', __FILE__), array(), '0.1.2');
    wp_enqueue_script('portare-product-navigation', plugins_url('assets/navigation.js', __FILE__), array(), '0.1.2', true);
});

add_action('wp_footer', static function () {
    $links = ppn_current();
    if (!$links) { return; }
    echo '<template id="ppn-template"><nav class="ppn-navigation" aria-label="Product navigation">';
    foreach (array('previous' => 'Previous Product', 'next' => 'Next Product') as $direction => $label) {
        $link = $links[$direction];
        echo '<a class="ppn-link ppn-' . esc_attr($direction) . '" rel="' . ($direction === 'previous' ? 'prev' : 'next') . '" href="' . esc_url($link['url']) . '" aria-label="' . esc_attr($label . ': ' . $link['title']) . '">';
        echo '<span class="ppn-label">' . ($direction === 'previous' ? '<span aria-hidden="true">← </span>' : '') . esc_html($label) . ($direction === 'next' ? '<span aria-hidden="true"> →</span>' : '') . '</span>';
        echo '<span class="ppn-destination">' . esc_html($link['title']) . '</span></a>';
    }
    echo '</nav></template>';
}, 5);
