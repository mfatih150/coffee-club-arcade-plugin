/**
 * ==========================================================
 * CoffeeTropic Memory Quest
 * events.js
 *
 * Global Event Bus
 * Publish / Subscribe system.
 * ==========================================================
 */

"use strict";

const Events = (() => {

    /**
     * Registered listeners.
     * @type {Map<string, Set<Function>>}
     */
    const listeners = new Map();

    /**
     * Subscribe to an event.
     *
     * @param {string} eventName
     * @param {Function} callback
     */
    function on(eventName, callback) {

        if (!listeners.has(eventName)) {

            listeners.set(eventName, new Set());

        }

        listeners
            .get(eventName)
            .add(callback);

    }

    /**
     * Remove a listener.
     *
     * @param {string} eventName
     * @param {Function} callback
     */
    function off(eventName, callback) {

        if (!listeners.has(eventName)) {

            return;

        }

        listeners
            .get(eventName)
            .delete(callback);

    }

    /**
     * Emit an event.
     *
     * @param {string} eventName
     * @param {*} payload
     */
    function emit(eventName, payload = null) {

        if (!listeners.has(eventName)) {

            return;

        }

        listeners
            .get(eventName)
            .forEach(callback => {

                try {

                    callback(payload);

                }

                catch (error) {

                    console.error(

                        `[Events] "${eventName}" failed:`,

                        error

                    );

                }

            });

    }

    /**
     * Remove every listener.
     */
    function clear() {

        listeners.clear();

    }

    /**
     * Listener count for one event.
     *
     * @param {string} eventName
     * @returns {number}
     */
    function count(eventName) {

        return listeners.get(eventName)?.size ?? 0;

    }

    /**
     * Returns registered event names.
     *
     * @returns {string[]}
     */
    function names() {

        return [...listeners.keys()];

    }

    /**
     * Debug helper.
     */
    function debug() {

        console.table(

            [...listeners.entries()].map(

                ([name, callbacks]) => ({

                    event: name,

                    listeners: callbacks.size

                })

            )

        );

    }

    return Object.freeze({

        on,

        off,

        emit,

        clear,

        count,

        names,

        debug

    });

})();