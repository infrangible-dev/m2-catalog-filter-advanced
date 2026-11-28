<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Plugin\CatalogSearch\Model\ResourceModel\Fulltext;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Model\Layer\Search;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection as Subject;
use Magento\Eav\Model\Config;
use Magento\Framework\Api\Search\SearchCriteriaBuilderFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\StateException;

/**
 * Counts the values of a filter with several selectable values without the values selected in it: with "Red"
 * selected, "Blue" shows how many products are blue (and match all other filters), not how many are red and blue.
 * Magento counts all filters with one search; for such a filter a second search is made, with all filters of the
 * product list except its own.
 */
class Collection
{
    /** @var array<int, list<array{0: string, 1: mixed}>> the filters added to the product collections, by collection */
    private array $filters = [];

    /** @var array<int, array<string, array<int|string, array<string, mixed>>>> counts by collection and attribute */
    private array $facetedData = [];

    /**
     * @param Data $helper
     * @param Resolver $layerResolver
     * @param Config $eavConfig
     * @param CollectionFactory $categoryCollectionFactory the product collections of category pages, set in di.xml
     * @param CollectionFactory $searchCollectionFactory the product collections of search result pages, set in di.xml
     * @param SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory
     */
    public function __construct(
        protected Data $helper,
        protected Resolver $layerResolver,
        protected Config $eavConfig,
        protected CollectionFactory $categoryCollectionFactory,
        protected CollectionFactory $searchCollectionFactory,
        protected SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory
    ) {
    }

    /**
     * Remembers the filters added to the collection, to repeat them in the second search.
     *
     * @param Subject $subject
     * @param string|array $field
     * @param mixed $condition
     * @phpstan-param string|array<int, string> $field
     *
     * @return void
     */
    public function beforeAddFieldToFilter(Subject $subject, string|array $field, mixed $condition = null): void
    {
        if (is_string($field)) {
            $this->filters[ spl_object_id($subject) ][] = [$field, $condition];
        }
    }

    /**
     * Returns the counts of a filter with several selectable values from a search without its own values.
     *
     * @param Subject $subject
     * @param callable $proceed
     * @param string $field
     *
     * @return array
     * @phpstan-return array<int|string, array<string, mixed>>
     * @throws LocalizedException
     * @throws StateException
     */
    public function aroundGetFacetedData(Subject $subject, callable $proceed, string $field): array
    {
        $subjectId = spl_object_id($subject);

        if (! $this->isFilteredByMultiSelectAttribute($subjectId, $field)) {
            return $proceed($field);
        }

        $layer = $this->layerResolver->get();

        if ($layer->getProductCollection() !== $subject) {
            return $proceed($field);
        }

        if (! isset($this->facetedData[ $subjectId ][ $field ])) {
            $collection = $this->createCollection($layer);

            if ($collection === null) {
                return $proceed($field);
            }

            foreach ($this->filters[ $subjectId ] as [$filterField, $condition]) {
                if ($filterField !== $field) {
                    $collection->addFieldToFilter($filterField, $condition);
                }
            }

            $this->facetedData[ $subjectId ][ $field ] = $collection->getFacetedData($field);
        }

        return $this->facetedData[ $subjectId ][ $field ];
    }

    /**
     * Checks whether the collection was filtered by an attribute with several selectable values.
     *
     * @param int $subjectId
     * @param string $field
     *
     * @return bool
     * @throws LocalizedException
     */
    private function isFilteredByMultiSelectAttribute(int $subjectId, string $field): bool
    {
        $filtered = false;

        foreach ($this->filters[ $subjectId ] ?? [] as [$filterField]) {
            if ($filterField === $field) {
                $filtered = true;
            }
        }

        if (! $filtered) {
            return false;
        }

        $attribute = $this->eavConfig->getAttribute(Product::ENTITY, $field);

        return $attribute->getId() !== null && $this->helper->isMultiSelect($attribute);
    }

    /**
     * Creates a product collection for the layer like Magento does.
     *
     * It gets the search term on search result pages, the category and visibility on category pages. Magento's search
     * criteria builder is shared and keeps all filters added to any product collection, so the collection gets its own.
     *
     * @param Layer $layer
     *
     * @return Subject|null
     */
    private function createCollection(Layer $layer): ?Subject
    {
        $search = $layer instanceof Search;
        $collectionFactory = $search ? $this->searchCollectionFactory : $this->categoryCollectionFactory;

        $collection = $collectionFactory->create(
            ['searchCriteriaBuilder' => $this->searchCriteriaBuilderFactory->create()]
        );

        if (! $collection instanceof Subject) {
            return null;
        }

        if (! $search) {
            $collection->addCategoryFilter($layer->getCurrentCategory());
        }

        $layer->prepareProductCollection($collection);

        return $collection;
    }
}
