<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitations grid
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('invitationGrid');
        $this->setDefaultSort('date');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_invitation/invitation');
        if (!$model instanceof Enterprise_Invitation_Model_Invitation) {
            return $this;
        }
        $collection = $model->getCollection();
        if ($collection instanceof Enterprise_Invitation_Model_Resource_Invitation_Collection) {
            $collection->addWebsiteInformation()->addInviteeInformation();
        }
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_invitation');

        $this->addColumn('enterprise_invitation_id', [
            'header' => $helper->__('ID'),
            'width' => 80,
            'align' => 'right',
            'type' => 'text',
            'index' => 'invitation_id',
        ]);

        $this->addColumn('email', [
            'header' => $helper->__('Email'),
            'index' => 'invitation_email',
            'type' => 'text',
            'escape' => true,
        ]);

        $renderer = Mage::getSingleton('admin/session')->isAllowed('customer/manage')
            ? 'enterprise_invitation/adminhtml_invitation_grid_column_invitee'
            : false;
        $escape = !$renderer;

        $this->addColumn('invitee', [
            'header' => $helper->__('Invitee'),
            'index' => 'invitee_email',
            'type' => 'text',
            'renderer' => $renderer,
            'escape' => $escape,
        ]);

        $this->addColumn('invitation_date', [
            'header' => $helper->__('Sent'),
            'index' => 'invitation_date',
            'type' => 'datetime',
            'gmtoffset' => true,
            'width' => 170,
        ]);

        $this->addColumn('signup_date', [
            'header' => $helper->__('Registered'),
            'index' => 'signup_date',
            'type' => 'datetime',
            'gmtoffset' => true,
            'width' => 150,
        ]);

        $statuses = Mage::getSingleton('enterprise_invitation/source_invitation_status');
        $this->addColumn('status', [
            'header' => $helper->__('Status'),
            'index' => 'status',
            'type' => 'options',
            'options' => $statuses instanceof Enterprise_Invitation_Model_Source_Invitation_Status
                ? $statuses->getOptions()
                : [],
            'width' => 140,
        ]);

        $this->addColumn('website_id', [
            'header' => $helper->__('Valid on Website'),
            'index' => 'website_id',
            'type' => 'options',
            'options' => Mage::getSingleton('adminhtml/system_store')->getWebsiteOptionHash(),
            'width' => 150,
        ]);

        $groups = Mage::getModel('customer/group')->getCollection()
            ->addFieldToFilter('customer_group_id', ['gt' => 0])
            ->load()
            ->toOptionHash();

        $this->addColumn('group_id', [
            'header' => $helper->__('Invitee Group'),
            'index' => 'group_id',
            'filter_index' => 'invitee_group_id',
            'type' => 'options',
            'options' => $groups,
            'width' => 140,
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    protected function _prepareMassaction(): static
    {
        $helper = Mage::helper('enterprise_invitation');
        $this->setMassactionIdField('invitation_id');
        $this->getMassactionBlock()->setFormFieldName('invitations');
        $this->getMassactionBlock()->addItem('cancel', [
            'label' => $helper->__('Discard Selected'),
            'url' => $this->getUrl('*/*/massCancel'),
            'confirm' => $helper->__('Are you sure you want to do this?'),
        ]);

        $this->getMassactionBlock()->addItem('resend', [
            'label' => $helper->__('Send Selected'),
            'url' => $this->getUrl('*/*/massResend'),
        ]);

        return parent::_prepareMassaction();
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/view', ['id' => $row->getId()]);
    }
}
