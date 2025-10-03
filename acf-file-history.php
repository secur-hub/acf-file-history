<?php
/*
Plugin Name: ACF File History
Plugin URI: https://www.bytehub.it
Description: Save and display the history of ACF file fields, with AJAX frontend to view and delete.
Version: 1.0
Author: Fabrizio Faraone
Author URI: https://www.bytehub.it
*/
if (!defined('ABSPATH')) exit;
if (!class_exists('ACF')) { add_action('admin_notices', function() { echo '<div class="notice notice-error"><p>ACF File History plugin requires Advanced Custom Fields (ACF) to be installed and active.</p></div>'; }); return; }
define('bhfh_url', plugin_dir_url(__FILE__));
define('bhfh_path', plugin_dir_path(__FILE__));
function bhfh_enqueue_scripts($hook) {
    wp_enqueue_script('bhfh-general', bhfh_url . 'js/general.js', array('jquery'), '1.0', true);
    wp_localize_script('bhfh-general', 'bhfh_ajax', array('ajax_url' => admin_url('admin-ajax.php')));
    wp_enqueue_style('bhfh-style', bhfh_url . 'css/style.css');
    if (!wp_style_is('font-awesome', 'enqueued')) { wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0'); }
}
add_action('admin_enqueue_scripts', 'bhfh_enqueue_scripts');
add_action("wp_ajax_bhfh_vedi_storico", "bhfh_vedi_storico");
function bhfh_vedi_storico() {
    $post_id = intval($_POST["post_id"]);
    $id = sanitize_text_field($_POST["id"]);
    $history_key = $id . '_history';
    $history = get_post_meta($post_id, $history_key, true);
    $html = '';
    if ($history && is_array($history)) {
        $html .= '<ol class="bhfh-history-list">';
        foreach ($history as $index => $url) {
            $html .= '<li>';
            $html .= '<i class="fa fa-file-pdf"></i> <a href="' . esc_url($url) . '" target="_blank">' . esc_html(basename($url)) . '</a>';
            $html .= ' <button class="bhfh-delete-item" data-post-id="' . $post_id . '" data-meta-id="' . $id . '" data-index="' . $index . '">x</button>';
            $html .= '</li>';
        }
        $html .= '</ol>';
    } else { $html = 'No history available.'; }
    wp_send_json_success($html);
    wp_die();
}
add_action("wp_ajax_bhfh_elimina_storico", "bhfh_elimina_storico");
function bhfh_elimina_storico() {
    $post_id = intval($_POST["post_id"]);
    $id = sanitize_text_field($_POST["id"]);
    $index = intval($_POST["index"]);
    $history_key = $id . '_history';
    $history = get_post_meta($post_id, $history_key, true);
    if (!is_array($history)) $history = array();
    if (isset($history[$index])) {
        unset($history[$index]);
        $history = array_values($history);
        update_post_meta($post_id, $history_key, $history);
        wp_send_json_success("Item removed successfully.");
    } else { wp_send_json_error("Cannot remove item."); }
    wp_die();
}
function bhfh_save_file_history($post_id) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $history_limit = 10;
    $fields = get_field_objects($post_id);
    if ($fields) {
        foreach ($fields as $field) {
            if ($field['type'] === 'file') {
                $key = $field['name'];
                $current_value = get_field($key, $post_id);
                $current_url = isset($current_value['url']) ? $current_value['url'] : '';
                $new_value = isset($_POST['acf'][$field['key']]) ? sanitize_text_field($_POST['acf'][$field['key']]) : '';
                if ($new_value != $current_value['ID']) {
                    $history_key = $key . '_history';
                    $history = get_post_meta($post_id, $history_key, true);
                    if (!is_array($history)) $history = array();
                    if (!empty($current_url)) array_unshift($history, $current_url);
                    $history = array_slice(array_unique($history), 0, $history_limit);
                    update_post_meta($post_id, $history_key, $history);
                }
            }
        }
    }
}
add_action('save_post', 'bhfh_save_file_history');
function bhfh_display_file_history($field) {
    echo '<div class="bhfh-history-wrapper">';
    echo '<button post-id="'.$_GET["post"].'" class="bhfh-view-history button">View History</button>';
    echo '<div class="bhfh-history-results" style="display:none"></div>';
    echo '</div>';
}
add_action('acf/render_field/type=file', 'bhfh_display_file_history');
?>