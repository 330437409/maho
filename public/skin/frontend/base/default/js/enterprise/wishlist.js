/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 */
(function () {
    'use strict';

    window.Enterprise = window.Enterprise || {};
    const Wishlist = window.Enterprise.Wishlist = window.Enterprise.Wishlist || {};
    Wishlist.url = Wishlist.url || {};

    const translate = function (text) {
        return (window.Translator && typeof window.Translator.translate === 'function')
            ? window.Translator.translate(text)
            : text;
    };

    const getFormKey = function () {
        if (typeof window.FORM_KEY === 'string' && window.FORM_KEY !== '') {
            return window.FORM_KEY;
        }
        const input = document.querySelector('input[name="form_key"]');
        return input ? input.value : '';
    };

    const ensureFormKey = function (form) {
        if (!form) {
            return;
        }
        let input = form.querySelector('input[name="form_key"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'form_key';
            form.appendChild(input);
        }
        input.value = getFormKey();
    };

    const openFormDialog = function (options) {
        const dialog = document.createElement('dialog');
        dialog.className = 'wishlist-dialog';
        dialog.style.maxWidth = '500px';
        dialog.style.width = '90%';

        const title = document.createElement('h2');
        title.textContent = options.title;
        dialog.appendChild(title);

        const form = document.createElement('form');
        form.method = 'post';
        form.action = options.action;

        const formKey = document.createElement('input');
        formKey.type = 'hidden';
        formKey.name = 'form_key';
        formKey.value = getFormKey();
        form.appendChild(formKey);

        const nameLabel = document.createElement('label');
        nameLabel.textContent = translate('Wishlist Name');
        nameLabel.htmlFor = 'wishlist-name';
        form.appendChild(nameLabel);

        const nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.id = 'wishlist-name';
        nameInput.name = 'name';
        nameInput.maxLength = 255;
        nameInput.required = true;
        nameInput.className = 'input-text required-entry';
        nameInput.value = options.name || '';
        form.appendChild(nameInput);

        const visibilityLabel = document.createElement('label');
        visibilityLabel.htmlFor = 'wishlist-public';
        const visibilityInput = document.createElement('input');
        visibilityInput.type = 'checkbox';
        visibilityInput.id = 'wishlist-public';
        visibilityInput.name = 'visibility';
        visibilityInput.value = 'on';
        visibilityInput.checked = !!options.visibility;
        visibilityLabel.appendChild(visibilityInput);
        visibilityLabel.appendChild(document.createTextNode(' ' + translate('Make This Wishlist Public')));
        form.appendChild(visibilityLabel);

        const buttons = document.createElement('div');
        buttons.className = 'buttons-set';
        const saveButton = document.createElement('button');
        saveButton.type = 'submit';
        saveButton.className = 'button btn-save';
        saveButton.textContent = translate('Save');
        buttons.appendChild(saveButton);

        const cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'button btn-cancel button-secondary';
        cancelButton.textContent = translate('Cancel');
        cancelButton.addEventListener('click', function () {
            dialog.close();
        });
        buttons.appendChild(cancelButton);
        form.appendChild(buttons);
        dialog.appendChild(form);

        dialog.addEventListener('close', function () {
            dialog.remove();
        });

        if (options.ajax) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!form.reportValidity()) {
                    return;
                }
                ensureFormKey(form);
                const body = new URLSearchParams();
                new FormData(form).forEach(function (value, key) {
                    body.append(key, value);
                });
                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: body.toString()
                }).then(function (response) {
                    return response.json();
                }).then(function (data) {
                    if (data && typeof data.wishlist_id !== 'undefined') {
                        dialog.close();
                        if (typeof options.onSaved === 'function') {
                            options.onSaved(data.wishlist_id);
                        }
                    } else if (data && typeof data.redirect !== 'undefined') {
                        window.location.href = data.redirect;
                    } else {
                        window.alert(translate('Error happened during wishlist creation. Try again later'));
                    }
                }).catch(function () {
                    window.alert(translate('Error happened during wishlist creation. Try again later'));
                });
            });
        }

        document.body.appendChild(dialog);
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', 'open');
        }
        nameInput.focus();
    };

    Wishlist.create = function (createUrl) {
        openFormDialog({
            title: translate('Create New Wishlist'),
            action: createUrl,
            name: '',
            visibility: false,
            ajax: false
        });
    };

    Wishlist.edit = function (editUrl, wishlistName, visibility) {
        openFormDialog({
            title: translate('Edit Wishlist'),
            action: editUrl,
            name: wishlistName || '',
            visibility: !!visibility,
            ajax: false
        });
    };

    Wishlist.createWithCallback = function (createUrl, callback, useAjax) {
        openFormDialog({
            title: translate('Create New Wishlist'),
            action: createUrl,
            name: '',
            visibility: false,
            ajax: true,
            onSaved: callback
        });
    };

    const submitForm = function (url, fields) {
        const form = document.createElement('form');
        form.method = 'post';
        form.action = url;
        form.style.display = 'none';
        Object.keys(fields).forEach(function (name) {
            if (fields[name] === null || typeof fields[name] === 'undefined') {
                return;
            }
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = fields[name];
            form.appendChild(input);
        });
        ensureFormKey(form);
        document.body.appendChild(form);
        form.submit();
    };

    Wishlist.copyItemTo = function (itemId, qty, wishlistId) {
        submitForm(Wishlist.url.copyItem, {
            item_id: itemId,
            qty: qty,
            wishlist_id: wishlistId
        });
    };

    Wishlist.moveItemTo = function (itemId, qty, wishlistId) {
        submitForm(Wishlist.url.moveItem, {
            item_id: itemId,
            qty: qty,
            wishlist_id: wishlistId
        });
        return false;
    };

    Wishlist.getRowQty = function (node) {
        if (!node) {
            return null;
        }
        const row = node.closest ? node.closest('tr') : null;
        const qtyInput = row ? row.querySelector('input.qty') : null;
        return qtyInput ? qtyInput.value : null;
    };

    const getWishlistForm = function () {
        return Wishlist.form || document.getElementById('wishlist-view-form');
    };

    Wishlist.itemsSelected = function () {
        const form = getWishlistForm();
        return !!(form && form.querySelector('input.select:checked'));
    };

    const submitSelectedTo = function (urlTemplate, wishlistId, message) {
        if (!Wishlist.itemsSelected()) {
            window.alert(message);
            return;
        }
        const form = getWishlistForm();
        if (!form) {
            return;
        }
        ensureFormKey(form);
        form.action = urlTemplate
            .replace(/%25wishlist_id%25/g, encodeURIComponent(wishlistId))
            .replace(/%wishlist_id%/g, encodeURIComponent(wishlistId));
        form.submit();
    };

    Wishlist.copySelectedTo = function (wishlistId) {
        submitSelectedTo(Wishlist.url.copySelected, wishlistId, translate('You must select items to copy'));
    };

    Wishlist.moveSelectedTo = function (wishlistId) {
        submitSelectedTo(Wishlist.url.moveSelected, wishlistId, translate('You must select items to move'));
    };

    Wishlist.copyItemToNew = function (itemId, qty) {
        Wishlist.createWithCallback(Wishlist.url.create, function (wishlistId) {
            Wishlist.copyItemTo(itemId, qty, wishlistId);
        });
    };

    Wishlist.moveItemToNew = function (itemId, qty) {
        Wishlist.createWithCallback(Wishlist.url.create, function (wishlistId) {
            Wishlist.moveItemTo(itemId, qty, wishlistId);
        });
    };

    Wishlist.moveSelectedToNew = function () {
        if (!Wishlist.itemsSelected()) {
            window.alert(translate('You must select items to move'));
            return;
        }
        Wishlist.createWithCallback(Wishlist.url.create, function (wishlistId) {
            Wishlist.moveSelectedTo(wishlistId);
        });
    };

    Wishlist.copySelectedToNew = function () {
        if (!Wishlist.itemsSelected()) {
            window.alert(translate('You must select items to copy'));
            return;
        }
        Wishlist.createWithCallback(Wishlist.url.create, function (wishlistId) {
            Wishlist.copySelectedTo(wishlistId);
        });
    };

    const buildUrl = function (url, wishlist) {
        if (wishlist && typeof wishlist === 'object' && typeof wishlist.serializedData !== 'undefined') {
            return url + (url.indexOf('?') === -1 ? '?' : '&') + wishlist.serializedData;
        }
        const wishlistId = wishlist && typeof wishlist === 'object' ? wishlist.id : wishlist;
        const parsed = new URL(url, window.location.href);
        parsed.searchParams.set('wishlist_id', wishlistId);
        return parsed.toString();
    };

    const initSplitButtons = function () {
        if (typeof Wishlist.list === 'undefined'
            || (!Wishlist.list.length && !Wishlist.canCreate)
        ) {
            return;
        }
        document.querySelectorAll('.link-wishlist').forEach(function (link) {
            const hasDataUrl = typeof link.dataset.url !== 'undefined';
            const url = hasDataUrl ? link.dataset.url : link.href;
            const params = link.dataset.params;
            const originalOnclick = link.onclick;

            const invoke = function (targetUrl) {
                if (hasDataUrl) {
                    if (typeof window.customFormSubmit === 'function') {
                        window.customFormSubmit(targetUrl, params, 'post');
                    } else {
                        window.location.href = targetUrl;
                    }
                    return;
                }
                if (typeof originalOnclick === 'function') {
                    originalOnclick.call({href: targetUrl});
                    return;
                }
                window.location.href = targetUrl;
            };

            const wrapper = document.createElement('div');
            wrapper.className = 'split-button light clickable wishlist-selector';

            const mainButton = document.createElement('button');
            mainButton.type = 'button';
            mainButton.className = 'button btn-wishlist';
            mainButton.innerHTML = link.innerHTML;
            mainButton.addEventListener('click', function (event) {
                event.preventDefault();
                invoke(url);
            });
            wrapper.appendChild(mainButton);

            const changeLink = document.createElement('a');
            changeLink.href = '#';
            changeLink.className = 'change';
            changeLink.textContent = translate('Add to:');
            changeLink.addEventListener('click', function (event) {
                event.preventDefault();
                wrapper.classList.toggle('active');
            });
            wrapper.appendChild(changeLink);

            const container = document.createElement('div');
            container.className = 'list-container';
            const list = document.createElement('ul');

            Wishlist.list.forEach(function (wishlist) {
                const item = document.createElement('li');
                const span = document.createElement('span');
                span.title = wishlist.name;
                span.innerHTML = wishlist.name;
                item.appendChild(span);
                item.addEventListener('click', function (event) {
                    event.preventDefault();
                    wrapper.classList.remove('active');
                    invoke(buildUrl(url, wishlist));
                });
                list.appendChild(item);
            });

            if (Wishlist.canCreate) {
                const newItem = document.createElement('li');
                newItem.className = 'new';
                const newSpan = document.createElement('span');
                newSpan.textContent = translate('Create New Wishlist');
                newItem.appendChild(newSpan);
                newItem.addEventListener('click', function (event) {
                    event.preventDefault();
                    wrapper.classList.remove('active');
                    Wishlist.createWithCallback(
                        Wishlist.url.create,
                        function (wishlistId) {
                            invoke(buildUrl(url, wishlistId));
                        },
                        link.classList.contains('use-ajax')
                    );
                });
                list.appendChild(newItem);
            }

            container.appendChild(list);
            wrapper.appendChild(container);

            if (link.parentNode) {
                link.parentNode.insertBefore(wrapper, link);
            }
            link.remove();
        });
    };

    const initSplitButtonToggles = function () {
        document.querySelectorAll('.split-button > .change').forEach(function (change) {
            change.addEventListener('click', function (event) {
                event.preventDefault();
                const wrapper = change.closest('.split-button');
                if (wrapper) {
                    wrapper.classList.toggle('active');
                }
            });
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        initSplitButtons();
        initSplitButtonToggles();
        if (typeof window.Enterprise.textOverflow === 'function') {
            document.querySelectorAll('#wishlist-table div.description').forEach(function (el) {
                window.Enterprise.textOverflow(el);
            });
        }
    });
})();
