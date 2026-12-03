<?php

namespace VenueFamily\Data;

class TicketingData
{
    /**
     * @param  TicketTypeData[]  $ticketTypes
     * @param  array<string, mixed>|null  $directContact
     */
    public function __construct(
        public readonly bool $hasTickets = false,
        public readonly bool $onSale = false,
        public readonly bool $soldOut = false,
        public readonly ?string $provider = null,
        public readonly string $currency = 'USD',
        public readonly ?float $minPrice = null,
        public readonly ?float $maxPrice = null,
        public readonly ?string $formattedPriceRange = null,
        public readonly ?string $purchaseUrl = null,
        public readonly ?string $embedPurchaseUrl = null,
        public readonly ?string $salesStartAt = null,
        public readonly ?string $salesEndAt = null,
        public readonly array $ticketTypes = [],
        public readonly array $raw = [],
        public readonly bool $feesIncludedByDefault = false,
        public readonly bool $hasAssignedSeating = false,
        public readonly bool $hasPassTickets = false,
        public readonly ?float $slidingScaleMinPrice = null,
        public readonly ?string $externalUrl = null,
        public readonly ?string $waiverFormUrl = null,
        public readonly ?string $embedWaiverFormUrl = null,
        public readonly ?string $priceInfo = null,
        public readonly ?array $directContact = null
    ) {}

    public static function fromArray(array $data): self
    {
        $ticketTypes = [];
        if (! empty($data['ticket_types']) && is_array($data['ticket_types'])) {
            foreach ($data['ticket_types'] as $typeArr) {
                $ticketTypes[] = TicketTypeData::fromArray($typeArr);
            }
        }

        $minPrice = isset($data['price_min'])
            ? (float) $data['price_min']
            : (isset($data['min_price']) ? (float) $data['min_price'] : null);

        $maxPrice = isset($data['price_max'])
            ? (float) $data['price_max']
            : (isset($data['max_price']) ? (float) $data['max_price'] : null);

        return new self(
            hasTickets: (bool) ($data['enabled'] ?? $data['has_tickets'] ?? false),
            onSale: (bool) ($data['on_sale'] ?? false),
            soldOut: (bool) ($data['sold_out'] ?? false),
            provider: $data['provider'] ?? null,
            currency: $data['currency'] ?? 'USD',
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            formattedPriceRange: $data['formatted_price_range'] ?? null,
            purchaseUrl: $data['purchase_url'] ?? null,
            embedPurchaseUrl: $data['embed_purchase_url'] ?? null,
            salesStartAt: $data['sales_start_at'] ?? null,
            salesEndAt: $data['sales_end_at'] ?? null,
            ticketTypes: $ticketTypes,
            raw: $data,
            feesIncludedByDefault: (bool) ($data['fees_included_by_default'] ?? false),
            hasAssignedSeating: (bool) ($data['has_assigned_seating'] ?? false),
            hasPassTickets: (bool) ($data['has_pass_tickets'] ?? array_reduce($ticketTypes, fn (bool $carry, TicketTypeData $t) => $carry || $t->isPass, false)),
            slidingScaleMinPrice: isset($data['sliding_scale_min_price']) ? (float) $data['sliding_scale_min_price'] : null,
            externalUrl: $data['external_url'] ?? null,
            waiverFormUrl: $data['waiver_form_url'] ?? null,
            embedWaiverFormUrl: $data['embed_waiver_form_url'] ?? null,
            priceInfo: isset($data['price_info']) ? (string) $data['price_info'] : null,
            directContact: isset($data['direct_contact']) && is_array($data['direct_contact']) ? $data['direct_contact'] : null
        );
    }

    public function isBuyable(): bool
    {
        return $this->hasTickets
            && $this->onSale
            && ! $this->soldOut;
    }

    public function isFree(): bool
    {
        if (array_key_exists('is_free', $this->raw)) {
            return (bool) $this->raw['is_free'];
        }

        if (strcasecmp((string) $this->formattedPriceRange, 'Free') === 0) {
            return true;
        }

        if ($this->hasTickets && $this->minPrice !== null && $this->maxPrice !== null) {
            return (float) $this->minPrice === 0.0 && (float) $this->maxPrice === 0.0;
        }

        return false;
    }

