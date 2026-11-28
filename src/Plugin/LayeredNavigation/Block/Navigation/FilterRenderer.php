<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Plugin\LayeredNavigation\Block\Navigation;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Magento\Catalog\Model\Layer\Filter\FilterInterface;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute;
use Magento\Framework\Exception\LocalizedException;
use Magento\LayeredNavigation\Block\Navigation\FilterRenderer as Subject;

/**
 * Renders the filters of attributes with another display type than Magento's with the template of this module.
 */
class FilterRenderer
{
    /** the template for filters with another display type */
    private const TEMPLATE = 'Infrangible_CatalogFilterAdvanced::layer/filter.phtml';

    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Renders the filter with the template of this module and gives the template the display settings.
     *
     * @param Subject $subject
     * @param callable $proceed
     * @param FilterInterface $filter
     *
     * @return string
     */
    public function aroundRender(Subject $subject, callable $proceed, FilterInterface $filter): string
    {
        $displayType = $this->getDisplayType($filter);

        if ($displayType === DisplayType::SINGLE_SELECT) {
            return (string)$proceed($filter);
        }

        $template = $subject->getTemplate();

        $multiSelect = in_array($displayType, [DisplayType::MULTI_SELECT, DisplayType::MULTI_TILE], true);

        $subject->setTemplate(self::TEMPLATE);
        $subject->setData('infrangible_multi_select', $multiSelect);
        $subject->setData(
            'infrangible_tile',
            in_array($displayType, [DisplayType::SINGLE_TILE, DisplayType::MULTI_TILE], true)
        );
        $subject->setData(
            'infrangible_selected_values',
            $multiSelect ? $this->helper->getSelectedValues($filter->getRequestVar()) : []
        );

        try {
            return (string)$proceed($filter);
        } finally {
            $subject->setTemplate($template);
            $subject->unsetData(['infrangible_multi_select', 'infrangible_tile', 'infrangible_selected_values']);
        }
    }

    /**
     * Returns the display type of the filter, Magento's single select for filters without an attribute.
     *
     * @param FilterInterface $filter
     *
     * @return string
     */
    private function getDisplayType(FilterInterface $filter): string
    {
        if (! $filter instanceof Attribute) {
            return DisplayType::SINGLE_SELECT;
        }

        try {
            return $this->helper->getDisplayType($filter->getAttributeModel());
        } catch (LocalizedException) {
            return DisplayType::SINGLE_SELECT;
        }
    }
}
