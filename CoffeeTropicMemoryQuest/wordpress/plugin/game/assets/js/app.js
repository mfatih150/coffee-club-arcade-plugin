/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * app.js
 *
 * Application Entry Point
 * ==========================================================
 */

"use strict";

document.addEventListener("DOMContentLoaded", init);

/**
 * Application bootstrap.
 */
async function init() {

    try {

        initializeManagers();

        bindUIEvents();

        loadUserData();

        PopupManager.hideAll();

        await hideLoadingScreen();

        UIManager.showMenu();

    }

    catch (error) {

        console.error("[APP]", error);

    }

}

/**
 * Initialize all managers.
 */
function initializeManagers() {

    DOM.init();

    StorageManager.init();

    AudioManager.init();

    PopupManager.init();

    UIManager.init();

    GameManager.init();

    TimerManager.init();

    RewardsManager.init();

}

/**
 * Bind all UI events.
 */
function bindUIEvents() {

    bindGameButtons();

    bindMenuButtons();

    bindSettings();

}

/**
 * Game buttons.
 */
function bindGameButtons() {

    DOM.get("playButton")
        .addEventListener("click", () => withPlayer(GameManager.start));

    DOM.get("pauseButton")
        .addEventListener("click", GameManager.pause);

    DOM.get("resumeButton")
        .addEventListener("click", GameManager.resume);

    DOM.get("restartButton")
        .addEventListener("click", () => withPlayer(GameManager.restart));

    DOM.get("retryButton")
        .addEventListener("click", () => withPlayer(GameManager.restart));

    DOM.get("playAgainButton")
        .addEventListener("click", () => withPlayer(GameManager.restart));

}

/**
 * Run the given game-start function only after the player's
 * Coffee Club Arcade identity is known — shows the nickname/
 * email popup on the very first play, resolves instantly on
 * every play after that. A no-op when Coffee Club Arcade
 * Core isn't installed (standalone/dev mode).
 *
 * @param {Function} startFn
 */
async function withPlayer(startFn) {

    if (window.CCA_READY) {

        await window.CCA_READY;

    }

    if (typeof CCA !== "undefined" && CCA.isAvailable()) {

        await CCA.ensurePlayer();

    }

    startFn();

}

/**
 * Menu buttons.
 */
function bindMenuButtons() {

    DOM.get("settingsButton")
        .addEventListener("click", () => {

            PopupManager.show("settings");

        });

    DOM.get("closeSettingsButton")
        .addEventListener("click", () => {

            PopupManager.hide("settings");

        });

    DOM.get("pauseMenuButton")
        .addEventListener("click", goToMenu);

    DOM.get("victoryMenuButton")
        .addEventListener("click", goToMenu);

    DOM.get("loseMenuButton")
        .addEventListener("click", goToMenu);

}

/**
 * Settings.
 */
function bindSettings() {

    DOM.get("musicToggle")
        .addEventListener("change", onMusicChanged);

    DOM.get("soundToggle")
        .addEventListener("change", onSoundChanged);

}

/**
 * Music toggle.
 */
function onMusicChanged(event) {

    const settings = {

        ...StorageManager.loadSettings()

    };

    settings.music = event.target.checked;

    StorageManager.saveSettings(settings);

    if (settings.music) {

        AudioManager.playBackground();

    }

    else {

        AudioManager.stopBackground();

    }

}

/**
 * Sound toggle.
 */
function onSoundChanged(event) {

    const settings = {

        ...StorageManager.loadSettings()

    };

    settings.sound = event.target.checked;

    StorageManager.saveSettings(settings);

}

/**
 * Load saved user data.
 */
function loadUserData() {

    DOM.get("bestScore").textContent =
        StorageManager.getBestScore();

    const settings = StorageManager.loadSettings();

    DOM.get("musicToggle").checked =
        settings.music;

    DOM.get("soundToggle").checked =
        settings.sound;

}

/**
 * Return to main menu.
 */
function goToMenu() {

    PopupManager.hideAll();

    TimerManager.stop();

    AudioManager.stopAll();

    State.reset();

    UIManager.refresh();

    UIManager.showMenu();

}

/**
 * Hide loading screen.
 */
async function hideLoadingScreen() {

    const progress = DOM.get("loadingProgress");

    const loading = DOM.get("loadingScreen");

    for (let i = 0; i <= 100; i++) {

        progress.style.width = `${i}%`;

        await new Promise(resolve => setTimeout(resolve, 8));

    }

    loading.classList.add("hidden");

}