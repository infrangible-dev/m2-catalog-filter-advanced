<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Plugin\CatalogSearch\Model\Layer\Filter;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Infrangible\CatalogFilterAdvanced\Plugin\CatalogSearch\Model\Layer\Filter\Attribute;
use Infrangible\CatalogFilterAdvanced\Test\Unit\CreatesFilters;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\Item;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\Catalog\Model\Layer\State;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute as Subject;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection;
use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests applying filters with several selectable values.
 */
#[AllowMockObjectsWithoutExpectations]
class AttributeTest extends TestCase
{
    use CreatesFilters;

    /** @var array<int, array{0: string, 1: mixed}> the filters added to the product collection */
    private array $collectionFilters = [];

    /** @var array<int, array<string, mixed>> the data of the applied filter items */
    private array $stateItems = [];

    /**
     * Tests that all selected values filter the collection and are listed one by one, and the filter keeps its values.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testAroundApplyMultiSelect(): void
    {
        $subject = $this->createSubject(DisplayType::MULTI_SELECT);
        $plugin = $this->createPlugin('50,53');
        $proceeded = false;

        $result = $plugin->aroundApply(
            $subject,
            static function () use (&$proceeded): void {
                $proceeded = true;
            },
            $this->createStub(RequestInterface::class)
        );

        self::assertSame($subject, $result);
        self::assertFalse($proceeded);
        self::assertSame([['color', [50, 53]]], $this->collectionFilters);
        self::assertSame(['Red', 'Blue'], array_column($this->stateItems, 'label'));
        self::assertSame(['50', '53'], array_column($this->stateItems, 'value'));
        self::assertSame($subject, $this->stateItems[ 0 ][ 'filter' ]);
    }

    /**
     * Tests one selected value, no value, and filters with Magento's display.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testAroundApplyOtherCases(): void
    {
        $this->createPlugin('53')->aroundApply(
            $this->createSubject(DisplayType::MULTI_TILE),
            static function (): void {
            },
            $this->createStub(RequestInterface::class)
        );

        self::assertSame([['color', 53]], $this->collectionFilters);

        $this->createPlugin('abc')->aroundApply(
            $this->createSubject(DisplayType::MULTI_SELECT),
            static function (): void {
            },
            $this->createStub(RequestInterface::class)
        );

        self::assertCount(1, $this->collectionFilters);

        $proceeded = false;

        $this->createPlugin('50,53')->aroundApply(
            $this->createSubject(DisplayType::SINGLE_TILE),
            static function () use (&$proceeded): void {
                $proceeded = true;
            },
            $this->createStub(RequestInterface::class)
        );

        self::assertTrue($proceeded);
        self::assertCount(1, $this->collectionFilters);
    }

    /**
     * Tests that selected values without products are added to the values of the filter, once.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testAfterGetItems(): void
    {
        $shownItem = $this->createFilterItem();
        $shownItem->setData('value', '50');

        $subject = $this->createSubject(DisplayType::MULTI_SELECT);
        $items = $this->createPlugin('50,53')->afterGetItems($subject, [$shownItem]);

        self::assertCount(2, $items);
        self::assertSame($shownItem, $items[ 0 ]);
        self::assertSame(
            ['filter' => $subject, 'label' => 'Blue', 'value' => '53', 'count' => 0],
            [
                'filter' => $items[ 1 ]->getData('filter'),
                'label'  => $items[ 1 ]->getData('label'),
                'value'  => $items[ 1 ]->getData('value'),
                'count'  => $items[ 1 ]->getData('count')
            ]
        );

        $singleItems = $this->createPlugin('50,53')->afterGetItems(
            $this->createSubject(DisplayType::SINGLE_TILE),
            [$shownItem]
        );

        self::assertSame([$shownItem], $singleItems);
    }

    /**
     * Returns the plugin with the selected values of the color filter in the request.
     *
     * @param string $colorParam
     *
     * @return Attribute
     */
    private function createPlugin(string $colorParam): Attribute
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn(string $key): ?string => $key === 'color' ? $colorParam : null
        );

        $itemFactory = $this->createStub(ItemFactory::class);
        $itemFactory->method('create')->willReturnCallback(
            fn(): Item => $this->createFilterItem()
        );

        return new Attribute(new Data($request), $itemFactory);
    }

    /**
     * Returns a filter item that keeps its data.
     *
     * @return Item
     */
    private function createFilterItem(): Item
    {
        return $this->getMockBuilder(Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
    }

    /**
     * Returns the color filter with the display type, its layer, collection and state.
     *
     * @param string $displayType
     *
     * @return Subject
     */
    private function createSubject(string $displayType): Subject
    {
        $source = $this->createStub(AbstractSource::class);
        $source->method('getOptionText')->willReturnCallback(
            static fn(string $value): string => $value === '50' ? 'Red' : 'Blue'
        );

        $attribute = $this->createAttribute($displayType);
        $attribute->method('getAttributeCode')->willReturn('color');
        $attribute->method('getSource')->willReturn($source);

        $collection = $this->createStub(Collection::class);
        $collection->method('addFieldToFilter')->willReturnCallback(
            function (string $field, mixed $condition) use (&$collection): Collection {
                $this->collectionFilters[] = [$field, $condition];

                return $collection;
            }
        );

        $state = $this->createStub(State::class);
        $state->method('addFilter')->willReturnCallback(
            function (Item $item) use (&$state): State {
                $this->stateItems[] = [
                    'filter' => $item->getData('filter'),
                    'label'  => $item->getData('label'),
                    'value'  => $item->getData('value')
                ];

                return $state;
            }
        );

        $layer = $this->createStub(Layer::class);
        $layer->method('getProductCollection')->willReturn($collection);
        $layer->method('getState')->willReturn($state);

        $subject = $this->createAttributeFilter($attribute);
        $subject->method('getLayer')->willReturn($layer);

        return $subject;
    }
}
