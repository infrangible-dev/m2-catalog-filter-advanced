<?php

namespace Tofex\CatalogAdvancedFilter\Helper;

use Magento\Catalog\Model\Layer\Category;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Framework\App\Config;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Validator\UniversalFactory;
use Tofex\CatalogAdvancedFilter\Model\IDataSource;
use Tofex\Util\Helper\ArrayHelper;
use Tofex\Util\Helper\StoreHelper;
use Tofex\Util\Helper\VariableHelper;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2016-2019 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
class Data
{
    /** @var ArrayHelper */
    protected $arrayHelper;

    /** @var VariableHelper */
    protected $variableHelper;

    /** @var StoreHelper */
    protected $storeHelper;

    /** @var \Magento\CatalogSearch\Helper\Data */
    protected $catalogSearchHelper;

    /** @var Http */
    protected $request;

    /** @var Category */
    protected $layer;

    /** @var UniversalFactory */
    protected $universalFactory;

    /** @var Config */
    protected $config;

    /** @var array */
    private $attributeFilterConfiguration = array();

    /** @var array */
    private $categoryFilterConfiguration;

    /** @var IDataSource */
    private $dataSource;

    /**
     * Data constructor.
     *
     * @param ArrayHelper                        $arrayHelper
     * @param VariableHelper                     $variableHelper
     * @param StoreHelper                        $storeHelper
     * @param \Magento\CatalogSearch\Helper\Data $catalogSearchHelper
     * @param Http                               $request
     * @param Category                           $layer
     * @param UniversalFactory                   $universalFactory
     * @param Config                             $config
     */
    public function __construct(
        ArrayHelper $arrayHelper,
        VariableHelper $variableHelper,
        StoreHelper $storeHelper,
        \Magento\CatalogSearch\Helper\Data $catalogSearchHelper,
        Http $request,
        Category $layer,
        UniversalFactory $universalFactory,
        Config $config)
    {
        $this->arrayHelper = $arrayHelper;
        $this->variableHelper = $variableHelper;
        $this->storeHelper = $storeHelper;
        $this->catalogSearchHelper = $catalogSearchHelper;
        $this->request = $request;
        $this->layer = $layer;
        $this->universalFactory = $universalFactory;
        $this->config = $config;
    }

    /**
     * @param Attribute $attribute
     *
     * @return array
     */
    public function getAttributeFilterConfiguration(Attribute $attribute)
    {
        $attributeCode = $attribute->getAttributeCode();

        if ( ! array_key_exists($attributeCode, $this->attributeFilterConfiguration)) {
            $attributeConfig = array(
                'display_type' => 'default',
                'is_hidden'    => 0,
                'is_closed'    => -1,
                'position'     => 0
            );

            $categoryFilterConfiguration = $this->getCategoryFilterConfiguration();

            if (array_key_exists($attributeCode, $categoryFilterConfiguration)) {
                $attributeConfig = array_merge($attributeConfig, $categoryFilterConfiguration[ $attributeCode ]);
            }

            $displayType = $this->arrayHelper->getValue($attributeConfig, 'display_type');

            if ($displayType == 'default') {
                $displayType = $attribute->getData('display_type');
            }

            $isClosed = $this->arrayHelper->getValue($attributeConfig, 'is_closed');

            if ($isClosed == -1) {
                $isClosed = $attribute->getData('is_closed');
            }

            $position = $this->arrayHelper->getValue($attributeConfig, 'position');

            if ($position == 0) {
                $position = $attribute->getPosition();
            }

            $this->attributeFilterConfiguration[ $attributeCode ] = array(
                'display_type' => $displayType,
                'is_hidden'    => $this->arrayHelper->getValue($attributeConfig, 'is_hidden'),
                'is_closed'    => $isClosed,
                'position'     => $position
            );
        }

        return $this->attributeFilterConfiguration[ $attributeCode ];
    }

    /**
     * @return array
     */
    public function getCategoryFilterConfiguration()
    {
        if ($this->categoryFilterConfiguration === null) {
            $category = $this->layer->getCurrentCategory();

            $filterConfiguration = $category->getData('filter_configuration');

            $this->categoryFilterConfiguration = is_array($filterConfiguration) ? $filterConfiguration : array();
        }

        return $this->categoryFilterConfiguration;
    }

