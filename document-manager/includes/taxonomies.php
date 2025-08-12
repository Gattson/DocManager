<?php
// Prevent direct access
if (!defined('ABSPATH')) exit;

/**
 * Register custom taxonomies for PDF attachments:
 * - doc_type: hierarchical (like categories)
 * - doc_tag: non-hierarchical (like tags)
 */
add_action('init', function () {
  // Register Document Types (hierarchical)
  register_taxonomy('doc_type', ['attachment'], [
    'labels' => [
      'name'              => 'Document Types',
      'singular_name'     => 'Document Type',
      'search_items'      => 'Search Document Types',
      'all_items'         => 'All Document Types',
      'parent_item'       => 'Parent Document Type',
      'parent_item_colon' => 'Parent Document Type:',
      'edit_item'         => 'Edit Document Type',
      'update_item'       => 'Update Document Type',
      'add_new_item'      => 'Add New Document Type',
      'new_item_name'     => 'New Document Type Name',
      'menu_name'         => 'Document Types',
    ],
    'hierarchical'      => true,
    'show_ui'           => true,
    'show_admin_column' => true,
    'show_in_rest'      => true,
    'rewrite'           => false,
  ]);

  // Register Document Tags (non-hierarchical)
  register_taxonomy('doc_tag', ['attachment'], [
    'labels' => [
      'name'                       => 'Document Tags',
      'singular_name'              => 'Document Tag',
      'search_items'               => 'Search Document Tags',
      'popular_items'              => 'Popular Document Tags',
      'all_items'                  => 'All Document Tags',
      'edit_item'                  => 'Edit Document Tag',
      'update_item'                => 'Update Document Tag',
      'add_new_item'               => 'Add New Document Tag',
      'new_item_name'              => 'New Document Tag Name',
      'separate_items_with_commas' => 'Separate tags with commas',
      'add_or_remove_items'        => 'Add or remove tags',
      'choose_from_most_used'      => 'Choose from the most used tags',
      'menu_name'                  => 'Document Tags',
    ],
    'hierarchical'      => false,
    'show_ui'           => true,
    'show_admin_column' => true,
    'show_in_rest'      => true,
    'rewrite'           => false,
  ]);

  // Ensure taxonomies are available for attachments
  register_taxonomy_for_object_type('doc_type', 'attachment');
  register_taxonomy_for_object_type('doc_tag', 'attachment');
});
