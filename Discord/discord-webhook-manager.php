<?php
/**
 * Plugin Name: Discord Webhook Manager
 * Description: Manage Discord channels and send messages via webhooks
 * Version: 1.1
 */

if (!defined('ABSPATH')) exit;

class Discord_Webhook_Manager {

    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'handle_form']);
    }

    public function menu() {
        add_menu_page(
            'Discord Webhooks',
            'Discord Webhooks',
            'manage_options',
            'discord-webhooks',
            [$this, 'page'],
            'dashicons-rest-api'
        );
    }

    private function get_channels() {
        return get_option('dwm_channels', []);
    }

    public function handle_form() {

        if (!current_user_can('manage_options')) return;

        $channels = $this->get_channels();

        // ADD CHANNEL
        if (isset($_POST['dwm_add_channel'])) {

            $channels[] = [
                'name' => sanitize_text_field($_POST['name']),
                'webhook' => esc_url_raw($_POST['webhook'])
            ];

            update_option('dwm_channels', $channels);
        }

        // DELETE CHANNEL
        if (isset($_POST['dwm_delete_channel'])) {

            $index = intval($_POST['channel_index']);

            if (isset($channels[$index])) {
                unset($channels[$index]);
                $channels = array_values($channels);
                update_option('dwm_channels', $channels);
            }
        }

        // SEND MESSAGE
        if (isset($_POST['dwm_send'])) {

            $index = intval($_POST['channel_index']);
            $channels = $this->get_channels();

            if (!isset($channels[$index])) return;

            $webhook = $channels[$index]['webhook'];
            $message = sanitize_textarea_field($_POST['message']);

            wp_remote_post($webhook, [
                'body' => json_encode([
                    'content' => $message
                ]),
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]);
        }
    }

    public function page() {

        $channels = $this->get_channels();
        ?>

        <div class="wrap">
            <h1>Discord Webhook Manager</h1>

            <hr>

            <!-- ADD CHANNEL -->
            <h2>➕ Add Channel</h2>

            <form method="post">
                <input type="text" name="name" placeholder="Channel Name" required>
                <input type="url" name="webhook" placeholder="Webhook URL" required>
                <button type="submit" name="dwm_add_channel" class="button button-primary">
                    Add
                </button>
            </form>

            <hr>

            <!-- SEND MESSAGE -->
            <h2>📡 Send Message</h2>

            <form method="post">

                <select name="channel_index">
                    <?php foreach ($channels as $i => $ch): ?>
                        <option value="<?php echo $i; ?>">
                            <?php echo esc_html($ch['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <br><br>

                <textarea name="message" rows="4" cols="60" placeholder="Message..." required></textarea>

                <br><br>

                <button type="submit" name="dwm_send" class="button button-primary">
                    Send to Discord
                </button>
            </form>

            <hr>

            <!-- CHANNEL TABLE -->
            <h2>📋 Channels</h2>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Webhook</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($channels)): ?>
                        <?php foreach ($channels as $i => $ch): ?>
                            <tr>
                                <td><?php echo esc_html($ch['name']); ?></td>
                                <td><?php echo esc_html($ch['webhook']); ?></td>
                                <td>

                                    <!-- DELETE -->
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="channel_index" value="<?php echo $i; ?>">
                                        <button type="submit"
                                                name="dwm_delete_channel"
                                                class="button button-secondary"
                                                onclick="return confirm('Delete this channel?');">
                                            Delete
                                        </button>
                                    </form>

                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">No channels yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>

        <?php
    }
}

new Discord_Webhook_Manager();
