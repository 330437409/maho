<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Shipping Info Model
 */
class Enterprise_Rma_Model_Shipping_Info extends Maho\DataObject
{
    /**
     * Tracking info
     *
     * @var array<int|string, array<int, mixed>>
     */
    protected array $_trackingInfo = [];

    /**
     * Generating tracking info
     */
    public function loadByHash(string $hash): static
    {
        $helper = Mage::helper('enterprise_rma');
        $data = $helper->decodeTrackingHash($hash);

        if (!empty($data)) {
            $this->setData($data['key'], $data['id']);
            $this->setProtectCode($data['hash']);

            if ((int) $this->getData('rma_id') > 0) {
                $this->getTrackingInfoByRma();
            } else {
                $this->getTrackingInfoByTrackId();
            }
        }
        return $this;
    }

    /**
     * Generating tracking info
     *
     * @return Enterprise_Rma_Model_Shipping|array<int, never>
     */
    public function loadPackage(string $hash): Enterprise_Rma_Model_Shipping|array
    {
        $data = Mage::helper('enterprise_rma')->decodeTrackingHash($hash);
        $package = [];
        if (!empty($data)) {
            $this->setData($data['key'], $data['id']);
            $this->setProtectCode($data['hash']);
            $rma = $this->_initRma();
            if ($rma) {
                $package = $rma->getShippingLabel();
            }
        }
        return $package;
    }

    /**
     * Retrieve tracking info
     *
     * @return array<int|string, array<int, mixed>>
     */
    public function getTrackingInfo(): array
    {
        return $this->_trackingInfo;
    }

    /**
     * Instantiate RMA model
     */
    protected function _initRma(): Enterprise_Rma_Model_Rma|false
    {
        $model = Mage::getModel('enterprise_rma/rma');
        if (!$model instanceof Enterprise_Rma_Model_Rma) {
            return false;
        }
        $rma = $model->load((int) $this->getData('rma_id'));
        if (!$rma->getEntityId() || $this->getData('protect_code') !== $rma->getProtectCode()) {
            return false;
        }
        return $rma;
    }

    /**
     * Retrieve all tracking by RMA id
     *
     * @return array<int|string, array<int, mixed>>
     */
    public function getTrackingInfoByRma(): array
    {
        $shipTrack = [];
        $rma = $this->_initRma();
        if ($rma) {
            $incrementId = (string) $rma->getIncrementId();
            $trackingInfos = [];

            foreach ($rma->getTrackingNumbers() as $track) {
                if ($track instanceof Enterprise_Rma_Model_Shipping) {
                    $trackingInfos[] = $track->getNumberDetail();
                }
            }
            $shipTrack[$incrementId] = $trackingInfos;
        }
        $this->_trackingInfo = $shipTrack;
        return $this->_trackingInfo;
    }

    /**
     * Retrieve tracking by tracking entity id
     *
     * @return array<int|string, array<int, mixed>>
     */
    public function getTrackingInfoByTrackId(): array
    {
        $track = Mage::getModel('enterprise_rma/shipping');
        if (!$track instanceof Enterprise_Rma_Model_Shipping) {
            return $this->_trackingInfo;
        }
        $track->load((int) $this->getData('track_id'));
        if ($track->getId() && $this->getData('protect_code') === $track->getProtectCode()) {
            $this->_trackingInfo = [[$track->getNumberDetail()]];
        }
        return $this->_trackingInfo;
    }
}
