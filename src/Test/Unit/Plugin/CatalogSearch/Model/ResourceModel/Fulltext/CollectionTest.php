<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Test\Unit\Plugin\CatalogSearch\Model\ResourceModel\Fulltext;

use Infrangible\CatalogFilterAdvanced\Helper\Data;
use Infrangible\CatalogFilterAdvanced\Model\Config\Source\DisplayType;
use Infrangible\CatalogFilterAdvanced\Plugin\CatalogSearch\Model\ResourceModel\Fulltext\Collection;
use Infrangible\CatalogFilterAdvanced\Test\Unit\CreatesFilters;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Model\Layer\Search;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection as Subject;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\Api\Search\SearchCriteriaBuilderFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\StateException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * Tests the counts of filters with several selectable values from a second search without their own values.
 */
#[AllowMockObjectsWithoutExpectations]
class CollectionTest extends TestCase
{
    use CreatesFilters;

    /** @var array<int, array{0: string, 1: mixed}> the filters added to the second collection */
    private array $secondFilters = [];

    /** @var int how often a second collection was created */
    private int $createdCollections = 0;

    /** @var bool whether the second collection got the category and visibility of the layer */
    private bool $secondCollectionPrepared = false;

    /** @var bool whether the second collection got its own search criteria builder */
    private bool $ownSearchCriteriaBuilder = false;

    /**
     * Tests that the counts of a multi select filter come from a second search with all other filters, once.
     *
     * @return void
     * @throws LocalizedException
     * @throws StateException
     */
    public function testAroundGetFacetedData(): void
    {
        $subject = $this->createStub(Subject::class);
        $plugin = $this->createPlugin($subject, $this->createStub(Layer::class));

        $plugin->beforeAddFieldToFilter($subject, 'visibility', [2, 4]);
        $plugin->beforeAddFieldToFilter($subject, 'color', [50, 53]);
        $plugin->beforeAddFieldToFilter($subject, 'price', ['from' => '10', 'to' => '20']);
        $plugin->beforeAddFieldToFilter($subject, ['sku', 'name'], 'x');

        $proceed = (static fn(string $field): array => [$field => ['count' => 1]]);

        self::assertSame(
            ['50' => ['value' => '50', 'count' => 7]],
            $plugin->aroundGetFacetedData($subject, $proceed, 'color')
        );
        self::assertSame(
            [['visibility', [2, 4]], ['price', ['from' => '10', 'to' => '20']]],
            $this->secondFilters
        );
        self::assertTrue($this->secondCollectionPrepared);
        self::assertTrue($this->ownSearchCriteriaBuilder);

        $plugin->aroundGetFacetedData($subject, $proceed, 'color');

        self::assertSame(1, $this->createdCollections);
        self::assertSame(['size' => ['count' => 1]], $plugin->aroundGetFacetedData($subject, $proceed, 'size'));
        self::assertSame(['price' => ['count' => 1]], $plugin->aroundGetFacetedData($subject, $proceed, 'price'));
        self::assertSame(1, $this->createdCollections);
    }

    /**
     * Tests that collections of other code and filters with Magento's display are counted by Magento.
     *
     * @return void
     * @throws LocalizedException
     * @throws StateException
     */
    public function testAroundGetFacetedDataProceeds(): void
    {
        $proceed = (static fn(string $field): array => [$field => ['count' => 1]]);

        $subject = $this->createStub(Subject::class);
        $plugin = $this->createPlugin($this->createStub(Subject::class), $this->createStub(Search::class));
        $plugin->beforeAddFieldToFilter($subject, 'color', [50, 53]);

        self::assertSame(['color' => ['count' => 1]], $plugin->aroundGetFacetedData($subject, $proceed, 'color'));

        $layerSubject = $this->createStub(Subject::class);
        $singlePlugin = $this->createPlugin($layerSubject, $this->createStub(Layer::class), false);
        $singlePlugin->beforeAddFieldToFilter($layerSubject, 'color', 50);

        self::assertSame(
            ['color' => ['count' => 1]],
            $singlePlugin->aroundGetFacetedData($layerSubject, $proceed, 'color')
        );
        self::assertSame(0, $this->createdCollections);
    }

    /**
     * Returns the plugin for a layer with the product collection.
     *
     * @param Subject $layerCollection
     * @param Layer&Stub $layer
     * @param bool $multiSelect whether the color attribute has several selectable values
     *
     * @return Collection
     */
    private function createPlugin(
        Subject $layerCollection,
        Layer&Stub $layer,
        bool $multiSelect = true
    ): Collection {
        $category = $this->createStub(Category::class);

        $secondCollection = $this->createStub(Subject::class);
        $secondCollection->method('addFieldToFilter')->willReturnCallback(
            function (string $field, mixed $condition) use (&$secondCollection): Subject {
                $this->secondFilters[] = [$field, $condition];

                return $secondCollection;
            }
        );
        $secondCollection->method('getFacetedData')->willReturn(['50' => ['value' => '50', 'count' => 7]]);

        $layer->method('getProductCollection')->willReturn($layerCollection);
        $layer->method('getCurrentCategory')->willReturn($category);
        $layer->method('prepareProductCollection')->willReturnCallback(
            function (Subject $collection) use ($secondCollection, $layer): Layer {
                $this->secondCollectionPrepared = $collection === $secondCollection;

                return $layer;
            }
        );

        $resolver = $this->createStub(Resolver::class);
        $resolver->method('get')->willReturn($layer);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);

        $searchCriteriaBuilderFactory = $this->createStub(SearchCriteriaBuilderFactory::class);
        $searchCriteriaBuilderFactory->method('create')->willReturn($searchCriteriaBuilder);

        $collectionFactory = $this->createStub(CollectionFactory::class);
        $collectionFactory->method('create')->willReturnCallback(
            function (array $data) use ($secondCollection, $searchCriteriaBuilder): Subject {
                $this->createdCollections++;
                $this->ownSearchCriteriaBuilder = ($data[ 'searchCriteriaBuilder' ] ?? null) === $searchCriteriaBuilder;

                return $secondCollection;
            }
        );

        $eavConfig = $this->createStub(Config::class);
        $eavConfig->method('getAttribute')->willReturnCallback(
            function (string $entityType, string $code) use ($multiSelect): AbstractAttribute {
                $attribute = $this->createAttribute(
                    $code === 'color' && $multiSelect ? DisplayType::MULTI_SELECT : DisplayType::SINGLE_SELECT,
                    $code === 'price' ? 'price' : 'select'
                );
                $attribute->method('getId')->willReturn('93');

                return $attribute;
            }
        );

        return new Collection(
            new Data($this->createStub(RequestInterface::class)),
            $resolver,
            $eavConfig,
            $collectionFactory,
            $collectionFactory,
            $searchCriteriaBuilderFactory
        );
    }
}
