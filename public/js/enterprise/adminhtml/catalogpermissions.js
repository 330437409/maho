// SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
// SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
// SPDX-License-Identifier: OSL-3.0

if (!window.Enterprise) {
    window.Enterprise = {};
}

window.Enterprise.CatalogPermissions = window.Enterprise.CatalogPermissions || {};

class EnterpriseCatalogPermissionsCategoryTab {
    constructor(container, config) {
        this.container = typeof container === 'string' ? document.getElementById(container) : container;
        if (!this.container) {
            throw new Error(`Container ${container} not found`);
        }

        this.config = config || {};
        const permissions = this.config.permissions;
        const entries = permissions && !Array.isArray(permissions) ? Object.entries(permissions) : [];
        this.permissions = new Map(entries);
        this.rowTemplate = this.config.row || '';
        this.addButton = this.container.querySelector('button.add');
        this.items = this.container.querySelector('.items');
        this.index = 1;

        this.onAddButton = this.handleAddButton.bind(this);
        this.onDeleteButton = this.handleDeleteButton.bind(this);
        this.onChangeWebsiteGroup = this.handleWebsiteGroupChange.bind(this);
        this.onFieldChange = this.handleUpdatePermission.bind(this);

        if (this.addButton) {
            this.addButton.addEventListener('click', this.onAddButton);
        }

        if (typeof Validation !== 'undefined') {
            Validation.addAllThese([
                [`validate-duplicate-${this.container.id}`, this.config.duplicate_message, (v, elem) => !elem.isDuplicate],
            ]);
        }

        this.permissions.forEach((value, key) => {
            this.add({ key, value });
        });
    }

    add() {
        const config = {
            index: this.index++,
        };
        config.html_id = `${this.container.id}_row_${config.index}`;

        let readOnly = false;
        let isNewRow = true;
        let limitWebsiteIds = null;
        if (this.config.limited_website_ids) {
            limitWebsiteIds = this.config.limited_website_ids;
        }

        const args = arguments;
        let params;
        if (args.length) {
            isNewRow = false;
            if (limitWebsiteIds && !this.in_array(args[0].value.website_id, limitWebsiteIds)) {
                readOnly = true;
            }
            Object.assign(config, args[0].value);
            params = Object.keys(config);
            for (const param of params) {
                if (param.match(/grant_/i)) {
                    config[`${param}_${config[param]}`] = 'checked="checked"';
                    if (param === 'grant_catalog_category_view'
                        && String(config[param]) === '-2'
                    ) {
                        config.grant_catalog_product_price = -2;
                        config.grant_catalog_product_price_disabled = 'disabled="disabled"';
                    }
                    if (param === 'grant_catalog_product_price'
                        && String(config[param]) === '-2'
                    ) {
                        config.grant_checkout_items_disabled = 'disabled="disabled"';
                    }
                }
            }
            params.push('id');
            config.id = config.permission_id;
            config.permission_id = args[0].key;
        } else {
            config.permission_id = `new_permission${config.index}`;
            params = Object.keys(config);
            this.permissions.set(config.permission_id, {});
        }

        const html = this.rowTemplate.replace(/\{\{(.*?)\}\}/g, (match, key) => {
            if (Object.prototype.hasOwnProperty.call(config, key)
                && config[key] !== undefined
                && config[key] !== null
            ) {
                return String(config[key]);
            }
            return '';
        });
        this.items.insertAdjacentHTML('afterbegin', html);

        const row = document.getElementById(config.html_id);
        if (!row) {
            return;
        }
        row.permissionId = config.permission_id;
        row.controller = this;

        for (const param of params) {
            const field = row.querySelector(`.${this.fieldClassName(param)}`);
            if (!field) {
                continue;
            }
            if (!param.match(/grant_/i)) {
                if (field.tagName.toUpperCase() !== 'SELECT') {
                    field.value = config[param];
                } else {
                    for (let j = 0; j < field.options.length; j++) {
                        if (config[param] == null) {
                            config[param] = '-1';
                        }
                        if (String(field.options[j].value) === String(config[param])
                            && String(field.options[j].value).length === String(config[param]).length
                        ) {
                            field.value = field.options[j].value;
                        }
                    }
                }
            }
        }

        if (args.length === 0) {
            row.querySelectorAll('input[value="0"]').forEach((radio) => {
                if (radio.type === 'radio') {
                    radio.checked = true;
                }
            });
        }

        const fields = row.querySelectorAll('input, select, textarea');
        fields.forEach((field) => {
            field.addEventListener('change', this.onFieldChange);
            if (field.type === 'radio') {
                field.addEventListener('click', this.onFieldChange);
            }
            if (field.classList.contains('permission-duplicate')) {
                row.duplicateField = field;
                row.duplicateField.isDuplicate = false;
                row.duplicateField.classList.add(`validate-duplicate-${this.container.id}`);
            }
            if (readOnly) {
                field.disabled = true;
            }
        });

        const websiteSelect = row.querySelector('select.website-id-value');
        if (websiteSelect) {
            websiteSelect.addEventListener('change', this.onChangeWebsiteGroup);
            if (isNewRow && limitWebsiteIds) {
                Array.from(websiteSelect.options).forEach((option) => {
                    if (option.value !== '' && !this.in_array(option.value, limitWebsiteIds)) {
                        option.remove();
                    }
                });
            }
        }
        const groupSelect = row.querySelector('select.customer-group-id-value');
        if (groupSelect) {
            groupSelect.addEventListener('change', this.onChangeWebsiteGroup);
        }

        const deleteButton = row.querySelector('button.delete');
        if (deleteButton) {
            const serverReadonly = websiteSelect
                ? websiteSelect.disabled
                : (groupSelect ? groupSelect.disabled : false);
            if (readOnly || (deleteButton.disabled && serverReadonly)) {
                deleteButton.classList.add('disabled');
                deleteButton.disabled = true;
                row.classList.add('readonly');
            } else {
                deleteButton.addEventListener('click', this.onDeleteButton);
            }
            if (serverReadonly) {
                row.classList.add('readonly');
            }
        }

        this.modifyParentValue(row);
    }

