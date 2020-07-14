<?php

namespace Tofex\CatalogAdvancedFilter\Setup;

use Magento\Catalog\Model\Category;
use Magento\Eav\Model\Entity\Attribute\Backend\JsonEncoded;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Zend_Validate_Exception;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2020 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
class InstallSchema
    implements InstallSchemaInterface
{
    /** @var EavSetupFactory */
    protected $eavSetupFactory;

    /**
     * InstallSchema constructor.
     *
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(EavSetupFactory $eavSetupFactory)
    {
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * @param SchemaSetupInterface   $setup
     * @param ModuleContextInterface $context
     *
     * @throws LocalizedException
     * @throws Zend_Validate_Exception
     */
    public function install(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $setup->startSetup();

        $attributeCode = 'filter_configuration';

        $eavSetup = $this->eavSetupFactory->create();

        $eavSetup->removeAttribute(Category::ENTITY, $attributeCode);

        if ( ! $eavSetup->getAttribute(Category::ENTITY, $attributeCode)) {
            $eavSetup->addAttribute(Category::ENTITY, 'filter_configuration', array(
                'type'     => 'text',
                'label'    => 'Filter Configuration',
                'required' => false,
                'visible'  => false,
                'group'    => 'General Information',
                'backend'  => JsonEncoded::class
            ));
        }

        $setup->endSetup();
    }
}
