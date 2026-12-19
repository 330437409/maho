// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

if (!window.Enterprise) {
    window.Enterprise = {};
}

if (!window.Enterprise.CatalogPermissions) {
    window.Enterprise.CatalogPermissions = {};
}

class EnterpriseCatalogPermissionsConfig {
    constructor() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.handleDomLoaded());
        } else {
            this.handleDomLoaded();
        }
    }

    handleDomLoaded() {
        document.querySelectorAll('.enterprise-grant-select').forEach((element) => {
            element.addEventListener('change', () => this.updateFields());
        });

        this.updateFields();
    }

    findNextRow(row, index = 0) {
        let count = 0;
        let sibling = row.nextElementSibling;
        while (sibling) {
            if (sibling.tagName === 'TR') {
                if (count === index) {
                    return sibling;
                }
                count++;
            }
            sibling = sibling.nextElementSibling;
        }
        return null;
    }

    updateFields() {
        document.querySelectorAll('.enterprise-grant-select').forEach((element) => {
            const row = element.closest('tr');
            if (!row) {
                return;
            }

            const nextRow = this.findNextRow(row);
            if (nextRow) {
                nextRow.style.display = parseInt(element.value, 10) !== 2 ? 'none' : '';
            }

            if (element.classList.contains('browsing-catagories')) {
                const nextNextRow = this.findNextRow(row, 1);
                if (nextNextRow) {
                    nextNextRow.style.display = parseInt(element.value, 10) === 1 ? 'none' : '';
                }
            }
        });
    }
}

window.Enterprise.CatalogPermissions.Config = EnterpriseCatalogPermissionsConfig;

new EnterpriseCatalogPermissionsConfig();
