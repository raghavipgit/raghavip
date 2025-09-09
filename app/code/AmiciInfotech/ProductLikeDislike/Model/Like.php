<?php

namespace AmiciInfotech\ProductLikeDislike\Model;

use AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface;

class Like extends \Magento\Framework\Model\AbstractModel implements LikeInterface
{

    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init('AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like');
    }

    /**
     * Get like_id
     * @return string
     */
    public function getLikeId()
    {
        return $this->getData(self::LIKE_ID);
    }

    /**
     * Set like_id
     * @param string $likeId
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setLikeId($likeId)
    {
        return $this->setData(self::LIKE_ID, $likeId);
    }

    /**
     * Get cuatomer_id
     * @return string
     */
    public function getCustomerId()
    {
        return $this->getData(self::CUSTOMER_ID);
    }

    /**
     * Set cuatomer_id
     * @param string $cuatomer_id
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setCustomerId($customer_id)
    {
        return $this->setData(self::CUSTOMER_ID, $customer_id);
    }

    /**
     * Get product_id
     * @return string
     */
    public function getProductId()
    {
        return $this->getData(self::PRODUCT_ID);
    }

    /**
     * Set product_id
     * @param string $product_id
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setProductId($product_id)
    {
        return $this->setData(self::PRODUCT_ID, $product_id);
    }

    /**
     * Get is_like
     * @return bool
     */
    public function getIsLike()
    {
        return $this->getData(self::IS_LIKE);
    }

    /**
     * Set is_like
     * @param bool $isLike
     * @return \AmiciInfotech\ProductLikeDislike\Api\Data\LikeInterface
     */
    public function setIsLike($isLike)
    {
        return $this->setData(self::IS_LIKE, $isLike);
    }
}