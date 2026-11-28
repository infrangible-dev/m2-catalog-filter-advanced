<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Observer;

use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Infrangible\CatalogFilterAdvanced\Observer\AddFrontTabFields;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\Fieldset;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the fields added to the tab "Storefront Properties" of product attributes.
 */
#[AllowMockObjectsWithoutExpectations]
class AddFrontTabFieldsTest extends TestCase
{
    /**
     * Tests that both fields are added after the position, with the display types and yes/no.
     *
     * @return void
     */
    public function testExecute(): void
    {
        $addedFields = [];

        $fieldset = $this->createStub(Fieldset::class);
        $fieldset->method('addField')->willReturnCallback(
            function (string $elementId, string $type, array $config, string $after) use (&$addedFields): Fieldset {
                $addedFields[ $elementId ] = [$type, $config[ 'name' ], count($config[ 'values' ]), $after];

                return $this->createField();
            }
        );

        $observer = new Observer(['form' => $this->createForm($fieldset)]);

        $this->createObserver()->execute($observer);

        self::assertSame(
            [
                'filter_display_type' => ['select', 'filter_display_type', 4, 'position'],
                'filter_expanded'     => ['select', 'filter_expanded', 2, 'filter_display_type']
            ],
            $addedFields
        );
    }

    /**
     * Tests that nothing is added when the form has no fieldset "front_fieldset", or there is no form.
     *
     * @return void
     */
    public function testExecuteWithoutFields(): void
    {
        $form = $this->createMock(Form::class);
        $form->expects($this->once())->method('getElement')->with('front_fieldset')->willReturn(null);

        $this->createObserver()->execute(new Observer(['form' => $form]));
        $this->createObserver()->execute(new Observer());
    }

    /**
     * Returns the observer.
     *
     * @return AddFrontTabFields
     */
    private function createObserver(): AddFrontTabFields
    {
        $yesNo = $this->createStub(Yesno::class);
        $yesNo->method('toOptionArray')->willReturn(
            [['value' => 1, 'label' => __('Yes')], ['value' => 0, 'label' => __('No')]]
        );

        return new AddFrontTabFields(new DisplayType(), $yesNo);
    }

    /**
     * Returns a form with the fieldset "front_fieldset".
     *
     * @param Fieldset $fieldset
     *
     * @return Form
     */
    private function createForm(Fieldset $fieldset): Form
    {
        $form = $this->createStub(Form::class);
        $form->method('getElement')->willReturn($fieldset);

        return $form;
    }

    /**
     * Returns an added field.
     *
     * @return Fieldset
     */
    private function createField(): Fieldset
    {
        return $this->createStub(Fieldset::class);
    }
}
