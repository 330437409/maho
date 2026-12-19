// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

/**
 * Add By SKU controller
 */
class AddBySku {
    constructor(order, data) {
        this.initialize(order, data);
    }

    initialize(order, data = {}) {
        if (!data) {
            data = {};
        }
        this.lastId = 0;
        this.configuredSkus = [];
        this.configurableItems = {};
        this.dataContainerId = data.dataContainerId;
        this.deleteButtonHtml = data.deleteButtonHtml;
        this.order = order;
        this.listType = data.listType;
        this.errorGridId = data.errorGridId;
        this.fileFieldName = data.fileFieldName;
        this.fileUploadUrl = data.fileUploadUrl;
        this.fileUploadedParamName = data.fileUploaded;
        this.errorSourceGrid = null;

        // Changing original productConfigure object for SKU items needs
        productConfigure.skuObject = this;
        const originConfiguredCheck = productConfigure.itemConfigured;
        productConfigure.itemConfigured = function(listType, itemId) {
            if (listType !== this.skuObject.listType) {
                return originConfiguredCheck.apply(this, [listType, itemId]);
            }
            const indexOfItemId = this.skuObject.configuredSkus.indexOf(itemId);
            if (indexOfItemId !== -1) {
                if (!originConfiguredCheck.apply(this, [listType, itemId])) {
                    this.skuObject.configuredSkus.splice(indexOfItemId, 1);
                    return false;
                }
                return true;
            }
            return false;
        };
        const originRequestConfiguration = productConfigure._requestItemConfiguration;
        productConfigure._requestItemConfiguration = function(listType, itemId) {
            if (listType === this.skuObject.listType) {
                itemId = this.skuObject.configurableItems[itemId];
            }
            return originRequestConfiguration.apply(this, [listType, itemId]);
        };

        // Bind keypress handling on existing SKU fields
        const fields = document.querySelectorAll(
            '#' + addBySkuObjectSafeId(this.dataContainerId) + ' input[name="sku"], '
            + '#' + addBySkuObjectSafeId(this.dataContainerId) + ' input[name="qty"]'
        );
        fields.forEach((field) => {
            field.addEventListener('keypress', this.formKeyPress.bind(this));
        });

        if (typeof AdminOrder !== 'undefined' && this.order instanceof AdminOrder) {
            this._provider = this._createAdminOrderProvider();
        } else {
            this._provider = this._createAdminCheckoutProvider();
        }
        this.controllerRequestParameterNames = this._provider.controllerRequestParameterNames;
    }

    _createAdminCheckoutProvider() {
        const skuInstance = this;
        const order = this.order;
        return {
            skuInstance,
            order,
            controllerRequestParameterNames: {customerId: 'customer', storeId: 'store'},
            submitConfigured() {
                // Save original source grids configuration to be restored later
                const oldSourceGrids = order.sourceGrids;
                // Leave only error grid (don't submit information from other grids right now)
                order.sourceGrids = {'sku_errors': skuInstance.errorSourceGrid};
                // Save old response handler function to override it
                const parentResponseHandler = order.loadAreaResponseHandler;
                order.loadAreaResponseHandler = (response) => {
                    if (!response.errors) {
                        // If response is empty loadAreaResponseHandler() won't update the area
                        response.errors = '<span></span>';
                    }
                    parentResponseHandler.call(order, response);
                };
                order.productGridAddSelected('sku');
                order.sourceGrids = oldSourceGrids;
            },
            async updateErrorGrid(params) {
                const oldLoadingAreas = order.loadingAreas;
                // We need to override this field, otherwise layout is going to be broken
                order.loadingAreas = 'errors';
                params = params || {};
                params.json = 1;
                const url = setRouteParams(order.loadBaseUrl, {block: skuInstance.listType});
                try {
                    const response = await mahoFetch(url, {
                        method: 'POST',
                        body: new URLSearchParams(order.prepareParams(params)),
                        loaderArea: 'html-body',
                    });
                    const result = typeof response === 'string' ? JSON.parse(response) : response;
                    if (!result.errors) {
                        // If response is empty loadAreaResponseHandler() won't update the area
                        result.errors = '<span></span>';
                    }
                    order.loadAreaResponseHandler(result);
                } catch (e) {
                    alert(e.error ? e.error : e.message);
                } finally {
                    order.loadingAreas = oldLoadingAreas;
                }
            },
            onSubmitSkuForm() {},
        };
    }

