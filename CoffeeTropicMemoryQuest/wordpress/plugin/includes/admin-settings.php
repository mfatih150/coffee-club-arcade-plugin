<?php
/**
 * ==========================================================
 * CoffeeTropic Memory Quest Rewards
 * includes/admin-settings.php
 *
 * Admin menu, settings page and the records (winners) page.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

/* ==========================================================
   MENU
========================================================== */

add_action('admin_menu', 'ctmq_admin_menu');

function ctmq_admin_menu() {

    add_menu_page(
        'CoffeeTropic Memory Quest',
        'Memory Quest',
        'manage_options',
        'ctmq-settings',
        'ctmq_settings_page',
        'dashicons-games'
    );

    add_submenu_page(
        'ctmq-settings',
        'Ayarlar',
        'Ayarlar',
        'manage_options',
        'ctmq-settings',
        'ctmq_settings_page'
    );

    add_submenu_page(
        'ctmq-settings',
        'Kazananlar',
        'Kazananlar',
        'manage_options',
        'ctmq-records',
        'ctmq_records_page'
    );

}

/* ==========================================================
   SETTINGS
========================================================== */

add_action('admin_init', 'ctmq_settings_init');

function ctmq_settings_init() {

    register_setting('ctmq_settings_group', 'ctmq_settings');

    add_settings_section(
        'ctmq_settings_section',
        'Plugin Settings',
        function () {
            echo '<p>Enter your settings below:</p>';
        },
        'ctmq-settings'
    );

    add_settings_field(
        'ctmq_field_couponCode',
        'Coupon Code',
        'ctmq_field_callback',
        'ctmq-settings',
        'ctmq_settings_section',
        ['label_for' => 'ctmq_field_couponCode']
    );

    $mailjet_fields = [
        'apiKey'           => 'API Key',
        'apiSecret'        => 'API Secret',
        'senderEmail'      => 'Sender Email',
        'senderName'       => 'Sender Name',
        'templateIdWinner' => 'Template ID Winner',
        'templateIdLoser'  => 'Template ID Loser',
    ];

    foreach ($mailjet_fields as $field_id => $field_label) {

        add_settings_field(
            "ctmq_field_$field_id",
            $field_label,
            'ctmq_field_callback',
            'ctmq-settings',
            'ctmq_settings_section',
            ['label_for' => "ctmq_field_$field_id"]
        );

    }

}

function ctmq_field_callback($args) {

    $option    = get_option('ctmq_settings');
    $field_id  = $args['label_for'];
    $value     = isset($option[$field_id]) ? esc_attr($option[$field_id]) : '';

    echo "<input type='text' id='$field_id' name='ctmq_settings[$field_id]' value='$value' class='regular-text' />";

    if ($field_id === 'ctmq_field_couponCode') {

        echo '<p class="description">WooCommerce içinde önceden oluşturduğun kupon kodu. Kazanan her kullanıcının e-postası bu kupona otomatik eklenir.</p>';

    }

}

function ctmq_settings_page() {
    ?>
    <div class="wrap">
        <h1>CoffeeTropic Memory Quest — Ayarlar</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('ctmq_settings_group');
            do_settings_sections('ctmq-settings');
            submit_button();
            ?>
        </form>

        <h2>Shortcode</h2>
        <p>Oyunu bir sayfaya eklemek için: <code>[coffeetropic_memory_quest]</code></p>

        <h2>E-posta (Mailjet)</h2>
        <p>API Key/Secret alanları Mailjet hesabından alınır. Template ID Winner kazananlara (kupon koduyla), Template ID Loser kaybedenlere (konsolasyon maili) gönderilecek Mailjet şablonlarının ID'sidir.</p>
    </div>
    <?php
}

/**
 * Read settings with defaults.
 *
 * @return array{couponCode:string,apiKey:string,apiSecret:string,senderEmail:string,senderName:string,templateIdWinner:int,templateIdLoser:int}
 */
function ctmq_get_settings() {

    $option = get_option('ctmq_settings');

    return [
        'couponCode'       => isset($option['ctmq_field_couponCode']) ? $option['ctmq_field_couponCode'] : '',
        'apiKey'           => isset($option['ctmq_field_apiKey']) ? $option['ctmq_field_apiKey'] : '',
        'apiSecret'        => isset($option['ctmq_field_apiSecret']) ? $option['ctmq_field_apiSecret'] : '',
        'senderEmail'      => isset($option['ctmq_field_senderEmail']) ? $option['ctmq_field_senderEmail'] : '',
        'senderName'       => isset($option['ctmq_field_senderName']) ? $option['ctmq_field_senderName'] : '',
        'templateIdWinner' => isset($option['ctmq_field_templateIdWinner']) ? (int) $option['ctmq_field_templateIdWinner'] : 0,
        'templateIdLoser'  => isset($option['ctmq_field_templateIdLoser']) ? (int) $option['ctmq_field_templateIdLoser'] : 0,
    ];

}

/* ==========================================================
   RECORDS
========================================================== */

function ctmq_records_page() {

    global $wpdb;

    $table_name = $wpdb->prefix . 'ctmq_entries';

    if (isset($_GET['export_csv'])) {
        ctmq_export_csv();
    }

    $results = $wpdb->get_results("SELECT * FROM $table_name ORDER BY date_played DESC");

    echo '<div class="wrap"><h1>CoffeeTropic Memory Quest — Kazananlar</h1>';
    echo '<a href="' . esc_url(add_query_arg('export_csv', '1')) . '" class="button-primary">CSV Olarak İndir</a>';

    if (!empty($results)) {

        echo '<table class="widefat fixed" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>E-posta</th>
                    <th>Sonuç</th>
                    <th>Kupon Kodu</th>
                    <th>Puan</th>
                    <th>Hamle</th>
                    <th>Oyun Tarihi</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($results as $row) {
            echo '<tr>
                <td>' . esc_html($row->id) . '</td>
                <td>' . esc_html($row->email) . '</td>
                <td>' . ($row->is_winner ? '🏆 Kazandı' : 'Kaybetti') . '</td>
                <td>' . esc_html($row->coupon_code) . '</td>
                <td>' . esc_html($row->score) . '</td>
                <td>' . esc_html($row->moves) . '</td>
                <td>' . esc_html($row->date_played) . '</td>
            </tr>';
        }

        echo '</tbody></table>';

    } else {
        echo '<p>Henüz kayıt bulunmuyor.</p>';
    }

    echo '</div>';

}

function ctmq_export_csv() {

    global $wpdb;

    $table_name = $wpdb->prefix . 'ctmq_entries';

    $results = $wpdb->get_results("SELECT * FROM $table_name ORDER BY date_played DESC", ARRAY_A);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ctmq-kazananlar.csv');

    $output = fopen('php://output', 'w');

    fputcsv($output, ['ID', 'E-posta', 'Sonuç', 'Kupon Kodu', 'Puan', 'Hamle', 'Kalan Süre', 'Oyun Tarihi']);

    foreach ($results as $row) {
        fputcsv($output, [
            $row['id'],
            $row['email'],
            $row['is_winner'] ? 'Kazandı' : 'Kaybetti',
            $row['coupon_code'],
            $row['score'],
            $row['moves'],
            $row['time_left'],
            $row['date_played'],
        ]);
    }

    fclose($output);

    exit;

}
