/**
 * ==========================================================
 * Coffee Club Arcade — Shared SDK
 * assets/js/coffee-club-arcade-sdk.js
 *
 * Any Coffee Club Arcade game includes this one script and
 * gets player identity + score submission for free:
 *
 *   const player = await CCA.ensurePlayer();
 *   await CCA.submitScore({
 *       gameSlug: "memory_quest",
 *       result: "win",           // "win" | "lose"
 *       score, moves, timeLeft,
 *       gameDuration: 90         // seconds the timer started at
 *   });
 *
 * Requires window.ccaConfig (ajaxUrl, nonce), injected via
 * wp_localize_script() by the Coffee Club Arcade Core plugin.
 * ==========================================================
 */

"use strict";

const CCA = (() => {

    const STORAGE_KEY = "cca_player";

    const FINGERPRINT_KEY = "cca_fingerprint";

    /**
     * In-flight ensurePlayer() promise, so simultaneous callers
     * share one popup instead of racing.
     */
    let pendingPlayer = null;

    /**
     * Resolved ajax config, built once. Supports two embed
     * modes, same as the CoffeeTropic Memory Quest adapter:
     *   1) Direct page: plugin runs wp_localize_script(),
     *      defining a global "ccaConfig".
     *   2) Iframe embed: ajaxUrl/nonce arrive as URL query
     *      params (ajaxUrl, ccaNonce) since an iframe can't
     *      read the parent document's globals.
     */
    let resolvedConfig = null;

    function resolveConfig() {

        if (resolvedConfig) return resolvedConfig;

        if (typeof ccaConfig !== "undefined" && ccaConfig.ajaxUrl) {

            resolvedConfig = ccaConfig;

            return resolvedConfig;

        }

        const params = new URLSearchParams(window.location.search);

        if (params.has("ajaxUrl") && params.has("ccaNonce")) {

            resolvedConfig = {

                ajaxUrl: params.get("ajaxUrl"),

                nonce: params.get("ccaNonce")

            };

            return resolvedConfig;

        }

        return null;

    }

    /**
     * Whether Coffee Club Arcade is actually reachable from
     * this page/iframe. Games should feature-detect with this
     * before relying on CCA — it may be absent entirely (SDK
     * script not loaded) or present without a usable config.
     *
     * @returns {boolean}
     */
    function isAvailable() {

        return !!resolveConfig();

    }

    /* ==========================================================
       PLAYER IDENTITY
    ========================================================== */

    /**
     * Resolve the current player, prompting with the identity
     * popup if none is stored yet.
     *
     * @returns {Promise<{playerId:string, nickname:string}>}
     */
    function ensurePlayer() {

        const stored = readStoredPlayer();

        if (stored) return Promise.resolve(stored);

        if (pendingPlayer) return pendingPlayer;

        pendingPlayer = showIdentityPopup().finally(() => {

            pendingPlayer = null;

        });

        return pendingPlayer;

    }

    /**
     * @returns {{playerId:string, nickname:string}|null}
     */
    function readStoredPlayer() {

        try {

            const raw = localStorage.getItem(STORAGE_KEY);

            if (!raw) return null;

            const parsed = JSON.parse(raw);

            if (parsed && parsed.playerId) return parsed;

        }

        catch (error) {

            // Ignore malformed storage, fall through to popup.

        }

        return null;

    }

    /**
     * @param {{playerId:string, nickname:string}} player
     */
    function storePlayer(player) {

        localStorage.setItem(STORAGE_KEY, JSON.stringify(player));

    }

    /**
     * Build and show the nickname/email popup. Resolves once
     * the player is registered (or recognized by email).
     *
     * @returns {Promise<{playerId:string, nickname:string}>}
     */
    function showIdentityPopup() {

        return new Promise((resolve) => {

            const overlay = document.createElement("div");

            overlay.className = "cca-popup-overlay";

            overlay.innerHTML = `
                <div class="cca-popup" role="dialog" aria-modal="true">
                    <h2>Coffee Club Arcade'e Hoş Geldin!</h2>
                    <p>Liderlik tablosunda görünmek için bir nickname seç.</p>
                    <form class="cca-popup-form">
                        <input type="text" class="cca-nickname" placeholder="Nickname" maxlength="20" required>
                        <input type="email" class="cca-email" placeholder="E-posta" autocomplete="email" required>
                        <button type="submit">Başla</button>
                    </form>
                    <p class="cca-popup-message hidden"></p>
                </div>
            `;

            document.body.appendChild(overlay);

            const form = overlay.querySelector(".cca-popup-form");

            const message = overlay.querySelector(".cca-popup-message");

            const submitButton = form.querySelector("button");

            form.addEventListener("submit", async (event) => {

                event.preventDefault();

                const nickname = overlay.querySelector(".cca-nickname").value.trim();

                const email = overlay.querySelector(".cca-email").value.trim();

                submitButton.disabled = true;

                message.classList.add("hidden");

                const result = await registerPlayer(nickname, email);

                if (!result.success) {

                    submitButton.disabled = false;

                    message.textContent = result.message;

                    message.classList.remove("hidden");

                    return;

                }

                const player = {

                    playerId: result.playerId,

                    nickname: result.nickname

                };

                storePlayer(player);

                overlay.remove();

                resolve(player);

            });

        });

    }

    /**
     * @param {string} nickname
     * @param {string} email
     * @returns {Promise<Object>}
     */
    async function registerPlayer(nickname, email) {

        const cfg = resolveConfig();

        if (!cfg) {

            return { success: false, message: "Bağlantı kurulamadı." };

        }

        const body = new URLSearchParams({

            action: "cca_register_player",

            nonce: cfg.nonce,

            nickname,

            email

        });

        try {

            const response = await fetch(cfg.ajaxUrl, {

                method: "POST",

                headers: { "Content-Type": "application/x-www-form-urlencoded" },

                body

            });

            const data = await response.json();

            if (!data.success) {

                return { success: false, message: data.data?.message || "Kayıt başarısız." };

            }

            return {

                success: true,

                playerId: data.data.playerId,

                nickname: data.data.nickname

            };

        }

        catch (error) {

            console.error("[CCA]", error);

            return { success: false, message: "Sunucuya ulaşılamadı." };

        }

    }

    /* ==========================================================
       SCORE SUBMISSION
    ========================================================== */

    /**
     * @param {Object} payload
     * @param {string} payload.gameSlug
     * @param {"win"|"lose"} payload.result
     * @param {number} payload.score
     * @param {number} [payload.moves]
     * @param {number} [payload.timeLeft]
     * @param {number} [payload.gameDuration]
     * @returns {Promise<{success:boolean, pointsAwarded?:number, totalPoints?:number, message?:string}>}
     */
    async function submitScore(payload) {

        const cfg = resolveConfig();

        if (!cfg) {

            return { success: false, message: "Bağlantı kurulamadı." };

        }

        const player = await ensurePlayer();

        const body = new URLSearchParams({

            action: "cca_submit_score",

            nonce: cfg.nonce,

            player_id: player.playerId,

            game_slug: payload.gameSlug,

            result: payload.result,

            score: String(payload.score ?? 0),

            moves: String(payload.moves ?? 0),

            time_left: String(payload.timeLeft ?? 0),

            game_duration: String(payload.gameDuration ?? 0),

            fingerprint: getFingerprint()

        });

        try {

            const response = await fetch(cfg.ajaxUrl, {

                method: "POST",

                headers: { "Content-Type": "application/x-www-form-urlencoded" },

                body

            });

            const data = await response.json();

            if (!data.success) {

                return { success: false, message: data.data?.message || "Skor gönderilemedi." };

            }

            return {

                success: true,

                pointsAwarded: data.data.pointsAwarded,

                totalPoints: data.data.totalPoints

            };

        }

        catch (error) {

            console.error("[CCA]", error);

            return { success: false, message: "Sunucuya ulaşılamadı." };

        }

    }

    /* ==========================================================
       FINGERPRINT
       Lightweight device signature — not meant to be
       forgery-proof, just enough to correlate repeat
       attempts. The server hashes it again before storing.
    ========================================================== */

    function getFingerprint() {

        const cached = localStorage.getItem(FINGERPRINT_KEY);

        if (cached) return cached;

        const raw = [

            navigator.userAgent,

            screen.width + "x" + screen.height,

            Intl.DateTimeFormat().resolvedOptions().timeZone,

            navigator.language

        ].join("|");

        const fingerprint = fnv1aHash(raw);

        localStorage.setItem(FINGERPRINT_KEY, fingerprint);

        return fingerprint;

    }

    /**
     * @param {string} str
     * @returns {string} Hex hash.
     */
    function fnv1aHash(str) {

        let hash = 0x811c9dc5;

        for (let i = 0; i < str.length; i++) {

            hash ^= str.charCodeAt(i);

            hash = Math.imul(hash, 0x01000193);

        }

        return (hash >>> 0).toString(16);

    }

    return Object.freeze({

        ensurePlayer,

        submitScore

    });

})();
