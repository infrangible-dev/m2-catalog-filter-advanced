<?php

namespace Tofex\CatalogAdvancedFilter\Model\Catalog\Layer\Filter;

use Magento\Catalog\Model\Layer\Filter\Attribute;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Theme\Block\Html\Pager;
use Tofex\Util\Helper\ArrayHelper;
use Tofex\Util\Helper\StoreHelper;
use Tofex\Util\Helper\UrlHelper;
use Tofex\Util\Helper\VariableHelper;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2016-2019 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
class Item
    extends \Magento\Catalog\Model\Layer\Filter\Item
{
    /** @var VariableHelper */
    protected $variableHelper;

    /** @var ArrayHelper */
    protected $arrayHelper;

    /** @var UrlHelper */
    protected $urlHelper;

    /** @var StoreHelper */
    protected $storeHelper;

    /** @var Http */
    protected $request;

    /** @var Pager */
    protected $pager;

    /**
     * Construct
     *
     * @param UrlInterface   $url
     * @param Pager          $htmlPagerBlock
     * @param VariableHelper $variableHelper
     * @param ArrayHelper    $arrayHelper
     * @param UrlHelper      $urlHelper
     * @param StoreHelper    $storeHelper
     * @param Http           $request
     * @param array          $data
     */
    public function __construct(
        UrlInterface $url,
        Pager $htmlPagerBlock,
        VariableHelper $variableHelper,
        ArrayHelper $arrayHelper,
        UrlHelper $urlHelper,
        StoreHelper $storeHelper,
        Http $request,
        array $data = [])
    {
        parent::__construct($url, $htmlPagerBlock, $data);

        $this->variableHelper = $variableHelper;
        $this->arrayHelper = $arrayHelper;
        $this->urlHelper = $urlHelper;
        $this->storeHelper = $storeHelper;
        $this->request = $request;
        $this->pager = $htmlPagerBlock;
    }

    /**
     * @return bool
     * @throws LocalizedException
     */
    public function isActiveItem()
    {
        if ($this->hasData('is_active')) {
            return $this->getData('is_active');
        }

        $requestVar = $this->getFilter()->getRequestVar();
        $value = $this->getData('value');

        $currentValue = $this->request->getParam($requestVar);

        if ( ! $this->variableHelper->isEmpty($currentValue)) {
            $values = explode(',', $currentValue);

            return array_search($value, $values) !== false;
        }

        return false;
    }

    /**
     * @return string
     * @throws LocalizedException
     */
    protected function getDisplayType()
    {
        $displayType = 'single_select';

        if ($this->getFilter() instanceof Attribute) {
            $filterAttribute = $this->getFilter()->getAttributeModel();

            if ($filterAttribute !== null) {
                $displayType = $filterAttribute->getData('display_type');

                $category = $this->getFilter()->getLayer()->getCurrentCategory();

                $filterConfiguration = $category->getData('filter_configuration');

                if ($filterAttribute !== null && is_array($filterConfiguration)) {
                    $categoryDisplayType = $this->arrayHelper->getValue($filterConfiguration,
                        sprintf('%s:display_type', $filterAttribute->getAttributeCode()));

                    if ($categoryDisplayType !== 'default') {
                        $displayType = $categoryDisplayType;
                    }
                }
            }
        }

        return $displayType;
    }

    /**
     * @return bool
     * @throws LocalizedException
     */
    protected function isMultiSelect()
    {
        return $multiSelect =
            in_array($this->getDisplayType(), array('multi_select', 'multi_tile', 'multi_select_quicksearch'));
    }

    /**
     * Get filter item url
     *
     * @return string
     * @throws LocalizedException
     */
    public function getUrl()
    {
        $requestVar = $this->getFilter()->getRequestVar();
        $value = $this->getData('value');

        $currentValue = $this->request->getParam($requestVar);

        if ($this->isMultiSelect()) {
            if ( ! $this->variableHelper->isEmpty($currentValue)) {
                $values = explode(',', $currentValue);

                $valueKey = array_search($value, $values);
                if ($valueKey === false) {
                    $values[] = $value;
                } else {
                    unset($values[ $valueKey ]);
                }
            } else {
                $values = array($value);
            }

            $query = array(
                $requestVar                    => empty($values) ? null : implode(',', $values),
                $this->pager->getPageVarName() => null // exclude current page from urls
            );
        } else {
            if ( ! $this->variableHelper->isEmpty($currentValue)) {
                if ($value === $currentValue) {
                    $value = null;
                }
            }

            $query = array(
                $requestVar                    => $value,
                $this->pager->getPageVarName() => null // exclude current page from urls
            );
        }

        return $this->urlHelper->getUrl('*/*/*', null,
            array('_current' => true, '_use_rewrite' => true, '_query' => $query));
    }

    /**
     * @return string
     * @throws LocalizedException
     */
    public function getId()
    {
        $requestVar = $this->getFilter()->getRequestVar();
        $value = $this->getValueString();

        return md5(sprintf('%s %s', $requestVar, $value));
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getImageUrl()
    {
        return $this->storeHelper->getMediaUrl() . 'option_image/' . $this->getData('value') . '.jpg';
    }
}
