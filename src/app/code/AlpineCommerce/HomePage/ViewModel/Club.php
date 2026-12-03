<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use AlpineCommerce\LoyaltyProgram\Model\Total\Quote\LoyaltyDiscount;
use AlpineCommerce\LoyaltyProgram\Service\PointsCalculator;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * AlpineClub (loyalty) band: the earning rule as the code applies it, and the right call to action.
 * Login state comes from the HTTP context so the cached page varies correctly between guests and members.
 */
class Club implements ArgumentInterface
{
    public function __construct(
        private readonly HttpContext $httpContext,
        private readonly UrlInterface $url
    ) {
    }

    /** Amount to spend to earn one point. */
    public function getSpendPerPoint(): float
    {
        return PointsCalculator::DIVISOR / PointsCalculator::DEFAULT_POINTS_PER_TEN;
    }

    /** Discount one point is worth at checkout. */
    public function getPointValue(): float
    {
        return LoyaltyDiscount::REDEMPTION_RATE;
    }

    /**
     * @return array{label: Phrase, url: string}
     */
    public function getCta(): array
    {
        if ($this->httpContext->getValue(CustomerContext::CONTEXT_AUTH)) {
            return ['label' => __('See my points'), 'url' => $this->url->getUrl('loyalty/customer/balance')];
        }

        return ['label' => __('Create my account'), 'url' => $this->url->getUrl('customer/account/create')];
    }
}
