// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

/**
 * Admin shopping cart management controller
 */
class AdminCheckout {
    constructor(data = {}) {
        this.initialize(data);
    }

    initialize(data = {}) {
        this.checkboxes = {};
        this.loadBaseUrl = false;
        this.gridProducts = new Map();
        this.quoteAddFields = {};
        this.sourceGrids = {};
        this.sourceNoClean = new Set();

        this.actionUrls = data.action_urls || {};
        this.messages = data.messages || {};
        this.customerId = data.customer_id || false;
        this.storeId = data.store_id || false;
        this.currencySymbol = data.currency_symbol || '';
        this.productPriceBase = {};
        this.loadingAreas = [];
    }

    getActionUrl(action) {
        return this.actionUrls[action];
    }

    getMessage(id) {
        return this.messages[id];
    }

    setLoadBaseUrl(url) {
        this.loadBaseUrl = url;
    }

    setCurrencySymbol(symbol) {
        this.currencySymbol = symbol;
    }

    onAjaxSuccess(response) {
        let result = response;
        if (typeof response === 'string') {
            try {
                result = JSON.parse(response);
            } catch (e) {
                result = response;
            }
        }
        if (result && typeof result === 'object') {
            if (result.error) {
                throw result;
            } else if (result.url) {
                setLocation(result.url);
            }
        }
        return result;
    }

    getContext(elementName) {
        if (!this.checkboxes[elementName]) {
            this.checkboxes[elementName] = {};
        }
        return this.checkboxes[elementName];
    }

    resetSource() {
        this.checkboxes = {};
        this.gridProducts.clear();
        document.querySelectorAll('#products_search_accordion input[type="checkbox"]').forEach((checkbox) => {
            if (checkbox.checked) {
                checkbox.checked = false;
                this.setCheckboxChecked(checkbox, false);
            }
        });
    }

    async reloadItems() {
        try {
            const response = await mahoFetch(this.getActionUrl('cart'), {
                method: 'POST',
                body: new URLSearchParams(this.prepareParams({})),
            });
            const html = this.onAjaxSuccess(response);
            if (typeof html === 'string') {
                const container = document.getElementById('checkout_items');
                if (container) {
                    updateElementHtmlAndExecuteScripts(container, html);
                }
            }
        } catch (e) {
            alert(e.error ? e.error : e.message);
        }
    }

    searchProducts() {
        if (typeof productsGrid !== 'undefined' && productsGrid) {
            productsGrid.reloadParams = {source: JSON.stringify(this.checkboxes)};
            productsGrid.doFilter();
        }
    }

    addToCart() {
        this.productGridAddSelected();
    }

    updateItems(auxiliaryParams) {
        this.itemsUpdate(auxiliaryParams);
    }

    cancelSearch() {
        this.resetSource();
        const search = document.getElementById('products_search');
        if (search && typeof toggleVis === 'function') {
            toggleVis(search, false);
        }
    }

    async applyCoupon(ccode) {
        if (ccode !== undefined && ccode !== null && String(ccode).trim() === '') {
            return;
        }
        const code = (ccode === undefined || ccode === null) ? '' : String(ccode);
        try {
            const response = await mahoFetch(this.getActionUrl('applyCoupon'), {
                method: 'POST',
                body: new URLSearchParams(this.prepareParams({code: code})),
                loaderArea: 'coupon_container',
            });
            const html = this.onAjaxSuccess(response);
            if (typeof html === 'string') {
                const container = document.getElementById('coupon_container');
                if (container) {
                    updateElementHtmlAndExecuteScripts(container, html);
                }
            }
            await this.reloadItems();
        } catch (e) {
            alert(e.error ? e.error : e.message);
        }
    }

    async reloadCoupon() {
        try {
            const response = await mahoFetch(this.getActionUrl('coupon'), {
                method: 'POST',
                body: new URLSearchParams(this.prepareParams({})),
                loaderArea: 'coupon_container',
            });
            const html = this.onAjaxSuccess(response);
            if (typeof html === 'string') {
                const container = document.getElementById('coupon_container');
                if (container) {
                    updateElementHtmlAndExecuteScripts(container, html);
                }
            }
        } catch (e) {
            alert(e.error ? e.error : e.message);
        }
    }

    /**
     * Left for compatibility of old grid callbacks.
     */
    gridRowClick(grid, event) {
        const trElement = event.target.closest('tr');
        const isInput = event.target.tagName.toLowerCase() === 'input';
        if (trElement) {
            const checkbox = trElement.querySelector('input');
            if (checkbox) {
                const checked = isInput ? checkbox.checked : !checkbox.checked;
                grid.setCheckboxChecked(checkbox, checked);
            }
        }
    }

