<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Plugin\CatalogSearch\Model\Layer\Filter;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Magento\Catalog\Model\Layer\Filter\Item;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute as Subject;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Applies filters with several selectable values: products with any of the selected values are shown, every value
 * gets its own entry in the list of applied filters, and the filter stays visible so that more values can be added.
 * Selected values stay in the list of the filter even when other filters leave no products with them, so that they can
 * be deselected there.
 */
class Attribute
{
    /**
     * @param Data $helper
     * @param ItemFactory $filterItemFactory
     */
    public function __construct(protected Data $helper, protected ItemFactory $filterItemFactory)
    {
    }

    /**
     * Applies the selected values of a filter with several selectable values; other filters are applied by Magento.
     *
     * @param Subject $subject
     * @param callable $proceed
     * @param RequestInterface $request
     *
     * @return Subject
     * @throws LocalizedException
     */
    public function aroundApply(Subject $subject, callable $proceed, RequestInterface $request): Subject
    {
        $attribute = $this->helper->getMultiSelectAttribute($subject);

        if ($attribute === null) {
            $proceed($request);

            return $subject;
        }

        $values = $this->helper->getSelectedValues($subject->getRequestVar());

        if (count($values) === 0) {
            return $subject;
        }

        $subject->getLayer()->getProductCollection()->addFieldToFilter(
            $attribute->getAttributeCode(),
            count($values) === 1 ? (int)$values[ 0 ] : array_map('intval', $values)
        );

        $state = $subject->getLayer()->getState();

        foreach ($values as $value) {
            $state->addFilter($this->createItem($subject, $attribute, $value));
        }

        return $subject;
    }

    /**
     * Adds the selected values without products to the values of a filter with several selectable values.
     *
     * @param Subject $subject
     * @param Item[] $result
     * @phpstan-param array<int, Item> $result
     *
     * @return Item[]
     * @phpstan-return array<int, Item>
     * @throws LocalizedException
     */
    public function afterGetItems(Subject $subject, array $result): array
    {
        $attribute = $this->helper->getMultiSelectAttribute($subject);

        if ($attribute === null) {
            return $result;
        }

        $shownValues = [];

        foreach ($result as $item) {
            $value = $item->getData('value');

            if (is_scalar($value)) {
                $shownValues[] = (string)$value;
            }
        }

        foreach ($this->helper->getSelectedValues($subject->getRequestVar()) as $value) {
            if (! in_array($value, $shownValues, true)) {
                $result[] = $this->createItem($subject, $attribute, $value);
            }
        }

        return $result;
    }

    /**
     * Creates a value of the filter without products.
     *
     * @param Subject $subject
     * @param AbstractAttribute $attribute
     * @param string $value
     *
     * @return Item
     * @throws LocalizedException
     */
    private function createItem(Subject $subject, AbstractAttribute $attribute, string $value): Item
    {
        $label = $attribute->getSource()->getOptionText($value);

        $item = $this->filterItemFactory->create();
        $item->setData('filter', $subject);
        $item->setData('label', $label === false ? $value : $label);
        $item->setData('value', $value);
        $item->setData('count', 0);

        return $item;
    }
}
