<?php

namespace Tofex\CatalogAdvancedFilter\Model;

use Magento\Framework\Data\Collection;
use Tofex\CatalogAdvancedFilter\Model\Filter\Attribute;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2020 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
interface IDataSource
{
    /** category view */
    const MODE_CATEGORY_VIEW = 'category_view';

    /** search */
    const MODE_SEARCH = 'search';

    /**
     * @param string $mode
     *
     * @return void
     */
    public function setMode($mode);

    /**
     * @return string[]
     */
    public function getRequestAttributeCodes();

    /**
     * @param string $attributeCode
     * @param string $attributeValue
     *
     * @return void
     */
    public function addFilterValue($attributeCode, $attributeValue);

    /**
     * @param string $searchTerm
     *
     * @return void
     */
    public function addSearchTerm($searchTerm);

    /**
     * @return void
     */
    public function apply();

    /**
     * @return Attribute[]
     */
    public function getFilterableAttributes();

    /**
     * @return Collection
     */
    public function getProducts();
}
