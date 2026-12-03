<?php
declare(strict_types=1);

namespace AlpineCommerce\Rma\Test\Unit\Controller\Adminhtml;

use AlpineCommerce\Rma\Api\Data\RmaInterface;
use AlpineCommerce\Rma\Api\RmaRepositoryInterface;
use AlpineCommerce\Rma\Api\RmaServiceInterface;
use AlpineCommerce\Rma\Controller\Adminhtml\Rma\Close;
use AlpineCommerce\Rma\Controller\Adminhtml\Rma\MarkReceived;
use AlpineCommerce\Rma\Controller\Adminhtml\Rma\Refund;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Message\ManagerInterface;
use Magento\Sales\Api\Data\CreditmemoInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The admin actions that change a return: they only act on a POST, and report the outcome.
 */
class RmaActionsTest extends TestCase
{
    private Http&MockObject $request;

    private ManagerInterface&MockObject $messages;

    private RmaServiceInterface&MockObject $service;

    private RmaRepositoryInterface&MockObject $repository;

    private Context&MockObject $context;

    protected function setUp(): void
    {
        $this->request = $this->createMock(Http::class);
        $this->request->method('getParam')->willReturnMap([['id', null, '7'], ['items', [], ['3' => 1]]]);
        $this->messages = $this->createMock(ManagerInterface::class);
        $this->service = $this->createMock(RmaServiceInterface::class);
        $this->repository = $this->createMock(RmaRepositoryInterface::class);
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);
        $this->context = $this->createMock(Context::class);
        $this->context->method('getRequest')->willReturn($this->request);
        $this->context->method('getMessageManager')->willReturn($this->messages);
        $this->context->method('getResultRedirectFactory')->willReturn($redirects);
    }

    private function post(bool $isPost): void
    {
        $this->request->method('isPost')->willReturn($isPost);
    }

    public function testRefundCreatesTheCreditMemoOnAPost(): void
    {
        $this->post(true);
        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $creditmemo->method('getIncrementId')->willReturn('000000009');
        $this->service->expects(self::once())->method('refund')->with(7)->willReturn($creditmemo);
        $this->messages->expects(self::once())->method('addSuccessMessage');

        (new Refund($this->context, $this->repository, $this->createMock(LoggerInterface::class), $this->service))
            ->execute();
    }

    public function testRefundDoesNothingOnAGet(): void
    {
        $this->post(false);
        $this->service->expects(self::never())->method('refund');
        $this->messages->expects(self::once())->method('addErrorMessage');

        (new Refund($this->context, $this->repository, $this->createMock(LoggerInterface::class), $this->service))
            ->execute();
    }

    public function testMarkReceivedPassesTheReceivedQuantities(): void
    {
        $this->post(true);
        $this->service->expects(self::once())->method('receive')->with(7, ['3' => 1]);
        $this->messages->expects(self::once())->method('addSuccessMessage');

        (new MarkReceived(
            $this->context,
            $this->repository,
            $this->createMock(LoggerInterface::class),
            $this->service
        ))->execute();
    }

    public function testCloseSavesTheClosedStatusOnAPost(): void
    {
        $this->post(true);
        $rma = $this->createMock(RmaInterface::class);
        $this->repository->method('getById')->with(7)->willReturn($rma);
        $rma->expects(self::once())->method('setStatus')->with(RmaInterface::STATUS_CLOSED);
        $this->repository->expects(self::once())->method('save')->with($rma);

        (new Close($this->context, $this->repository, $this->createMock(LoggerInterface::class)))->execute();
    }
}
