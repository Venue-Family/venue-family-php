<?php

namespace VenueFamily\Data;

class LocationData
{
    /**
     * @param  LocationData[]  $children
     * @param  MediaData[]  $images
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $stub = null,
        public readonly ?int $capacity = null,
        public readonly ?string $pricePerHour = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $zip = null,
        public readonly array $spaces = [],
        public readonly array $features = [],
        public readonly array $raw = [],
        public readonly ?string $type = null,
        public readonly ?string $status = null,
        public readonly ?string $description = null,
        public readonly ?string $country = null,
        public readonly ?string $timeZone = null,
        public readonly ?int $parentId = null,
        public readonly array $children = [],
        public readonly array $images = []
    ) {}

    public static function fromArray(array $data): self
    {
        $children = [];
        if (! empty($data['children']) && is_array($data['children'])) {
            foreach ($data['children'] as $childArr) {
                if (is_array($childArr)) {
                    $children[] = self::fromArray($childArr);
                }
            }
        }

        $images = [];
        if (! empty($data['images']) && is_array($data['images'])) {
            foreach ($data['images'] as $imageArr) {
                if (is_array($imageArr)) {
                    $images[] = MediaData::fromArray($imageArr);
                }
            }
        }

        return new self(
            id: (int) ($data['id'] ?? 0),
            name: $data['name'] ?? '',
            stub: $data['stub'] ?? null,
            capacity: isset($data['capacity']) ? (int) $data['capacity'] : null,
            pricePerHour: isset($data['price_per_hour']) ? (string) $data['price_per_hour'] : null,
            address: $data['address'] ?? null,
            city: $data['city'] ?? null,
            state: $data['state'] ?? null,
            zip: $data['zip'] ?? $data['postal_code'] ?? null,
            spaces: $data['spaces'] ?? [],
            features: $data['features'] ?? [],
            raw: $data,
            type: $data['type'] ?? null,
            status: $data['status'] ?? null,
            description: $data['description'] ?? null,
            country: $data['country'] ?? null,
            timeZone: $data['time_zone'] ?? null,
            parentId: isset($data['parent_id']) ? (int) $data['parent_id'] : null,
            children: $children,
            images: $images
        );
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
