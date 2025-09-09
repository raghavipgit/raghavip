<?php

namespace AmiciInfotech\ProductLikeDislike\Api\Data;

interface LikeSearchResultsInterface extends \Magento\Framework\Api\SearchResultsInterface
{
    /**
     * Get like list.
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface[]
     */
    public function getItems();

    /**
     * Set like list.
     * @param \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}