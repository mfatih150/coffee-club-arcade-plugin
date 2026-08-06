/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * audio.js
 *
 * Audio Manager
 * ==========================================================
 */

"use strict";

const AudioManager = (() => {

    /**
     * Loaded audio elements.
     * @type {Map<string, HTMLAudioElement>}
     */
    const sounds = new Map();

    /**
     * Initialize audio system.
     */
    function init() {

        load();

        registerEvents();

    }

    /**
     * Load all sounds.
     */
    function load() {

        Object.entries(CONFIG.SOUNDS).forEach(([key, path]) => {

            const audio = new Audio(path);

            audio.preload = "auto";

            if (key === "BACKGROUND") {

                audio.loop = true;
                audio.volume = CONFIG.AUDIO.MUSIC_VOLUME;

            }

            else {

                audio.volume = CONFIG.AUDIO.EFFECT_VOLUME;

            }

            sounds.set(key, audio);

        });

    }

    /**
     * Register events.
     */
    function registerEvents() {

        Events.on("card:selected", () => play("FLIP"));

        Events.on("card:matched", () => play("MATCH"));

        Events.on("button:click", () => play("BUTTON"));

        Events.on("game:start", playBackground);

        Events.on("game:pause", pauseBackground);

        Events.on("game:resume", resumeBackground);

        Events.on("game:win", () => {

            stopBackground();

            play("WIN");

        });

        Events.on("game:lose", stopBackground);

    }

    /**
     * Play sound effect.
     *
     * @param {string} name
     */
    function play(name) {

        const settings = StorageManager.loadSettings();

        if (!settings.sound) {

            return;

        }

        const audio = sounds.get(name);

        if (!audio) {

            return;

        }

        audio.pause();

        audio.currentTime = 0;

        const promise = audio.play();

        if (promise) {

            promise.catch(() => {});

        }

    }

    /**
     * Play background music.
     */
    function playBackground() {

        const settings = StorageManager.loadSettings();

        if (!settings.music) {

            return;

        }

        const music = sounds.get("BACKGROUND");

        if (!music) {

            return;

        }

        if (!music.paused) {

            return;

        }

        const promise = music.play();

        if (promise) {

            promise.catch(() => {});

        }

    }

    /**
     * Pause background music.
     */
    function pauseBackground() {

        const music = sounds.get("BACKGROUND");

        if (!music) {

            return;

        }

        music.pause();

    }

    /**
     * Resume background music.
     */
    function resumeBackground() {

        const settings = StorageManager.loadSettings();

        if (!settings.music) {

            return;

        }

        const music = sounds.get("BACKGROUND");

        if (!music) {

            return;

        }

        if (!music.paused) {

            return;

        }

        const promise = music.play();

        if (promise) {

            promise.catch(() => {});

        }

    }

    /**
     * Stop background music.
     */
    function stopBackground() {

        const music = sounds.get("BACKGROUND");

        if (!music) {

            return;

        }

        music.pause();

        music.currentTime = 0;

    }

    /**
     * Stop every sound.
     */
    function stopAll() {

        sounds.forEach(audio => {

            audio.pause();

            audio.currentTime = 0;

        });

    }

    /**
     * Music volume.
     *
     * @param {number} volume
     */
    function setMusicVolume(volume) {

        const music = sounds.get("BACKGROUND");

        if (!music) {

            return;

        }

        music.volume = Math.max(0, Math.min(1, volume));

    }

    /**
     * Effect volume.
     *
     * @param {number} volume
     */
    function setEffectsVolume(volume) {

        const value = Math.max(0, Math.min(1, volume));

        sounds.forEach((audio, key) => {

            if (key !== "BACKGROUND") {

                audio.volume = value;

            }

        });

    }

    /**
     * Get loaded sound.
     *
     * @param {string} name
     * @returns {HTMLAudioElement|null}
     */
    function get(name) {

        return sounds.get(name) ?? null;

    }

    return Object.freeze({

        init,

        play,

        playBackground,

        pauseBackground,

        resumeBackground,

        stopBackground,

        stopAll,

        setMusicVolume,

        setEffectsVolume,

        get

    });

})();