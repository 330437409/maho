<?php

/**
 * CMS Hierarchy pages lock model.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Hierarchy_Lock extends Mage_Core_Model_Abstract
{
    protected ?Mage_Core_Model_Session_Abstract $_session = null;

    protected bool $_dataLoaded = false;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_cms/hierarchy_lock');
    }

    public function setSession(Mage_Core_Model_Session_Abstract $session): static
    {
        $this->_session = $session;
        return $this;
    }

    protected function _getSession(): Mage_Core_Model_Session_Abstract
    {
        if ($this->_session === null) {
            $session = Mage::getSingleton('admin/session');
            if (!$session instanceof Mage_Core_Model_Session_Abstract) {
                throw new Mage_Core_Exception('Admin session is unavailable.');
            }
            return $session;
        }
        return $this->_session;
    }

    public function loadLockData(): static
    {
        if (!$this->_dataLoaded) {
            $resource = $this->_getResource();
            if (!$resource instanceof Enterprise_Cms_Model_Resource_Hierarchy_Lock) {
                throw new Mage_Core_Exception('Hierarchy lock resource is unavailable.');
            }
            $this->addData($resource->getLockData());
            $this->_dataLoaded = true;
        }
        return $this;
    }

    public function isLocked(): bool
    {
        return $this->isEnabled() && $this->isActual();
    }

    public function isLockedByMe(): bool
    {
        return $this->isLocked() && $this->isLockOwner();
    }

    public function isLockedByOther(): bool
    {
        return $this->isLocked() && !$this->isLockOwner();
    }

    public function revalidate(): static
    {
        if (!$this->isEnabled()) {
            return $this;
        }
        if (!$this->isLocked() || $this->isLockedByMe()) {
            $this->lock();
        }
        return $this;
    }

    public function isActual(): bool
    {
        $this->loadLockData();
        if ($this->hasData('started_at') && (int) $this->getData('started_at') + $this->getLockLifeTime() > time()) {
            return true;
        }
        return false;
    }

    public function isEnabled(): bool
    {
        return $this->getLockLifeTime() > 0;
    }

    public function isLockOwner(): bool
    {
        $this->loadLockData();
        $session = $this->_getSession();
        $user = method_exists($session, 'getUser') ? $session->getUser() : null;
        $userId = is_object($user) && method_exists($user, 'getId') ? $user->getId() : null;
        if ((int) $this->getData('user_id') == (int) $userId
            && (string) $this->getData('session_id') === (string) $session->getSessionId()
        ) {
            return true;
        }
        return false;
    }

    public function lock(): static
    {
        $this->loadLockData();
        if ($this->getId()) {
            $this->delete();
        }

        $session = $this->_getSession();
        $user = method_exists($session, 'getUser') ? $session->getUser() : null;
        $userId = is_object($user) && method_exists($user, 'getId') ? $user->getId() : null;
        $userName = is_object($user) && method_exists($user, 'getName') ? $user->getName() : '';

        $this->setData([
            'user_id' => $userId,
            'user_name' => $userName,
            'session_id' => (string) $session->getSessionId(),
            'started_at' => time(),
        ]);
        $this->save();

        return $this;
    }

    public function getLockLifeTime(): int
    {
        $timeout = (int) Mage::getStoreConfig('cms/hierarchy/lock_timeout');
        return ($timeout != 0 && $timeout < 120) ? 120 : $timeout;
    }
}
