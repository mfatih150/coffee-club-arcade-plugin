/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * timer.js
 *
 * Timer Manager
 * ==========================================================
 */

"use strict";

const TimerManager = (() => {

    /**
     * Active interval ID.
     *
     * @type {number|null}
     */
    let intervalId = null;

    /**
     * Initialize timer manager.
     */
    function init() {

        Events.on("game:start", start);
        Events.on("game:pause", pause);
        Events.on("game:resume", resume);
        Events.on("game:win", stop);
        Events.on("game:lose", stop);

    }

    /**
     * Start timer.
     */
    function start() {

        stop();

        // Güvenlik kontrolü
        if (State.get("isGameOver")) {
            return;
        }

        intervalId = setInterval(tick, 1000);

    }

    /**
     * Timer tick.
     */
    function tick() {

        if (State.get("isPaused")) {
            return;
        }

        if (State.get("isGameOver")) {
            stop();
            return;
        }

        State.decrement("timer");

        if (State.get("timer") <= 0) {

            State.set("timer", 0);

            stop();

            Events.emit("timer:finished");

        }

    }

    /**
     * Pause timer.
     */
    function pause() {

        stop();

    }

    /**
     * Resume timer.
     */
    function resume() {

        if (!State.get("isGameOver")) {
            start();
        }

    }

    /**
     * Stop timer.
     */
    function stop() {

        if (intervalId !== null) {

            clearInterval(intervalId);

            intervalId = null;

        }

    }

    /**
     * Returns true if timer is running.
     *
     * @returns {boolean}
     */
    function isRunning() {

        return intervalId !== null;

    }

    return Object.freeze({

        init,
        start,
        stop,
        pause,
        resume,
        isRunning

    });

})();