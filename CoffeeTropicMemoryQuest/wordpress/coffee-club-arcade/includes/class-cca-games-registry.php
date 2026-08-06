<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-games-registry.php
 *
 * A new game never needs to touch this core plugin — it
 * registers itself via the "cca_register_games" filter and
 * then just POSTs scores to the shared submit-score endpoint.
 *
 * Example, from any game's own plugin file:
 *
 *   add_filter('cca_register_games', function ($games) {
 *       $games['coffee_quiz'] = [
 *           'name'             => 'Coffee Quiz',
 *           'max_score'        => 500,
 *           'min_time_seconds' => 10,
 *       ];
 *       return $games;
 *   });
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Games_Registry {

    /**
     * Built-in defaults, merged with anything registered via
     * the filter. These bounds are placeholders — tune them
     * against each game's real scoring formula and timer.
     *
     * @return array<string, array{name:string, max_score:int, min_time_seconds:int}>
     */
    public static function all() {

        $defaults = [

            'memory_quest' => [

                'name'             => 'Memory Quest',

                // Placeholder ceiling — tighten this once the
                // game's actual max-possible score (perfect
                // run, fewest moves, most time left) is known.
                'max_score'        => 10000,

                // Fastest a legitimate perfect run could
                // plausibly finish in.
                'min_time_seconds' => 5,

            ],

        ];

        return apply_filters('cca_register_games', $defaults);

    }

    /**
     * @param string $slug
     * @return array|null
     */
    public static function get($slug) {

        $games = self::all();

        return isset($games[$slug]) ? $games[$slug] : null;

    }

}
