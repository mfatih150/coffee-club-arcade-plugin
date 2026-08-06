/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * board.js
 *
 * Game Board Manager
 * ==========================================================
 */

"use strict";

const BoardManager = (() => {

    /**
     * Loaded card definitions.
     * @type {Array}
     */
    let cards = [];

    /**
     * Load card data.
     *
     * @returns {Promise<Array>}
     */
    async function loadCards() {

        if (cards.length > 0) {

            return cards;

        }

        const response = await fetch(CONFIG.DATA.CARDS);

        if (!response.ok) {

            throw new Error("Unable to load card data.");

        }

        cards = await response.json();

        if (!Array.isArray(cards)) {

            throw new Error("Invalid cards.json format.");

        }

        if (cards.length < CONFIG.GAME.TOTAL_PAIRS) {

            throw new Error(
                `cards.json must contain at least ${CONFIG.GAME.TOTAL_PAIRS} different cards.`
            );

        }

        return cards;

    }

    /**
     * Create unique id.
     *
     * @returns {string}
     */
    function createUID() {

        if (window.crypto && crypto.randomUUID) {

            return crypto.randomUUID();

        }

        return `${Date.now()}-${Math.random()}`;

    }

    /**
     * Create game deck.
     *
     * @returns {Array}
     */
    function createDeck() {

        const source = [...cards];

        shuffle(source);

        const deck = source
            .slice(0, CONFIG.GAME.TOTAL_PAIRS)
            .flatMap(card => [

                {
                    ...card,
                    uid: createUID()
                },

                {
                    ...card,
                    uid: createUID()
                }

            ]);

        shuffle(deck);

        return deck;

    }

    /**
     * Shuffle array.
     *
     * @param {Array} array
     */
    function shuffle(array) {

        for (let i = array.length - 1; i > 0; i--) {

            const j = Math.floor(Math.random() * (i + 1));

            [array[i], array[j]] = [

                array[j],

                array[i]

            ];

        }

    }

    /**
     * Render board.
     */
    function render() {

        const board = DOM.get("gameBoard");

        board.replaceChildren();

        const deck = createDeck();

        deck.forEach((cardData, index) => {

            const card = CardsManager.createCard(

                cardData,

                index

            );

            board.appendChild(card);

        });

    }

    /**
     * Clear board.
     */
    function clear() {

        DOM.get("gameBoard").replaceChildren();

    }

    /**
     * Initialize board.
     */
    async function init() {

        clear();

        await loadCards();

        render();

    }

    return Object.freeze({

        init,

        render,

        clear,

        shuffle,

        loadCards

    });

})();