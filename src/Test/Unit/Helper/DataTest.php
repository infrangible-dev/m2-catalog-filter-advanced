<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Helper;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Magento\Catalog\Model\Layer\Filter\Price;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute as AttributeFilter;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the display settings of attributes and the selected values of filters.
 */
#[AllowMockObjectsWithoutExpectations]
class DataTest extends TestCase
{
    /**
     * Tests the display type: the setting for attributes with options, Magento's display for others.
     *
     * @return void
     */
    public function testGetDisplayType(): void
    {
        $helper = new Data($this->createStub(RequestInterface::class));

        self::assertSame(
            DisplayType::MULTI_TILE,
            $helper->getDisplayType($this->createAttribute('select', DisplayType::MULTI_TILE))
        );
        self::assertSame(
            DisplayType::MULTI_SELECT,
            $helper->getDisplayType($this->createAttribute('multiselect', DisplayType::MULTI_SELECT))
        );
        self::assertSame(
            DisplayType::SINGLE_SELECT,
            $helper->getDisplayType($this->createAttribute('price', DisplayType::MULTI_SELECT))
        );
        self::assertSame(
            DisplayType::SINGLE_SELECT,
            $helper->getDisplayType($this->createAttribute('select', 'slider'))
        );
        self::assertSame(
            DisplayType::SINGLE_SELECT,
            $helper->getDisplayType(
                $this->createAttribute('select', DisplayType::MULTI_SELECT, '{"swatch_input_type":"visual"}')
            )
        );
        self::assertSame(
            DisplayType::SINGLE_TILE,
            $helper->getDisplayType(
                $this->createAttribute('select', DisplayType::SINGLE_TILE, '{"update_product_preview_image":"0"}')
            )
        );
    }

    /**
     * Tests the checks for several selectable values, tiles and expanded filters.
     *
     * @return void
     */
    public function testDisplayChecks(): void
    {
        $helper = new Data($this->createStub(RequestInterface::class));

        $multiTile = $this->createAttribute('select', DisplayType::MULTI_TILE, null, '1');
        $singleTile = $this->createAttribute('select', DisplayType::SINGLE_TILE);
        $multiSelect = $this->createAttribute('select', DisplayType::MULTI_SELECT);

        self::assertTrue($helper->isMultiSelect($multiTile));
        self::assertTrue($helper->isTile($multiTile));
        self::assertTrue($helper->isExpanded($multiTile));
        self::assertFalse($helper->isMultiSelect($singleTile));
        self::assertTrue($helper->isTile($singleTile));
        self::assertFalse($helper->isExpanded($singleTile));
        self::assertTrue($helper->isMultiSelect($multiSelect));
        self::assertFalse($helper->isTile($multiSelect));
    }

    /**
     * Tests that only attribute filters with several selectable values return their attribute.
     *
     * @return void
     */
    public function testGetMultiSelectAttribute(): void
    {
        $helper = new Data($this->createStub(RequestInterface::class));

        $multiSelect = $this->createAttribute('select', DisplayType::MULTI_SELECT);
        $filter = $this->createStub(AttributeFilter::class);
        $filter->method('getAttributeModel')->willReturn($multiSelect);

        self::assertSame($multiSelect, $helper->getMultiSelectAttribute($filter));

        $singleFilter = $this->createStub(AttributeFilter::class);
        $singleFilter->method('getAttributeModel')->willReturn(
            $this->createAttribute('select', DisplayType::SINGLE_SELECT)
        );

        self::assertNull($helper->getMultiSelectAttribute($singleFilter));

        $brokenFilter = $this->createStub(AttributeFilter::class);
        $brokenFilter->method('getAttributeModel')->willThrowException(new LocalizedException(__('No attribute')));

        self::assertNull($helper->getMultiSelectAttribute($brokenFilter));
        self::assertNull($helper->getMultiSelectAttribute($this->createStub(Price::class)));
    }

    /**
     * Tests the selected values from the request: only option IDs, each once.
     *
     * @return void
     */
    public function testGetSelectedValues(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static function (string $key): array|string|int|null {
                $params = [
                    'color'    => '50, 53,50,,abc',
                    'size'     => 7,
                    'material' => ['1', '2'],
                    'empty'    => ''
                ];

                return $params[ $key ] ?? null;
            }
        );

        $helper = new Data($request);

        self::assertSame(['50', '53'], $helper->getSelectedValues('color'));
        self::assertSame(['7'], $helper->getSelectedValues('size'));
        self::assertSame([], $helper->getSelectedValues('material'));
        self::assertSame([], $helper->getSelectedValues('empty'));
        self::assertSame([], $helper->getSelectedValues('missing'));
    }

    /**
     * Tests adding and removing a value, and the parameter value.
     *
     * @return void
     */
    public function testToggleValue(): void
    {
        $helper = new Data($this->createStub(RequestInterface::class));

        self::assertSame(['50', '53'], $helper->toggleValue(['50'], '53'));
        self::assertSame(['53'], $helper->toggleValue(['50', '53'], '50'));
        self::assertSame([], $helper->toggleValue(['50'], '50'));
        self::assertSame('50,53', $helper->getParamValue(['50', '53']));
        self::assertNull($helper->getParamValue([]));
    }

    /**
     * Returns an attribute with input type and settings.
     *
     * @param string $frontendInput
     * @param string $displayType
     * @param string|null $additionalData
     * @param string $expanded
     *
     * @return AbstractAttribute
     */
    private function createAttribute(
        string $frontendInput,
        string $displayType,
        ?string $additionalData = null,
        string $expanded = '0'
    ): AbstractAttribute {
        $attribute = $this->createStub(AbstractAttribute::class);
        $attribute->method('getData')->willReturnCallback(
            static function (string $key = '') use ($frontendInput, $displayType, $additionalData, $expanded): ?string {
                $data = [
                    'frontend_input'      => $frontendInput,
                    'filter_display_type' => $displayType,
                    'filter_expanded'     => $expanded,
                    'additional_data'     => $additionalData
                ];

                return $data[ $key ] ?? null;
            }
        );

        return $attribute;
    }
}
