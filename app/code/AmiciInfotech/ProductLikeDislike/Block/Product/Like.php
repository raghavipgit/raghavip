<?php
namespace AmiciInfotech\ProductLikeDislike\Block\Product;

class Like extends \Magento\Framework\View\Element\Template
{
    protected $_registry;
    protected $customerSession;
    protected $likeCollection;
    
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Customer\Model\SessionFactory $sessionFactory,
        \AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like\CollectionFactory $collectionFactory,
        array $data = []
    )
    { 
        parent::__construct($context, $data);
        $this->_registry = $registry;
        $this->customerSession = $sessionFactory->create();
        $this->likeCollection = $collectionFactory;
    }

    public function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    public function getCurrentProduct()
    {
        return $this->_registry->registry('current_product');
    }
    
    public function getCurrentCustomer()
    {
        return $this->customerSession;
    }
    
    public function getLikeCollection()
    {
        return $this->likeCollection->create();
    }
    
    public function getTotalLikes($productId)
    {
        return $this->likeCollection->create()->addFieldToFilter('product_id', $productId)
                                    ->addFieldToFilter('is_like', 1)
                                    ->count();
    }

    public function getTotalDislikes($productId)
    {
        return $this->likeCollection->create()->addFieldToFilter('product_id', $productId)
                                    ->addFieldToFilter('is_like', 0)
                                    ->count();
    }
}