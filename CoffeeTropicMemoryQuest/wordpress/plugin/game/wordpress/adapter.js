/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * wordpress/adapter.js
 *
 * WordPress Bridge
 * Talks to the CoffeeTropic Memory Quest Rewards plugin via
 * admin-ajax.php. The plugin injects a global "ctmqAjax" object
 * with wp_localize_script (ajaxUrl, nonce, action).
 * ==========================================================
 */

"use strict";

const WPAdapter = (() => {

    /**
     * Resolved config, built once on first use.
     * Supports two embed modes:
     *   1) Direct WP page/template: the plugin runs
     *      wp_localize_script() and defines a global "ctmqAjax".
     *   2) Iframe embed (shortcode): the plugin passes
     *      ajaxUrl / nonce / action as URL query params, since
     *      an iframe document can't read the parent's globals.
     *
     * @type {Object|null}
     */
    let config = null;

    /**
     * Build config from whichever source is present.
     *
     * @returns {Object|null}
     */
    function resolveConfig() {

        if (config) return config;

        if (typeof ctmqAjax !== "undefined" && ctmqAjax.ajaxUrl) {

            config = ctmqAjax;

            return config;

        }

        const params = new URLSearchParams(window.location.search);

        if (params.has("ajaxUrl")) {

            config = {

                ajaxUrl: params.get("ajaxUrl"),

                nonce: params.get("nonce"),

                action: params.get("action") || "ctmq_claim_reward"

            };

            return config;

        }

        return null;

    }

    /**
     * Whether a valid backend config is available.
     *
     * @returns {boolean}
     */
    function isAvailable() {

        return !!resolveConfig();

    }

    /**
     * Submit a game result (win or lose) and, for winners,
     * receive a coupon code back.
     *
     * @param {Object} payload
     * @param {string} payload.email
     * @param {boolean} payload.isWinner
     * @param {number} [payload.score]
     * @param {number} [payload.moves]
     * @param {number} [payload.timeLeft]
     * @returns {Promise<{success:boolean, couponCode?:string, message?:string}>}
     */
    async function submitResult({ email, isWinner, score, moves, timeLeft }) {

        const cfg = resolveConfig();

        if (!cfg) {

            return {

                success: false,

                message: "WordPress bağlantısı bulunamadı."

            };

        }

        const body = new URLSearchParams({

            action: cfg.action || "ctmq_claim_reward",

            nonce: cfg.nonce,

            email,

            is_winner: isWinner ? "1" : "0",

            score: String(score ?? 0),

            moves: String(moves ?? 0),

            time_left: String(timeLeft ?? 0)

        });

        try {

            const response = await fetch(cfg.ajaxUrl, {

                method: "POST",

                headers: {

                    "Content-Type": "application/x-www-form-urlencoded"

                },

                body

            });

            const data = await response.json();

            if (!data.success) {

                return {

                    success: false,

                    message: data.data?.message

                        || "İşlem tamamlanamadı, lütfen tekrar dene."

                };

            }

            return {

                success: true,

                couponCode: data.data.coupon_code || null

            };

        }

        catch (error) {

            console.error("[WPAdapter]", error);

            return {

                success: false,

                message: "Sunucuya ulaşılamadı, lütfen tekrar dene."

            };

        }

    }

    return Object.freeze({

        isAvailable,

        submitResult

    });

})();