    /**
     * Left for compatibility of old grid callbacks.
     */
    gridCheckboxCheck(grid, element, checked) {
        this.setCheckboxChecked(element, checked);
    }

    setCheckboxChecked(element, checked) {
        const context = this.getContext(element.name);
        if (checked) {
            let qty = 1;
            if (element.qty) {
                element.qty.disabled = false;
                if (!element.qty.value) {
                    element.qty.value = 1;
                }
                qty = element.qty.value;
            }
            context[element.value] = qty;
        } else {
            if (element.qty) {
                element.qty.disabled = true;
            }
            delete context[element.value];
        }
    }

    /**
     * Left for compatibility of old grid callbacks.
     */
    gridRowInit(grid, row) {
        const checkbox = row.querySelector('input[type="checkbox"]');
        if (!checkbox) {
            return;
        }
        const context = this.getContext(checkbox.name);
        let found = false;
        if (context && context[checkbox.value]) {
            checkbox.checked = true;
            found = true;
        }
        const qty = row.querySelector('.input-text');
        if (!qty) {
            return;
        }
        checkbox.qty = qty;
        qty.checkboxElement = checkbox;
        qty.disabled = true;
        if (found) {
            qty.disabled = false;
            qty.value = context[checkbox.value];
        }
        qty.addEventListener('keyup', this.qtyChanged.bind(this));
        qty.addEventListener('change', this.qtyChanged.bind(this));
    }

    qtyChanged(event) {
        const element = event.target;
        if (element && element.checkboxElement && element.checkboxElement.checked) {
            this.getContext(element.checkboxElement.name)[element.checkboxElement.value] = element.value;
        }
    }

