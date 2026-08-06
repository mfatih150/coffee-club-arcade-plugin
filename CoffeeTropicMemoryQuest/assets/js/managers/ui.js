/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * ui.js
 *
 * User Interface Manager
 * ==========================================================
 */

"use strict";

const UIManager = (() => {

    /**
     * Initialize UI.
     */
    function init() {

        registerStateEvents();

        registerGameEvents();

        refresh();

    }

    /**
     * Register state listeners.
     */
    function registerStateEvents() {

        Events.on("state:score", updateScore);

        Events.on("state:moves", updateMoves);

        Events.on("state:combo", updateCombo);

        Events.on("state:timer", updateTimer);

        Events.on("storage:best-score", updateBestScore);

    }

    /**
     * Register game listeners.
     */
    function registerGameEvents() {

        Events.on("game:start", () => {

            showGame();

            refresh();

        });

        Events.on("game:win", updateVictoryPopup);

        Events.on("state:reset", refresh);

    }

    /**
     * Refresh HUD.
     */
    function refresh() {

        updateScore(State.get("score"));

        updateMoves(State.get("moves"));

        updateCombo(State.get("combo"));

        updateTimer(State.get("timer"));

    }

    /**
     * Update Score.
     */
    function updateScore(score) {

        const element = DOM.get("score");

        if (!element) return;

        element.textContent = score;

        element.classList.remove("updated");

        void element.offsetWidth;

        element.classList.add("updated");

    }

    /**
     * Update Moves.
     */
    function updateMoves(moves) {

        const element = DOM.get("moves");

        if (!element) return;

        element.textContent = moves;

    }

    /**
     * Update Combo.
     */
    function updateCombo(combo) {

        const element = DOM.get("combo");

        if (!element) return;

        element.textContent = combo;

        element.classList.toggle("active", combo > 1);

    }

    /**
     * Update Timer.
     */
    function updateTimer(time) {

        const element = DOM.get("timer");

        if (!element) return;

        element.textContent = time;

        element.classList.remove("warning", "danger");

        if (time <= 5) {

            element.classList.add("danger");

        }

        else if (time <= 10) {

            element.classList.add("warning");

        }

    }

    /**
     * Update Best Score.
     */
    function updateBestScore(score) {

        const element = DOM.get("bestScore");

        if (!element) return;

        element.textContent = score;

    }

    /**
     * Update Victory Popup.
     */
    function updateVictoryPopup() {

        DOM.get("victoryScore").textContent =
            State.get("score");

        DOM.get("victoryMoves").textContent =
            State.get("moves");

        DOM.get("victoryTime").textContent =
            State.get("timer");

    }

    /**
     * Show Main Menu.
     */
    function showMenu() {

        DOM.get("mainMenu").classList.remove("hidden");

        DOM.get("gameScreen").classList.add("hidden");

    }

    /**
     * Show Game Screen.
     */
    function showGame() {

        DOM.get("mainMenu").classList.add("hidden");

        DOM.get("gameScreen").classList.remove("hidden");

    }

    return Object.freeze({

        init,

        refresh,

        showMenu,

        showGame

    });

})();