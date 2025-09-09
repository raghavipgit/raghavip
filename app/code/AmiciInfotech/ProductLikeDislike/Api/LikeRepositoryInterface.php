<?php

namespace AmiciInfotech\ProductLikeDislike\Api;

use Magento\Framework\Api\SearchCriteriaInterface;

interface LikeRepositoryInterface
{


    /**
     * Save like
     * @param \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface $like
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(
        \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface $like
    );

    /**
     * Retrieve like
     * @param string $likeId
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getById($likeId);

    /**
     * Retrieve like matching the specified criteria.
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeSearchResultsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getList(
        \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
    );

    /**
     * Delete like
     * @param \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface $like
     * @return bool true on success
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function delete(
        \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface $like
    );

    /**
     * Delete like by ID
     * @param string $likeId
     * @return bool true on success
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function deleteById($likeId);
}