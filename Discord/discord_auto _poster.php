<?php
/**
 * Plugin Name: Discord Auto Poster
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * =========================
 * SEND TO DISCORD
 * =========================
 */
add_action('save_post', 'dap_final_check', 20, 3);

function dap_final_check($post_id, $post, $update) {
    
    // 1. Βασικοί έλεγχοι
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if ($post->post_type !== 'post') return;
    if ($post->post_status !== 'publish') return;

    // 2. ΕΛΕΓΧΟΣ: Έχει ξανασταλεί; (Χρήση Meta Key)
    $already_sent = get_post_meta($post_id, '_discord_sent', true);
    if ($already_sent === 'yes') return;

    // 3. Παίρνουμε τις κατηγορίες
    $categories = get_the_category($post_id);
    if (empty($categories)) return;

    $webhooks = get_option('dap_webhooks', []);
    $title = get_the_title($post_id);
    $link  = get_permalink($post_id);
    
    $sent_flag = false;

    foreach ($categories as $category) {
        if (!empty($webhooks[$category->term_id])) {
            $webhook_url = $webhooks[$category->term_id];

            $message = [
                "content" => "**Νέο άρθρο:** {$title}\n{$link}"
            ];

            $response = wp_remote_post($webhook_url, [
                'headers' => ['Content-Type' => 'application/json'],
                'body'    => json_encode($message),
                'blocking' => true, // Περιμένουμε για να επιβεβαιώσουμε την αποστολή
            ]);

            // Αν η αποστολή ήταν επιτυχής (HTTP 200-204)
            if (!is_wp_error($response)) {
                $sent_flag = true;
            }
        }
    }

    // 4. Αν στείλαμε έστω και ένα, σημείωσε το άρθρο ως "Sent" στη βάση δεδομένων
    if ($sent_flag) {
        update_post_meta($post_id, '_discord_sent', 'yes');
    }
}

/**
 * =========================
 * ADMIN MENU & PAGE
 * =========================
 */
add_action('admin_menu', function() {
    add_menu_page('Discord Poster', 'Discord Poster', 'manage_options', 'discord-poster', 'dap_admin_page', 'dashicons-share', 80);
});

function dap_admin_page() {
    // Save
    if (isset($_POST['dap_save'])) {
        update_option('dap_webhooks', $_POST['webhooks']);
        echo '<div class="updated"><p>Αποθηκεύτηκε!</p></div>';
    }

    // Refresh
    if (isset($_POST['dap_refresh'])) {
        wp_cache_flush();
        echo '<div class="updated"><p>Η λίστα ανανεώθηκε!</p></div>';
    }

    $categories = get_categories(['hide_empty' => false]);
    $saved = get_option('dap_webhooks', []);
    ?>
    <div class="wrap">
        <h1>Discord Webhooks ανά Κατηγορία</h1>
        <form method="post">
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Κατηγορία</th>
                        <th>Webhook URL</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><strong><?php echo esc_html($cat->name); ?></strong></td>
                        <td>
                            <input type="text" name="webhooks[<?php echo $cat->term_id; ?>]" value="<?php echo esc_attr($saved[$cat->term_id] ?? ''); ?>" style="width:100%;">
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <br>
            <button name="dap_save" class="button button-primary">Αποθήκευση</button>
            <button name="dap_refresh" class="button">Refresh Κατηγοριών</button>
        </form>
    </div>
    <?php
}
