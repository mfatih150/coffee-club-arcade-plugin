/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * game.js
 *
 * Main Game Manager
 * ==========================================================
 */

"use strict";

const GameManager = (() => {

    function init() {

        registerEvents();

    }

    function registerEvents() {

        Events.on("card:selected", handleCardSelection);

        Events.on("timer:finished", lose);

    }

    /**
     * Start Game
     */
    async function start() {

        PopupManager.hideAll();

        TimerManager.stop();

        AudioManager.stopAll();

        State.reset();

        clearSelection();

        BoardManager.clear();

        await BoardManager.init();

        UIManager.refresh();

        UIManager.showGame();

        Events.emit("game:start");

    }

    /**
     * Restart
     */
    async function restart() {

        await start();

    }

    /**
     * Card Click
     */
    function handleCardSelection(card) {

        if (State.get("isBusy")) return;

        if (State.get("isPaused")) return;

        if (State.get("isGameOver")) return;

        if (card.classList.contains("matched")) return;

        if (card.classList.contains("disabled")) return;

        if (card === State.get("firstCard")) return;

        CardsManager.flip(card);

        if (!State.get("firstCard")) {

            State.set("firstCard", card);

            return;

        }

        State.set("secondCard", card);

        State.increment("moves");

        State.set("isBusy", true);

        evaluate();

    }

    /**
     * Compare
     */
    function evaluate() {

        const first = State.get("firstCard");

        const second = State.get("secondCard");

        if (CardsManager.isMatch(first, second)) {

            handleMatch();

        }

        else {

            handleMismatch();

        }

    }

    /**
     * Match
     */
    function handleMatch() {

        const first = State.get("firstCard");

        const second = State.get("secondCard");

        if (!first || !second) {

            clearSelection();

            return;

        }

        CardsManager.match(first);

        CardsManager.match(second);

        State.increment("matchedPairs");

        State.increment("combo");

        State.increment(

            "score",

            CONFIG.SCORE.MATCH +

            (State.get("combo") * CONFIG.SCORE.COMBO_MULTIPLIER)

        );

        clearSelection();

        checkVictory();

    }

    /**
     * Wrong Match
     */
    function handleMismatch() {

        const first = State.get("firstCard");

        const second = State.get("secondCard");

        State.set("combo", 0);

        setTimeout(() => {

            if (first) {

                CardsManager.unflip(first);

            }

            if (second) {

                CardsManager.unflip(second);

            }

            clearSelection();

        }, CONFIG.ANIMATION.MATCH);

    }

    /**
     * Victory
     */
    function checkVictory() {

        if (State.get("matchedPairs") !== CONFIG.GAME.TOTAL_PAIRS) {

            return;

        }

        TimerManager.stop();

        State.set("isVictory", true);

        State.set("isGameOver", true);

        if (State.get("moves") === CONFIG.GAME.TOTAL_PAIRS) {

            State.increment(

                "score",

                CONFIG.SCORE.PERFECT_BONUS

            );

        }

        Events.emit("game:win");

    }

    /**
     * Lose
     */
    function lose() {

        if (State.get("isGameOver")) {

            return;

        }

        TimerManager.stop();

        State.set("isGameOver", true);

        Events.emit("game:lose");

    }

    /**
     * Pause
     */
    function pause() {

        if (State.get("isPaused")) {

            return;

        }

        State.set("isPaused", true);

        Events.emit("game:pause");

    }

    /**
     * Resume
     */
    function resume() {

        if (!State.get("isPaused")) {

            return;

        }

        State.set("isPaused", false);

        Events.emit("game:resume");

    }

    /**
     * Clear Selection
     */
    function clearSelection() {

        State.set("firstCard", null);

        State.set("secondCard", null);

        State.set("isBusy", false);

    }

    return Object.freeze({

        init,

        start,

        restart,

        pause,

        resume,

        lose

    });

})();