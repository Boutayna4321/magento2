<?php
declare(strict_types=1);

namespace AlpineCommerce\PartialInvoice\Test\Unit\Service;

use AlpineCommerce\AutoInvoice\Model\Data\InvoiceResult;
use AlpineCommerce\AutoInvoice\Model\Data\InvoiceResultFactory;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Sales\Model\Order;
use AlpineCommerce\PartialInvoice\Api\Data\PartialInvoiceConfigInterface;
use AlpineCommerce\PartialInvoice\Api\Data\PartialInvoiceConfigInterfaceFactory;
use AlpineCommerce\PartialInvoice\Model\Data\PartialInvoiceConfig;
use AlpineCommerce\PartialInvoice\Service\PartialInvoiceService;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Service\InvoiceService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * getConfig() returns a web API data object instead of an array shape: Magento's web API can only describe
 * scalars, typed arrays and data interfaces, and one undescribable return type breaks SOAP for every service.
 */
class PartialInvoiceServiceConfigTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private function service(array $values): PartialInvoiceService
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(static fn (string $path) => $values[$path] ?? null);
        $scopeConfig->method('isSetFlag')->willReturnCallback(static fn (string $path) => (bool) ($values[$path] ?? false));
        $configFactory = $this->getMockBuilder(PartialInvoiceConfigInterfaceFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $configFactory->method('create')->willReturnCallback(static fn (): PartialInvoiceConfig => new PartialInvoiceConfig());

        $order = $this->createMock(Order::class);
        $order->method('getStoreId')->willReturn(6);
        $orders = $this->createMock(OrderRepositoryInterface::class);
        $orders->method('get')->willReturn($order);
        $resultFactory = $this->getMockBuilder(InvoiceResultFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $resultFactory->method('create')->willReturnCallback(fn (): InvoiceResult => new InvoiceResult(
            $this->createMock(ExtensionAttributesFactory::class),
            $this->createMock(AttributeValueFactory::class)
        ));

        return new PartialInvoiceService(
            $orders,
            $this->createMock(InvoiceService::class),
            $scopeConfig,
            $this->createMock(LoggerInterface::class),
            $configFactory,
            $resultFactory
        );
    }

    public function testAnOrderInAStoreWithoutTheModuleIsReportedAsDisabled(): void
    {
        $result = $this->service([])->processOrder(15);

        $this->assertSame(15, $result->getOrderId());
        $this->assertSame('disabled', $result->getStatus());
    }

    public function testConfigIsADataObjectWithTheStoreValues(): void
    {
        $config = $this->service([
            'partialinvoice/general/enabled' => '1',
            'partialinvoice/general/payment_methods' => ' checkmo , ,banktransfer',
            'partialinvoice/general/allow_backorders' => '1',
            'partialinvoice/general/min_qty_to_invoice' => '2.5',
        ])->getConfig(6);

        $this->assertInstanceOf(PartialInvoiceConfigInterface::class, $config);
        $this->assertTrue($config->isEnabled());
        $this->assertSame(['checkmo', 'banktransfer'], $config->getPaymentMethods());
        $this->assertTrue($config->isAllowBackorders());
        $this->assertSame(2.5, $config->getMinQtyToInvoice());
    }

    public function testDisabledStoreReportsDefaults(): void
    {
        $config = $this->service([])->getConfig(6);

        $this->assertFalse($config->isEnabled());
        $this->assertSame([], $config->getPaymentMethods());
        $this->assertFalse($config->isAllowBackorders());
        $this->assertSame(0.0, $config->getMinQtyToInvoice());
    }
}
