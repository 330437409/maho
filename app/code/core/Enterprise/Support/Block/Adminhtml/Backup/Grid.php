<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system backups grid
 */
class Enterprise_Support_Block_Adminhtml_Backup_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('enterprise_support_backup');
        $this->setDefaultSort('backup_id');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(true);
    }

    /**
     * Prepare grid collection object
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        /** @var Enterprise_Support_Model_Resource_Backup_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_support/backup_collection');
        $collection->removeBackupsWhereStatusFailed();
        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * Get grid URL
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }

    /**
     * Define grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_support');

        $this->addColumn('backup_id', [
            'header' => $helper->__('ID'),
            'index' => 'backup_id',
            'type' => 'text',
            'width' => 20,
        ]);

        $this->addColumn('code_dump', [
            'header' => $helper->__('Code Dump'),
            'index' => 'name',
            'type' => 'text',
            'escape' => true,
            'sortable' => false,
            'filter' => false,
            'renderer' => Enterprise_Support_Block_Adminhtml_Backup_Grid_Column_Renderer_Code::class,
        ]);

        $this->addColumn('db_dump', [
            'header' => $helper->__('DB Dump'),
            'index' => 'name',
            'type' => 'text',
            'escape' => true,
            'sortable' => false,
            'filter' => false,
            'renderer' => Enterprise_Support_Block_Adminhtml_Backup_Grid_Column_Renderer_Db::class,
        ]);

        $this->addColumn('status', [
            'header' => $helper->__('Status'),
            'index' => 'status',
            'type' => 'options',
            'options' => $helper->getStatusOptions(),
            'width' => 300,
            'escape' => true,
        ]);

        $this->addColumn('last_update', [
            'header' => $helper->__('Last Update'),
            'index' => 'last_update',
            'type' => 'datetime',
            'escape' => true,
            'width' => 200,
        ]);

        $this->addColumn('action', [
            'header' => $helper->__('Action'),
            'width' => '100',
            'type' => 'action',
            'getter' => 'getId',
            'actions' => [
                [
                    'caption' => $helper->__('Show Log'),
                    'url' => ['base' => '*/*/log'],
                    'field' => 'id',
                ],
                [
                    'caption' => $helper->__('Delete'),
                    'url' => ['base' => '*/*/delete'],
                    'field' => 'id',
                    'confirm' => $helper->__('Are you sure you want to delete the backup?'),
                ],
            ],
            'filter' => false,
            'sortable' => false,
            'index' => 'stores',
            'is_system' => true,
        ]);

        return parent::_prepareColumns();
    }
}
