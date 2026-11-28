<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit;

use Magento\CatalogSearch\Model\Layer\Filter\Attribute;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use PHPUnit\Framework\MockObject\Stub;

/**
 * Creates attributes and their filters with a display type for tests.
 */
trait CreatesFilters
{
    /**
     * Returns an attribute with the display type and input type.
     *
     * @param string $displayType
     * @param string $frontendInput
     *
     * @return AbstractAttribute&Stub
     */
    private function createAttribute(string $displayType, string $frontendInput = 'select'): AbstractAttribute&Stub
    {
        $attribute = $this->createStub(AbstractAttribute::class);
        $attribute->method('getData')->willReturnCallback(
            static function (string $key = '') use ($frontendInput, $displayType): ?string {
                $data = ['frontend_input' => $frontendInput, 'filter_display_type' => $displayType];

                return $data[ $key ] ?? null;
            }
        );

        return $attribute;
    }

    /**
     * Returns the color filter of the attribute.
     *
     * @param AbstractAttribute $attribute
     *
     * @return Attribute&Stub
     */
    private function createAttributeFilter(AbstractAttribute $attribute): Attribute&Stub
    {
        $filter = $this->createStub(Attribute::class);
        $filter->method('getAttributeModel')->willReturn($attribute);
        $filter->method('getRequestVar')->willReturn('color');

        return $filter;
    }
}
