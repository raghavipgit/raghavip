<?php

namespace AmiciInfotech\ProductLikeDislike\Model;

use AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like as ResourceLike;
use Magento\Framework\Api\DataObjectHelper;
use AmiciInfotech\ProductLikeDislike\Api\Data\LikeSearchResultsInterfaceFactory;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Reflection\DataObjectProcessor;
use AmiciInfotech\ProductLikeDislike\Api\LikeRepositoryInterface;
use AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterfaceFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like\CollectionFactory as LikeCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

class LikeRepository implements likeRepositoryInterface
{

    protected $resource;

    protected $likeFactory;

    protected $dataLikeFactory;

    protected $likeCollectionFactory;

    protected $searchResultsFactory;

    private $storeManager;

    protected $dataObjectHelper;

    protected $dataObjectProcessor;


    /**
     * @param ResourceLike $resource
     * @param LikeFactory $likeFactory
     * @param LikeInterfaceFactory $dataLikeFactory
     * @param LikeCollectionFactory $likeCollectionFactory
     * @param LikeSearchResultsInterfaceFactory $searchResultsFactory
     * @param DataObjectHelper $dataObjectHelper
     * @param DataObjectProcessor $dataObjectProcessor
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        ResourceLike $resource,
        LikeFactory $likeFactory,
        LikeInterfaceFactory $dataLikeFactory,
        LikeCollectionFactory $likeCollectionFactory,
        LikeSearchResultsInterfaceFactory $searchResultsFactory,
        DataObjectHelper $dataObjectHelper,
        DataObjectProcessor $dataObjectProcessor,
        StoreManagerInterface $storeManager
    ) {
        $this->resource = $resource;
        $this->likeFactory = $likeFactory;
        $this->likeCollectionFactory = $likeCollectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->dataLikeFactory = $dataLikeFactory;
        $this->dataObjectProcessor = $dataObjectProcessor;
        $this->storeManager = $storeManager;
    }

    /**
     * {@inheritdoc}
     */
    public function save(
        \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface $like
    ) {
        try {
            $like->getResource()->save($like);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__(
                'Could not save the like: %1',
                $exception->getMessage()
            ));
        }
        return $like;
    }

    /**
     * {@inheritdoc}
     */
    public function getById($likeId)
    {
        $like = $this->likeFactory->create();
        $like->getResource()->load($like, $likeId);
        if (!$like->getId()) {
            throw new NoSuchEntityException(__('like with id "%1" does not exist.', $likeId));
        }
        return $like;
    }

    /**
     * {@inheritdoc}
     */
    public function getList(
        \Magento\Framework\Api\SearchCriteriaInterface $criteria
    ) {
        $collection = $this->likeCollectionFactory->create();
        foreach ($criteria->getFilterGroups() as $filterGroup) {
            foreach ($filterGroup->getFilters() as $filter) {
                if ($filter->getField() === 'store_id') {
                    $collection->addStoreFilter($filter->getValue(), false);
                    continue;
                }
                $condition = $filter->getConditionType() ?: 'eq';
                $collection->addFieldToFilter($filter->getField(), [$condition => $filter->getValue()]);
            }
        }
        
        $sortOrders = $criteria->getSortOrders();
        if ($sortOrders) {
            /** @var SortOrder $sortOrder */
            foreach ($sortOrders as $sortOrder) {
                $collection->addOrder(
                    $sortOrder->getField(),
                    ($sortOrder->getDirection() == SortOrder::SORT_ASC) ? 'ASC' : 'DESC'
                );
            }
        }
        $collection->setCurPage($criteria->getCurrentPage());
        $collection->setPageSize($criteria->getPageSize());
        
        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($criteria);
        $searchResults->setTotalCount($collection->getSize());
        $searchResults->setItems($collection->getItems());
        return $searchResults;
    }

    /**
     * {@inheritdoc}
     */
    public function delete(
        \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface $like
    ) {
        try {
            $like->getResource()->delete($like);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__(
                'Could not delete the like: %1',
                $exception->getMessage()
            ));
        }
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function deleteById($likeId)
    {
        return $this->delete($this->getById($likeId));
    }
}