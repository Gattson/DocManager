<?php
if (!defined('ABSPATH')) exit;

// Add a menu item in the admin dashboard
add_action('admin_menu', function () {
  add_menu_page(
    'Document Manager',
    'Documents',
    'manage_options',
    'document-manager',
    'document_manager_admin_page',
    'dashicons-media-document',
    25
  );
});

// Handle form submission
add_action('admin_init', function () {
  if (!isset($_POST['pdf_tags_nonce']) || !wp_verify_nonce($_POST['pdf_tags_nonce'], 'update_pdf_tags')) return;
  if (!current_user_can('manage_options')) return;

  foreach ($_POST['tags'] as $id => $tag_string) {
    $tags = array_map('trim', explode(',', sanitize_text_field($tag_string)));
    wp_set_object_terms($id, $tags, 'doc_tag');
  }

  foreach ($_POST['types'] as $id => $type_string) {
    $types = array_map('trim', explode(',', sanitize_text_field($type_string)));
    wp_set_object_terms($id, $types, 'doc_type');
  }

  add_action('admin_notices', function () {
    echo '<div class="notice notice-success is-dismissible"><p>PDF tags and types updated successfully.</p></div>';
  });
});

// Render the admin page
function document_manager_admin_page() {
  $args = [
    'post_type'      => 'attachment',
    'post_status'    => 'inherit',
    'post_mime_type' => 'application/pdf',
    'posts_per_page' => -1
  ];
  $docs = get_posts($args);
  ?>
  <div class="wrap">
    <h1>Document Manager</h1>
    <p>Use this interface to manage document types, tags, and uploaded PDFs.</p>

    <form method="post">
      <?php wp_nonce_field('update_pdf_tags', 'pdf_tags_nonce'); ?>

      <?php if ($docs): ?>
        <table class="widefat fixed striped">
          <thead>
            <tr>
              <th>Title</th>
              <th>Types</th>
              <th>Tags</th>
              <th>Link</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($docs as $doc): ?>
              <?php
              $types = wp_get_post_terms($doc->ID, 'doc_type', ['fields' => 'names']);
              $tags  = wp_get_post_terms($doc->ID, 'doc_tag', ['fields' => 'names']);
              $url   = wp_get_attachment_url($doc->ID);
              ?>
              <tr>
                <td><strong><?php echo esc_html($doc->post_title); ?></strong></td>
                <td>
                  <input type="text" name="types[<?php echo $doc->ID; ?>]" value="<?php echo esc_attr(implode(', ', $types)); ?>" />
                </td>
                <td>
                  <input type="text" name="tags[<?php echo $doc->ID; ?>]" value="<?php echo esc_attr(implode(', ', $tags)); ?>" />
                </td>
                <td><a href="<?php echo esc_url($url); ?>" target="_blank">View</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p><input type="submit" class="button button-primary" value="Update Tags & Types" /></p>
      <?php else: ?>
        <p>No documents found.</p>
      <?php endif; ?>
    </form>
  </div>
  <?php
}
