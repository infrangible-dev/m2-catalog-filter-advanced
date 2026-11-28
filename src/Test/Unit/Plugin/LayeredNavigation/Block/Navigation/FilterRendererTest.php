<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Plugin\LayeredNavigation\Block\Navigation;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Infrangible\CatalogFilterAdvanced\Plugin\LayeredNavigation\Block\Navigation\FilterRenderer;
use Infrangible\CatalogFilterAdvanced\Test\Unit\CreatesFilters;
use Magento\Catalog\Model\Layer\Filter\Price;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute;
use Magento\Framework\App\RequestInterface;
use Magento\LayeredNavigation\Block\Navigation\FilterRenderer as Subject;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the template and display settings for filters with another display type.
 */
#[AllowMockObjectsWithoutExpectations]
class FilterRendererTest extends TestCase
{
    use CreatesFilters;

    /**
     * Tests that a multi tile filter is rendered with the template of the module and the settings, and the renderer is
     * restored afterward.
     *
     * @return void
     */
    public function testAroundRenderMultiTile(): void
    {
        $subject = $this->createSubject();
        $plugin = $this->createPlugin();
        $rendered = [];

        $html = $plugin->aroundRender(
            $subject,
            static function () use ($subject, &$rendered): string {
                $rendered = [
                    'template' => $subject->getTemplate(),
                    'multi'    => $subject->getData('infrangible_multi_select'),
                    'tile'     => $subject->getData('infrangible_tile'),
                    'selected' => $subject->getData('infrangible_selected_values')
                ];

                return 'html';
            },
            $this->createColorFilter(DisplayType::MULTI_TILE)
        );

        self::assertSame('html', $html);
        self::assertSame(
            [
                'template' => 'Infrangible_CatalogFilterAdvanced::layer/filter.phtml',
                'multi'    => true,
                'tile'     => true,
                'selected' => ['50']
            ],
            $rendered
        );
        self::assertSame('Magento_LayeredNavigation::layer/filter.phtml', $subject->getTemplate());
        self::assertNull($subject->getData('infrangible_multi_select'));
    }

    /**
     * Tests that a single tile filter gets no selected values, and other filters keep Magento's template.
     *
     * @return void
     */
    public function testAroundRenderOtherTypes(): void
    {
        $subject = $this->createSubject();
        $plugin = $this->createPlugin();
        $templates = [];

        $proceed = static function () use ($subject, &$templates): string {
            $templates[] = [$subject->getTemplate(), $subject->getData('infrangible_selected_values')];

            return 'html';
        };

        $plugin->aroundRender($subject, $proceed, $this->createColorFilter(DisplayType::SINGLE_TILE));
        $plugin->aroundRender($subject, $proceed, $this->createColorFilter(DisplayType::SINGLE_SELECT));
        $plugin->aroundRender($subject, $proceed, $this->createStub(Price::class));

        self::assertSame(
            [
                ['Infrangible_CatalogFilterAdvanced::layer/filter.phtml', []],
                ['Magento_LayeredNavigation::layer/filter.phtml', null],
                ['Magento_LayeredNavigation::layer/filter.phtml', null]
            ],
            $templates
        );
    }

    /**
     * Returns the plugin with the selected value 50 of the color filter.
     *
     * @return FilterRenderer
     */
    private function createPlugin(): FilterRenderer
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn(string $key): ?string => $key === 'color' ? '50' : null
        );

        return new FilterRenderer(new Data($request));
    }

    /**
     * Returns the renderer with Magento's template.
     *
     * @return Subject
     */
    private function createSubject(): Subject
    {
        $subject = $this->getMockBuilder(Subject::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();

        $subject->setTemplate('Magento_LayeredNavigation::layer/filter.phtml');

        return $subject;
    }

    /**
     * Returns the color filter with the display type.
     *
     * @param string $displayType
     *
     * @return Attribute
     */
    private function createColorFilter(string $displayType): Attribute
    {
        return $this->createAttributeFilter($this->createAttribute($displayType));
    }
}
