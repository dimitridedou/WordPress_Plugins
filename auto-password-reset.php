<?php
/*
Plugin Name: Auto Password Reset Notification
Description: Ενημερώνει τον χρήστη να αλλάξει το password μετά από 5 αποτυχημένες προσπάθειες login.
Version: 1.2
Author: Dimitris
*/

if (!defined('ABSPATH')) exit;

// Καταγραφή αποτυχημένων προσπαθειών
function apr_failed_login($username) {
    if (empty($username)) return;

    $user = get_user_by('login', $username);
    if (!$user) return;

    $fail_count = (int) get_user_meta($user->ID, '_apr_failed_logins', true);
    $fail_count++;
    update_user_meta($user->ID, '_apr_failed_logins', $fail_count);

    if ($fail_count >= 5) {
        // Στείλε HTML email στον χρήστη
        $reset_page = 'https://grcodeclub.gr/password-reset/';
        $subject = 'Ενημέρωση Ασφαλείας: Αλλαγή Κωδικού';
        $message = "
        <html>
        <head>
        <style>
            body { font-family: Arial, sans-serif; background: #f4f4f4; color: #333; }
            .container { background: #fff; padding: 20px; border-radius: 8px; max-width: 600px; margin: auto; }
            .button { display: inline-block; padding: 10px 20px; color: #fff; background: #0073aa; text-decoration: none; border-radius: 5px; }
            .footer { font-size: 12px; color: #888; margin-top: 20px; }
        </style>
        </head>
        <body>
            <div class='container'>
                <h2>Ενημέρωση Ασφαλείας</h2>
                <p>Καλησπέρα {$user->display_name},</p>
                <p>Υπήρξαν 5 αποτυχημένες προσπάθειες σύνδεσης στον λογαριασμό σας. Για λόγους ασφαλείας, ο κωδικός σας άλλαξε.</p>
                <p>Παρακαλούμε επισκεφθείτε τη σελίδα για να δημιουργήσετε νέο κωδικό:</p>
                <p><a href='{$reset_page}' class='button'>Αλλαγή Κωδικού</a></p>
                <p>Αν δεν κάνατε εσείς αυτές τις προσπάθειες, αλλάξτε άμεσα τον κωδικό σας.</p>
                <div class='footer'>
                    © " . date('Y') . " GR Code Club. Όλα τα δικαιώματα διατηρούνται.
                </div>
            </div>
        </body>
        </html>
        ";

        add_filter('wp_mail_content_type', function() { return 'text/html'; });
        wp_mail($user->user_email, $subject, $message);
        remove_filter('wp_mail_content_type', function() { return 'text/html'; });

        // Επαναφορά μετρητή
        update_user_meta($user->ID, '_apr_failed_logins', 0);

        // Άλλαξε το password σε τυχαίο για ασφάλεια
        $new_password = wp_generate_password(12, true, true);
        wp_set_password($new_password, $user->ID);
    }
}
add_action('wp_login_failed', 'apr_failed_login');

// Μηδενισμός αποτυχιών σε επιτυχημένο login
function apr_login_success($user_login, $user) {
    delete_user_meta($user->ID, '_apr_failed_logins');
}
add_action('wp_login', 'apr_login_success', 10, 2);
