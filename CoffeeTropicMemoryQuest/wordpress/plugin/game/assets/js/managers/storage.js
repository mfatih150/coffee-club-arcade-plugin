/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * storage.js
 *
 * Local Storage Manager
 * ==========================================================
 */

"use strict";

const StorageManager = (() => {

    /**
     * Check browser support.
     *
     * @returns {boolean}
     */
    function isAvailable() {

        try {

            const test = "__coffee_test__";

            localStorage.setItem(test, test);

            localStorage.removeItem(test);

            return true;

        }

        catch {

            return false;

        }

    }

    /**
     * Save value.
     *
     * @param {string} key
     * @param {*} value
     */
    function save(key, value) {

        if (!isAvailable()) {

            return false;

        }

        try {

            localStorage.setItem(

                key,

                JSON.stringify(value)

            );

            return true;

        }

        catch (error) {

            console.error("[Storage]", error);

            return false;

        }

    }

    /**
     * Load value.
     *
     * @param {string} key
     * @param {*} defaultValue
     * @returns {*}
     */
    function load(key, defaultValue = null) {

        if (!isAvailable()) {

            return structuredClone(defaultValue);

        }

        const value = localStorage.getItem(key);

        if (value === null) {

            return structuredClone(defaultValue);

        }

        try {

            return JSON.parse(value);

        }

        catch (error) {

            console.warn(`[Storage] Invalid JSON: ${key}`);

            return structuredClone(defaultValue);

        }

    }

    /**
     * Remove value.
     *
     * @param {string} key
     */
    function remove(key) {

        if (!isAvailable()) {

            return;

        }

        localStorage.removeItem(key);

    }

    /**
     * Clear game data.
     */
    function clearGameData() {

        remove(CONFIG.STORAGE.BEST_SCORE);

        remove(CONFIG.STORAGE.SETTINGS);

    }

    /**
     * Save best score.
     */
    function saveBestScore() {

        const current = State.get("score");

        const best = getBestScore();

        if (current <= best) {

            return;

        }

        save(

            CONFIG.STORAGE.BEST_SCORE,

            current

        );

        Events.emit(

            "storage:best-score",

            current

        );

    }

    /**
     * Get best score.
     *
     * @returns {number}
     */
    function getBestScore() {

        return Number(

            load(

                CONFIG.STORAGE.BEST_SCORE,

                0

            )

        ) || 0;

    }

    /**
     * Save settings.
     *
     * @param {Object} settings
     */
    function saveSettings(settings) {

        save(

            CONFIG.STORAGE.SETTINGS,

            {

                music: !!settings.music,

                sound: !!settings.sound

            }

        );

    }

    /**
     * Load settings.
     *
     * @returns {{music:boolean,sound:boolean}}
     */
    function loadSettings() {

        const settings = load(

            CONFIG.STORAGE.SETTINGS,

            CONFIG.DEFAULT_SETTINGS

        );

        return {

            music: settings?.music ?? true,

            sound: settings?.sound ?? true

        };

    }

    /**
     * Initialize listeners.
     */
    function init() {

        Events.on(

            "game:win",

            saveBestScore

        );

    }

    return Object.freeze({

        init,

        save,

        load,

        remove,

        clearGameData,

        saveBestScore,

        getBestScore,

        saveSettings,

        loadSettings,

        isAvailable

    });

})();