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
 * Filters of the catalogue listing that apply as soon as they change, without leaving the page.
 *
 * Without JavaScript the form works as it is, with its button. With it, the button is hidden and a change of a filter
 * (or a pause while typing in the search) loads the same address the form would open and puts its results in place of
 * the current ones: the page does not change, so the focus stays on the filter (WCAG 3.2.2). The address of the browser
 * follows the filters, and a live region reads the new number of results.
 *
 * The results are everything in the catalogue container after the filters (the number of results, the cards and the
 * links to the other pages), so themes that override the templates keep this as long as the container and the form
 * keep their class and role. The links of the form (Clear filters) are taken from the new page too.
 *
 * @module     local_slxdcatalogue/filters
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const CONTAINER = '.local-slxdcatalogue-catalogue';
const FORM = 'form[role="search"]';
const COUNT = '#local-slxdcatalogue-results';
const DELAY = 250;
const TYPING_DELAY = 400;

let container = null;
let form = null;
let status = null;
let timer = null;
let controller = null;
let current = '';

/**
 * The child of the container that holds the form: what comes after it are the results.
 *
 * @param {HTMLElement} root A catalogue container.
 * @returns {HTMLElement|null}
 */
const getFiltersElement = (root) => {
    const rootform = root.querySelector(FORM);
    let element = rootform;
    while (element && element.parentElement !== root) {
        element = element.parentElement;
    }
    return element;
};

/**
 * Address of the listing with the current filters: empty filters are left out, and the results start on page 1.
 *
 * @returns {string}
 */
const getUrl = () => {
    const url = new URL(form.action, window.location.href);
    for (const [name, value] of new FormData(form)) {
        if (value !== '') {
            url.searchParams.set(name, value);
        }
    }
    return url.toString();
};

/**
 * Puts the results of a page in place of the current ones.
 *
 * @param {Document} doc The page with the new results.
 * @returns {boolean} False if the page has no catalogue.
 */
const showResults = (doc) => {
    const newcontainer = doc.querySelector(CONTAINER);
    const newfilters = newcontainer && getFiltersElement(newcontainer);
    const filters = getFiltersElement(container);
    if (!newfilters || !filters) {
        return false;
    }
    while (filters.nextSibling) {
        filters.nextSibling.remove();
    }
    let node = newfilters.nextSibling;
    while (node) {
        const next = node.nextSibling;
        container.appendChild(document.adoptNode(node));
        node = next;
    }

    // The links of the form, such as Clear filters, depend on the filters.
    const newform = newcontainer.querySelector(FORM);
    const button = form.querySelector('[type="submit"]');
    form.querySelectorAll('a[href]').forEach((link) => link.remove());
    let after = button;
    newform.querySelectorAll('a[href]').forEach((link) => {
        const adopted = document.adoptNode(link);
        after.after(adopted);
        after = adopted;
    });

    document.title = doc.title;
    const count = container.querySelector(COUNT);
    status.textContent = count ? count.textContent.trim() : '';
    return true;
};

/**
 * Loads the results of an address. If anything goes wrong, the browser opens the address instead.
 *
 * @param {string} url
 * @param {boolean} push Whether to add the address to the history of the browser.
 */
const load = async(url, push) => {
    if (url === current) {
        return;
    }
    current = url;
    if (controller) {
        controller.abort();
    }
    controller = new AbortController();
    container.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {signal: controller.signal, credentials: 'same-origin'});
        if (!response.ok) {
            current = '';
            window.location.assign(url);
            return;
        }
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (!showResults(doc)) {
            window.location.assign(url);
            return;
        }
        if (push) {
            window.history.pushState({localSlxdcatalogue: true}, '', url);
        }
        container.removeAttribute('aria-busy');
    } catch (error) {
        if (error.name !== 'AbortError') {
            window.location.assign(url);
        }
    }
};

/**
 * Sets the filters from the address of the browser (after Back or Forward).
 */
const setFiltersFromUrl = () => {
    const params = new URL(window.location.href).searchParams;
    form.querySelectorAll('select[name]').forEach((select) => {
        select.value = params.get(select.name) ?? '';
        if (select.selectedIndex === -1) {
            select.value = '';
        }
    });
    form.querySelectorAll('input[name]').forEach((input) => {
        input.value = params.get(input.name) ?? '';
    });
};

/**
 * Starts the filters of the catalogue listing.
 */
export const init = () => {
    container = document.querySelector(CONTAINER);
    form = container && container.querySelector(FORM);
    if (!form || !getFiltersElement(container) || !window.fetch || !window.history.pushState) {
        return;
    }

    status = document.createElement('div');
    status.className = 'visually-hidden';
    status.setAttribute('role', 'status');
    // Before the form: what comes after the filters is replaced with each change.
    form.before(status);

    const button = form.querySelector('[type="submit"]');
    if (button) {
        button.classList.add('d-none');
    }

    current = getUrl();
    form.addEventListener('change', () => {
        // Some browsers change a closed select with each arrow key: wait for the last one.
        clearTimeout(timer);
        timer = setTimeout(() => load(getUrl(), true), DELAY);
    });
    // The search, while typing: after a pause, so that each key does not load a page.
    form.addEventListener('input', (event) => {
        if (event.target.matches('input[name]')) {
            clearTimeout(timer);
            timer = setTimeout(() => load(getUrl(), true), TYPING_DELAY);
        }
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        load(getUrl(), true);
    });
    window.addEventListener('popstate', () => {
        setFiltersFromUrl();
        load(window.location.href, false);
    });
};
