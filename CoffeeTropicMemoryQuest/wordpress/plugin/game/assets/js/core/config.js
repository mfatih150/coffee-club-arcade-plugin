/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * config.js
 *
 * Global application configuration.
 * This object is read-only and contains all constant values
 * used throughout the game.
 * ==========================================================
 */

"use strict";

const CONFIG = Object.freeze({

    /* ======================================================
       GAME
    ====================================================== */

    GAME: Object.freeze({

        ROWS: 4,

        COLUMNS: 4,

        START_TIME: 45,

        MAX_COMBO: 999,

        get TOTAL_CARDS() {
            return this.ROWS * this.COLUMNS;
        },

        get TOTAL_PAIRS() {
            return this.TOTAL_CARDS / 2;
        }

    }),

    /* ======================================================
       SCORE
    ====================================================== */

    SCORE: Object.freeze({

        MATCH: 100,

        COMBO_MULTIPLIER: 25,

        PERFECT_BONUS: 500

    }),

    /* ======================================================
       ANIMATION
    ====================================================== */

    ANIMATION: Object.freeze({

        FLIP: 600,

        MATCH: 500,

        POPUP: 350,

        TOAST: 2000,

        SHAKE: 450

    }),

    /* ======================================================
       AUDIO
    ====================================================== */

    AUDIO: Object.freeze({

        MUSIC_VOLUME: 0.5,

        EFFECT_VOLUME: 1

    }),

    /* ======================================================
       STORAGE
    ====================================================== */

    STORAGE: Object.freeze({

        BEST_SCORE: "ctmq_best_score",

        SETTINGS: "ctmq_settings"

    }),

    /* ======================================================
       DEFAULT SETTINGS
    ====================================================== */

    DEFAULT_SETTINGS: Object.freeze({

        music: true,

        sound: true

    }),

    /* ======================================================
       DATA
    ====================================================== */

    DATA: Object.freeze({

        CARDS: "assets/data/cards.json",

        LEVELS: "assets/data/levels.json",

        ACHIEVEMENTS: "assets/data/achievements.json"

    }),

    /* ======================================================
       IMAGES
    ====================================================== */

    IMAGES: Object.freeze({

        CARD_BACK: "assets/images/cards/back.png",

        LOGO: "assets/images/ui/logo.png"

    }),

    /* ======================================================
       SOUNDS
    ====================================================== */

    SOUNDS: Object.freeze({

        BUTTON: "assets/audio/sfx/button.mp3",

        FLIP: "assets/audio/sfx/flip.mp3",

        MATCH: "assets/audio/sfx/match.mp3",

        WIN: "assets/audio/sfx/win.mp3",

        BACKGROUND: "assets/audio/music/background.mp3"

    })
});