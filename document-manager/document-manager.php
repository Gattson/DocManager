<?php
/**
 * Plugin Name: Document Manager
 * Description: Manage and list categorized PDF attachments by type and tag.
 * Version: 1.0.0
 * Author: Joseph Saad
 * License: GPL2
 */

if (!defined('ABSPATH')) exit;

// Load taxonomy registration
require_once plugin_dir_path(__FILE__) . 'includes/taxonomies.php';

// Load admin UI only in admin dashboard
if (is_admin()) {
  require_once plugin_dir_path(__FILE__) . 'admin-ui.php';
}

// Register taxonomies for attachments
add_action('init', function () {
  register_taxonomy('doc_type', ['attachment'], [
    'labels' => ['name' => 'Document Types', 'singular_name' => 'Document Type'],
    'hierarchical' => true,
    'show_ui' => true,
    'show_in_rest' => true
  ]);

  register_taxonomy('doc_tag', ['attachment'], [
    'labels' => ['name' => 'Document Tags', 'singular_name' => 'Document Tag'],
    'hierarchical' => false,
    'show_ui' => true,
    'show_in_rest' => true
  ]);

  register_taxonomy_for_object_type('doc_type', 'attachment');
  register_taxonomy_for_object_type('doc_tag', 'attachment');
});

// Shortcode: [document_list types="reports,guides" tags="safety" pairs="reports:safety;guides:safety" per_page="24" orderby="title" order="ASC" group_by="type,tag"]
add_shortcode('document_list', function ($atts) {
  $a = shortcode_atts([
    'types'     => '',
    'tags'      => '',
    'pairs'     => '',
    'per_page'  => 30,
    'orderby'   => 'title',
    'order'     => 'ASC',
    'group_by'  => '',
    'paged'     => get_query_var('paged') ?: 1
  ], $atts, 'document_list');

  $tax_query = [];

  if (!empty($a['types'])) {
    $tax_query[] = [
      'taxonomy' => 'doc_type',
      'field'    => 'slug',
      'terms'    => array_filter(array_map('trim', explode(',', $a['types']))),
      'operator' => 'IN'
    ];
  }

  if (!empty($a['tags'])) {
    $tax_query[] = [
      'taxonomy' => 'doc_tag',
      'field'    => 'slug',
      'terms'    => array_filter(array_map('trim', explode(',', $a['tags']))),
      'operator' => 'IN'
    ];
  }

  if (!empty($a['pairs'])) {
    $pairs = array_filter(array_map('trim', explode(';', $a['pairs'])));
    $pair_groups = [];
    foreach ($pairs as $pair) {
      [$type, $tag] = array_map('trim', explode(':', $pair));
      if (!$type || !$tag) continue;
      $pair_groups[] = [
        'relation' => 'AND',
        [
          'taxonomy' => 'doc_type',
          'field'    => 'slug',
          'terms'    => [$type],
          'operator' => 'IN'
        ],
        [
          'taxonomy' => 'doc_tag',
          'field'    => 'slug',
          'terms'    => [$tag],
          'operator' => 'IN'
        ]
      ];
    }
    if ($pair_groups) {
      $tax_query = [
        'relation' => 'OR',
        ...$pair_groups
      ];
    }
  }

  $q = new WP_Query([
    'post_type'      => 'attachment',
    'post_status'    => 'inherit',
    'post_mime_type' => 'application/pdf',
    'posts_per_page' => intval($a['per_page']),
    'orderby'        => sanitize_key($a['orderby']),
    'order'          => $a['order'] === 'DESC' ? 'DESC' : 'ASC',
    'paged'          => intval($a['paged']),
    'tax_query'      => $tax_query
  ]);

  $group_by = array_filter(array_map('trim', explode(',', $a['group_by'])));
  $items = [];
  while ($q->have_posts()) {
    $q->the_post();
    $id   = get_the_ID();
    $url  = wp_get_attachment_url($id);
    $name = get_the_title($id);

    $type_terms = wp_get_post_terms($id, 'doc_type', ['fields' => 'slugs']);
    $tag_terms  = wp_get_post_terms($id, 'doc_tag', ['fields' => 'slugs']);

    $keyParts = [];
    foreach ($group_by as $g) {
      if ($g === 'type') $keyParts[] = implode('|', $type_terms ?: ['_none']);
      if ($g === 'tag')  $keyParts[] = implode('|', $tag_terms ?: ['_none']);
    }
    $groupKey = $keyParts ? implode('::', $keyParts) : '_all';

    $items[$groupKey][] = ['url' => $url, 'name' => $name, 'types' => $type_terms, 'tags' => $tag_terms];
  }
  wp_reset_postdata();

  ob_start();
  echo '<div class="document-list">';

  if ($group_by) {
    foreach ($items as $groupKey => $rows) {
      $labels = [];
      foreach ($group_by as $idx => $g) {
        $vals = explode('|', explode('::', $groupKey)[$idx]);
        $labels[] = ucfirst($g) . ': ' . implode(', ', array_map('esc_html', $vals));
      }
      echo '<h4 class="document-group">' . implode(' — ', $labels) . '</h4>';
      echo '<ul class="document-ul">';
      foreach ($rows as $r) {
        printf('<li><a href="%s" target="_blank" rel="noopener">%s</a></li>', esc_url($r['url']), esc_html($r['name']));
      }
      echo '</ul>';
    }
  } else {
    echo '<ul class="document-ul">';
    foreach ($items as $rows) {
      foreach ($rows as $r) {
        printf('<li><a href="%s" target="_blank" rel="noopener">%s</a></li>', esc_url($r['url']), esc_html($r['name']));
      }
    }
    echo '</ul>';
  }

  $big = 999999999;
  $links = paginate_links([
    'base'      => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
    'format'    => '?paged=%#%',
    'current'   => max(1, intval($a['paged'])),
    'total'     => max(1, intval($q->max_num_pages)),
    'type'      => 'list'
  ]);
  if ($links) {
    echo '<nav class="document-pagination">' . $links . '</nav>';
  }

  echo '</div>';
  return ob_get_clean();
});
