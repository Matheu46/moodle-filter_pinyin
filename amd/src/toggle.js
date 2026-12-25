// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Interactive reader controls and touch-hover support for filter_pinyin.
 *
 * @module     filter_pinyin/toggle
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';

const SELECTORS = {
    RUBY: '[data-filter-pinyin="1"]',
    COLORED: '[data-filter-pinyin-colored="1"]',
    HOVER: '[data-filter-pinyin-hover="1"]',
    TOOLBAR: '[data-filter-pinyin-toolbar="1"]',
};

const STORAGE_KEYS = {
    SHOW_PINYIN: 'filter_pinyin_show_pinyin',
    SHOW_TONES: 'filter_pinyin_show_tones',
};

const STATE_CLASSES = {
    HIDE_RT: 'filter-pinyin-hide-rt',
    HIDE_TONES: 'filter-pinyin-hide-tones',
    REVEALED: 'is-revealed',
};

/**
 * Read a boolean preference from localStorage safely.
 *
 * @param {string} key Storage key.
 * @param {boolean} fallback Default value if unavailable.
 * @returns {boolean}
 */
const readPreference = (key, fallback) => {
    try {
        const stored = window.localStorage.getItem(key);
        if (stored === '0') {
            return false;
        }
        if (stored === '1') {
            return true;
        }
    } catch (e) {
        return fallback;
    }
    return fallback;
};

/**
 * Save a boolean preference to localStorage safely.
 *
 * @param {string} key Storage key.
 * @param {boolean} value Preference value.
 */
const writePreference = (key, value) => {
    try {
        window.localStorage.setItem(key, value ? '1' : '0');
    } catch (e) {
        // Ignore storage errors (e.g. private browsing restrictions).
    }
};

/**
 * Apply the current visibility preferences to the document root.
 *
 * @param {boolean} showPinyin Whether Pinyin annotations are visible.
 * @param {boolean} showTones Whether tone colors are visible.
 */
const applyState = (showPinyin, showTones) => {
    document.documentElement.classList.toggle(STATE_CLASSES.HIDE_RT, !showPinyin);
    document.documentElement.classList.toggle(STATE_CLASSES.HIDE_TONES, !showTones);
};

/**
 * Enable tap-to-reveal on hover-mode ruby elements for touch and keyboard users.
 */
const bindHoverReveal = () => {
    document.addEventListener('click', (event) => {
        const ruby = event.target.closest(SELECTORS.HOVER);
        if (!ruby) {
            return;
        }
        ruby.classList.toggle(STATE_CLASSES.REVEALED);
    });
};

/**
 * Create a toggle button element.
 *
 * @param {string} label Visible label.
 * @param {string} ariaLabel Accessible label.
 * @param {boolean} pressed Initial pressed state.
 * @param {Function} onToggle Click callback.
 * @returns {HTMLButtonElement}
 */
const createToggleButton = (label, ariaLabel, pressed, onToggle) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'filter-pinyin-toggle-btn';
    button.textContent = label;
    button.setAttribute('aria-label', ariaLabel);
    button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
    button.addEventListener('click', () => {
        const next = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', next ? 'true' : 'false');
        onToggle(next);
    });
    return button;
};

const VALID_POSITIONS = [
    'bottom-left',
    'bottom-right',
    'bottom-center',
    'top-left',
    'top-right',
];

/**
 * Render the floating reader toggle toolbar.
 *
 * @param {boolean} hasColored Whether the page contains tone-colored annotations.
 * @param {boolean} initialPinyin Initial Pinyin visibility.
 * @param {boolean} initialTones Initial tone color visibility.
 * @param {string} position Toolbar position class suffix.
 * @returns {Promise<void>}
 */
const renderToolbar = (hasColored, initialPinyin, initialTones, position) => {
    if (document.querySelector(SELECTORS.TOOLBAR)) {
        return Promise.resolve();
    }

    const safePosition = VALID_POSITIONS.includes(position) ? position : 'bottom-left';
    let showPinyin = initialPinyin;
    let showTones = initialTones;

    return getStrings([
        {key: 'toggletoolbar_aria', component: 'filter_pinyin'},
        {key: 'togglepinyin', component: 'filter_pinyin'},
        {key: 'togglepinyin_aria', component: 'filter_pinyin'},
        {key: 'toggletonecolors', component: 'filter_pinyin'},
        {key: 'toggletonecolors_aria', component: 'filter_pinyin'},
    ]).then(([toolbarAria, pinyinLabel, pinyinAria, tonesLabel, tonesAria]) => {
        if (document.querySelector(SELECTORS.TOOLBAR)) {
            return;
        }

        const toolbar = document.createElement('div');
        toolbar.className = `filter-pinyin-toolbar filter-pinyin-pos-${safePosition}`;
        toolbar.setAttribute('role', 'region');
        toolbar.setAttribute('aria-label', toolbarAria);
        toolbar.setAttribute('data-filter-pinyin-toolbar', '1');

        const pinyinButton = createToggleButton(pinyinLabel, pinyinAria, showPinyin, (next) => {
            showPinyin = next;
            writePreference(STORAGE_KEYS.SHOW_PINYIN, showPinyin);
            applyState(showPinyin, showTones);
        });
        toolbar.appendChild(pinyinButton);

        if (hasColored) {
            const tonesButton = createToggleButton(tonesLabel, tonesAria, showTones, (next) => {
                showTones = next;
                writePreference(STORAGE_KEYS.SHOW_TONES, showTones);
                applyState(showPinyin, showTones);
            });
            toolbar.appendChild(tonesButton);
        }

        document.body.appendChild(toolbar);
    }).catch(() => {
        // Silently ignore string loading errors so page rendering is never disrupted.
    });
};

/**
 * Initialize Pinyin reader controls if annotated Chinese text is present on the page.
 *
 * @param {boolean} showToggle Whether to display the floating reader toggle bar.
 * @param {string} position Corner or edge position for the floating toggle bar.
 */
export const init = (showToggle = true, position = 'bottom-left') => {
    if (!document.querySelector(SELECTORS.RUBY)) {
        return;
    }

    if (document.querySelector(SELECTORS.HOVER)) {
        bindHoverReveal();
    }

    if (!showToggle) {
        return;
    }

    const showPinyin = readPreference(STORAGE_KEYS.SHOW_PINYIN, true);
    const showTones = readPreference(STORAGE_KEYS.SHOW_TONES, true);
    applyState(showPinyin, showTones);

    const hasColored = Boolean(document.querySelector(SELECTORS.COLORED));
    renderToolbar(hasColored, showPinyin, showTones, position);
};
