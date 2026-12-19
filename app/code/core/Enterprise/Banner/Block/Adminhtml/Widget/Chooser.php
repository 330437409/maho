<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banners chooser for Banner Rotator widget
 */
class Enterprise_Banner_Block_Adminhtml_Widget_Chooser extends Enterprise_Banner_Block_Adminhtml_Banner_Grid
{
    /**
     * Store selected banner IDs
     *
     * @var list<int>
     */
    protected array $_selectedBanners = [];

    protected string $_elementValueId = '';

    /**
     * @param array<string, mixed> $arguments
     */
    public function __construct(array $arguments = [])
    {
        parent::__construct($arguments);
        $this->setDefaultFilter(['in_banners' => 1]);
    }

    public function prepareElementHtml(Maho\Data\Form\Element\AbstractElement $element): Maho\Data\Form\Element\AbstractElement
    {
        $this->_elementValueId = (string) $element->getId();
        $this->setSelectedBanners($element->getValue());

        // Create hidden field that stores selected banner IDs
        $hidden = new Maho\Data\Form\Element\Hidden($element->getData());
        $hidden->setId($this->_elementValueId)->setForm($element->getForm());
        $hiddenHtml = $hidden->getElementHtml();

        $element->setValue('')->setValueClass('value2');
        $element->setData('after_element_html', $hiddenHtml . $this->toHtml());

        return $element;
    }