    serializeData(container) {
        const containerEl = typeof container === 'string' ? document.getElementById(container) : container;
        const data = {};
        if (!containerEl) {
            return data;
        }
        containerEl.querySelectorAll('input, select, textarea').forEach((field) => {
            if (!field.name) {
                return;
            }
            if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
                return;
            }
            data[field.name] = field.value;
        });
        return data;
    }

    prepareParams(params) {
        params = params ? {...params} : {};
        if (!params.customer) {
            params.customer = this.customerId;
        }
        if (!params.store) {
            params.store = this.storeId;
        }
        if (!params.form_key) {
            params.form_key = typeof getFormKey === 'function'
                ? getFormKey()
                : (typeof FORM_KEY !== 'undefined' ? FORM_KEY : '');
        }
        return params;
    }

    addSourceGrid(info) {
        this.sourceGrids[info.htmlId] = info;
        this.saveDefaultQtysInSource(info.htmlId);
    }

    productConfigureSubmit(listType, area, fieldsPrepare, itemsFilter) {
        // prepare loading areas and build url
        this.loadingAreas = area;
        const block = Array.isArray(area) ? area.join(',') : area;
        const url = setRouteParams(this.loadBaseUrl, {block: block});

        // prepare additional fields
        fieldsPrepare = this.prepareParams(fieldsPrepare || {});
        fieldsPrepare.json = 1;

        // create fields
        const fields = [];
        for (const [name, value] of Object.entries(fieldsPrepare)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            fields.push(input);
        }
        if (Array.isArray(listType)) {
            const complexTypesInput = document.createElement('input');
            complexTypesInput.type = 'hidden';
            complexTypesInput.name = 'configure_complex_list_types';
            complexTypesInput.value = listType.join(',');
            fields.push(complexTypesInput);
        }
        productConfigure.addFields(fields);

        // filter items
        productConfigure.itemsFilter = {};
        if (itemsFilter) {
            if (itemsFilter instanceof Map) {
                for (const [type, ids] of itemsFilter.entries()) {
                    productConfigure.addItemsFilter(type, ids);
                }
            } else if (Array.isArray(itemsFilter)) {
                productConfigure.addItemsFilter(listType, itemsFilter);
            } else {
                for (const [type, ids] of Object.entries(itemsFilter)) {
                    productConfigure.addItemsFilter(type, ids);
                }
            }
        }

        // configure and run submitting
        let clearSources = false;
        if (Array.isArray(listType)) {
            clearSources = true;
            listType = productConfigure.addComplexListType(listType, url);
        } else {
            productConfigure.addListType(listType, {urlSubmit: url});
        }
        productConfigure.setOnLoadIFrameCallback(listType, (response) => {
            if (clearSources) {
                this.loadAreaResponseHandler(response);
                this.clearSources();
            } else {
                setLocation(window.location.href);
            }
        });

        productConfigure.submit(listType);
    }

    productGridAddSelected(additionalFields) {
        if (!additionalFields) {
            additionalFields = [];
        }
        if (typeof additionalFields === 'string') {
            additionalFields = [additionalFields];
        }
        // Scan through all grids and add checked products to submitted list types
        const sources = {};
        for (const sourceId in this.sourceGrids) {
            const table = document.getElementById(sourceId + '_table');
            if (!table) {
                continue;
            }

            let elements = table.querySelectorAll(
                'input[type=checkbox][name="' + sourceId + '"]:checked'
            );
            if (!elements.length) {
                // Try to get another type of inputs: maybe it's a dynamic table?
                elements = table.querySelectorAll('input[type=text][name="' + sourceId + '"]');
            }
            const items = [];
            elements.forEach((elem) => {
                if (!elem.value || (elem.value === 'on')) {
                    return;
                }
                const itemInfo = {id: elem.value};
                const tr = elem.closest('tr');
                if (tr) {
                    const qty = tr.querySelector('input[name=qty]');
                    if (qty) {
                        itemInfo.qty = qty.value;
                    }
                    for (const fieldName of additionalFields) {
                        const field = tr.querySelector('input[name="' + fieldName + '"]');
                        if (field) {
                            itemInfo[fieldName] = field.value;
                        }
                    }
                }
                items.push(itemInfo);
            });

            if (!items.length) {
                continue;
            }
            sources[sourceId] = items;
        }
        if (!Object.keys(sources).length) {
            const message = this.getMessage('chooseProducts');
            alert(typeof Translator !== 'undefined' ? Translator.translate(message) : message);
            return;
        }

        // Prepare additional fields and filtered items
        const fieldsPrepare = {};
        const itemsFilter = {};
        const listTypes = [];
        for (const [sourceId, items] of Object.entries(sources)) {
            const sourceGrid = this.sourceGrids[sourceId];
            const listType = sourceGrid.listType;
            const itemIds = [];
            for (const item of items) {
                itemIds.push(item.id);

                let paramKey = 'list[' + listType + '][item][' + item.id + '][qty]';
                fieldsPrepare[paramKey] = item.qty;
                for (const fieldName of additionalFields) {
                    paramKey = 'list[' + listType + '][item][' + item.id + '][' + fieldName + ']';
                    fieldsPrepare[paramKey] = item[fieldName] ? item[fieldName] : '';
                }

                if (!productConfigure.itemConfigured(listType, item.id)) {
                    paramKey = 'list[' + listType + '][item][' + item.id + '][_config_absent]';
                    fieldsPrepare[paramKey] = 1;
                }
            }
            itemsFilter[listType] = itemIds;
            listTypes.push(listType);
        }
        this.productConfigureSubmit(listTypes, ['items', 'errors'], fieldsPrepare, itemsFilter);
    }

    productGridRowClick(grid, event) {
        const trElement = event.target.closest('tr');
        if (!trElement) {
            return;
        }
        const qtyElement = trElement.querySelector('input[name="qty"]');
        const eventElement = event.target;
        const isInputCheckbox = eventElement.tagName === 'INPUT' && eventElement.type === 'checkbox';
        const isInputQty = eventElement.tagName === 'INPUT' && eventElement.name === 'qty';
        if (isInputQty) {
            return;
        }
        const checkbox = trElement.querySelector('input[type="checkbox"]');
        const confLink = trElement.querySelector('a');
        const priceCol = trElement.querySelector('.price');
        if (!checkbox) {
            return;
        }
        if (!confLink || confLink.hasAttribute('disabled')) {
            const checked = isInputCheckbox ? checkbox.checked : !checkbox.checked;
            grid.setCheckboxChecked(checkbox, checked);
            return;
        }
        if (isInputCheckbox && !checkbox.checked) {
            grid.setCheckboxChecked(checkbox, false);
            return;
        }
        if (!isInputCheckbox || checkbox.checked) {
            const listType = confLink.getAttribute('list_type');
            let itemId = confLink.getAttribute('item_id');
            if (!itemId) {
                itemId = confLink.getAttribute('product_id');
            }
            if (typeof this.productPriceBase[itemId] === 'undefined') {
                let priceBase = 0;
                if (priceCol) {
                    const matches = priceCol.innerHTML.match(/.*?([0-9.,]+)/);
                    if (matches && matches.length >= 1) {
                        priceBase = matches[1].replace(/,/g, '');
                    }
                }
                this.productPriceBase[itemId] = priceBase ? parseFloat(priceBase) : 0;
            }
            productConfigure.setConfirmCallback(listType, () => {
                const confirmedCurrentQty = productConfigure.getCurrentConfirmedQtyElement();
                if (qtyElement && confirmedCurrentQty && !isNaN(confirmedCurrentQty.value)) {
                    qtyElement.value = confirmedCurrentQty.value;
                }
                const productPrice = parseFloat(this._calcProductPrice() + this.productPriceBase[itemId]);
                if (priceCol) {
                    priceCol.innerHTML = this.currencySymbol + productPrice.toFixed(2);
                }
                grid.setCheckboxChecked(checkbox, true);
            });
            productConfigure.setCancelCallback(listType, () => {
                if (!productConfigure.itemConfigured(listType, itemId)) {
                    grid.setCheckboxChecked(checkbox, false);
                }
            });
            productConfigure.setShowWindowCallback(listType, () => {
                const formCurrentQty = productConfigure.getCurrentFormQtyElement();
                if (formCurrentQty && qtyElement && qtyElement.value !== '' && !isNaN(qtyElement.value)) {
                    let value = qtyElement.value;
                    if (value === '0') {
                        value = 1;
                    }
                    formCurrentQty.value = value;
                }
            });
            productConfigure.showItemConfiguration(listType, itemId);
        }
    }

    /**
     * Calc product price through its options
     */
    _calcProductPrice() {
        let productPrice = 0;
        const confirmedBlock = productConfigure.getCurrentConfirmedBlock();
        if (!confirmedBlock) {
            return 0;
        }
        const getPrice = (elm) => {
            let optQty = 1;
            if (elm.hasAttribute('qtyId')) {
                const qtyEl = document.getElementById(elm.getAttribute('qtyId'));
                if (!qtyEl || !qtyEl.value) {
                    return 0;
                }
                optQty = parseFloat(qtyEl.value);
            }
            if (elm.hasAttribute('price') && !elm.disabled) {
                return parseFloat(elm.getAttribute('price')) * optQty;
            }
            return 0;
        };
        confirmedBlock.querySelectorAll('input, select, textarea').forEach((elm) => {
            if (elm.type === 'select-one' || elm.type === 'select-multiple') {
                for (const option of elm.options) {
                    if (option.selected) {
                        productPrice += getPrice(option);
                    }
                }
            } else if (
                ((elm.type === 'checkbox' || elm.type === 'radio') && elm.checked)
                || (['file', 'text', 'textarea', 'hidden'].includes(elm.type) && elm.value)
            ) {
                productPrice += getPrice(elm);
            }
        });
        return productPrice;
    }

    productGridRowInit(grid, row) {
        const checkbox = row.querySelector('.checkbox') || row.querySelector('input[type="checkbox"]');
        const inputs = row.querySelectorAll('.input-text');
        if (checkbox && inputs.length > 0) {
            checkbox.inputElements = inputs;
            inputs.forEach((input) => {
                input.checkboxElement = checkbox;
                if (input.name === 'qty') {
                    checkbox.qty = input;
                }

                const product = this.gridProducts.get(checkbox.value);
                if (product) {
                    const defaultValue = product[input.name];
                    if (defaultValue !== undefined && defaultValue !== null) {
                        if (input.name === 'giftmessage') {
                            input.checked = true;
                        } else {
                            input.value = defaultValue;
                        }
                    }
                }

                input.disabled = !checkbox.checked || input.classList.contains('input-inactive');

                input.addEventListener('keyup', this.productGridRowInputChange.bind(this));
                input.addEventListener('change', this.productGridRowInputChange.bind(this));
            });
        }
    }

    productGridRowInputChange(event) {
        const element = event.target;
        if (element && element.checkboxElement && element.checkboxElement.checked) {
            const product = this.gridProducts.get(element.checkboxElement.value);
            if (element.name !== 'giftmessage' || element.checked) {
                if (product) {
                    product[element.name] = element.value;
                }
            } else if (element.name === 'giftmessage' && product && product[element.name]) {
                delete product[element.name];
            }
        }
    }

    productGridCheckboxCheck(grid, element, checked) {
        const context = this.getContext(element.name);
        if (checked) {
            if (element.inputElements) {
                const product = {};
                for (const input of element.inputElements) {
                    if (!input.classList.contains('input-inactive')) {
                        input.disabled = false;
                        if (input.name === 'qty' && !input.value) {
                            input.value = 1;
                        }
                    }
                    if (input.checked || input.name !== 'giftmessage') {
                        product[input.name] = input.value;
                    } else if (product[input.name]) {
                        delete product[input.name];
                    }
                }
                this.gridProducts.set(element.value, product);
                context[element.value] = product.qty || element.qty?.value || 1;
            } else {
                const qty = element.qty || element.closest('tr')?.querySelector('input[name="qty"]');
                context[element.value] = qty ? qty.value : 1;
            }
        } else {
            for (const input of element.inputElements ?? []) {
                input.disabled = true;
            }
            this.gridProducts.delete(element.value);
            delete context[element.value];
        }
        grid.reloadParams = {'products[]': Array.from(this.gridProducts.keys())};
    }

    loadAreaResponseHandler(response) {
        if (!response || typeof response !== 'object') {
            return;
        }
        if (response.error) {
            alert(response.message ?? response.error);
        }
        if (response.ajaxExpired && response.ajaxRedirect) {
            setLocation(response.ajaxRedirect);
        }
        if (!this.loadingAreas) {
            this.loadingAreas = [];
        }
        if (typeof this.loadingAreas === 'string') {
            this.loadingAreas = [this.loadingAreas];
        }
        if (!this.loadingAreas.includes('message')) {
            this.loadingAreas.push('message');
        }
        for (const id of this.loadingAreas) {
            const areaEl = document.getElementById(this.getAreaId(id));
            if (!areaEl) {
                continue;
            }
            if (id === 'message' || response[id] !== undefined) {
                updateElementHtmlAndExecuteScripts(areaEl, response[id] ? response[id] : '');
            }
        }
    }

    getAreaId(area) {
        return 'checkout_' + area;
    }

    itemsUpdate(auxiliaryParams) {
        const area = ['items'];
        // prepare additional fields
        const fieldsPrepare = {update_items: 1};
        const grid = document.getElementById('order-items_grid');
        if (grid) {
            grid.querySelectorAll('input, select, textarea').forEach((field) => {
                if (!field.name) {
                    return;
                }
                if (!field.disabled && (field.type !== 'checkbox' || field.checked)) {
                    fieldsPrepare[field.name] = field.value;
                }
            });
        }
        if (auxiliaryParams && typeof auxiliaryParams === 'object') {
            for (const [paramName, value] of Object.entries(auxiliaryParams)) {
                fieldsPrepare[paramName] = String(value);
            }
        }
        Object.assign(fieldsPrepare, this.quoteAddFields);
        this.productConfigureSubmit('checkoutItemsGrid', area, fieldsPrepare);
        this.quoteAddFields = {};
    }

    showQuoteItemConfiguration(itemId) {
        const listType = 'checkoutItemsGrid';
        const qtyElement = document.querySelector(
            '#order-items_grid input[name="item[' + itemId + '][qty]"]'
        );
        productConfigure.setConfirmCallback(listType, () => {
            const confirmedCurrentQty = productConfigure.getCurrentConfirmedQtyElement();
            if (qtyElement && confirmedCurrentQty && !isNaN(confirmedCurrentQty.value)) {
                qtyElement.value = confirmedCurrentQty.value;
            }
            this.quoteAddFields['item[' + itemId + '][configured]'] = 1;
        });

        productConfigure.setShowWindowCallback(listType, () => {
            const formCurrentQty = productConfigure.getCurrentFormQtyElement();
            if (formCurrentQty && qtyElement && !isNaN(qtyElement.value)) {
                formCurrentQty.value = qtyElement.value;
            }
        });

        if (typeof checkoutItemsGridcartControl !== 'undefined' && checkoutItemsGridcartControl.configureItem) {
            checkoutItemsGridcartControl.configureItem(itemId);
        } else {
            productConfigure.showItemConfiguration(listType, itemId);
        }
    }

    clearSources() {
        for (const sourceId in this.sourceGrids) {
            if (this.sourceNoClean.has(sourceId)) {
                continue;
            }
            const table = document.getElementById(sourceId + '_table');
            if (!table) {
                continue;
            }
            table.querySelectorAll('input[type=checkbox][name="' + sourceId + '"]').forEach((elem) => {
                elem.checked = false;
            });
            table.querySelectorAll('input[type=text][name=qty]').forEach((elem) => {
                elem.value = elem.defaultValue || '';
            });
        }
    }

    saveDefaultQtysInSource(sourceId) {
        const table = document.getElementById(sourceId + '_table');
        if (!table) {
            return;
        }
        table.querySelectorAll('input[type=text][name=qty]').forEach((elem) => {
            elem.defaultValue = elem.value;
        });
    }

    /**
     * Prevents grid inputs to be cleared after successful submission
     */
    addNoCleanSource(sourceId) {
        this.sourceNoClean.add(sourceId);
    }
}
