// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

if (!window.Enterprise) {
    window.Enterprise = {};
}

if (!window.Enterprise.CatalogEvent) {
    window.Enterprise.CatalogEvent = {};
}

window.Enterprise.CatalogEvent.Ticker = class Ticker {
    constructor(container, seconds) {
        this.container = typeof container === 'string' ? document.getElementById(container) : container;
        this.seconds = Number(seconds);
        this.start = new Date();

        if (!this.container) {
            return;
        }

        this.interval = setInterval(() => this.applyTimer(), 1000);
        this.applyTimer();
    }

    getEstimate() {
        const now = new Date();
        const result = this.seconds - (now.getTime() - this.start.getTime()) / 1000;

        if (result < 0) {
            return 0;
        }

        return Math.round(result);
    }

    applyTimer() {
        if (!this.container) {
            return;
        }

        const seconds = this.getEstimate();
        const daySec = Math.floor(seconds / (3600 * 24)) * (3600 * 24);
        const hourSec = Math.floor(seconds / 3600) * 3600;
        const minuteSec = Math.floor(seconds / 60) * 60;

        this.updatePart('.days', this.formatNumber(Math.floor(daySec / (3600 * 24))));
        this.updatePart('.hour', this.formatNumber(Math.floor((hourSec - daySec) / 3600)));
        this.updatePart('.minute', this.formatNumber(Math.floor((minuteSec - hourSec) / 60)));
        this.updatePart('.second', this.formatNumber(seconds - minuteSec));

        const days = this.container.querySelector('.days');
        const second = this.container.querySelector('.second');
        const daysDelimiter = days ? days.nextElementSibling : null;
        const secondDelimiter = second ? second.previousElementSibling : null;

        if (daySec > 0) {
            this.toggleElement(secondDelimiter, false);
            this.toggleElement(second, false);
            this.toggleElement(days, true);
            this.toggleElement(daysDelimiter, true);
        } else {
            this.toggleElement(days, false);
            this.toggleElement(daysDelimiter, false);
            this.toggleElement(secondDelimiter, true);
            this.toggleElement(second, true);
        }
    }

    updatePart(selector, value) {
        const element = this.container.querySelector(selector);
        if (element) {
            element.textContent = value;
        }
    }

    toggleElement(element, visible) {
        if (!element) {
            return;
        }
        element.style.display = visible ? '' : 'none';
    }

    formatNumber(number) {
        if (number < 10) {
            return '0' + number.toString();
        }

        return number.toString();
    }
};
