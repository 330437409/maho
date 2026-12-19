// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

const SysreportPopupForm = {
    async openDialog(url) {
        if (this.dialogWindow) {
            Windows.focus(this.dialogWindow);
            return;
        }
        const response = await mahoFetch(url, {
            method: 'GET',
        });
        const content = typeof response === 'string'
            ? response
            : (response?.content ?? response?.html ?? '');
        this.dialogWindow = Dialog.info(content, {
            title: Translator.translate('Generate system report'),
            className: 'maho-dialog sysreport-popup-form',
            width: 750,
            onClose: () => {
                this.dialogWindow = null;
            },
        });
    },

    closeDialog() {
        if (this.dialogWindow) {
            this.dialogWindow.close();
            this.dialogWindow = null;
        }
    },

    async submitForm(formId, redirectUrl) {
        const form = document.getElementById(formId);
        if (!form) {
            return;
        }
        const validator = new Validation(form);
        if (!validator.validate()) {
            return;
        }
        const formData = new FormData(form);
        this.closeDialog();
        try {
            await mahoFetch(form.action, {
                method: 'POST',
                body: formData,
            });
        } finally {
            window.location.href = redirectUrl;
        }
    },
};

function toggleGridFieldSet(element, containerId) {
    const container = document.getElementById(containerId);
    if (!container) {
        return;
    }
    const expanded = element.classList.toggle('expanded');
    container.style.display = expanded ? '' : 'none';
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.grid tr').forEach((item) => {
        item.addEventListener('click', () => {
            item.classList.toggle('selected-row');
        });
    });

    document.querySelectorAll('span.cell-value-flag-yes').forEach((item) => {
        item.parentElement?.classList.add('flag-yes');
    });
    document.querySelectorAll('span.cell-value-flag-no').forEach((item) => {
        item.parentElement?.classList.add('flag-no');
    });
    document.querySelectorAll('span.cell-value-flag-processing').forEach((item) => {
        item.parentElement?.classList.add('flag-processing');
    });

    document.querySelectorAll('.sysreport-fieldset .fieldset').forEach((item) => {
        item.style.display = 'none';
    });
});
