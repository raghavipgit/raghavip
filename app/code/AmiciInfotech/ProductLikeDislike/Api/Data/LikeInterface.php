<?php

namespace AmiciInfotech\ProductLikeDislike\Api\Data;

interface LikeInterface
{
    const CUSTOMER_ID = 'customer_id';
    const LIKE_ID = 'id';
    const PRODUCT_ID = 'product_id';
    const IS_LIKE = 'is_like';

    /**
     * Get like_id
     * @return string|null
     */
    public function getLikeId();

    /**
     * Set like_id
     * @param string $likeId
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setLikeId($likeId);

    /**
     * Get customer_id
     * @return string|null
     */
    public function getCustomerId();

    /**
     * Set customer_id
     * @param string $customer_id
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setCustomerId($customer_id);

    /**
     * Get product_id
     * @return string|null
     */
    public function getProductId();

    /**
     * Set product_id
     * @param string $product_id
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setProductId($product_id);

    /**
     * Get is_like
     * @return bool|null
     */
    public function getIsLike();

    /**
     * Set is_like
     * @param bool $isLike
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setIsLike($isLike);
}
