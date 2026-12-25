<?php

declare(strict_types=1);

namespace App\Enum\Offer;

/**
 * Optional reason a channel gives when it returns an offer. Only shown summarised to the
 * administration, never to the submitter.
 */
enum OfferReturnReasonEnum: string
{
    case OFF_TOPIC = 'off_topic';
    case TECHNICAL_QUALITY = 'technical_quality';
    case ALREADY_KNOWN = 'already_known';
    case OTHER = 'other';

    public function label(): string
    {
        return __('offer_returns.reasons.' . $this->value);
    }

    /**
     * @return array<string, string> label by value, for a selection
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $reason) {
            $options[$reason->value] = $reason->label();
        }

        return $options;
    }
}
