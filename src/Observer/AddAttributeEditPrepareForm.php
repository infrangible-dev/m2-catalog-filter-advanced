<?php

namespace Tofex\CatalogAdvancedFilter\Observer;

use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Config\Model\Config\Source\YesnoFactory;
use Magento\Framework\Data\Form;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Tofex\CatalogAdvancedFilter\Helper\Data;
use Tofex\Util\Helper\RegistryHelper;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2020 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
class AddAttributeEditPrepareForm
    implements ObserverInterface
{
    /** @var Data */
    protected $helper;

    /** @var RegistryHelper */
    protected $registryHelper;

    /** @var YesnoFactory */
    protected $yesNoModel;

    /**
     * AddAttributeEditPrepareForm constructor.
     *
     * @param Data           $helper
     * @param RegistryHelper $registryHelper
     * @param YesnoFactory   $yesNoModel
     */
    public function __construct(Data $helper, RegistryHelper $registryHelper, YesnoFactory $yesNoModel)
    {
        $this->helper = $helper;
        $this->registryHelper = $registryHelper;
        $this->yesNoModel = $yesNoModel;
    }

    /**
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer)
    {
        /** @var Attribute $attribute */
        $attribute = $this->registryHelper->registry('entity_attribute');

        /** @var Form $form */
        $form = $observer->getData('form');

        $fieldset = $form->addFieldset('advanced_filter_fieldset', array('legend' => __('Filter Configuration')));

        $fieldset->addField('display_type', 'select', array(
            'name'    => 'display_type',
            'label'   => __('Display Type'),
            'title'   => __('Display Type'),
            'options' => $this->helper->getDisplayTypes($attribute, false)
        ));

        $fieldset->addField('is_closed', 'select', array(
            'name'    => 'is_closed',
            'label'   => __('Closed'),
            'title'   => __('Closed'),
            'options' => $this->yesNoModel->create()->toArray()
        ));
    }
}
