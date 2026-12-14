/**
 * China administrative region cascade for checkout and customer addresses.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: AFL-3.0
 * @package Maho_ChinaRegions
 */

(() => {
    'use strict';

    const configNode = document.getElementById('china-regions-config');
    if (!configNode) {
        return;
    }

    let config;
    try {
        config = JSON.parse(configNode.textContent || '{}');
    } catch (error) {
        console.error('China regions: invalid configuration', error);
        return;
    }

    const instances = new Map();

    const candidates = [
        { prefix: 'billing', country: 'billing:country_id', region: 'billing:region_id', city: 'billing:city' },
        { prefix: 'shipping', country: 'shipping:country_id', region: 'shipping:region_id', city: 'shipping:city' },
        { prefix: '', country: 'country', region: 'region_id', city: 'city' },
    ];

    const fieldName = (prefix, name) => (prefix ? `${prefix}[${name}]` : name);
    const byId = (id) => document.getElementById(id);
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    async function request(url) {
        if (typeof mahoFetch !== 'function') {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            return response.json();
        }

        return mahoFetch(url, {
            loaderArea: false,
            headers: { Accept: 'application/json' },
        });
    }

    function closestField(element) {
        return element.closest('.field') || element.closest('li') || element.parentElement;
    }

    function setOptions(select, rows, placeholder, selectedId = null) {
        select.replaceChildren();
        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        select.append(empty);

        for (const row of rows) {
            const option = document.createElement('option');
            option.value = row.name;
            option.textContent = row.name;
            option.dataset.nodeId = String(row.id);
            option.dataset.level = String(row.level);
            if (selectedId !== null && String(row.id) === String(selectedId)) {
                option.selected = true;
            }
            select.append(option);
        }
    }

    function makeSelect(labelText, id, name, placeholder) {
        const wrapper = document.createElement('div');
        wrapper.className = 'field china-region-field';

        const label = document.createElement('label');
        label.setAttribute('for', id);
        label.textContent = labelText;

        const inputBox = document.createElement('div');
        inputBox.className = 'input-box';

        const select = document.createElement('select');
        select.id = id;
        select.className = 'select china-region-select';
        if (name) {
            select.name = name;
        } else {
            select.dataset.role = id;
        }

        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        select.append(empty);

        inputBox.append(select);
        wrapper.append(label, inputBox);
        return { wrapper, select };
    }

    function showError(instance, message) {
        if (!instance.message) {
            return;
        }
        instance.message.textContent = message;
        instance.message.hidden = false;
    }

    function clearError(instance) {
        if (instance.message) {
            instance.message.hidden = true;
        }
    }

    function instanceFor(prefix, country, region, city) {
        if (instances.has(prefix)) {
            const existing = instances.get(prefix);
            if (existing.country === country && existing.region === region && existing.city === city) {
                return existing;
            }
            instances.delete(prefix);
        }

        const instance = {
            prefix,
            country,
            region,
            city,
            enabled: false,
            container: null,
            message: null,
            citySelect: null,
            districtSelect: null,
            townSelect: null,
            leafInput: null,
            originalRegionDisplay: region.style.display,
            provinceByRegionId: {},
            regionText: byId(prefix ? `${prefix}:region` : 'region'),
            originalRegionTextDisplay: null,
            loading: false,
        };
        instances.set(prefix, instance);
        return instance;
    }

    function isChina(instance) {
        return (instance.country.value || '').toUpperCase() === (config.countryId || 'CN').toUpperCase();
    }

    function hideRegionText(instance) {
        if (instance.regionText) {
            instance.originalRegionTextDisplay = instance.regionText.style.display;
            instance.regionText.style.display = 'none';
        }
    }

    function restoreRegionText(instance) {
        if (instance.regionText) {
            instance.regionText.style.display = instance.originalRegionTextDisplay ?? '';
        }
    }

    async function loadProvinces(instance) {
        const rows = await request(config.provincesUrl);
        const select = instance.region;
        select.replaceChildren();

        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = config.labels.select;
        select.append(empty);

        instance.provinceByRegionId = {};
        for (const row of rows) {
            if (row.region_id !== null && row.region_id !== undefined) {
                instance.provinceByRegionId[String(row.region_id)] = String(row.id);
            }
            const option = document.createElement('option');
            option.value = row.region_id ?? '';
            option.textContent = row.name;
            option.dataset.nodeId = String(row.id);
            select.append(option);
        }

        select.style.display = '';
        select.classList.add('china-region-province');
    }

    async function loadChildren(instance, parentId) {
        const url = new URL(config.childrenUrl, window.location.origin);
        url.searchParams.set('parent_id', String(parentId));
        return request(url.toString());
    }

    async function populateCity(instance, provinceId, preselectId = null) {
        const rows = await loadChildren(instance, provinceId);
        setOptions(instance.citySelect, rows, config.labels.select, preselectId);
        instance.citySelect.disabled = rows.length === 0;
        if (rows.length === 0) {
            instance.citySelect.value = '';
        }
        return rows;
    }

    async function populateDistrict(instance, cityId, preselectId = null) {
        const rows = await loadChildren(instance, cityId);
        setOptions(instance.districtSelect, rows, config.labels.select, preselectId);
        instance.districtSelect.disabled = rows.length === 0;
        if (rows.length === 0) {
            instance.districtSelect.value = '';
        }
        return rows;
    }

    async function populateTown(instance, districtId, preselectId = null) {
        const rows = await loadChildren(instance, districtId);
        setOptions(instance.townSelect, rows, config.labels.select, preselectId);
        instance.townSelect.disabled = rows.length === 0;
        if (rows.length === 0) {
            instance.townSelect.value = '';
        }
        return rows;
    }

    function selectedNodeId(select) {
        return select?.selectedOptions?.[0]?.dataset?.nodeId || '';
    }

    function selectedName(select) {
        const option = select?.selectedOptions?.[0];
        return option && option.value !== '' ? option.textContent : '';
    }

    function selectedProvinceId(instance) {
        const nodeId = selectedNodeId(instance.region);
        if (nodeId) {
            return nodeId;
        }
        const regionId = instance.region.value;
        return regionId ? (instance.provinceByRegionId?.[regionId] || '') : '';
    }

    function updateLeaf(instance) {
        const levels = [
            selectedProvinceId(instance),
            selectedNodeId(instance.citySelect),
            selectedNodeId(instance.districtSelect),
            selectedNodeId(instance.townSelect),
        ].filter(Boolean);

        instance.leafInput.value = levels.length > 0 ? levels[levels.length - 1] : '';
        instance.city.value = selectedName(instance.citySelect);
        instance.city.dispatchEvent(new Event('change', { bubbles: true }));
    }

    async function applyPath(instance, path) {
        if (!Array.isArray(path) || path.length === 0) {
            return;
        }

        const province = path.find((node) => Number(node.level) === 1);
        if (!province) {
            updateLeaf(instance);
            return;
        }
        const option = Array.from(instance.region.options).find((item) => item.dataset.nodeId === String(province.id));
        if (option) {
            instance.region.value = option.value;
        } else if (province.region_id) {
            instance.region.value = String(province.region_id);
        }

        const city = path.find((node) => Number(node.level) === 2);
        if (!city) {
            updateLeaf(instance);
            return;
        }
        await populateCity(instance, province.id, city.id);
        instance.citySelect.value = selectedName(instance.citySelect);

        const district = path.find((node) => Number(node.level) === 3);
        if (!district) {
            updateLeaf(instance);
            return;
        }
        await populateDistrict(instance, city.id, district.id);
        instance.districtSelect.value = selectedName(instance.districtSelect);

        const town = path.find((node) => Number(node.level) === 4);
        if (town) {
            await populateTown(instance, district.id, town.id);
            instance.townSelect.value = selectedName(instance.townSelect);
        }

        updateLeaf(instance);
    }

    async function restoreExisting(instance) {
        const leafId = Number(instance.leafInput.value || 0);
        if (leafId > 0) {
            try {
                const path = await request(`${config.pathUrl}?id=${encodeURIComponent(String(leafId))}`);
                await applyPath(instance, path);
                return;
            } catch (error) {
                console.error('China regions: cannot load the selected path', error);
            }
        }

        const provinceValue = instance.region.value;
        if (!provinceValue) {
            return;
        }

        const provinceId = selectedProvinceId(instance);
        if (!provinceId) {
            return;
        }

        const rows = await populateCity(instance, Number(provinceId));
        const cityName = instance.city.value || instance.city.getAttribute('value') || '';
        const city = rows.find((row) => row.name === cityName);
        if (!city) {
            updateLeaf(instance);
            return;
        }
        instance.citySelect.value = city.name;
        updateLeaf(instance);
    }

    async function enable(instance) {
        if (instance.enabled || instance.loading) {
            return;
        }

        instance.loading = true;
        clearError(instance);
        try {
            await loadProvinces(instance);
            hideRegionText(instance);

            const cityField = closestField(instance.city);
            const insertAfter = cityField?.closest('li') || cityField;
            if (cityField) {
                cityField.style.display = 'none';
            }

            const container = document.createElement('div');
            container.className = 'china-region-cascade';
            const message = document.createElement('p');
            message.className = 'china-region-message';
            message.hidden = true;

            const city = makeSelect(
                config.labels.city,
                instance.prefix ? `${instance.prefix}:china_city` : 'china_city',
                '',
                config.labels.select,
            );
            const district = makeSelect(
                config.labels.district,
                instance.prefix ? `${instance.prefix}:china_district` : 'china_district',
                fieldName(instance.prefix, 'district'),
                config.labels.select,
            );
            const town = makeSelect(
                config.labels.town,
                instance.prefix ? `${instance.prefix}:china_town` : 'china_town',
                fieldName(instance.prefix, 'town'),
                config.labels.select,
            );

            const leaf = document.createElement('input');
            leaf.type = 'hidden';
            leaf.name = fieldName(instance.prefix, 'cn_region_id');
            leaf.value = '';

            container.append(city.wrapper, district.wrapper, town.wrapper, leaf, message);
            insertAfter?.insertAdjacentElement('afterend', container);

            instance.container = container;
            instance.message = message;
            instance.citySelect = city.select;
            instance.districtSelect = district.select;
            instance.townSelect = town.select;
            instance.leafInput = leaf;

            instance.region.addEventListener('change', () => {
                void provinceChanged(instance);
            });
            instance.citySelect.addEventListener('change', () => {
                void cityChanged(instance);
            });
            instance.districtSelect.addEventListener('change', () => {
                void districtChanged(instance);
            });
            instance.townSelect.addEventListener('change', () => {
                updateLeaf(instance);
            });

            instance.enabled = true;

            if (instance.region.value) {
                await restoreExisting(instance);
            }
        } catch (error) {
            console.error('China regions: cannot start the cascade', error);
            showError(instance, config.labels.error);
            disable(instance);
        } finally {
            instance.loading = false;
        }
    }

    function disable(instance) {
        if (!instance.enabled) {
            return;
        }

        instance.container?.remove();
        const cityField = closestField(instance.city);
        if (cityField) {
            cityField.style.display = '';
        }
        if (instance.region && Array.from(instance.region.options).some((option) => option.dataset.nodeId)) {
            instance.region.replaceChildren();
        }
        instance.region?.classList.remove('china-region-province');
        restoreRegionText(instance);
        instance.enabled = false;
        instance.container = null;
        instance.message = null;
        instance.citySelect = null;
        instance.districtSelect = null;
        instance.townSelect = null;
        instance.leafInput = null;
    }

    async function provinceChanged(instance) {
        if (!instance.enabled) {
            return;
        }
        const provinceId = selectedProvinceId(instance);
        setOptions(instance.citySelect, [], config.labels.select);
        setOptions(instance.districtSelect, [], config.labels.select);
        setOptions(instance.townSelect, [], config.labels.select);
        instance.districtSelect.disabled = true;
        instance.townSelect.disabled = true;
        instance.city.value = '';
        updateLeaf(instance);
        if (!provinceId) {
            return;
        }
        try {
            await populateCity(instance, Number(provinceId));
        } catch (error) {
            console.error(error);
            showError(instance, config.labels.error);
        }
    }

    async function cityChanged(instance) {
        if (!instance.enabled) {
            return;
        }
        const cityId = selectedNodeId(instance.citySelect);
        setOptions(instance.districtSelect, [], config.labels.select);
        setOptions(instance.townSelect, [], config.labels.select);
        instance.districtSelect.disabled = true;
        instance.townSelect.disabled = true;
        updateLeaf(instance);
        if (!cityId) {
            return;
        }
        try {
            await populateDistrict(instance, Number(cityId));
        } catch (error) {
            console.error(error);
            showError(instance, config.labels.error);
        }
    }

    async function districtChanged(instance) {
        if (!instance.enabled) {
            return;
        }
        const districtId = selectedNodeId(instance.districtSelect);
        setOptions(instance.townSelect, [], config.labels.select);
        instance.townSelect.disabled = true;
        updateLeaf(instance);
        if (!districtId) {
            return;
        }
        try {
            await populateTown(instance, Number(districtId));
        } catch (error) {
            console.error(error);
            showError(instance, config.labels.error);
        }
    }

    function bind(candidate) {
        const country = byId(candidate.country);
        const region = byId(candidate.region);
        const city = byId(candidate.city);
        if (!country || !region || !city) {
            return;
        }

        const instance = instanceFor(candidate.prefix, country, region, city);
        if (country.dataset.chinaRegionsBound === '1') {
            return;
        }
        country.dataset.chinaRegionsBound = '1';

        country.addEventListener('change', () => {
            setTimeout(() => {
                if (isChina(instance)) {
                    void enable(instance);
                } else {
                    disable(instance);
                }
            }, 0);
        });

        if (isChina(instance)) {
            void enable(instance);
        }
    }

    function start() {
        for (const candidate of candidates) {
            bind(candidate);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }

    // The checkout replaces address sections over AJAX. Re-check after a short pause.
    window.addEventListener('load', () => {
        void sleep(500).then(start);
    });
})();
