<?php

namespace Tofex\CatalogAdvancedFilter\Model\Filter;

use Tofex\CatalogAdvancedFilter\Model\Catalog\Layer\Filter\Item;

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2016-2019 Tofex UG (http://www.tofex.de)
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
class Attribute
{
    /** @var string */
    private $code;

    /** @var string */
    private $name;

    /** @var string */
    private $requestVar;

    /** @var string */
    private $cleanValue;

    /** @var string */
    private $displayType = 'single_select';

    /** @var bool */
    private $hidden = false;

    /** @var bool */
    private $closed = false;

    /** @var bool */
    private $active = false;

    /** @var bool */
    private $displayProductCount = true;

    /** @var Item[] */
    private $items = array();

    /**
     * @return string
     */
    public function getCode()
    {
        return $this->code;
    }

    /**
     * @param string $code
     */
    public function setCode($code)
    {
        $this->code = $code;
    }

    /**
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * @param string $name
     */
    public function setName($name)
    {
        $this->name = $name;
    }

    /**
     * @return string
     */
    public function getRequestVar()
    {
        return $this->requestVar;
    }

    /**
     * @param string $requestVar
     */
    public function setRequestVar($requestVar)
    {
        $this->requestVar = $requestVar;
    }

    /**
     * @return string
     */
    public function getCleanValue()
    {
        return $this->cleanValue;
    }

    /**
     * @param string $cleanValue
     */
    public function setCleanValue($cleanValue)
    {
        $this->cleanValue = $cleanValue;
    }

    /**
     * @return string
     */
    public function getDisplayType()
    {
        return $this->displayType;
    }

    /**
     * @param string $displayType
     */
    public function setDisplayType($displayType)
    {
        $this->displayType = $displayType;
    }

    /**
     * @return bool
     */
    public function isHidden()
    {
        return $this->hidden;
    }

    /**
     * @param bool $hidden
     */
    public function setHidden($hidden)
    {
        $this->hidden = $hidden;
    }

    /**
     * @return bool
     */
    public function isClosed()
    {
        return $this->closed;
    }

    /**
     * @param bool $closed
     */
    public function setClosed($closed)
    {
        $this->closed = $closed;
    }

    /**
     * @return bool
     */
    public function isActive()
    {
        return $this->active;
    }

    /**
     * @param bool $active
     */
    public function setActive($active)
    {
        $this->active = $active;
    }

    /**
     * @return bool
     */
    public function isDisplayProductCount()
    {
        return $this->displayProductCount;
    }

    /**
     * @param bool $displayProductCount
     */
    public function setDisplayProductCount($displayProductCount)
    {
        $this->displayProductCount = $displayProductCount;
    }

    /**
     * @return Item[]
     */
    public function getItems()
    {
        return $this->items;
    }

    /**
     * @param Item[] $items
     */
    public function setItems($items)
    {
        $this->items = $items;
    }
}
