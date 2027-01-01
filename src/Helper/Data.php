<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Helper;

use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute as AttributeFilter;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * The settings of the attributes for the layered navigation, and the values selected in a filter.
 */
class Data
{
    /** input types of attributes whose options can be shown in another way */
    private const OPTION_INPUT_TYPES = ['select', 'multiselect'];

    /**
     * @param RequestInterface $request
     */
    public function __construct(protected RequestInterface $request)
    {
    }

    /**
     * Returns the display type of the attribute in the layered navigation.
     *
     * Attributes without options and swatch attributes (shown by Magento's swatch renderer) always use Magento's
     * display (single select).
     *
     * @param AbstractAttribute $attribute
     *
     * @return string
     */
    public function getDisplayType(AbstractAttribute $attribute): string
    {
        if (! in_array($attribute->getData('frontend_input'), self::OPTION_INPUT_TYPES, true) ||
            $this->isSwatchAttribute($attribute)) {

            return DisplayType::SINGLE_SELECT;
        }

        $displayType = $attribute->getData('filter_display_type');

        return in_array(
            $displayType,
            [DisplayType::MULTI_SELECT, DisplayType::SINGLE_TILE, DisplayType::MULTI_TILE],
            true
        ) ? $displayType : DisplayType::SINGLE_SELECT;
    }

    /**
     * Checks whether several values of the attribute can be selected at once.
     *
     * @param AbstractAttribute $attribute
     *
     * @return bool
     */
    public function isMultiSelect(AbstractAttribute $attribute): bool
    {
        return in_array(
            $this->getDisplayType($attribute),
            [DisplayType::MULTI_SELECT, DisplayType::MULTI_TILE],
            true
        );
    }

    /**
     * Checks whether the values of the attribute are shown as tiles.
     *
     * @param AbstractAttribute $attribute
     *
     * @return bool
     */
    public function isTile(AbstractAttribute $attribute): bool
    {
        return in_array(
            $this->getDisplayType($attribute),
            [DisplayType::SINGLE_TILE, DisplayType::MULTI_TILE],
            true
        );
    }

    /**
     * Checks whether the filter of the attribute shows its values when the page opens.
     *
     * @param AbstractAttribute $attribute
     *
     * @return bool
     */
    public function isExpanded(AbstractAttribute $attribute): bool
    {
        $expanded = $attribute->getData('filter_expanded');

        return is_scalar($expanded) && (string)$expanded === '1';
    }

    /**
     * Returns the attribute of a filter with several selectable values, or null for other filters.
     *
     * @param AbstractFilter $filter
     *
     * @return AbstractAttribute|null
     */
    public function getMultiSelectAttribute(AbstractFilter $filter): ?AbstractAttribute
    {
        // the values of an attribute landing page are no selection of the visitor
        if (! $filter instanceof AttributeFilter || $filter->getData('infrangible_fixed')) {
            return null;
        }

        try {
            $attribute = $filter->getAttributeModel();
        } catch (LocalizedException) {
            return null;
        }

        return $this->isMultiSelect($attribute) ? $attribute : null;
    }

    /**
     * Returns the option IDs selected in the request parameter of a filter, e.g. "12,15" for two values.
     *
     * @param string $requestVar
     *
     * @return string[]
     * @phpstan-return list<string>
     */
    public function getSelectedValues(string $requestVar): array
    {
        $value = $this->request->getParam($requestVar);

        if (! is_string($value) && ! is_int($value)) {
            return [];
        }

        $values = [];

        foreach (explode(',', (string)$value) as $optionId) {
            $optionId = trim($optionId);

            if (ctype_digit($optionId) && ! in_array($optionId, $values, true)) {
                $values[] = $optionId;
            }
        }

        return $values;
    }

    /**
     * Returns the selected values with the value added, or without it if it is selected already.
     *
     * @param string[] $selectedValues
     * @param string $value
     * @phpstan-param list<string> $selectedValues
     *
     * @return string[]
     * @phpstan-return list<string>
     */
    public function toggleValue(array $selectedValues, string $value): array
    {
        if (in_array($value, $selectedValues, true)) {
            return array_values(array_diff($selectedValues, [$value]));
        }

        $selectedValues[] = $value;

        return $selectedValues;
    }

    /**
     * Returns the request parameter value of the selected values, or null if none is selected.
     *
     * @param string[] $values
     * @phpstan-param list<string> $values
     *
     * @return string|null
     */
    public function getParamValue(array $values): ?string
    {
        return count($values) > 0 ? implode(',', $values) : null;
    }

    /**
     * Checks whether the attribute is shown with swatches (visual or text).
     *
     * @param AbstractAttribute $attribute
     *
     * @return bool
     */
    private function isSwatchAttribute(AbstractAttribute $attribute): bool
    {
        $additionalData = $attribute->getData('additional_data');

        if (! is_string($additionalData) || $additionalData === '') {
            return false;
        }

        $data = json_decode($additionalData, true);

        return is_array($data) && in_array($data[ 'swatch_input_type' ] ?? null, ['visual', 'text'], true);
    }
}