    _createAdminOrderProvider() {
        const skuInstance = this;
        const order = this.order;
        const skuAreaId = 'order-additional_area';
        const skuButton = document.getElementById('order-sku-button');
        const itemsHead = document.querySelector('#order-items .entry-edit-head .form-buttons');
        if (itemsHead && !skuButton) {
            const button = document.createElement('button');
            button.type = 'button';
            button.id = 'order-sku-button';
            button.className = 'scalable add';
            button.innerHTML = '<span><span><span>'
                + (typeof Translator !== 'undefined'
                    ? Translator.translate('Add Products By SKU')
                    : 'Add Products By SKU')
                + '</span></span></span>';
            button.addEventListener('click', () => {
                if (typeof order.showArea === 'function') {
                    order.showArea('additional_area');
                } else {
                    const area = document.getElementById(skuAreaId);
                    if (area) {
                        area.style.display = '';
                    }
                }
                button.remove();
            });
            itemsHead.appendChild(button);
        }

        return {
            skuInstance,
            order,
            controllerRequestParameterNames: {customerId: 'customerId', storeId: 'storeId'},
            submitConfigured() {
                const area = ['errors', 'search', 'items', 'shipping_method', 'totals', 'giftmessage', 'billing_method'];
                const table = document.getElementById('sku_errors_table');
                const fieldsPrepare = {};
                fieldsPrepare['from_error_grid'] = '1';
                if (table) {
                    const elements = table.querySelectorAll(
                        'input[type=checkbox][name="sku_errors"]:checked'
                    );
                    elements.forEach((elem) => {
                        if (!elem.value || (elem.value === 'on')) {
                            return;
                        }
                        const tr = elem.closest('tr');
                        if (!tr) {
                            return;
                        }
                        for (const fieldName of ['qty', 'sku']) {
                            const input = tr.querySelector('input[name="' + fieldName + '"]');
                            const paramKey = 'add_by_sku[' + elem.value + '][' + fieldName + ']';
                            if (input) {
                                fieldsPrepare[paramKey] = input.value;
                            }
                        }
                    });
                }
                order.productConfigureSubmit('errors', area, fieldsPrepare, skuInstance.configuredSkus);
                skuInstance.configuredSkus = [];
            },
            updateErrorGrid(params) {
                order.loadArea('errors', true, params);
            },
            onSubmitSkuForm() {
                if (typeof order.hideArea === 'function') {
                    order.hideArea('additional_area');
                }
            },
        };
    }

    removeFailedItem(obj) {
        try {
            const tr = obj.closest('tr');
            const input = tr ? tr.querySelector('input[name="sku"]') : null;
            if (!input) {
                return false;
            }
            this._provider.updateErrorGrid({remove_sku: input.value});
        } catch (e) {
            return false;
        }
    }

    removeAllFailed() {
        this._provider.updateErrorGrid({'sku_remove_failed': '1'});
    }

    submitConfigured() {
        this._provider.submitConfigured();
    }

    /**
     * Delete element from queue
     */
    del(obj) {
        const tr = obj.closest('tr');
        if (!tr) {
            return;
        }
        const itemIdInput = document.getElementById('id_' + tr.id);
        if (itemIdInput) {
            const newElement = document.createElement('input');
            newElement.type = 'hidden';
            newElement.value = itemIdInput.value;
            newElement.name = 'deleteSku[]';
            const container = document.getElementById(this.dataContainerId);
            if (container) {
                container.appendChild(newElement);
            }
        }
        tr.remove();
    }

