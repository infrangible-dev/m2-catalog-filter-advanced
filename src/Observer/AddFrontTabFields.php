<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Observer;

use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\Fieldset;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds the fields "Display Type in Layered Navigation" and "Expanded in Layered Navigation" to the tab "Storefront
 * Properties" of the product attribute form, after the fields of the layered navigation.
 */
class AddFrontTabFields implements ObserverInterface
{
    /**
     * @param DisplayType $displayType
     * @param Yesno $yesNo
     */
    public function __construct(protected DisplayType $displayType, protected Yesno $yesNo)
    {
    }

    /**
     * Adds the fields to the fieldset of the storefront properties.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $form = $observer->getData('form');

        if (! $form instanceof Form) {
            return;
        }

        $fieldset = $form->getElement('front_fieldset');

        if (! $fieldset instanceof Fieldset) {
            return;
        }

        $fieldset->addField(
            'filter_display_type',
            'select',
            [
                'name'   => 'filter_display_type',
                'label'  => __('Display Type in Layered Navigation'),
                'title'  => __('Display Type in Layered Navigation'),
                'note'   => __(
                    'Multi: shoppers can select several values and see products with any of them. Not for swatches.'
                ),
                'values' => $this->displayType->toOptionArray()
            ],
            'position' // @phpstan-ignore argument.type (Magento accepts the id of the previous field)
        );

        $fieldset->addField(
            'filter_expanded',
            'select',
            [
                'name'   => 'filter_expanded',
                'label'  => __('Expanded in Layered Navigation'),
                'title'  => __('Expanded in Layered Navigation'),
                'note'   => __('Shows the values of this filter when the page opens, instead of only its name.'),
                'values' => $this->yesNo->toOptionArray()
            ],
            'filter_display_type' // @phpstan-ignore argument.type (Magento accepts the id of the previous field)
        );
    }
}
