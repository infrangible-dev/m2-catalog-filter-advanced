<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Plugin\Catalog\Model\Layer\Filter;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\Filter\Item as Subject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Theme\Block\Html\Pager;

/**
 * Links of filters with several selectable values: a value is added to or removed from the selected values instead of
 * replacing them, and removing an applied value keeps the other values of the filter.
 */
class Item
{
    /**
     * @param Data $helper
     * @param UrlInterface $url
     * @param Pager $htmlPagerBlock
     */
    public function __construct(
        protected Data $helper,
        protected UrlInterface $url,
        protected Pager $htmlPagerBlock
    ) {
    }

    /**
     * Returns the link that adds the value to the selected values of the filter, or removes it if it is selected.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     * @throws LocalizedException
     */
    public function afterGetUrl(Subject $subject, string $result): string
    {
        $filter = $this->getMultiSelectFilter($subject);

        if ($filter === null) {
            return $result;
        }

        $requestVar = $filter->getRequestVar();

        $values = $this->helper->toggleValue(
            $this->helper->getSelectedValues($requestVar),
            $this->getValue($subject)
        );

        return $this->url->getUrl(
            '*/*/*',
            [
                '_current'     => true,
                '_use_rewrite' => true,
                '_query'       => [
                    $requestVar                                => $this->helper->getParamValue($values),
                    $this->htmlPagerBlock->getPageVarName() => null
                ]
            ]
        );
    }

    /**
     * Returns the link that removes only this value from the selected values of the filter.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     * @throws LocalizedException
     */
    public function afterGetRemoveUrl(Subject $subject, string $result): string
    {
        $filter = $this->getMultiSelectFilter($subject);

        if ($filter === null) {
            return $result;
        }

        $requestVar = $filter->getRequestVar();

        $values = array_values(
            array_diff(
                $this->helper->getSelectedValues($requestVar),
                [$this->getValue($subject)]
            )
        );

        return $this->url->getUrl(
            '*/*/*',
            [
                '_current'     => true,
                '_use_rewrite' => true,
                '_query'       => [$requestVar => $this->helper->getParamValue($values)],
                '_escape'      => true
            ]
        );
    }

    /**
     * Returns the filter of the item if several of its values can be selected.
     *
     * @param Subject $subject
     *
     * @return AbstractFilter|null
     * @throws LocalizedException
     */
    private function getMultiSelectFilter(Subject $subject): ?AbstractFilter
    {
        $filter = $subject->getFilter();

        return $this->helper->getMultiSelectAttribute($filter) === null ? null : $filter;
    }

    /**
     * Returns the value of the filter item.
     *
     * @param Subject $subject
     *
     * @return string
     */
    private function getValue(Subject $subject): string
    {
        $value = $subject->getData('value');

        return is_scalar($value) ? (string)$value : '';
    }
}
