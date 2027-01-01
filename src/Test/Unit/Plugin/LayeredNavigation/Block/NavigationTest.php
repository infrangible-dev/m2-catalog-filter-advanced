<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Plugin\LayeredNavigation\Block;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Infrangible\CatalogFilterAdvanced\Plugin\LayeredNavigation\Block\Navigation;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\Filter\Price;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\RequestInterface;
use Magento\LayeredNavigation\Block\Navigation as Subject;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the opened filters in the accordion of Luma's layered navigation.
 */
#[AllowMockObjectsWithoutExpectations]
class NavigationTest extends TestCase
{
    /** the filter list of Luma's template */
    private const LUMA_HTML = '<div class="block-content filter-content">
        <div class="filter-options" id="narrow-by-list" data-role="content" data-mage-init=\'
                        {
                            "accordion":
                            {
                                "openedState": "active",
                                "collapsible": true,
                                "active": false,
                                "multipleCollapsible": false
                            }
                        }\'>
            <div data-role="collapsible" class="filter-options-item"></div>
        </div></div>';

    /**
     * Tests that expanded filters and multi select filters with selected values are opened, counted among the shown
     * filters only.
     *
     * @return void
     */
    public function testAfterToHtml(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn(string $key): ?string => $key === 'color' ? '50,53' : null
        );

        $plugin = new Navigation(new Data($request));

        $subject = $this->createStub(Subject::class);
        $subject->method('getFilters')->willReturn(
            [
                $this->createPriceFilter(),
                $this->createAttributeFilter('material', DisplayType::SINGLE_SELECT, '1', 0),
                $this->createAttributeFilter('size', DisplayType::SINGLE_TILE, '1'),
                $this->createAttributeFilter('style', DisplayType::SINGLE_SELECT, '0'),
                $this->createAttributeFilter('color', DisplayType::MULTI_SELECT, '0')
            ]
        );

        $html = $plugin->afterToHtml($subject, self::LUMA_HTML);

        self::assertMatchesRegularExpression('/id="narrow-by-list"[^>]*data-mage-init=\'([^\']*)\'/', $html);
        preg_match('/data-mage-init=\'([^\']*)\'/', $html, $matches);

        $settings = json_decode($matches[ 1 ] ?? '', true);

        self::assertSame(
            [
                'accordion' => [
                    'openedState'         => 'active',
                    'collapsible'         => true,
                    'active'              => [1, 3],
                    'multipleCollapsible' => true
                ]
            ],
            $settings
        );
        self::assertStringContainsString('<div data-role="collapsible" class="filter-options-item"></div>', $html);
    }

    /**
     * Tests that the HTML stays unchanged without expanded filters and without Luma's accordion.
     *
     * @return void
     */
    public function testAfterToHtmlUnchanged(): void
    {
        $plugin = new Navigation(new Data($this->createStub(RequestInterface::class)));

        $subject = $this->createStub(Subject::class);
        $subject->method('getFilters')->willReturn(
            [$this->createAttributeFilter('style', DisplayType::MULTI_SELECT, '0')]
        );

        self::assertSame(self::LUMA_HTML, $plugin->afterToHtml($subject, self::LUMA_HTML));

        $expandedSubject = $this->createStub(Subject::class);
        $expandedSubject->method('getFilters')->willReturn(
            [$this->createAttributeFilter('style', DisplayType::SINGLE_SELECT, '1')]
        );

        $blankHtml = '<dl class="filter-options" id="narrow-by-list"><dt>Style</dt></dl>';

        self::assertSame($blankHtml, $plugin->afterToHtml($expandedSubject, $blankHtml));
        self::assertSame('', $plugin->afterToHtml($expandedSubject, ''));
    }

    /**
     * Returns a price filter with values.
     *
     * @return AbstractFilter
     */
    private function createPriceFilter(): AbstractFilter
    {
        $filter = $this->createStub(Price::class);
        $filter->method('getItemsCount')->willReturn(3);

        return $filter;
    }

    /**
     * Returns an attribute filter with settings.
     *
     * @param string $code
     * @param string $displayType
     * @param string $expanded
     * @param int $itemsCount
     *
     * @return AbstractFilter
     */
    private function createAttributeFilter(
        string $code,
        string $displayType,
        string $expanded,
        int $itemsCount = 2
    ): AbstractFilter {
        $attribute = $this->createStub(AbstractAttribute::class);
        $attribute->method('getData')->willReturnCallback(
            static function (string $key = '') use ($displayType, $expanded): ?string {
                $data = [
                    'frontend_input'      => 'select',
                    'filter_display_type' => $displayType,
                    'filter_expanded'     => $expanded
                ];

                return $data[ $key ] ?? null;
            }
        );

        $filter = $this->createStub(Attribute::class);
        $filter->method('getAttributeModel')->willReturn($attribute);
        $filter->method('getItemsCount')->willReturn($itemsCount);
        $filter->method('getRequestVar')->willReturn($code);

        return $filter;
    }

    /**
     * Expanded filters are opened in the filter list of Hyvä, too.
     *
     * @return void
     */
    public function testAfterToHtmlHyva(): void
    {
        $plugin = new Navigation(new Data($this->createStub(RequestInterface::class)));

        $subject = $this->createStub(Subject::class);
        $subject->method('getFilters')->willReturn(
            [
                $this->createAttributeFilter('style', DisplayType::SINGLE_SELECT, '0'),
                $this->createAttributeFilter('size', DisplayType::SINGLE_SELECT, '1')
            ]
        );

        self::assertSame(
            '<details class="card filter-option">Style</details>' .
            '<details class="card filter-option" open>Size</details>',
            $plugin->afterToHtml(
                $subject,
                '<details class="card filter-option">Style</details><details class="card filter-option">Size</details>'
            )
        );

        // Hyvä 1.3 and 1.4
        self::assertSame(
            '<div x-data="{ open: false }" class="filter-option card"></div>' .
            '<div x-data="{ open: true }" class="filter-option card"></div>',
            $plugin->afterToHtml(
                $subject,
                str_repeat('<div x-data="{ open: false }" class="filter-option card"></div>', 2)
            )
        );
        self::assertSame(
            '<div x-data="initFilterOption" class="filter-option card"></div>' .
            '<div x-data="initFilterOption" class="filter-option card" x-init="toggle"></div>',
            $plugin->afterToHtml(
                $subject,
                str_repeat('<div x-data="initFilterOption" class="filter-option card"></div>', 2)
            )
        );
    }
}