    /**
     * @param AbstractFilter[] $filters
     *
     * @return AbstractFilter[]
     */
    public function sortFilters(array $filters)
    {
        $filterPositions = array();

        foreach ($filters as $key => $filter) {
            /** @var Attribute $filterAttribute */
            $filterAttribute = $filter->getData('attribute_model');

            $position = -9999;

            if ($filterAttribute !== null) {
                $filterConfiguration = $this->getAttributeFilterConfiguration($filterAttribute);

                $position = (int)$this->arrayHelper->getValue($filterConfiguration, 'position', 0);
            }

            $filterPositions[ $key ] = $position;
        }

        asort($filterPositions, SORT_NUMERIC);

        $sortedFilters = array();

        foreach (array_keys($filterPositions) as $filterKey) {
            if (array_key_exists($filterKey, $filters)) {
                $sortedFilters[] = $filters[ $filterKey ];
            }
        }

        $activeFilters = array();

        /** @var AbstractFilter $filter */
        foreach ($sortedFilters as $key => $filter) {
            /** @var Attribute $filterAttribute */
            $filterAttribute = $filter->getData('attribute_model');

            $filterRequestVar = $filterAttribute !== null ? $filterAttribute->getAttributeCode() : null;

            $filterValue = ! empty($filterRequestVar) ? $this->request->getParam($filterRequestVar) : null;

            if ( ! $this->variableHelper->isEmpty($filterValue)) {
                $activeFilters[] = $filter;
                unset($sortedFilters[ $key ]);
            }
        }

        return array_merge($activeFilters, $sortedFilters);
    }

    /**
     * @param Attribute $filterAttribute
     *
     * @return bool
     */
    public function isHidden(Attribute $filterAttribute)
    {
        $filterConfiguration = $this->getAttributeFilterConfiguration($filterAttribute);

        return $this->arrayHelper->getValue($filterConfiguration, 'is_hidden', 0) == 1;
    }

    /**
     * @param Attribute $filterAttribute
     *
     * @return bool
     */
    public function isClosed(Attribute $filterAttribute)
    {
        $filterConfiguration = $this->getAttributeFilterConfiguration($filterAttribute);

        return $this->arrayHelper->getValue($filterConfiguration, 'is_closed', 0) == 1;
    }

    /**
     * @param string $requestVar
     *
     * @return bool
     */
    public function isActive($requestVar)
    {
        if ($requestVar !== null) {
            $currentValue = $this->request->getParam($requestVar);

            if ( ! $this->variableHelper->isEmpty($currentValue)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param Attribute $filterAttribute
     *
     * @return string
     */
    public function getDisplayType(Attribute $filterAttribute)
    {
        $filterConfiguration = $this->getAttributeFilterConfiguration($filterAttribute);

        return (string)$this->arrayHelper->getValue($filterConfiguration, 'display_type');
    }

    /**
     * @param Attribute $attribute
     * @param bool      $withDefault
     *
     * @return array
     */
    public function getDisplayTypes(Attribute $attribute, $withDefault = true)
    {
        $displayTypes = array();

        if ($withDefault) {
            $displayTypes[ 'default' ] = __('Default Setting');
        }

        if ($attribute->getBackendType() === 'decimal') {
            $displayTypes[ 'single_select' ] = __('Single Select');
            $displayTypes[ 'slider' ] = __('Slider');
            $displayTypes[ 'slider_input' ] = __('Slider Input');
        } else {
            $displayTypes[ 'single_select' ] = __('Single Select');
            $displayTypes[ 'multi_select' ] = __('Multi Select');
            $displayTypes[ 'multi_select_quicksearch' ] = __('Multi Select Quicksearch');
            $displayTypes[ 'single_tile' ] = __('Single Tile');
            $displayTypes[ 'multi_tile' ] = __('Multi Tile');
            $displayTypes[ 'multi_tile_image' ] = __('Multi Tile Image');
        }

        return $displayTypes;
    }

    /**
     * @param string $mode
     *
     * @throws NoSuchEntityException
     */
    public function initDataSource($mode)
    {
        $dataSourceImplementation = null;

        $dataSourceKey =
            $this->storeHelper->getStoreConfig('tofex_catalogadvancedfilter/layered_navigation/data_source');

        $dataSourceConfig =
            $this->config->getValue(sprintf('global/catalog_layered_navigation/data_source/%s', $dataSourceKey));

        if ($dataSourceConfig) {
            $dataSourceConfigData = $dataSourceConfig->asArray();

            if (array_key_exists('model', $dataSourceConfigData)) {
                /** @var IDataSource $dataSourceImplementation */
                $dataSourceImplementation = $this->universalFactory->create($dataSourceConfigData[ 'model' ]);

                if ($dataSourceImplementation) {
                    $dataSourceImplementation->setMode($mode);

                    if ($mode == IDataSource::MODE_SEARCH) {
                        $dataSourceImplementation->addSearchTerm($this->catalogSearchHelper->getEscapedQueryText());
                    }
                }
            }
        }

        $this->dataSource = $dataSourceImplementation;
    }

    /**
     * @return IDataSource
     */
    public function getDataSource()
    {
        return $this->dataSource;
    }
}
