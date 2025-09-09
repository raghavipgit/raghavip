<?php

namespace AmiciInfotech\ProductLikeDislike\Model\ResourceModel;

class Like extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('like_dislike_product', 'id');
    }
}