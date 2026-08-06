<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-admin.php
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Admin {

    public static function init() {

        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'settings_init']);
        add_action('admin_post_cca_ban', [__CLASS__, 'handle_ban']);
        add_action('admin_post_cca_new_season', [__CLASS__, 'handle_new_season']);

    }

    public static function menu() {

        add_menu_page(
            'Coffee Club Arcade',
            'Coffee Club Arcade',
            'manage_options',
            'cca-players',
            [__CLASS__, 'page_players'],
            'dashicons-controller',
            56
        );

        add_submenu_page('cca-players', 'Oyuncular', 'Oyuncular', 'manage_options', 'cca-players', [__CLASS__, 'page_players']);
        add_submenu_page('cca-players', 'Liderlik Tablosu', 'Liderlik Tablosu', 'manage_options', 'cca-leaderboard', [__CLASS__, 'page_leaderboard']);
        add_submenu_page('cca-players', 'Sezonlar', 'Sezonlar', 'manage_options', 'cca-seasons', [__CLASS__, 'page_seasons']);
        add_submenu_page('cca-players', 'Ödüller', 'Ödüller', 'manage_options', 'cca-rewards', [__CLASS__, 'page_rewards']);
        add_submenu_page('cca-players', 'Şüpheli Oyuncular', 'Şüpheli Oyuncular', 'manage_options', 'cca-suspicious', [__CLASS__, 'page_suspicious']);
        add_submenu_page('cca-players', 'Kazananlar', 'Kazananlar', 'manage_options', 'cca-winners', [__CLASS__, 'page_winners']);
        add_submenu_page('cca-players', 'Ayarlar', 'Ayarlar', 'manage_options', 'cca-settings', [__CLASS__, 'page_settings']);

    }

    /* ==========================================================
       OYUNCULAR
    ========================================================== */

    public static function page_players() {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_players';

        $players = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 200");

        echo '<div class="wrap"><h1>Oyuncular</h1>';
        echo '<table class="widefat fixed" cellspacing="0"><thead><tr>
            <th>Nickname</th><th>E-posta</th><th>Toplam Puan</th><th>Durum</th><th>Kayıt Tarihi</th><th>İşlem</th>
        </tr></thead><tbody>';

        foreach ($players as $p) {

            $status = $p->is_banned ? '🚫 Banlı' : 'Aktif';

            echo '<tr>
                <td>' . esc_html($p->nickname) . '</td>
                <td>' . esc_html($p->email) . '</td>
                <td>' . esc_html(CCA_Player::get_total_points($p)) . '</td>
                <td>' . $status . '</td>
                <td>' . esc_html($p->created_at) . '</td>
                <td>' . self::ban_form_button('email', $p->email) . '</td>
            </tr>';

        }

        echo '</tbody></table></div>';

    }

    /* ==========================================================
       LİDERLİK TABLOSU
    ========================================================== */

    public static function page_leaderboard() {

        $season = CCA_Season::get_active();

        $top = CCA_Leaderboard::get_top_players($season->id, 50);

        echo '<div class="wrap"><h1>Liderlik Tablosu — ' . esc_html($season->label) . '</h1>';
        echo '<table class="widefat fixed" cellspacing="0"><thead><tr>
            <th>Sıra</th><th>Nickname</th><th>Toplam Puan</th><th>Oynanan Oyun</th><th>En İyi Skor</th><th>Son Oynama</th>
        </tr></thead><tbody>';

        $rank = 1;

        foreach ($top as $row) {

            echo '<tr>
                <td>' . $rank . '</td>
                <td>' . esc_html($row->nickname) . '</td>
                <td>' . esc_html($row->total_points) . '</td>
                <td>' . esc_html($row->games_played) . '</td>
                <td>' . esc_html($row->best_score) . '</td>
                <td>' . esc_html($row->last_played) . '</td>
            </tr>';

            $rank++;

        }

        echo '</tbody></table></div>';

    }

    /* ==========================================================
       SEZONLAR
    ========================================================== */

    public static function page_seasons() {

        $seasons = CCA_Season::all();

        echo '<div class="wrap"><h1>Sezonlar</h1>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:16px 0;">';
        wp_nonce_field('cca_new_season');
        echo '<input type="hidden" name="action" value="cca_new_season">';
        echo '<p class="description">Normalde her ayın 1\'inde otomatik çalışır. Manuel olarak da tetikleyebilirsin — aktif sezonu arşivler, ödülleri dağıtır ve yeni bir sezon açar.</p>';
        submit_button('Sezonu Şimdi Bitir ve Yeni Sezon Başlat', 'delete');
        echo '</form>';

        echo '<table class="widefat fixed" cellspacing="0"><thead><tr>
            <th>Sezon</th><th>Başlangıç</th><th>Bitiş</th><th>Durum</th>
        </tr></thead><tbody>';

        foreach ($seasons as $s) {

            $status = $s->status === 'active' ? '🟢 Aktif' : '📦 Arşiv';

            echo '<tr>
                <td>' . esc_html($s->label) . '</td>
                <td>' . esc_html($s->starts_at) . '</td>
                <td>' . esc_html($s->ends_at) . '</td>
                <td>' . $status . '</td>
            </tr>';

        }

        echo '</tbody></table></div>';

    }

    public static function handle_new_season() {

        check_admin_referer('cca_new_season');

        if (!current_user_can('manage_options')) wp_die('Yetkin yok.');

        CCA_Season::rollover();

        wp_safe_redirect(admin_url('admin.php?page=cca-seasons'));

        exit;

    }

    /* ==========================================================
       ÖDÜLLER
    ========================================================== */

    public static function page_rewards() {

        $seasons = CCA_Season::all();

        echo '<div class="wrap"><h1>Ödüller</h1>';

        foreach ($seasons as $s) {

            $rewards = CCA_Reward::get_for_season($s->id);

            if (empty($rewards)) continue;

            echo '<h2>' . esc_html($s->label) . '</h2>';

            echo '<table class="widefat fixed" cellspacing="0"><thead><tr>
                <th>Sıra</th><th>Oyuncu</th><th>İndirim</th><th>Kupon Kodu</th><th>Tarih</th>
            </tr></thead><tbody>';

            foreach ($rewards as $r) {

                $player = CCA_Player::get_by_id($r->player_id);

                echo '<tr>
                    <td>' . esc_html($r->rank_position) . '</td>
                    <td>' . esc_html($player ? $player->nickname : $r->player_id) . '</td>
                    <td>%' . esc_html($r->percent_off) . '</td>
                    <td>' . esc_html($r->coupon_code) . '</td>
                    <td>' . esc_html($r->issued_at) . '</td>
                </tr>';

            }

            echo '</tbody></table>';

        }

        echo '</div>';

    }

    /* ==========================================================
       ŞÜPHELİ OYUNCULAR
    ========================================================== */

    public static function page_suspicious() {

        global $wpdb;

        $scores  = $wpdb->prefix . 'cca_scores';
        $players = $wpdb->prefix . 'cca_players';

        $rows = $wpdb->get_results("
            SELECT s.*, p.nickname, p.email
            FROM $scores s
            JOIN $players p ON p.player_id = s.player_id
            WHERE s.is_suspicious = 1
            ORDER BY s.created_at DESC
            LIMIT 200
        ");

        echo '<div class="wrap"><h1>Şüpheli Oyuncular</h1>';
        echo '<table class="widefat fixed" cellspacing="0"><thead><tr>
            <th>Nickname</th><th>E-posta</th><th>Oyun</th><th>Sebep</th><th>Tarih</th><th>İşlem</th>
        </tr></thead><tbody>';

        foreach ($rows as $r) {

            echo '<tr>
                <td>' . esc_html($r->nickname) . '</td>
                <td>' . esc_html($r->email) . '</td>
                <td>' . esc_html($r->game_slug) . '</td>
                <td>' . esc_html($r->suspicious_reason) . '</td>
                <td>' . esc_html($r->created_at) . '</td>
                <td>' . self::ban_form_button('email', $r->email) . '</td>
            </tr>';

        }

        echo '</tbody></table></div>';

    }

    /* ==========================================================
       KAZANANLAR (tüm sezonlardaki ödül kazananları)
    ========================================================== */

    public static function page_winners() {

        global $wpdb;

        $rewards_table = $wpdb->prefix . 'cca_rewards';
        $seasons_table = $wpdb->prefix . 'cca_seasons';
        $players_table = $wpdb->prefix . 'cca_players';

        $rows = $wpdb->get_results("
            SELECT r.*, se.label AS season_label, p.nickname, p.email
            FROM $rewards_table r
            JOIN $seasons_table se ON se.id = r.season_id
            JOIN $players_table p ON p.player_id = r.player_id
            ORDER BY r.issued_at DESC
        ");

        echo '<div class="wrap"><h1>Kazananlar</h1>';
        echo '<table class="widefat fixed" cellspacing="0"><thead><tr>
            <th>Sezon</th><th>Sıra</th><th>Nickname</th><th>E-posta</th><th>İndirim</th><th>Kupon Kodu</th><th>Tarih</th>
        </tr></thead><tbody>';

        foreach ($rows as $r) {

            echo '<tr>
                <td>' . esc_html($r->season_label) . '</td>
                <td>' . esc_html($r->rank_position) . '</td>
                <td>' . esc_html($r->nickname) . '</td>
                <td>' . esc_html($r->email) . '</td>
                <td>%' . esc_html($r->percent_off) . '</td>
                <td>' . esc_html($r->coupon_code) . '</td>
                <td>' . esc_html($r->issued_at) . '</td>
            </tr>';

        }

        echo '</tbody></table></div>';

    }

    /* ==========================================================
       AYARLAR
    ========================================================== */

    public static function settings_init() {

        register_setting('cca_settings_group', 'cca_settings');

    }

    public static function page_settings() {

        $settings = get_option('cca_settings', []);

        $instant_coupon = !empty($settings['instant_coupon_enabled']);

        $points_win = isset($settings['points_win']) ? (int) $settings['points_win'] : 20;

        ?>
        <div class="wrap">
            <h1>Coffee Club Arcade — Ayarlar</h1>
            <form method="post" action="options.php">
                <?php settings_fields('cca_settings_group'); ?>
                <table class="form-table">
                    <tr>
                        <th>Kazanma Puanı</th>
                        <td>
                            <input type="number" min="0" name="cca_settings[points_win]" value="<?php echo esc_attr($points_win); ?>" class="small-text">
                            <p class="description">Bir oyunu kazanınca verilecek sabit myCred puanı. Oyun skoruna göre değil, sabit bir miktar — böylece puanlar ödül kataloğuyla (80–1500 puan) tutarlı kalır. Oyunu tamamlayamayan (kaybeden) puan almaz.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Anında Kupon</th>
                        <td>
                            <label>
                                <input type="checkbox" name="cca_settings[instant_coupon_enabled]" value="1" <?php checked($instant_coupon); ?>>
                                Her kazanana anında kupon ver (eski davranış — varsayılan kapalı, artık ödüller ay sonunda ilk 3'e otomatik veriliyor)
                            </label>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <h2>Shortcode'lar</h2>
            <p><code>[cca_leaderboard]</code> — güncel sezon liderlik tablosunu gösterir.</p>

            <h2>Puan Ürünleri</h2>
            <p class="description">Oyuncuların bu myCred puanlarını "Puan Ürünü" WooCommerce ürünlerinde harcayabilmesi için myCred'in WooCommerce puan-ile-satın-alma eklentisi (örn. myCred Woo Redeem Points) aktif ve her ürüne puan fiyatı tanımlı olmalı — bu ayar bu sayfada değil, ilgili myCred eklentisinde yapılır.</p>
        </div>
        <?php
    }

    /* ==========================================================
       BAN
    ========================================================== */

    private static function ban_form_button($type, $value) {

        $url = wp_nonce_url(
            admin_url('admin-post.php?action=cca_ban&ban_type=' . urlencode($type) . '&value=' . urlencode($value)),
            'cca_ban'
        );

        return '<a href="' . esc_url($url) . '" class="button button-small" onclick="return confirm(\'Banlansın mı?\');">Banla</a>';

    }

    public static function handle_ban() {

        check_admin_referer('cca_ban');

        if (!current_user_can('manage_options')) wp_die('Yetkin yok.');

        $type  = isset($_GET['ban_type']) ? sanitize_key($_GET['ban_type']) : '';
        $value = isset($_GET['value']) ? sanitize_text_field(wp_unslash($_GET['value'])) : '';

        if (in_array($type, ['email', 'ip', 'fingerprint'], true) && $value) {

            global $wpdb;

            $hash = $type === 'email' ? strtolower($value) : CCA_AntiCheat::hash($value);

            $wpdb->insert(

                $wpdb->prefix . 'cca_bans',

                [
                    'ban_type'   => $type,
                    'value_hash' => $hash,
                    'reason'     => 'Admin panelinden manuel ban.',
                    'created_at' => current_time('mysql'),
                ],

                ['%s', '%s', '%s', '%s']

            );

            if ($type === 'email') {

                $wpdb->update(
                    $wpdb->prefix . 'cca_players',
                    ['is_banned' => 1, 'ban_reason' => 'Admin panelinden manuel ban.'],
                    ['email' => strtolower($value)],
                    ['%d', '%s'],
                    ['%s']
                );

            }

        }

        wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=cca-players'));

        exit;

    }

}
