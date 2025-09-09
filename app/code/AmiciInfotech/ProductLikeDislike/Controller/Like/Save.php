<?php
namespace AmiciInfotech\ProductLikeDislike\Controller\Like;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\JsonFactory;
use AmiciInfotech\ProductLikeDislike\Model\LikeFactory;
use AmiciInfotech\ProductLikeDislike\Model\ResourceModel\Like\CollectionFactory;

class Save extends Action
{
    protected $customerSession;
    protected $likeFactory;
    protected $resultJsonFactory;
    protected $likeCollectionFactory;

    public function __construct(
        Context $context,
        Session $customerSession,
        LikeFactory $likeFactory,
        CollectionFactory $likeCollectionFactory,
        JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->likeFactory = $likeFactory;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->likeCollectionFactory = $likeCollectionFactory;
    }

    public function execute()
    {
        $resultJson = $this->resultJsonFactory->create();

        // Check if customer is logged in
        if (!$this->customerSession->isLoggedIn()) {
            return $resultJson->setData(['success' => false, 'message' => __('Please login to like or dislike.')]);
        }

        $data = $this->getRequest()->getParams();
        $customerId = $this->customerSession->getCustomer()->getId();
        $productId = $data['productId'] ?? null;
        $isLike = isset($data['isLike']) ? (int)$data['isLike'] : null;

        if (!$productId || !isset($isLike)) {
            return $resultJson->setData(['success' => false, 'message' => __('Invalid request.')]);
        }

        $collection = $this->likeCollectionFactory->create();
        $existingLike = $collection->addFieldToFilter('customer_id', $customerId)
                                   ->addFieldToFilter('product_id', $productId)
                                   ->getFirstItem();

        if ($existingLike->getId()) {
            return $resultJson->setData([
                'success' => false,
                'message' => __('You have already reacted to this product.')
            ]);
        }

        try {
            // Save new reaction
            $like = $this->likeFactory->create();
            $like->setData([
                'customer_id' => $customerId,
                'product_id' => $productId,
                'is_like' => $isLike,
                'created_at' => (new \DateTime())->format('Y-m-d H:i:s')
            ]);
            $like->save();

            // Fetch correct total likes and dislikes with separate queries
            $totalLikes = $this->likeCollectionFactory->create()
                ->addFieldToFilter('product_id', $productId)
                ->addFieldToFilter('is_like', 1)
                ->count();

            $totalDislikes = $this->likeCollectionFactory->create()
                ->addFieldToFilter('product_id', $productId)
                ->addFieldToFilter('is_like', 0)
                ->count();

            return $resultJson->setData([
                'success' => true,
                'message' => __('Reaction saved successfully.'),
                'totalLikes' => $totalLikes,
                'totalDislikes' => $totalDislikes
            ]);
        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred. Please try again.')
            ]);
        }
    }
}
