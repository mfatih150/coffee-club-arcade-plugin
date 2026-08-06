/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * rewards.js
 *
 * Rewards Manager
 *
 * Two systems can be active, controlled by the `instantCoupon`
 * URL param the WordPress shortcode passes in:
 *
 *   - Coffee Club Arcade (default): every win/lose submits a
 *     score to the shared leaderboard via CCA.submitScore().
 *     Coupons are no longer handed out per-win — the top 3 of
 *     each monthly season get one automatically.
 *
 *   - Legacy instant coupon (opt-in, off by default): the
 *     original per-win "claim your coupon now" form, talking
 *     directly to the CoffeeTropic Memory Quest Rewards plugin
 *     via WPAdapter. Left fully intact for sites that still
 *     want it — toggle it on in Coffee Club Arcade → Ayarlar.
 * ==========================================================
 */

"use strict";

const RewardsManager = (() => {

    let winSubmitting = false;

    let loseSubmitting = false;

    /**
     * Whether the legacy per-win instant coupon flow is enabled.
     *
     * @returns {boolean}
     */
    function instantCouponEnabled() {

        return new URLSearchParams(window.location.search).get("instantCoupon") === "1";

    }

    /**
     * Whether Coffee Club Arcade is reachable on this page.
     *
     * @returns {boolean}
     */
    function ccaEnabled() {

        return typeof CCA !== "undefined" && CCA.isAvailable();

    }

    function init() {

        Events.on("game:win", onWin);

        Events.on("game:lose", onLose);

        DOM.get("rewardForm")
            .addEventListener("submit", handleWinSubmit);

        DOM.get("loseRewardForm")
            .addEventListener("submit", handleLoseSubmit);

    }

    /* ==========================================================
       WIN
    ========================================================== */

    function onWin() {

        submitToArcade("win");

        if (instantCouponEnabled()) {

            resetWinBox();

        }

        else {

            hideLegacyWinBox();

        }

    }

    /**
     * Hide the legacy coupon-claim UI and show a simple
     * points-earned message instead.
     */
    function hideLegacyWinBox() {

        DOM.get("rewardForm").classList.add("hidden");

        DOM.get("rewardCouponResult").classList.add("hidden");

        showMessage(
            "rewardMessage",
            "Puanın liderlik tablosuna eklendi! Ay sonunda ilk 3'e kupon var 🏆",
            "info"
        );

        DOM.get("rewardIntro").classList.add("hidden");

    }

    function resetWinBox() {

        winSubmitting = false;

        DOM.get("rewardBox").classList.remove("hidden");

        DOM.get("rewardForm").reset();

        DOM.get("rewardForm").classList.remove("hidden");

        DOM.get("rewardIntro").classList.remove("hidden");

        DOM.get("rewardSubmitButton").disabled = false;

        hideMessage("rewardMessage");

        DOM.get("rewardCouponResult").classList.add("hidden");

    }

    async function handleWinSubmit(event) {

        event.preventDefault();

        if (winSubmitting) return;

        const email = DOM.get("rewardEmail").value.trim();

        if (!email) return;

        winSubmitting = true;

        DOM.get("rewardSubmitButton").disabled = true;

        showMessage("rewardMessage", "Kuponun hazırlanıyor...", "info");

        const result = await WPAdapter.submitResult({

            email,

            isWinner: true,

            score: State.get("score"),

            moves: State.get("moves"),

            timeLeft: State.get("timer")

        });

        winSubmitting = false;

        if (!result.success) {

            DOM.get("rewardSubmitButton").disabled = false;

            showMessage("rewardMessage", result.message || "Kupon alınamadı, lütfen tekrar dene.", "error");

            return;

        }

        hideMessage("rewardMessage");

        DOM.get("rewardForm").classList.add("hidden");

        DOM.get("rewardIntro").classList.add("hidden");

        DOM.get("rewardCouponCode").textContent = result.couponCode;

        DOM.get("rewardCouponResult").classList.remove("hidden");

    }

    /* ==========================================================
       LOSE
    ========================================================== */

    function onLose() {

        submitToArcade("lose");

        if (instantCouponEnabled()) {

            resetLoseBox();

        }

        else {

            DOM.get("loseRewardBox").classList.add("hidden");

        }

    }

    function resetLoseBox() {

        loseSubmitting = false;

        DOM.get("loseRewardBox").classList.remove("hidden");

        DOM.get("loseRewardForm").reset();

        DOM.get("loseRewardForm").classList.remove("hidden");

        DOM.get("loseRewardIntro").classList.remove("hidden");

        DOM.get("loseRewardSubmitButton").disabled = false;

        hideMessage("loseRewardMessage");

    }

    async function handleLoseSubmit(event) {

        event.preventDefault();

        if (loseSubmitting) return;

        const email = DOM.get("loseRewardEmail").value.trim();

        if (!email) return;

        loseSubmitting = true;

        DOM.get("loseRewardSubmitButton").disabled = true;

        showMessage("loseRewardMessage", "Gönderiliyor...", "info");

        const result = await WPAdapter.submitResult({

            email,

            isWinner: false,

            score: State.get("score"),

            moves: State.get("moves"),

            timeLeft: State.get("timer")

        });

        loseSubmitting = false;

        if (!result.success) {

            DOM.get("loseRewardSubmitButton").disabled = false;

            showMessage("loseRewardMessage", result.message || "Gönderilemedi, lütfen tekrar dene.", "error");

            return;

        }

        DOM.get("loseRewardForm").classList.add("hidden");

        DOM.get("loseRewardIntro").classList.add("hidden");

        showMessage("loseRewardMessage", "Teşekkürler, seninle iletişime geçeceğiz!", "info");

    }

    /* ==========================================================
       COFFEE CLUB ARCADE — shared leaderboard submission
    ========================================================== */

    /**
     * @param {"win"|"lose"} result
     */
    async function submitToArcade(result) {

        if (!ccaEnabled()) return;

        try {

            await CCA.submitScore({

                gameSlug: "memory_quest",

                result,

                score: State.get("score"),

                moves: State.get("moves"),

                timeLeft: State.get("timer"),

                gameDuration: CONFIG.GAME.START_TIME

            });

        }

        catch (error) {

            console.error("[RewardsManager]", error);

        }

    }

    /* ==========================================================
       SHARED HELPERS
    ========================================================== */

    function showMessage(elementName, text, type) {

        const message = DOM.get(elementName);

        message.textContent = text;

        message.classList.remove("hidden", "info", "error");

        message.classList.add(type);

    }

    function hideMessage(elementName) {

        const message = DOM.get(elementName);

        message.textContent = "";

        message.classList.add("hidden");

    }

    return Object.freeze({

        init

    });

})();
