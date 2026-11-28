<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Plugin\Catalog\Model\Layer\Filter;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Infrangible\CatalogFilterAdvanced\Plugin\Catalog\Model\Layer\Filter\Item;
use Infrangible\CatalogFilterAdvanced\Test\Unit\CreatesFilters;
use Magento\Catalog\Model\Layer\Filter\Item as Subject;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Theme\Block\Html\Pager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the links of filter values with several selectable values.
 */
#[AllowMockObjectsWithoutExpectations]
class ItemTest extends TestCase
{
    use CreatesFilters;

    /** @var array<int, array<string, mixed>> the parameters of the created URLs */
    private array $urlParams = [];

    /**
     * Tests adding and removing values in the links of the filter, and removing one applied value.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testMultiSelectUrls(): void
    {
        $plugin = $this->createPlugin('50');

        self::assertSame('url', $plugin->afterGetUrl($this->createItem(DisplayType::MULTI_SELECT, '53'), 'core'));
        self::assertSame(
            ['color' => '50,53', 'p' => null],
            $this->urlParams[ 0 ][ '_query' ]
        );
        self::assertTrue($this->urlParams[ 0 ][ '_current' ]);

        $plugin->afterGetUrl($this->createItem(DisplayType::MULTI_TILE, '50'), 'core');

        self::assertSame(['color' => null, 'p' => null], $this->urlParams[ 1 ][ '_query' ]);

        $plugin->afterGetRemoveUrl($this->createItem(DisplayType::MULTI_SELECT, '50'), 'core');

        self::assertSame(['color' => null], $this->urlParams[ 2 ][ '_query' ]);
        self::assertTrue($this->urlParams[ 2 ][ '_escape' ]);
    }

    /**
     * Tests removing one of several applied values.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testRemoveOneOfSeveralValues(): void
    {
        $plugin = $this->createPlugin('50,53,57');

        $plugin->afterGetRemoveUrl($this->createItem(DisplayType::MULTI_SELECT, '53'), 'core');

        self::assertSame(['color' => '50,57'], $this->urlParams[ 0 ][ '_query' ]);
    }

    /**
     * Tests that links of other filters stay Magento's.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testSingleSelectUrls(): void
    {
        $plugin = $this->createPlugin('50');

        self::assertSame('core', $plugin->afterGetUrl($this->createItem(DisplayType::SINGLE_TILE, '53'), 'core'));
        self::assertSame(
            'core-remove',
            $plugin->afterGetRemoveUrl($this->createItem(DisplayType::SINGLE_SELECT, '50'), 'core-remove')
        );
        self::assertSame([], $this->urlParams);
    }

    /**
     * Returns the plugin with the selected values of the color filter in the request.
     *
     * @param string $colorParam
     *
     * @return Item
     */
    private function createPlugin(string $colorParam): Item
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn(string $key): ?string => $key === 'color' ? $colorParam : null
        );

        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            function (string $route, array $params): string {
                $this->urlParams[] = $params;

                return 'url';
            }
        );

        $pager = $this->createStub(Pager::class);
        $pager->method('getPageVarName')->willReturn('p');

        return new Item(new Data($request), $url, $pager);
    }

    /**
     * Returns a value of the color filter with the display type.
     *
     * @param string $displayType
     * @param string $value
     *
     * @return Subject
     */
    private function createItem(string $displayType, string $value): Subject
    {
        $filter = $this->createAttributeFilter($this->createAttribute($displayType));

        $item = $this->createStub(Subject::class);
        $item->method('getFilter')->willReturn($filter);
        $item->method('getData')->willReturnCallback(
            static fn(string $key = ''): ?string => $key === 'value' ? $value : null
        );

        return $item;
    }
}
