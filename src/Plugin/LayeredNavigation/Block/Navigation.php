<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Plugin\LayeredNavigation\Block;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute;
use Magento\Framework\Exception\LocalizedException;
use Magento\LayeredNavigation\Block\Navigation as Subject;

/**
 * Opens filters when the page opens: those of attributes set to "Expanded", and those with several selectable values
 * when values are selected in them. Luma shows the filters in an accordion that starts with all filters closed; its
 * settings in the layered navigation are changed to open these filters, several at once. Themes without this accordion
 * (e.g. Blank, which shows all filters open) are not changed.
 */
class Navigation
{
    /** the accordion settings of the filter list in Luma's template */
    private const ACCORDION_PATTERN = '/(id="narrow-by-list"[^>]*?data-mage-init=\')([^\']*)(\')/';

    /** the start of a filter in the template of Hyvä themes */
    private const HYVA_PATTERN = '/<(details|div)(?=[^>]*\sclass="[^"]*\bfilter-option\b)[^>]*>/';

    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Opens the expanded filters in the filter list of Luma or Hyvä.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     */
    public function afterToHtml(Subject $subject, string $result): string
    {
        $isAccordion = str_contains($result, 'id="narrow-by-list"');

        if (! $isAccordion && preg_match(self::HYVA_PATTERN, $result) !== 1) {
            return $result;
        }

        $expandedIndexes = $this->getExpandedIndexes($subject);

        if (count($expandedIndexes) === 0) {
            return $result;
        }

        return $isAccordion ? $this->openAccordion($result, $expandedIndexes) :
            $this->openHyvaFilters($result, $expandedIndexes);
    }

    /**
     * Opens the filters in the list of Hyvä.
     *
     * @param string $html
     * @param int[] $expandedIndexes
     *
     * @return string
     */
    private function openHyvaFilters(string $html, array $expandedIndexes): string
    {
        $index = 0;

        return (string)preg_replace_callback(
            self::HYVA_PATTERN,
            static function (array $matches) use ($expandedIndexes, &$index): string {
                $isExpanded = in_array($index++, $expandedIndexes, true);
                $tag = $matches[ 0 ];

                if (! $isExpanded) {
                    return $tag;
                }

                if ($matches[ 1 ] === 'details') {
                    return substr($tag, 0, -1) . ' open>';
                }

                // Hyvä 1.3 and 1.4: the state is in the element or, in the theme for a strict CSP, in a component
                return str_contains($tag, 'open: false') ? str_replace('open: false', 'open: true', $tag) :
                    substr($tag, 0, -1) . ' x-init="toggle">';
            },
            $html
        );
    }

    /**
     * Opens the filters in the accordion of Luma.
     *
     * @param string $html
     * @param int[] $expandedIndexes
     *
     * @return string
     */
    private function openAccordion(string $html, array $expandedIndexes): string
    {
        return (string)preg_replace_callback(
            self::ACCORDION_PATTERN,
            static function (array $matches) use ($expandedIndexes): string {
                $settings = json_decode($matches[ 2 ], true);
                $accordion = is_array($settings) ? ($settings[ 'accordion' ] ?? null) : null;

                if (! is_array($settings) || ! is_array($accordion)) {
                    return $matches[ 0 ];
                }

                $accordion[ 'active' ] = $expandedIndexes;
                $accordion[ 'multipleCollapsible' ] = true;
                $settings[ 'accordion' ] = $accordion;

                return $matches[ 1 ] . json_encode($settings, JSON_HEX_APOS | JSON_UNESCAPED_SLASHES) . $matches[ 3 ];
            },
            $html,
            1
        );
    }

    /**
     * Returns the positions of the expanded filters.
     *
     * The positions count only the shown filters (those with values), as Luma's template does.
     *
     * @param Subject $subject
     *
     * @return int[]
     * @phpstan-return list<int>
     */
    private function getExpandedIndexes(Subject $subject): array
    {
        $expandedIndexes = [];
        $index = 0;

        foreach ($subject->getFilters() as $filter) {
            if (! $filter->getItemsCount()) {
                continue;
            }

            if ($filter instanceof Attribute && $this->isExpanded($filter)) {
                $expandedIndexes[] = $index;
            }

            $index++;
        }

        return $expandedIndexes;
    }

    /**
     * Checks whether the filter is set to "Expanded", or has several selectable values and values are selected in it.
     *
     * @param Attribute $filter
     *
     * @return bool
     */
    private function isExpanded(Attribute $filter): bool
    {
        try {
            $attribute = $filter->getAttributeModel();
        } catch (LocalizedException) {
            return false;
        }

        if ($this->helper->isExpanded($attribute)) {
            return true;
        }

        return $this->helper->isMultiSelect($attribute) &&
            count($this->helper->getSelectedValues($filter->getRequestVar())) > 0;
    }
}
