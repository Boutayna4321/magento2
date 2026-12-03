<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\ViewModel;

use AlpineCommerce\HomePage\ViewModel\Club;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

class ClubTest extends TestCase
{
    private function club(bool $loggedIn): Club
    {
        $context = $this->createMock(HttpContext::class);
        $context->method('getValue')->willReturnMap([[CustomerContext::CONTEXT_AUTH, $loggedIn]]);
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(fn (string $path) => 'http://shop/' . $path);
        return new Club($context, $url);
    }

    public function testRuleComesFromLoyaltyConstants(): void
    {
        $club = $this->club(false);
        self::assertSame(10.0, $club->getSpendPerPoint());
        self::assertSame(1.0, $club->getPointValue());
    }

    public function testCtaDependsOnLogin(): void
    {
        $guest = $this->club(false)->getCta();
        self::assertSame('Create my account', (string) $guest['label']);
        self::assertSame('http://shop/customer/account/create', $guest['url']);

        $member = $this->club(true)->getCta();
        self::assertSame('See my points', (string) $member['label']);
        self::assertSame('http://shop/loyalty/customer/balance', $member['url']);
    }
}
