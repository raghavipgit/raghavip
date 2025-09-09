<?php

namespace AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(
            'AmiciInfotech\ProductLikeDislike\Model\Like',
            'AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like'
        );
    }
}