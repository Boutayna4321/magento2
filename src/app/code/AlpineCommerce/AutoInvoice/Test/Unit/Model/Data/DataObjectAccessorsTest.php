<?php
declare(strict_types=1);

namespace AlpineCommerce\AutoInvoice\Test\Unit\Model\Data;

use AlpineCommerce\AutoInvoice\Model\Data\InvoiceMessage;
use AlpineCommerce\AutoInvoice\Model\Data\InvoiceResult;
use AlpineCommerce\CreditMemo\Model\Data\CreditMemoMessage;
use AlpineCommerce\CreditMemo\Model\Data\CreditMemoResult;
use AlpineCommerce\CustomerCare\Model\Data\VipRecalculationMessage;
use AlpineCommerce\PartialInvoice\Model\Data\PartialInvoiceMessage;
use AlpineCommerce\Rma\Model\Data\RmaCreationData;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use PHPUnit\Framework\TestCase;

/**
 * Queue messages and service results extend AbstractExtensibleObject, which stores values through
 * setData() and reads them through _get(): a getter calling getData() fails as soon as a consumer runs.
 */
class DataObjectAccessorsTest extends TestCase
{
    /**
     * @return array<string, array{class-string, string, string, mixed}>
     */
    public static function accessors(): array
    {
        return [
            'auto invoice message' => [InvoiceMessage::class, 'setOrderId', 'getOrderId', 42],
            'auto invoice result' => [InvoiceResult::class, 'setOrderId', 'getOrderId', 42],
            'credit memo message' => [CreditMemoMessage::class, 'setOrderId', 'getOrderId', 42],
            'credit memo result' => [CreditMemoResult::class, 'setOrderId', 'getOrderId', 42],
            'partial invoice message' => [PartialInvoiceMessage::class, 'setOrderId', 'getOrderId', 42],
            'vip recalculation message' => [VipRecalculationMessage::class, 'setCustomerId', 'getCustomerId', 42],
            'rma creation data' => [RmaCreationData::class, 'setOrderId', 'getOrderId', 42],
        ];
    }

    /**
     * @dataProvider accessors
     */
    public function testAValueSetIsReadBack(string $class, string $setter, string $getter, mixed $value): void
    {
        $object = new $class(
            $this->createMock(ExtensionAttributesFactory::class),
            $this->createMock(AttributeValueFactory::class)
        );

        $object->$setter($value);

        self::assertSame($value, $object->$getter());
    }
}
