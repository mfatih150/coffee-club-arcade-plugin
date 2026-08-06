/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * popup.js
 *
 * Popup Manager
 * ==========================================================
 */

"use strict";

const PopupManager = (() => {

    /**
     * Popup definitions.
     */
    const popups = Object.freeze({

        pause: "pausePopup",

        settings: "settingsPopup",

        victory: "victoryPopup",

        lose: "losePopup"

    });

    /**
     * Initialize.
     */
    function init() {

        registerEvents();

    }

    /**
     * Register game events.
     */
    function registerEvents() {

        Events.on("game:pause", () => show("pause"));

        Events.on("game:resume", () => hide("pause"));

        Events.on("game:win", () => show("victory"));

        Events.on("game:lose", () => show("lose"));

    }

    /**
     * Show popup.
     *
     * @param {string} name
     */
    function show(name) {

        const popup = get(name);

        if (!popup) {

            return;

        }

        hideAll();

        popup.classList.remove("hidden");

        popup.setAttribute("aria-hidden", "false");

    }

    /**
     * Hide popup.
     *
     * @param {string} name
     */
    function hide(name) {

        const popup = get(name);

        if (!popup) {

            return;

        }

        popup.classList.add("hidden");

        popup.setAttribute("aria-hidden", "true");

    }

    /**
     * Toggle popup.
     *
     * @param {string} name
     */
    function toggle(name) {

        if (isVisible(name)) {

            hide(name);

        }

        else {

            show(name);

        }

    }

    /**
     * Hide all popups.
     */
    function hideAll() {

        Object.keys(popups).forEach(hide);

    }

    /**
     * Get popup element.
     *
     * @param {string} name
     * @returns {HTMLElement|null}
     */
    function get(name) {

        const id = popups[name];

        if (!id) {

            console.warn(`[PopupManager] Unknown popup: ${name}`);

            return null;

        }

        return DOM.get(id);

    }

    /**
     * Check popup visibility.
     *
     * @param {string} name
     * @returns {boolean}
     */
    function isVisible(name) {

        const popup = get(name);

        if (!popup) {

            return false;

        }

        return !popup.classList.contains("hidden");

    }

    return Object.freeze({

        init,

        show,

        hide,

        toggle,

        hideAll,

        isVisible

    });

})();