<?php
declare(strict_types=1);

namespace AlpineCommerce\PartialInvoice\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Sales\Model\ResourceModel\Order\Invoice\CollectionFactory as InvoiceCollectionFactory;

class Index extends Template
{
    public function __construct(
        Context $context,
        private readonly InvoiceCollectionFactory $invoiceCollectionFactory,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getInvoices()
    {
        $collection = $this->invoiceCollectionFactory->create();
        // A partial invoice covers less than its order's grand total.
        $collection->getSelect()
            ->join(
                ['so' => $collection->getTable('sales_order')],
                'so.entity_id = main_table.order_id',
                ['order_increment_id' => 'so.increment_id', 'order_base_grand_total' => 'so.base_grand_total']
            )
            ->where('main_table.base_grand_total < so.base_grand_total');
        $collection->setOrder('main_table.created_at', 'DESC');
        $collection->setPageSize(20);
        return $collection;
    }
}
