<?php

namespace Tofex\CatalogAdvancedFilter\Setup;

use Magento\Catalog\Model\Category;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2016-2019 Tofex UG (http://www.tofex.de)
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
                'backend'  => 'eav/entity_attribute_backend_serialized'
            ));
        }

        $setup->endSetup();
    }
}
