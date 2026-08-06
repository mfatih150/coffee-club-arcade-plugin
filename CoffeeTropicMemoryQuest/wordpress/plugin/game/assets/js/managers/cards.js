/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * cards.js
 *
 * Card Manager
 * Responsible only for card creation and card state changes.
 * ==========================================================
 */

"use strict";

const CardsManager = (() => {

    /**
     * Create a card element.
     *
     * @param {Object} cardData
     * @param {number} index
     * @returns {HTMLElement}
     */
    function createCard(cardData, index) {

        const card = document.createElement("article");

        card.className = "card";

        card.dataset.id = cardData.id;
        card.dataset.name = cardData.name;
        card.dataset.image = cardData.image;
        card.dataset.index = index;
        card.dataset.uid = cardData.uid ?? index;

        card.innerHTML = `
            <div class="card-inner">

                <div class="card-face card-back">

                    <img
                        src="${CONFIG.IMAGES.CARD_BACK}"
                        alt=""
                        draggable="false"
                        aria-hidden="true">

                </div>

                <div class="card-face card-front">

                    <img
                        src="${cardData.image}"
                        alt="${cardData.name}"
                        draggable="false">

                </div>

            </div>
        `;

        card.addEventListener("click", () => {

            if (

                card.classList.contains("disabled") ||
                card.classList.contains("locked") ||
                card.classList.contains("matched") ||
                card.classList.contains("flipped") ||
                State.get("isBusy") ||
                State.get("isPaused") ||
                State.get("isGameOver")

            ) {

                return;

            }

            Events.emit("button:click");

            Events.emit("card:selected", card);

        });

        return card;

    }

    /**
     * Flip card.
     *
     * @param {HTMLElement} card
     */
    function flip(card) {

        if (!card) return;

        card.classList.add("flipped");

    }

    /**
     * Unflip card.
     *
     * @param {HTMLElement} card
     */
    function unflip(card) {

        if (!card) return;

        card.classList.remove("flipped");

    }

    /**
     * Mark card as matched.
     *
     * @param {HTMLElement} card
     */
    function match(card) {

        if (!card) return;

        card.classList.add("matched");

        disable(card);

        Events.emit("card:matched", card);

    }

    /**
     * Disable card.
     *
     * @param {HTMLElement} card
     */
    function disable(card) {

        if (!card) return;

        card.classList.add("disabled");

    }

    /**
     * Enable card.
     *
     * @param {HTMLElement} card
     */
    function enable(card) {

        if (!card) return;

        card.classList.remove("disabled");

    }

    /**
     * Lock every card.
     */
    function lockAll() {

        DOM.get("gameBoard")
            .querySelectorAll(".card")
            .forEach(card => {

                card.classList.add("locked");

            });

    }

    /**
     * Unlock every card.
     */
    function unlockAll() {

        DOM.get("gameBoard")
            .querySelectorAll(".card")
            .forEach(card => {

                card.classList.remove("locked");

            });

    }

    /**
     * Compare two cards.
     *
     * @param {HTMLElement} first
     * @param {HTMLElement} second
     * @returns {boolean}
     */
    function isMatch(first, second) {

        if (!first || !second) {

            return false;

        }

        return first.dataset.id === second.dataset.id;

    }

    /**
     * Get all cards.
     *
     * @returns {HTMLElement[]}
     */
    function getAll() {

        return [...DOM.get("gameBoard").children];

    }

    /**
     * Reset all cards.
     */
    function reset() {

        getAll().forEach(card => {

            card.classList.remove(

                "flipped",
                "matched",
                "disabled",
                "locked",
                "shake",
                "win"

            );

            card.removeAttribute("style");

            card.blur();

        });

    }

    return Object.freeze({

        createCard,

        flip,

        unflip,

        match,

        disable,

        enable,

        lockAll,

        unlockAll,

        isMatch,

        getAll,

        reset

    });

})();