<?php

namespace Tofex\CatalogAdvancedFilter\Setup;

use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UpgradeSchemaInterface;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2016-2019 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
class UpgradeSchema
    implements UpgradeSchemaInterface
{
    /**
     * Upgrades DB schema for a module
     *
     * @param SchemaSetupInterface   $setup
     * @param ModuleContextInterface $context
     *
     * @return void
     */
    public function upgrade(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $setup->startSetup();

        $catalogEavAttributeTable = $setup->getTable('catalog_eav_attribute');

        $setup->getConnection()->addColumn($catalogEavAttributeTable, 'display_type',
            "VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Display Type'");

        $setup->getConnection()
            ->addColumn($catalogEavAttributeTable, 'is_closed', "TINYINT(1) NOT NULL DEFAULT '0' COMMENT 'Is Closed'");

        $catalogEavAttributeTable = $setup->getTable('catalog_eav_attribute');

        $setup->getConnection()
            ->update($catalogEavAttributeTable, array('display_type' => 'single_select'), 'is_filterable = 1');

        $setup->endSetup();
    }
}
