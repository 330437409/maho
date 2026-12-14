<?php

/**
 * JSON endpoints for the China administrative region cascade.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_RegionController extends Mage_Core_Controller_Front_Action
{
    #[Maho\Config\Route('/china_regions/region/provinces', methods: ['GET'])]
    public function provincesAction(): void
    {
        if (!Mage::helper('chinaregions')->isEnabled()) {
            $this->sendJson([]);
            return;
        }

        $service = Mage::getService('chinaregions/region');
        $this->sendJson(array_map(
            $this->toArray(...),
            $service->getProvinces(),
        ));
    }

    #[Maho\Config\Route('/china_regions/region/children', methods: ['GET'])]
    public function childrenAction(): void
    {
        if (!Mage::helper('chinaregions')->isEnabled()) {
            $this->sendJson([]);
            return;
        }

        $parentId = (int) $this->getRequest()->getParam('parent_id');
        if ($parentId <= 0) {
            $this->sendJson([]);
            return;
        }

        $service = Mage::getService('chinaregions/region');
        $this->sendJson(array_map(
            $this->toArray(...),
            $service->getChildren($parentId),
        ));
    }

    #[Maho\Config\Route('/china_regions/region/path', methods: ['GET'])]
    public function pathAction(): void
    {
        if (!Mage::helper('chinaregions')->isEnabled()) {
            $this->sendJson([]);
            return;
        }

        $id = (int) $this->getRequest()->getParam('id');
        if ($id <= 0) {
            $this->sendJson([]);
            return;
        }

        try {
            $service = Mage::getService('chinaregions/region');
            $this->sendJson(array_map(
                $this->toArray(...),
                $service->getPathById($id),
            ));
        } catch (Mage_Core_Exception_NoSuchEntity) {
            $this->sendJson([]);
        }
    }

    /**
     * @return array{id: int, name: string, level: int, adcode: string, region_id: int|null}
     */
    private function toArray(Maho_ChinaRegions_Model_Region $region): array
    {
        return [
            'id' => (int) $region->getRegionNodeId(),
            'name' => (string) $region->getName(),
            'level' => (int) $region->getLevel(),
            'adcode' => (string) $region->getAdcode(),
            'region_id' => $region->getRegionId(),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $data
     */
    private function sendJson(array $data): void
    {
        $this->getResponse()
            ->setHeader('Content-Type', 'application/json', true)
            ->setBody(Mage::helper('core')->jsonEncode($data));
    }
}