    handleAddButton(evt) {
        evt.preventDefault();
        this.add();
        this.checkDuplicates();
        this.validate();
    }

    handleUpdatePermission(evt) {
        const field = evt && evt.target ? evt.target : evt;
        if (!field || !field.closest) {
            return;
        }
        const row = field.closest('.permission-box');
        if (!row) {
            return;
        }

        if (field.name && (field.type !== 'radio' || field.checked)) {
            const fieldName = field.name.replace(/^(.*)\[([^\]]*)\]$/, '$2');
            let permission = this.permissions.get(row.permissionId);
            if (!permission) {
                permission = {};
                this.permissions.set(row.permissionId, permission);
            }
            permission[fieldName] = field.value;
        }

        setTimeout(() => this.disableRadio(), 1);

        if (field.classList.contains('is-unique')) {
            this.checkDuplicates();
            this.validate();
        }
    }

    disableRadio() {
        const rows = this.items.querySelectorAll('.permission-box');
        rows.forEach((row) => {
            if (row.classList.contains('readonly')) {
                return;
            }
            const categoryDeny = row.querySelector(
                `.${this.fieldClassName('grant_catalog_category_view')}[value="-2"]`,
            )?.checked;
            const productDeny = row.querySelector(
                `.${this.fieldClassName('grant_catalog_product_price')}[value="-2"]`,
            )?.checked;

            row.querySelectorAll(`.${this.fieldClassName('grant_catalog_product_price')}`).forEach((item) => {
                item.disabled = Boolean(categoryDeny);
            });
            row.querySelectorAll(`.${this.fieldClassName('grant_checkout_items')}`).forEach((item) => {
                item.disabled = Boolean(categoryDeny || productDeny);
            });
        });
    }

    isDuplicate(row) {
        const needleString = this.rowUniqueKey(row);
        if (needleString.length === 0 || row.isDeleted) {
            return false;
        }

        const rows = this.items.querySelectorAll('.permission-box');
        for (const otherRow of rows) {
            if (!otherRow.isDuplicate
                && !otherRow.isDeleted
                && otherRow.permissionId !== row.permissionId
                && this.rowUniqueKey(otherRow) === needleString
            ) {
                return true;
            }
        }
        return false;
    }

    checkDuplicates() {
        const rows = this.items.querySelectorAll('.permission-box');
        rows.forEach((row) => {
            if (row.duplicateField) {
                row.duplicateField.isDuplicate = this.isDuplicate(row);
            }
        });
    }

    rowUniqueKey(row) {
        const fields = row.querySelectorAll('select.is-unique, input.is-unique');
        let key = '';
        for (const field of fields) {
            if (field.value === '') {
                return '';
            }
            key += `_${field.value}`;
        }
        return key;
    }

    fieldClassName(fieldName) {
        return `${fieldName.replace(/_/g, '-')}-value`;
    }

    handleDeleteButton(evt) {
        evt.preventDefault();
        const button = evt.currentTarget || evt.target;
        const row = button && button.closest ? button.closest('.permission-box') : null;
        if (!row) {
            return;
        }
        row.isDeleted = true;
        const deletedField = row.querySelector(`.${this.fieldClassName('_deleted')}`);
        if (deletedField) {
            deletedField.value = '1';
        }
        row.classList.add('no-display');
        row.classList.add('template');
        this.checkDuplicates();
        this.validate();
    }

    validate() {
        if (typeof Validation === 'undefined') {
            return;
        }
        if (arguments.length > 0) {
            const element = typeof arguments[0] === 'string'
                ? document.getElementById(arguments[0])
                : arguments[0];
            if (element) {
                Validation.validate(element);
            }
            return;
        }
        const fields = this.container.querySelectorAll('input.permission-duplicate');
        fields.forEach((field) => Validation.validate(field));
    }

    modifyParentValue(row) {
        let websiteId;
        const websiteSelect = row.querySelector('select.website-id-value');
        if (websiteSelect) {
            websiteId = websiteSelect.value;
        } else if (this.config.single_mode) {
            websiteId = this.config.website_id;
        }
        if (!websiteId) {
            websiteId = -1;
        }

        let groupId;
        const groupSelect = row.querySelector('select.customer-group-id-value');
        if (groupSelect) {
            groupId = groupSelect.value;
        }
        if (groupId === '' || groupId === undefined || groupId === null) {
            groupId = -1;
        }

        let parentVals = this.config.parent_vals
            ? this.config.parent_vals[`${websiteId}_${groupId}`]
            : undefined;
        if (typeof parentVals === 'undefined') {
            parentVals = { category: 0, product: 0, checkout: 0 };
        }

        const grants = {
            grant_catalog_category_view: 'category',
            grant_catalog_product_price: 'product',
            grant_checkout_items: 'checkout',
        };

        for (const key in grants) {
            const val = parentVals[grants[key]];
            let text;
            switch (String(val)) {
                case '-1':
                    text = this.config.use_parent_allow;
                    break;
                case '-2':
                    text = this.config.use_parent_deny;
                    break;
                default:
                    text = this.config.use_parent_config;
                    break;
            }
            const span = row.querySelector(`span.${key}`);
            if (span) {
                span.innerHTML = text || '';
            }
        }
    }

    handleWebsiteGroupChange(evt) {
        const target = evt.currentTarget || evt.target;
        const row = target && target.closest ? target.closest('.permission-box') : null;
        if (row) {
            this.modifyParentValue(row);
        }
    }

    in_array(needle, haystack) {
        for (const key in haystack) {
            if (Object.prototype.hasOwnProperty.call(haystack, key) && haystack[key] === needle) {
                return true;
            }
        }
        return false;
    }
}

window.Enterprise.CatalogPermissions.CategoryTab = EnterpriseCatalogPermissionsCategoryTab;