    public function getRowInitCallback(): string
    {
        $valueId = json_encode($this->_elementValueId);
        return 'function (grid, row) {
            var hidden = document.getElementById(' . $valueId . ');
            var checkbox = row.querySelector(\'input[type="checkbox"]\');
            var position = row.querySelector(\'input[name="position"]\');
            if (position) {
                position.addEventListener(\'change\', function () {
                    updateChooser(grid);
                });
            }
            if (checkbox) {
                checkbox.addEventListener(\'click\', function (event) {
                    event.stopPropagation();
                    updateChooser(grid);
                });
            }
            function updateChooser(grid) {
                if (!hidden) return;
                var rows = document.querySelectorAll(\'#\' + grid.containerId + \' tbody tr\');
                var selected = [];
                var maxPosition = 0;
                rows.forEach(function (tr) {
                    var cb = tr.querySelector(\'input[type="checkbox"]\');
                    var posInput = tr.querySelector(\'input[name="position"]\');
                    if (!cb || !cb.checked) return;
                    var pos = posInput ? parseInt(posInput.value, 10) : NaN;
                    if (!isNaN(pos) && pos > maxPosition) maxPosition = pos;
                    selected.push({id: cb.value, pos: pos, input: posInput});
                });
                var order = 0;
                selected.forEach(function (item) {
                    item.order = order++;
                    if (isNaN(item.pos) || item.pos <= 0) {
                        item.pos = ++maxPosition;
                        if (item.input) item.input.value = item.pos;
                    }
                });
                selected.sort(function (a, b) {
                    return (a.pos - b.pos) || (a.order - b.order);
                });
                var ids = selected.map(function (item) { return item.id; });
                hidden.value = ids.join(\',\');
                if (!grid.reloadParams || typeof grid.reloadParams !== \'object\') {
                    grid.reloadParams = {};
                }
                grid.reloadParams[\'selected_banners[]\'] = ids;
            }
            updateChooser(grid);
        }';
    }

    public function getRowClickCallback(): string
    {
        $valueId = json_encode($this->_elementValueId);
        return 'function (grid, event) {
            var target = event.target;
            var trElement = target.closest(\'tr\');
            if (!trElement) return;
            var checkbox = trElement.querySelector(\'input[type="checkbox"]\');
            if (!checkbox || checkbox.disabled) return;
            if (target.tagName === \'INPUT\' && target.type !== \'checkbox\') return;
            if (target.tagName === \'SELECT\' || target.tagName === \'TEXTAREA\' || target.tagName === \'A\' || target.tagName === \'BUTTON\') return;
            if (target !== checkbox) {
                checkbox.checked = !checkbox.checked;
            }
            var hidden = document.getElementById(' . $valueId . ');
            if (!hidden) return;
            var rows = document.querySelectorAll(\'#\' + grid.containerId + \' tbody tr\');
            var selected = [];
            var maxPosition = 0;
            rows.forEach(function (row) {
                var cb = row.querySelector(\'input[type="checkbox"]\');
                var posInput = row.querySelector(\'input[name="position"]\');
                if (!cb || !cb.checked) return;
                var pos = posInput ? parseInt(posInput.value, 10) : NaN;
                if (!isNaN(pos) && pos > maxPosition) maxPosition = pos;
                selected.push({id: cb.value, pos: pos, input: posInput});
            });
            var order = 0;
            selected.forEach(function (item) {
                item.order = order++;
                if (isNaN(item.pos) || item.pos <= 0) {
                    item.pos = ++maxPosition;
                    if (item.input) item.input.value = item.pos;
                }
            });
            selected.sort(function (a, b) {
                return (a.pos - b.pos) || (a.order - b.order);
            });
            var ids = selected.map(function (item) { return item.id; });
            hidden.value = ids.join(\',\');
            if (!grid.reloadParams || typeof grid.reloadParams !== \'object\') {
                grid.reloadParams = {};
            }
            grid.reloadParams[\'selected_banners[]\'] = ids;
        }';
    }

    public function getCheckboxCheckCallback(): string
    {
        $valueId = json_encode($this->_elementValueId);
        return 'function (grid, element, checked) {
            element.checked = checked;
            var hidden = document.getElementById(' . $valueId . ');
            if (!hidden) return;
            var rows = document.querySelectorAll(\'#\' + grid.containerId + \' tbody tr\');
            var selected = [];
            var maxPosition = 0;
            rows.forEach(function (row) {
                var cb = row.querySelector(\'input[type="checkbox"]\');
                var posInput = row.querySelector(\'input[name="position"]\');
                if (!cb || !cb.checked) return;
                var pos = posInput ? parseInt(posInput.value, 10) : NaN;
                if (!isNaN(pos) && pos > maxPosition) maxPosition = pos;
                selected.push({id: cb.value, pos: pos, input: posInput});
            });
            var order = 0;
            selected.forEach(function (item) {
                item.order = order++;
                if (isNaN(item.pos) || item.pos <= 0) {
                    item.pos = ++maxPosition;
                    if (item.input) item.input.value = item.pos;
                }
            });
            selected.sort(function (a, b) {
                return (a.pos - b.pos) || (a.order - b.order);
            });
            var ids = selected.map(function (item) { return item.id; });
            hidden.value = ids.join(\',\');
            if (!grid.reloadParams || typeof grid.reloadParams !== \'object\') {
                grid.reloadParams = {};
            }
            grid.reloadParams[\'selected_banners[]\'] = ids;
        }';
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('in_banners', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'name' => 'in_banners',
            'values' => $this->getSelectedBanners(),
            'align' => 'center',
            'index' => 'banner_id',
        ]);

        $this->addColumn('position', [
            'header' => Mage::helper('enterprise_banner')->__('Position'),
            'name' => 'position',
            'type' => 'input',
            'validate_class' => 'validate-number',
            'index' => 'position',
            'editable' => true,
            'filter' => false,
            'edit_only' => true,
            'sortable' => false,
        ]);
        $this->addColumnsOrder('position', 'banner_is_enabled');

        return parent::_prepareColumns();
    }

    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        if ($column->getId() === 'in_banners') {
            $bannerIds = $this->getSelectedBanners();
            if (empty($bannerIds)) {
                $bannerIds = [0];
            }
            $collection = $this->getCollection();
            if ($collection instanceof Enterprise_Banner_Model_Resource_Banner_Collection) {
                $filter = $column->getFilter();
                if ($filter && $filter->getValue()) {
                    $collection->addBannerIdsFilter($bannerIds);
                } elseif ($bannerIds) {
                    $collection->addBannerIdsFilter($bannerIds, true);
                }
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }

    #[\Override]
    protected function _prepareMassaction(): static
    {
        return $this;
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/banner_widget/chooser', [
            'banners_grid' => true,
            '_current' => true,
            'uniq_id' => $this->getId(),
            'selected_banners' => implode(',', $this->getSelectedBanners()),
        ]);
    }

    /**
     * @param array<int, int|string>|string|null $selectedBanners
     */
    public function setSelectedBanners(array|string|null $selectedBanners): static
    {
        if (is_string($selectedBanners)) {
            $selectedBanners = explode(',', $selectedBanners);
        }
        if (!is_array($selectedBanners)) {
            $selectedBanners = [];
        }
        $this->_selectedBanners = array_values(array_filter(
            array_map(intval(...), $selectedBanners),
            static fn(int $id): bool => $id > 0,
        ));
        return $this;
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        parent::_prepareCollection();

        $selected = array_values($this->getSelectedBanners());
        $collection = $this->getCollection();
        if ($collection) {
            foreach ($collection as $item) {
                $bannerId = (int) $item->getData('banner_id');
                $position = array_search($bannerId, $selected, true);
                if ($position !== false) {
                    $item->setData('position', $position + 1);
                }
            }
        }
        return $this;
    }

    /**
     * @return list<int>
     */
    public function getSelectedBanners(): array
    {
        $selectedBanners = $this->getRequest()?->getParam('selected_banners');
        if ($selectedBanners !== null && $selectedBanners !== '') {
            $this->setSelectedBanners($selectedBanners);
        }
        return $this->_selectedBanners;
    }
}
