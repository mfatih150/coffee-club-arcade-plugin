/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * CONFIG.JS
 * ==========================================================
 */

const GAME_CONFIG = {

    /* ==========================================
       GAME
    ========================================== */

    rows: 4,

    columns: 4,

    totalPairs: 8,

    startTime: 45,

    maxCombo: 10,

    /* ==========================================
       SCORE
    ========================================== */

    score: {

        match: 100,

        comboBonus: 50,

        perfectGame: 500

    },

    /* ==========================================
       ANIMATION
    ========================================== */

    animation: {

        flip: 550,

        match: 700,

        popup: 350

    },

    /* ==========================================
       AUDIO
    ========================================== */

    audio: {

        musicVolume: 0.40,

        effectVolume: 0.80

    },

    /* ==========================================
       STORAGE
    ========================================== */

    storage: {

        bestScore: "ct_best_score",

        music: "ct_music",

        sound: "ct_sound"

    },

    /* ==========================================
       CARD TYPES
    ========================================== */

    cards: [

        {
            id: 1,
            name: "Espresso",
            image: "assets/images/cards/espresso.png"
        },

        {
            id: 2,
            name: "V60",
            image: "assets/images/cards/v60.png"
        },

        {
            id: 3,
            name: "Moka Pot",
            image: "assets/images/cards/mokapot.png"
        },

        {
            id: 4,
            name: "French Press",
            image: "assets/images/cards/frenchpress.png"
        },

        {
            id: 5,
            name: "Chemex",
            image: "assets/images/cards/chemex.png"
        },

        {
            id: 6,
            name: "Coffee Beans",
            image: "assets/images/cards/beans.png"
        },

        {
            id: 7,
            name: "Roastery",
            image: "assets/images/cards/roastery.png"
        },

        {
            id: 8,
            name: "CoffeeTropic Parrot",
            image: "assets/images/cards/parrot.png"
        }

    ]

};

/* ==========================================
   FREEZE CONFIG
========================================== */

Object.freeze(GAME_CONFIG);
Object.freeze(GAME_CONFIG.score);
Object.freeze(GAME_CONFIG.animation);
Object.freeze(GAME_CONFIG.audio);
Object.freeze(GAME_CONFIG.storage);
Object.freeze(GAME_CONFIG.cards);