    public function isSlidingScale(): bool
    {
        if (array_key_exists('is_sliding_scale', $this->raw)) {
            return (bool) $this->raw['is_sliding_scale'];
        }

        if (! empty($this->ticketTypes)) {
            $allHavePricingMode = true;
            foreach ($this->ticketTypes as $type) {
                if ($type->isBuyerChoice()) {
                    return true;
                }
                if (! array_key_exists('pricing_mode', $type->raw)) {
                    $allHavePricingMode = false;
                }
            }

            if ($allHavePricingMode) {
                return false;
            }
        }

        if ($this->minPrice !== null && $this->maxPrice !== null) {
            return (float) $this->minPrice < (float) $this->maxPrice;
        }

        return ! empty($this->formattedPriceRange)
            && (str_contains($this->formattedPriceRange, '–') || str_contains($this->formattedPriceRange, '-'));
    }

    public function isByDonation(): bool
    {
        if (array_key_exists('is_by_donation', $this->raw)) {
            return (bool) $this->raw['is_by_donation'];
        }

        if (! empty($this->ticketTypes)) {
            $allHavePricingMode = true;
            foreach ($this->ticketTypes as $type) {
                if ($type->isBuyerChoice() && (float) ($type->minPrice ?? 0.0) === 0.0) {
                    return true;
                }
                if (! array_key_exists('pricing_mode', $type->raw)) {
                    $allHavePricingMode = false;
                }
            }

            if ($allHavePricingMode) {
                return false;
            }
        }

        return $this->isSlidingScaleFromZero();
    }

    public function isSlidingScaleFromZero(): bool
    {
        if (array_key_exists('is_by_donation', $this->raw)) {
            return (bool) $this->raw['is_by_donation'];
        }

        if (! $this->isSlidingScale()) {
            return false;
        }

        if ($this->slidingScaleMinPrice !== null) {
            return (float) $this->slidingScaleMinPrice === 0.0;
        }

        if ($this->minPrice !== null) {
            return (float) $this->minPrice === 0.0;
        }

        return str_starts_with(trim((string) $this->formattedPriceRange), '$0');
    }

    public function hasPriceRange(): bool
    {
        return $this->minPrice !== null
            && $this->maxPrice !== null
            && (float) $this->minPrice < (float) $this->maxPrice;
    }

    public function effectiveUrl(): ?string
    {
        return $this->purchaseUrl ?? $this->embedPurchaseUrl ?? $this->externalUrl;
    }

    public function isExternal(): bool
    {
        return $this->provider !== null && $this->provider !== 'venue';
    }

    public function buttonLabel(): string
    {
        if ($this->soldOut) {
            return 'Sold Out';
        }

        if (! $this->onSale) {
            return 'Sales Closed';
        }

        if (! $this->hasTickets) {
            return 'Tickets';
        }

        if ($this->isFree()) {
            return 'RSVP Free';
        }

        if ($this->isByDonation() && $this->maxPrice === null) {
            return 'By Donation';
        }

        if ($this->isSlidingScaleFromZero()) {
            $maxFormatted = $this->maxPrice !== null
                ? (floor($this->maxPrice) == $this->maxPrice ? '$'.number_format($this->maxPrice, 0) : '$'.number_format($this->maxPrice, 2))
                : '';
            $range = $maxFormatted ? "Free – {$maxFormatted}" : 'Free';

            return "Register ({$range})";
        }

        if ($this->isSlidingScale() || $this->hasPriceRange()) {
            if (! empty($this->formattedPriceRange)) {
                return "Tickets ({$this->formattedPriceRange})";
            }

            if ($this->minPrice !== null && $this->maxPrice !== null) {
                $minFormatted = floor($this->minPrice) == $this->minPrice ? '$'.number_format($this->minPrice, 0) : '$'.number_format($this->minPrice, 2);
                $maxFormatted = floor($this->maxPrice) == $this->maxPrice ? '$'.number_format($this->maxPrice, 0) : '$'.number_format($this->maxPrice, 2);

                return "Tickets ({$minFormatted} – {$maxFormatted})";
            }

            if ($this->minPrice !== null) {
                $minFormatted = floor($this->minPrice) == $this->minPrice ? '$'.number_format($this->minPrice, 0) : '$'.number_format($this->minPrice, 2);

                return "Tickets (From {$minFormatted})";
            }
        }

        if (! empty($this->formattedPriceRange)) {
            return "Get Tickets ({$this->formattedPriceRange})";
        }

        if ($this->minPrice !== null) {
            $formatted = floor($this->minPrice) == $this->minPrice
                ? '$'.number_format($this->minPrice, 0)
                : '$'.number_format($this->minPrice, 2);

            return "Get Tickets ({$formatted})";
        }

        return 'Get Tickets';
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
