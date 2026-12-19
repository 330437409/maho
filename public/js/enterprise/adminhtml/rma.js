// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

class AdminRma {
    constructor(data) {
        this.newRmaItemId = 0;
        this.loadAttributesUrl = false;
        this.loadBundleUrl = false;
        this.loadOrderId = false;
        this.loadSplitLineUrl = false;
        this.loadShippingMethodsUrl = false;
        this.loadPslUrl = false;
        this.deleteLineLabel = false;
        this.windowMask = document.getElementById('popup-window-mask');
        this.bundleArray = {};
        this.formId = false;
        this.shippingMethod = false;
        this.gridProducts = new Set();
        this.grid = false;
    }

    escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    appendPathParams(url, params) {
        const parsed = new URL(url, window.location.href);
        if (!parsed.pathname.endsWith('/')) {
            parsed.pathname += '/';
        }
        for (const [key, value] of Object.entries(params)) {
            parsed.pathname += `${encodeURIComponent(key)}/${encodeURIComponent(value)}/`;
        }
        return parsed.toString();
    }

    getRowIdByClick(event) {
        const target = event?.currentTarget ?? event?.target;
        const trElement = target?.closest ? target.closest('tr') : null;
        if (!trElement) {
            return false;
        }
        const form = trElement.closest('form');
        if (form) {
            this.formId = form.id;
        }
        const rowIdInput = trElement.querySelector('input.rowId');
        if (rowIdInput) {
            return rowIdInput.value;
        }
        if (trElement.id && trElement.id.startsWith('id_')) {
            return trElement.id.substring(3);
        }
        const orderItemInput = trElement.querySelector('input[name^="items["][name$="[order_item_id]"]');
        if (orderItemInput) {
            const match = orderItemInput.name.match(/^items\[([^\]]+)\]/);
            if (match) {
                return match[1];
            }
        }
        return false;
    }

    itemDetailsRowClick(event, forceDivId) {
        let itemId;
        if (forceDivId) {
            itemId = forceDivId;
        } else {
            itemId = this.getRowIdByClick(event);
        }
        if (!itemId) {
            return;
        }
        const divId = `itemDiv_${itemId}`;
        if (!document.getElementById(divId)) {
            this.getAjaxData(itemId);
        } else {
            this.showPopup(divId);
        }
    }

    itemReasonOtherRowClick(event) {
        const divId = 'rma_reason_container';
        const itemId = this.getRowIdByClick(event);
        const container = document.getElementById(divId);
        if (!container) {
            return;
        }
        const okButton = container.querySelector('button.ok_button');
        if (okButton) {
            okButton.addEventListener('click', () => {
                container.style.display = 'none';
                if (this.windowMask) {
                    this.windowMask.style.display = 'none';
                }
            });
        }
        const content = container.querySelector('#rma_reason_content');
        document.querySelectorAll('input[type="hidden"]').forEach((element) => {
            if (element.name === `items[${itemId}][reason_other]` && content) {
                content.innerHTML = this.escapeHtml(element.value);
            }
        });
        this.showPopup(divId);
    }

    getLoadAttributesLink(itemId, extraParams = {}) {
        return this.appendPathParams(this.loadAttributesUrl, { item_id: itemId, ...extraParams });
    }

    nameTransformation(element, itemId) {
        let arrayDivider = element.name.indexOf('[');
        if (arrayDivider === -1) {
            arrayDivider = element.name.length;
        }
        return `items[${itemId}][${element.name.slice(0, arrayDivider)}]${element.name.slice(arrayDivider)}`;
    }

    async getAjaxData(itemId, extraParams = {}) {
        const url = this.getLoadAttributesLink(itemId, extraParams);
        try {
            const response = await mahoFetch(url);
            const divId = `itemDiv_${itemId}`;
            this.addPopupDiv(response, divId, itemId);
            const div = document.getElementById(divId);
            if (div) {
                for (const element of div.querySelectorAll('input, select, textarea')) {
                    const tagName = element.tagName.toLowerCase();
                    if (tagName === 'input' && element.type === 'file') {
                        element.name = `${element.name}_${itemId}`;
                    } else {
                        element.name = this.nameTransformation(element, itemId);
                    }
                }
                this.addPopupDivButtonsBindings(divId);
                this.showPopup(divId);
            }
        } catch (error) {
            console.error(error);
        }
    }

    addPopupDiv(response, divId, itemId) {
        const hElement = document.getElementById(`h${itemId}`);
        const rowElement = document.getElementById(`id_${itemId}`);
        const parentTd = hElement
            ? hElement.closest('td')
            : rowElement?.lastElementChild;
        if (!parentTd) {
            return;
        }
        const div = document.createElement('div');
        div.id = divId;
        div.className = 'rma-popup';
        div.innerHTML = response;
        parentTd.insertBefore(div, parentTd.firstChild);
    }

    addPopupDivButtonsBindings(divId) {
        const div = document.getElementById(divId);
        if (!div) {
            return;
        }
        div.querySelector('button.ok_button')?.addEventListener('click', this.okButtonClick.bind(this, divId));
        div.querySelector('button.cancel_button')?.addEventListener('click', this.cancelButtonClick.bind(this));
    }

    okButtonClick(divId) {
        const itemId = divId.replace('itemDiv_', '');
        const hElement = document.getElementById(`h${itemId}`);
        const rowElement = document.getElementById(`id_${itemId}`);
        const parentTd = hElement ? hElement.closest('td') : rowElement?.lastElementChild;
        if (parentTd) {
            parentTd.querySelectorAll('.attrsValues').forEach((element) => element.remove());
        }
        this.hidePopups();
    }

    cancelButtonClick() {
        this.hidePopups();
    }

    showPopup(divId) {
        const div = document.getElementById(divId);
        if (!div) {
            return;
        }
        div.style.display = 'block';
        div.style.marginTop = `${-(div.offsetHeight / 2)}px`;
        const mask = document.getElementById('popup-window-mask');
        if (mask) {
            const body = document.getElementById('html-body') ?? document.body;
            mask.style.height = `${body.offsetHeight}px`;
            mask.style.display = 'block';
        }
    }

    hidePopups() {
        const container = document.getElementById('details_container');
        if (container) {
            for (const child of container.children) {
                child.style.display = 'none';
            }
        }
        document.querySelectorAll('.rma-popup').forEach((element) => {
            element.style.display = 'none';
        });
        const mask = document.getElementById('popup-window-mask');
        if (mask) {
            mask.style.display = 'none';
        }
    }

    async itemSplitLineRowClick(event) {
        const itemId = this.getRowIdByClick(event);
        if (!itemId) {
            return;
        }
        const divId = `grid_result_${itemId}`;
        if (document.getElementById(divId)) {
            this.splitLine(this, divId, itemId);
            return;
        }
        const url = this.appendPathParams(this.loadSplitLineUrl, { item_id: itemId });
        try {
            const response = await mahoFetch(url);
            const detailsContainer = document.getElementById('details_container');
            if (!detailsContainer) {
                return;
            }
            const div = document.createElement('div');
            div.id = divId;
            div.style.display = 'none';
            div.innerHTML = response;
            detailsContainer.insertBefore(div, detailsContainer.firstChild);
            div.querySelectorAll('input[type="file"]').forEach((file) => {
                file.name = `${file.name}_${itemId}`;
            });
            this.splitLine(this, divId, itemId);
        } catch (error) {
            console.error(error);
        }
    }

    async splitLine(obj, divId, itemId) {
        const tabContent = document.getElementById('rma_info_tabs_items_section_content')
            ?? document.getElementById('details_container')?.closest('form')
            ?? document;
        const hiddenForItem = tabContent.querySelector(`#h${itemId}`) ?? document.getElementById(`h${itemId}`);
        if (!hiddenForItem) {
            return false;
        }

        const timeSuffix = Date.now();
        const trSplit = hiddenForItem.closest('tr');
        if (!trSplit) {
            return false;
        }
        const trAdded = document.createElement('tr');
        trAdded.id = `new_tr_${timeSuffix}`;
        trAdded.className = trSplit.classList.contains('even') ? 'pointer' : 'pointer even';

        trSplit.id = `old_tr_${timeSuffix}`;

        const sourceRow = document.getElementById(divId)?.querySelector('tbody tr');
        if (!sourceRow) {
            return false;
        }
        const escapedHTML = sourceRow.innerHTML.replace(/<(\/?)script/g, '&lt;$1script');
        trSplit.innerHTML = escapedHTML;
        trAdded.innerHTML = escapedHTML;
        trSplit.after(trAdded);

        for (const element of trAdded.querySelectorAll('*')) {
            const tagName = element.tagName.toLowerCase();
            if (tagName === 'input' || tagName === 'select') {
                element.name = element.name.replace(`[${itemId}]`, `[${itemId}_${timeSuffix}]`);
                if (element.id === `h${itemId}`) {
                    element.id = `h${itemId}_${timeSuffix}`;
                }
                if (element.type !== 'hidden') {
                    element.value = '';
                }
            }
            if (tagName === 'a' && element.classList.contains('item_split_line')) {
                const deleteLink = document.createElement('a');
                deleteLink.href = '#';
                deleteLink.className = 'item_delete_line';
                deleteLink.textContent = obj.deleteLineLabel;
                element.replaceWith(deleteLink);
            }
        }

        const detailsDivId = `itemDiv_${itemId}`;
        const newDetailsDivId = `${detailsDivId}_${timeSuffix}`;
        if (!document.getElementById(detailsDivId)) {
            const url = this.getLoadAttributesLink(itemId);
            try {
                const response = await mahoFetch(url);
                this.addPopupDiv(response, detailsDivId, itemId);
                this.hidePopups();
                const detailsDiv = document.getElementById(detailsDivId);
                if (detailsDiv) {
                    for (const element of detailsDiv.querySelectorAll('input, select, textarea')) {
                        const tagName = element.tagName.toLowerCase();
                        if (!(tagName === 'input' && element.type === 'file')) {
                            element.name = this.nameTransformation(element, itemId);
                        }
                    }
                }
                this.copyDetailsData(detailsDivId, newDetailsDivId, itemId, timeSuffix);
                document.getElementById(detailsDivId)?.querySelectorAll('input[type="file"]').forEach((file) => {
                    file.name = `${file.name}_${itemId}`;
                });
                document.getElementById(newDetailsDivId)?.querySelectorAll('input[type="file"]').forEach((file) => {
                    file.name = `${file.name}_${itemId}_${timeSuffix}`;
                });
                this.addPopupDivButtonsBindings(detailsDivId);
                this.addPopupDivButtonsBindings(newDetailsDivId);
            } catch (error) {
                console.error(error);
            }
        } else {
            this.copyDetailsData(detailsDivId, newDetailsDivId, itemId, timeSuffix);
            document.getElementById(newDetailsDivId)?.querySelectorAll('input[type="file"]').forEach((file) => {
                file.name = `${file.name}_${itemId}_${timeSuffix}`;
            });
        }

        trSplit.querySelector('a.item_details')?.addEventListener('click', (event) => {
            event.preventDefault();
            this.itemDetailsRowClick(event);
        });
        trSplit.querySelector('a.item_split_line')?.addEventListener('click', (event) => {
            event.preventDefault();
            this.itemSplitLineRowClick(event);
        });
        trAdded.querySelector('a.item_details')?.addEventListener('click', (event) => {
            event.preventDefault();
            if (document.getElementById(newDetailsDivId)) {
                this.showPopup(newDetailsDivId);
            } else {
                this.itemDetailsRowClick(event);
            }
        });
        trAdded.querySelector('a.item_delete_line')?.addEventListener('click', (event) => {
            event.preventDefault();
            this.deleteRowById(trAdded.id, newDetailsDivId);
        });

        document.querySelectorAll('select.reason').forEach((elem) => {
            if (elem.name === `items[${itemId}][reason]`
                || elem.name === `items[${itemId}_${timeSuffix}][reason]`
            ) {
                this.showOtherOption(elem);
                elem.addEventListener('change', this.showOtherOption.bind(this, elem));
            }
        });
    }

    copyDetailsData(detailsDivId, newDetailsDivId, itemId, timeSuffix) {
        const hElement = document.getElementById(`h${itemId}`);
        const rowElement = document.getElementById(`id_${itemId}_${timeSuffix}`);
        const parentTd = hElement
            ? document.getElementById(`h${itemId}_${timeSuffix}`)?.closest('td')
            : rowElement?.lastElementChild;
        const sourceDiv = document.getElementById(detailsDivId);
        if (!parentTd || !sourceDiv) {
            return;
        }
        const newDiv = document.createElement('div');
        newDiv.id = newDetailsDivId;
        newDiv.className = sourceDiv.className;
        newDiv.innerHTML = sourceDiv.innerHTML;
        parentTd.insertBefore(newDiv, parentTd.firstChild);

        for (const element of newDiv.querySelectorAll('input, select')) {
            element.name = element.name.replace(`[${itemId}]`, `[${itemId}_${timeSuffix}]`);
            if (element.type !== 'hidden') {
                element.value = '';
            }
        }

        this.addPopupDivButtonsBindings(detailsDivId);
        this.addPopupDivButtonsBindings(newDetailsDivId);
        this.okButtonClick(newDetailsDivId);
    }

    deleteRowById(rowId, divId) {
        document.getElementById(rowId)?.remove();
        if (divId) {
            document.getElementById(divId)?.remove();
        }
    }

    setLoadAttributesUrl(url) {
        this.loadAttributesUrl = url;
    }

    setLoadBundleUrl(url) {
        this.loadBundleUrl = url;
    }

    setLoadSplitLineUrl(url) {
        this.loadSplitLineUrl = url;
    }

    setDeleteLineLabel(label) {
        this.deleteLineLabel = label;
    }

    setLoadOrderId(id) {
        this.loadOrderId = id;
    }

    addProduct() {
        this.gridProducts = new Set();
        if (this.grid) {
            this.grid.reloadParams = { 'products[]': [] };
        }
        document.getElementById('rma-items-block')?.style.setProperty('display', 'none');
        document.getElementById('select-order-items-block')?.style.setProperty('display', '');
    }

    addSelectedProduct() {
        this.doAddSelectedProduct();
    }

    doAddSelectedProduct() {
        const items = document.querySelectorAll('#order_items_grid_table .checkbox');
        const selectedItems = [];
        items.forEach((element) => {
            if (element.type === 'checkbox' && element.checked) {
                selectedItems.push(element);
            }
        });
        const tableRma = document.getElementById('rma_items_grid_table');
        if (!tableRma) {
            return;
        }
        let tableRmaBody = tableRma.querySelector('tbody.newRma');
        let className = true;
        if (!tableRmaBody) {
            tableRmaBody = tableRma.querySelector('tbody');
            if (tableRmaBody) {
                tableRmaBody.style.display = 'none';
            }
        } else {
            const lastRow = tableRmaBody.lastElementChild;
            className = lastRow ? !lastRow.classList.contains('even') : true;
        }
        if (selectedItems.length) {
            selectedItems.forEach((element) => {
                if (element.type === 'checkbox' && element.value) {
                    this.addOrderItemToRmaGrid(element, className);
                    className = !className;
                    element.checked = false;
                }
            });
        }

        document.getElementById('select-order-items-block')?.style.setProperty('display', 'none');
        document.getElementById('rma-items-block')?.style.setProperty('display', '');
    }

    addOrderItemToRmaGrid(idElement, className) {
        if (!idElement) {
            return false;
        }
        if (this.bundleArray[idElement.value] !== undefined) {
            const obj = this.bundleArray[idElement.value];
            for (const key in obj) {
                this.addOrderItemToGrid(obj[key], className);
            }
        } else {
            const orderItem = this.getOrderItem(idElement);
            this.addOrderItemToGrid(orderItem, className);
        }
    }

    addOrderItemToGrid(orderItem, className) {
        const fieldsProduct = [
            'product_name',
            'product_sku',
            'qty_ordered',
            'qty_requested',
            'reason',
            'condition',
            'resolution',
        ];
        const tableRma = document.getElementById('rma_items_grid_table');
        if (!tableRma) {
            return;
        }
        const newRmaItemId = this.newRmaItemId;

        let tbody = tableRma.querySelector('tbody.newRma');
        if (!tbody) {
            tbody = document.createElement('tbody');
            tbody.className = 'newRma';
        }

        const row = document.createElement('tr');
        row.id = `id_${newRmaItemId}`;
        row.className = className ? 'even' : 'odd';

        fieldsProduct.forEach((el) => {
            const column = document.createElement('td');
            let data;
            if (orderItem[el]) {
                data = document.createElement('span');
                data.textContent = orderItem[el];
            } else {
                const source = document.getElementById(`rma_properties_${el}`);
                if (!source) {
                    data = document.createTextNode('');
                } else {
                    data = source.cloneNode(true);
                    data.name = `items[${newRmaItemId}][${data.name}]`;
                    data.id = `${data.id}_${newRmaItemId}`;
                    data.classList.add('required-entry');
                }
            }
            column.appendChild(data);
            if (el === 'reason' && data instanceof Element && data.tagName.toLowerCase() === 'select') {
                data.addEventListener('change', this.reasonChanged.bind(this));
                const dataOther = document.getElementById('rma_properties_reason_other')?.cloneNode(true);
                if (dataOther) {
                    dataOther.name = `items[${newRmaItemId}][${dataOther.name}]`;
                    dataOther.style.display = 'none';
                    dataOther.disabled = true;
                    column.appendChild(dataOther);
                }
            }
            row.appendChild(column);
        });

        const column = document.createElement('td');
        const deleteLink = document.createElement('a');
        deleteLink.href = '#';
        deleteLink.addEventListener('click', this.deleteRow.bind(this));
        deleteLink.textContent = document.querySelector('label[for="rma_properties_delete_link"]')?.innerHTML ?? '';
        column.appendChild(deleteLink);
        column.insertAdjacentHTML('beforeend', '<span class="separator">|</span>');

        const detailsLink = document.createElement('a');
        detailsLink.href = '#';
        detailsLink.addEventListener('click', this.addDetails.bind(this));
        detailsLink.textContent = document.querySelector('label[for="rma_properties_add_details_link"]')?.innerHTML ?? '';
        column.appendChild(detailsLink);
        column.insertAdjacentHTML(
            'beforeend',
            `<input type="hidden" name="items[${newRmaItemId}][order_item_id]" value="${orderItem.item_id}"/>`,
        );
        row.appendChild(column);
        tbody.appendChild(row);
        tableRma.appendChild(tbody);
        this.newRmaItemId++;
    }

    addProductRowCallback(grid, event) {
        const trElement = event.target.closest('tr');
        if (!trElement) {
            return;
        }
        const isInput = event.target.tagName === 'INPUT';
        const checkbox = trElement.querySelector('input[type="checkbox"]');
        if (checkbox) {
            const checked = isInput ? checkbox.checked : !checkbox.checked;
            grid.setCheckboxChecked(checkbox, checked);
        }
        const link = trElement.querySelector('a.product_to_add');
        if (link && event.target === link) {
            this.showBundleItems(event);
        }
    }

    addProductCheckboxCheckCallback(grid, element, checked) {
        if (checked) {
            this.gridProducts.add(element.value);
        } else {
            this.gridProducts.delete(element.value);
        }
        grid.reloadParams = { 'products[]': Array.from(this.gridProducts) };
        this.grid = grid;
    }

    reasonChanged(event) {
        const select = event.target.closest('select') ?? event.target;
        if (!select) {
            return;
        }
        this.showOtherOption(select);
    }

    showOtherOption(element) {
        const inputEl = element.nextElementSibling?.matches('input[type="text"]')
            ? element.nextElementSibling
            : element.parentElement?.querySelector('input[type="text"]');
        if (!inputEl) {
            return;
        }
        if (element.value === 'other') {
            inputEl.disabled = false;
            inputEl.style.display = '';
        } else {
            inputEl.disabled = true;
            inputEl.style.display = 'none';
        }
    }

    getOrderItem(idElement) {
        const data = {};
        const rowOrder = idElement.closest('tr');
        if (!rowOrder) {
            return data;
        }
        const cells = rowOrder.querySelectorAll('td');
        data.item_id = idElement.value;
        data.product_name = cells[1]?.textContent?.trim() ?? '';
        data.product_sku = cells[2]?.textContent?.trim() ?? '';
        data.qty_ordered = cells[4]?.textContent?.trim() ?? '';
        return data;
    }

    deleteRow(event) {
        event.preventDefault();
        const anchor = event.currentTarget ?? event.target.closest('a');
        const row = anchor?.closest('tr');
        const tableRmaBody = row?.parentElement;
        row?.remove();
        this.bundleArray = {};
        if (tableRmaBody && !tableRmaBody.children.length) {
            tableRmaBody.remove();
            const tableRma = document.getElementById('rma_items_grid_table');
            const defaultBody = tableRma?.querySelector('tbody');
            if (defaultBody) {
                defaultBody.style.display = '';
            }
        }
    }

    addDetails(event) {
        event.preventDefault();
        const anchor = event.currentTarget ?? event.target.closest('a');
        const tr = anchor?.closest('tr');
        if (!tr) {
            return;
        }
        const itemId = tr.id.split('_')[1];
        const divId = `itemDiv_${itemId}`;
        if (!document.getElementById(divId)) {
            const orderItemInput = tr.querySelector(`input[name="items[${itemId}][order_item_id]"]`)
                ?? tr.querySelector('input[name$="[order_item_id]"]');
            const productId = orderItemInput?.value;
            this.getAjaxData(itemId, productId ? { product_id: productId } : {});
        } else {
            this.showPopup(divId);
        }
    }

    showBundleItems(event) {
        const trElement = event.target.closest('tr');
        if (!trElement) {
            return false;
        }
        const checkbox = trElement.querySelector('input[type="checkbox"]');
        const itemId = checkbox?.value;
        if (!itemId) {
            return false;
        }
        if (!checkbox.checked) {
            if (this.bundleArray[itemId]) {
                delete this.bundleArray[itemId];
            }
            return false;
        }
        const divId = `bundleDiv_${itemId}`;
        if (!document.getElementById(divId)) {
            this.getBundleAjaxData(itemId, this.loadOrderId);
        } else {
            this.showBundlePopup(divId);
        }
        return false;
    }

    async getBundleAjaxData(itemId, orderId) {
        const url = this.appendPathParams(this.loadBundleUrl, { item_id: itemId, order_id: orderId });
        try {
            const response = await mahoFetch(url);
            this.addBundlePopupDiv(response, itemId);
        } catch (error) {
            console.error(error);
        }
    }

    addBundlePopupDiv(response, itemId) {
        const divId = `bundleDiv_${itemId}`;
        const detailsContainer = document.getElementById('details_container');
        if (!detailsContainer) {
            return;
        }
        const div = document.createElement('div');
        div.id = divId;
        div.className = 'rma-popup';
        div.innerHTML = response;
        detailsContainer.insertBefore(div, detailsContainer.firstChild);

        document.getElementById(`rma_bundle_cancel_button_${itemId}`)?.addEventListener(
            'click',
            this.bundlePreviousStateReturns.bind(this, itemId),
        );
        document.getElementById(`rma_bundle_ok_button_${itemId}`)?.addEventListener(
            'click',
            this.bundleStoreState.bind(this, itemId),
        );
        document.getElementById(`all_items_${itemId}`)?.addEventListener(
            'click',
            this.checkAllItems.bind(this, itemId),
        );

        document.querySelectorAll(`.checkbox_rma_bundle_item_${itemId}`).forEach((cb) => {
            cb.addEventListener('click', this.checkIndividualItems.bind(this, itemId));
        });
        this.showPopup(divId);
    }

    showBundlePopup(divId) {
        const itemId = divId.split('_')[1];
        document.querySelectorAll(`.checkbox_rma_bundle_item_${itemId}`).forEach((checkbox) => {
            checkbox.checked = false;
        });
        if (this.bundleArray[itemId]) {
            const obj = this.bundleArray[itemId];
            for (const key in obj) {
                for (const k in obj[key]) {
                    const cb = obj[key];
                    if (k === 'item_id') {
                        const el = document.getElementById(`checkbox_rma_bundle_item_id_${itemId}_${cb[k]}`);
                        if (el) {
                            el.checked = true;
                        }
                    }
                }
            }
        }
        this.showPopup(divId);
    }

    bundleStoreState(itemId) {
        const parent = itemId;
        const ba = {};
        let i = 0;
        document.querySelectorAll(`.checkbox_rma_bundle_item_${itemId}`).forEach((checkbox) => {
            if (checkbox.checked) {
                const child = checkbox.value;
                ba[i] = {
                    item_id: child,
                    product_name: document.getElementById(`checkbox_rma_bundle_item_name_${parent}_${child}`)?.value ?? '',
                    product_sku: document.getElementById(`checkbox_rma_bundle_item_sku_${parent}_${child}`)?.value ?? '',
                    qty_ordered: document.getElementById(`checkbox_rma_bundle_item_qty_${parent}_${child}`)?.value ?? '',
                };
                i++;
            }
        });
        this.bundleArray[itemId] = ba;

        const gridCheckbox = document.querySelector(`input[value="${CSS.escape(itemId)}"]`);
        if (i > 0) {
            if (gridCheckbox) {
                gridCheckbox.checked = true;
            }
        } else {
            if (gridCheckbox) {
                gridCheckbox.checked = false;
            }
            delete this.bundleArray[itemId];
            if (gridCheckbox) {
                this.addProductCheckboxCheckCallback(this.grid, gridCheckbox, false);
            }
        }
        this.hidePopups();
    }

    bundlePreviousStateReturns(itemId) {
        const gridCheckbox = document.querySelector(`input[value="${CSS.escape(itemId)}"]`);
        if (this.bundleArray[itemId] !== undefined) {
            if (gridCheckbox) {
                gridCheckbox.checked = true;
            }
        } else {
            if (gridCheckbox) {
                gridCheckbox.checked = false;
                this.addProductCheckboxCheckCallback(this.grid, gridCheckbox, false);
            }
        }
        this.hidePopups();
    }

    checkAllItems(itemId) {
        document.querySelectorAll(`.checkbox_rma_bundle_item_${itemId}`).forEach((checkbox) => {
            checkbox.checked = true;
        });
    }

    checkIndividualItems(itemId) {
        const el = document.getElementById(`individual_items_${itemId}`);
        if (el) {
            el.checked = true;
        }
    }

    setLoadShippingMethodsUrl(url) {
        this.loadShippingMethodsUrl = url;
    }

    setLoadPslUrl(url) {
        this.loadPslUrl = url;
    }

    async showShippingMethods() {
        const url = this.loadShippingMethodsUrl;
        const parentDiv = document.getElementById('get-psl');
        const divId = 'get-shipping-method';
        if (!parentDiv) {
            return;
        }
        if (document.getElementById(divId)) {
            this.showPopup(divId);
            return;
        }
        try {
            const response = await mahoFetch(url);
            const div = document.createElement('div');
            div.id = divId;
            div.className = 'rma-popup';
            div.innerHTML = response;
            parentDiv.after(div);
            this.showPopup(divId);
            document.getElementById('get-shipping-method-cancel-button')?.addEventListener(
                'click',
                this.shippingMethodsCancelButton.bind(this),
            );
            document.getElementById('get-shipping-method-ok-button')?.addEventListener(
                'click',
                this.shippingMethodsCancelButton.bind(this),
            );
            document.querySelectorAll('input[id^="s_method_"]').forEach((element) => {
                element.addEventListener('click', this.showLabelPopup.bind(this, element.value));
            });
        } catch (error) {
            console.error(error);
        }
    }

    shippingMethodsCancelButton() {
        this.hidePopups();
    }

    async showLabelPopup(method) {
        this.hidePopups();
        const url = this.appendPathParams(this.loadPslUrl, { method });
        try {
            const response = await mahoFetch(url);
            const container = document.getElementById('get-psl');
            if (container) {
                container.innerHTML = response;
            }
            this.showWindow(method);
        } catch (error) {
            console.error(error);
        }
    }

    cancelPack() {
        packaging.cancelPackaging();
        this.showShippingMethods();
    }

    async showWindow(method) {
        const url = this.appendPathParams(this.loadPslUrl, { method, data: 1 });
        try {
            let response = await mahoFetch(url);
            if (typeof response === 'string') {
                response = JSON.parse(response);
            }
            globalThis.packaging = new Packaging(response);
            packaging.showWindow();

            const methodData = document.getElementById(`h_method_${method}`)?.textContent?.trim();
            if (methodData) {
                this.shippingMethod = JSON.parse(methodData);
            }
            if (!this.shippingMethod) {
                return;
            }
            packaging.paramsCreateLabelRequest.code = this.shippingMethod.Code;
            packaging.paramsCreateLabelRequest.carrier_title = this.shippingMethod.CarrierTitle;
            packaging.paramsCreateLabelRequest.method_title = this.shippingMethod.MethodTitle;
            packaging.paramsCreateLabelRequest.price = this.shippingMethod.PriceOriginal;

            packaging.setConfirmPackagingCallback(() => {
                return packaging.sendCreateLabelRequest();
            });
            packaging.setLabelCreatedCallback(() => {
                setLocation(packaging.thisPage);
            });

            const infoContainer = document.getElementById('shipping_information');
            if (infoContainer) {
                infoContainer.innerHTML = packaging.shippingInformation ?? '';
            }
            const carrierTitle = document.getElementById('get-shipping-method-carrier-title');
            const methodTitle = document.getElementById('get-shipping-method-method-title');
            const shippingPrice = document.getElementById('get-shipping-method-shipping-price');
            if (carrierTitle) {
                carrierTitle.textContent = this.shippingMethod.CarrierTitle;
            }
            if (methodTitle) {
                methodTitle.textContent = this.shippingMethod.MethodTitle;
            }
            if (shippingPrice) {
                shippingPrice.textContent = this.shippingMethod.Price;
            }
            const changeMethodLink = document.getElementById('get-shipping-method-show-shipping-methods');
            if (changeMethodLink) {
                changeMethodLink.addEventListener('click', this.cancelPack.bind(this));
            }
        } catch (error) {
            console.error(error);
        }
    }
}
