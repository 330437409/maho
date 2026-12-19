<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event Abstract event block
 */
abstract class Enterprise_CatalogEvent_Block_Event_Abstract extends Mage_Core_Block_Template
{
    /**
     * Event statuses titles
     *
     * @var array<string, string>
     */
    protected array $_statuses = [];

    /**
     * Initialize status titles
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $helper = Mage::helper('enterprise_catalogevent');
        $this->_statuses = [
            Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING => $helper->__('Coming Soon'),
            Enterprise_CatalogEvent_Model_Event::STATUS_OPEN     => $helper->__('Sale Ends In'),
            Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED   => $helper->__('Closed'),
        ];
    }

    /**
     * Return catalog event status text
     */
    public function getStatusText(Enterprise_CatalogEvent_Model_Event $event): string
    {
        $status = (string) $event->getStatus();

        return $this->_statuses[$status] ?? '';
    }

    /**
     * Return event formatted time
     */
    public function getEventTime(
        string $type,
        Enterprise_CatalogEvent_Model_Event $event,
        ?string $format = null,
    ): string {
        $format ??= $this->_getLocale()->getTimeFormat(Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);

        return $this->_getEventDate($type, $event, $format);
    }

    /**
     * Return event formatted date
     */
    public function getEventDate(
        string $type,
        Enterprise_CatalogEvent_Model_Event $event,
        ?string $format = null,
    ): string {
        $format ??= $this->_getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);

        return $this->_getEventDate($type, $event, $format);
    }

    /**
     * Return event formatted datetime
     */
    public function getEventDateTime(
        string $type,
        Enterprise_CatalogEvent_Model_Event $event,
    ): string {
        return $this->getEventDate($type, $event) . ' ' . $this->getEventTime($type, $event);
    }

    /**
     * Return event date by in store timezone, with specified format
     */
    protected function _getEventDate(
        string $type,
        Enterprise_CatalogEvent_Model_Event $event,
        string $format,
    ): string {
        $dateString = (string) $event->getData('date_' . $type);
        if ($dateString === '') {
            return '';
        }
        $date = DateTimeImmutable::createFromFormat(
            Mage_Core_Model_Locale::DATETIME_FORMAT,
            $dateString,
            new DateTimeZone(Mage_Core_Model_Locale::DEFAULT_TIMEZONE),
        );
        if ($date === false) {
            try {
                $date = new DateTimeImmutable(
                    $dateString,
                    new DateTimeZone(Mage_Core_Model_Locale::DEFAULT_TIMEZONE),
                );
            } catch (Exception) {
                return '';
            }
        }

        $timezone = (string) Mage::app()->getStore()->getConfig(
            Mage_Core_Model_Locale::XML_PATH_DEFAULT_TIMEZONE,
        );
        if ($timezone !== '') {
            $date = $date->setTimezone(new DateTimeZone($timezone));
        }
        $formatted = IntlDateFormatter::formatObject(
            $date,
            $format,
            $this->_getLocale()->getLocaleCode(),
        );
        return $formatted === false ? '' : $formatted;
    }

    /**
     * Return event time to close in seconds
     */
    public function getSecondsToClose(Enterprise_CatalogEvent_Model_Event $event): int
    {
        $endTime = strtotime((string) $event->getData('date_end'));
        $currentTime = time();

        return ($endTime === false ? 0 : $endTime) - $currentTime;
    }

    /**
     * Retrieve current locale
     */
    protected function _getLocale(): Mage_Core_Model_Locale
    {
        return Mage::app()->getLocale();
    }

    /**
     * Check availability to display event block
     */
    abstract public function canDisplay(): bool;
}
