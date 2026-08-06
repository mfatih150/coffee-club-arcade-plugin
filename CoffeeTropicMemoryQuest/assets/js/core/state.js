/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * state.js
 *
 * Global Game State Manager
 * ==========================================================
 */

"use strict";

const State = (() => {

    /**
     * Default game state.
     */
    const defaults = Object.freeze({

        score: 0,

        moves: 0,

        combo: 0,

        timer: CONFIG.GAME.START_TIME,

        matchedPairs: 0,

        totalPairs: CONFIG.GAME.TOTAL_PAIRS,

        firstCard: null,

        secondCard: null,

        isBusy: false,

        isPaused: false,

        isGameOver: false,

        isVictory: false

    });

    /**
     * Current state.
     */
    let state = structuredClone(defaults);

    /**
     * Get value.
     */
    function get(key) {

        return state[key];

    }

    /**
     * Get all state.
     */
    function getAll() {

        return structuredClone(state);

    }

    /**
     * Set state value.
     */
    function set(key, value) {

        if (!(key in state)) {

            console.warn(`[State] Unknown key: ${key}`);

            return;

        }

        if (Object.is(state[key], value)) {

            return;

        }

        state[key] = value;

        Events.emit(`state:${key}`, value);

        Events.emit("state:change", {

            key,

            value

        });

    }

    /**
     * Increment numeric value.
     */
    function increment(key, amount = 1) {

        if (typeof state[key] !== "number") {

            console.warn(`[State] "${key}" is not numeric.`);

            return;

        }

        set(key, state[key] + amount);

    }

    /**
     * Decrement numeric value.
     */
    function decrement(key, amount = 1) {

        if (typeof state[key] !== "number") {

            console.warn(`[State] "${key}" is not numeric.`);

            return;

        }

        set(key, state[key] - amount);

    }

    /**
     * Reset game state.
     */
    function reset() {

        state = structuredClone(defaults);

        for (const [key, value] of Object.entries(state)) {

            Events.emit(`state:${key}`, value);

        }

        Events.emit("state:reset");

    }

    /**
     * Has key?
     */
    function has(key) {

        return key in state;

    }

    /**
     * Debug helper.
     */
    function debug() {

        console.table(state);

    }

    return Object.freeze({

        get,

        getAll,

        set,

        increment,

        decrement,

        reset,

        has,

        debug

    });

})();