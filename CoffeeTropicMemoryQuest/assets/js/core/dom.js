/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * dom.js
 *
 * DOM Cache Manager
 * Caches all frequently used DOM elements.
 * ==========================================================
 */

"use strict";

const DOM = (() => {

    /**
     * Cached DOM elements.
     * @type {Object<string, HTMLElement>}
     */
    const elements = {};

    /**
     * Initialize DOM cache.
     */
    function init() {

        /* ==========================
           Loading
        ========================== */

        elements.loadingScreen =
            document.getElementById("loadingScreen");

        elements.loadingProgress =
            document.getElementById("loadingProgress");

        elements.loadingText =
            document.getElementById("loadingText");

        /* ==========================
           Menu
        ========================== */

        elements.mainMenu =
            document.getElementById("mainMenu");

        elements.playButton =
            document.getElementById("playButton");

        elements.settingsButton =
            document.getElementById("settingsButton");

        elements.bestScore =
            document.getElementById("bestScore");

        /* ==========================
           Game
        ========================== */

        elements.gameScreen =
            document.getElementById("gameScreen");

        elements.gameBoard =
            document.getElementById("gameBoard");

        /* ==========================
           HUD
        ========================== */

        elements.score =
            document.getElementById("score");

        elements.moves =
            document.getElementById("moves");

        elements.combo =
            document.getElementById("combo");

        elements.timer =
            document.getElementById("timer");

        elements.pauseButton =
            document.getElementById("pauseButton");

        /* ==========================
           Toast
        ========================== */

        elements.toastContainer =
            document.getElementById("toastContainer");

        /* ==========================
           Pause Popup
        ========================== */

        elements.pausePopup =
            document.getElementById("pausePopup");

        elements.resumeButton =
            document.getElementById("resumeButton");

        elements.restartButton =
            document.getElementById("restartButton");

        elements.pauseMenuButton =
            document.getElementById("pauseMenuButton");

        /* ==========================
           Settings Popup
        ========================== */

        elements.settingsPopup =
            document.getElementById("settingsPopup");

        elements.musicToggle =
            document.getElementById("musicToggle");

        elements.soundToggle =
            document.getElementById("soundToggle");

        elements.closeSettingsButton =
            document.getElementById("closeSettingsButton");

        /* ==========================
           Victory Popup
        ========================== */

        elements.victoryPopup =
            document.getElementById("victoryPopup");

        elements.victoryScore =
            document.getElementById("victoryScore");

        elements.victoryMoves =
            document.getElementById("victoryMoves");

        elements.victoryTime =
            document.getElementById("victoryTime");

        elements.playAgainButton =
            document.getElementById("playAgainButton");

        elements.victoryMenuButton =
            document.getElementById("victoryMenuButton");

        /* ==========================
           Reward / Coupon Box
        ========================== */

        elements.rewardBox =
            document.getElementById("rewardBox");

        elements.rewardIntro =
            document.getElementById("rewardIntro");

        elements.rewardForm =
            document.getElementById("rewardForm");

        elements.rewardEmail =
            document.getElementById("rewardEmail");

        elements.rewardSubmitButton =
            document.getElementById("rewardSubmitButton");

        elements.rewardMessage =
            document.getElementById("rewardMessage");

        elements.rewardCouponResult =
            document.getElementById("rewardCouponResult");

        elements.rewardCouponCode =
            document.getElementById("rewardCouponCode");

        /* ==========================
           Lose Popup
        ========================== */

        elements.losePopup =
            document.getElementById("losePopup");

        elements.retryButton =
            document.getElementById("retryButton");

        elements.loseMenuButton =
            document.getElementById("loseMenuButton");

        /* ==========================
           Lose Reward Box
        ========================== */

        elements.loseRewardBox =
            document.getElementById("loseRewardBox");

        elements.loseRewardIntro =
            document.getElementById("loseRewardIntro");

        elements.loseRewardForm =
            document.getElementById("loseRewardForm");

        elements.loseRewardEmail =
            document.getElementById("loseRewardEmail");

        elements.loseRewardSubmitButton =
            document.getElementById("loseRewardSubmitButton");

        elements.loseRewardMessage =
            document.getElementById("loseRewardMessage");

    }

    /**
     * Get cached element.
     *
     * @param {string} name
     * @returns {HTMLElement|null}
     */
    function get(name) {

        return elements[name] ?? null;

    }

    /**
     * Check if an element exists in the cache.
     *
     * @param {string} name
     * @returns {boolean}
     */
    function has(name) {

        return Object.hasOwn(elements, name);

    }

    /**
     * Returns a shallow copy of the cache.
     *
     * @returns {Object}
     */
    function getAll() {

        return { ...elements };

    }

    return Object.freeze({

        init,

        get,

        has,

        getAll

    });

})();