    /**
     * Submit selected CSV file (if any)
     */
    submitSkuForm() {
        this._provider.onSubmitSkuForm();

        // Hide 'add by SKU' area on order creation page (not available on manage shopping cart page)
        if (this.order.hideArea) {
            this.order.hideArea('additional_area');
        }
        const form = document.createElement('form');
        form.action = this.fileUploadUrl;
        form.method = 'post';
        form.enctype = 'multipart/form-data';

        const uploadedFlag = document.createElement('input');
        uploadedFlag.type = 'hidden';
        uploadedFlag.name = this.fileUploadedParamName;
        uploadedFlag.value = '0';
        form.appendChild(uploadedFlag);

        const fileInput = document.querySelector('body input[name="' + this.fileFieldName + '"]');
        let hasFile = false;
        if (fileInput && fileInput.value) {
            // Move the actual file input (copying name/value alone does not upload the file)
            const replacement = document.createElement('input');
            replacement.type = 'file';
            replacement.name = this.fileFieldName;
            if (fileInput.id) {
                replacement.id = fileInput.id;
            }
            fileInput.parentNode.insertBefore(replacement, fileInput.nextSibling);
            form.appendChild(fileInput);
            uploadedFlag.value = '1';
            hasFile = true;
        }

        // sku form rows
        const requestParams = {};
        let sku = '';
        document.querySelectorAll('#sku_table input[type=text]').forEach((elem) => {
            let qty = 0;
            if (elem.name === 'sku') {
                sku = elem.value;
            } else if (elem.name === 'qty') {
                qty = elem.value;
            } else {
                return;
            }
            if (sku !== '') {
                // SKU field processed before qty, so empty SKU means nothing was entered
                requestParams['add_by_sku[' + sku + '][qty]'] = qty;
            }
        });
        if (!Object.keys(requestParams).length && !hasFile) {
            return false;
        }

        for (const [name, value] of Object.entries(requestParams)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        }

        // general fields
        const fields = {
            [this.controllerRequestParameterNames.customerId]: this.order.customerId,
            [this.controllerRequestParameterNames.storeId]: this.order.storeId,
            form_key: typeof getFormKey === 'function'
                ? getFormKey()
                : (typeof FORM_KEY !== 'undefined' ? FORM_KEY : ''),
        };
        for (const [name, value] of Object.entries(fields)) {
            if (!name) {
                continue;
            }
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
        if (typeof showLoader === 'function') {
            showLoader('html-body');
        }
        return true;
    }

    /**
     * Configure a product
     */
    configure(id, sku) {
        const descrElem = document.getElementById('sku_' + sku);
        if (!descrElem) {
            return;
        }
        const row = descrElem.closest('tr');
        this.qtyElement = row ? row.querySelector('input[name="qty"]') : null;
        if (typeof this.configurableItems[sku] === 'undefined') {
            this.configurableItems[sku] = id;
        }

        productConfigure.setConfirmCallback(this.listType, () => {
            productConfigure.skuObject.configuredSkus.push(sku);
            const notice = descrElem.querySelector('.notice');
            if (notice) {
                notice.remove();
            }
            const qty = productConfigure.getCurrentConfirmedQtyElement();
            if (qty && productConfigure.skuObject.qtyElement) {
                // Synchronize qtys between configure window and grid
                productConfigure.skuObject.qtyElement.value = qty.value;
            }
        });
        productConfigure.setShowWindowCallback(this.listType, () => {
            // sync qty of grid and qty of popup
            const qty = productConfigure.skuObject.qtyElement ? productConfigure.skuObject.qtyElement.value : '';
            if (qty && !isNaN(qty)) {
                const formCurrentQty = productConfigure.getCurrentFormQtyElement();
                if (formCurrentQty) {
                    formCurrentQty.value = qty;
                }
            }
        });
        productConfigure.showItemConfiguration(this.listType, sku);
    }

    /**
     * Intercept click on "Add to cart" button and submit sku instead of executing original action
     */
    observeAddToCart() {
        this.addToCartButtonEvents = [];
        const that = this;
        const container = document.getElementById('products_search');
        if (!container) {
            return;
        }
        container.querySelectorAll('button.button-to-cart').forEach((button) => {
            // Save original event
            that.addToCartButtonEvents[button.id] = button.onclick;
            // Submit CSV file or perform an original event
            button.onclick = function() {
                if (!that.submitSkuForm()) {
                    const original = that.addToCartButtonEvents[this.id];
                    if (typeof original === 'function') {
                        original.call(this);
                    }
                }
                that.clearAddForm();
            };
        });
    }

    /**
     * Return add form to untouched state
     */
    clearAddForm() {
        const container = document.getElementById(this.dataContainerId);
        if (!container) {
            return;
        }
        const rows = container.querySelectorAll('tr');
        for (let i = 1; i < rows.length; i++) {
            rows[i].remove();
        }
        if (rows[0]) {
            const skuInput = rows[0].querySelector('input[name="sku"]');
            const qtyInput = rows[0].querySelector('input[name="qty"]');
            if (skuInput) {
                skuInput.value = '';
            }
            if (qtyInput) {
                qtyInput.value = '';
            }
        }
    }

    /**
     * Add parameters for error source grid
     */
    addErrorSourceGrid(params) {
        this.errorSourceGrid = params;
    }

    formKeyPress(event) {
        if (event.keyCode === 13 || event.key === 'Enter') {
            this.submitSkuForm();
        }
        return false;
    }
}

function addBySkuObjectSafeId(id) {
    return id ? String(id).replace(/[^a-zA-Z0-9_-]/g, '') : '';
}
