<?php

namespace VenueFamily\Resources;

use VenueFamily\Data\ArtistData;
use VenueFamily\Data\EventData;

class MarketplaceResource extends BaseResource
{
    public function artists(): ArtistsResource
    {
        return new ArtistsResource($this->client);
    }

    /**
     * @return ArtistData[]
     */
    public function all(array $query = []): array
    {
        return $this->artists()->all($query);
    }

    public function find(int|string $idOrSlug, array $query = []): ArtistData
    {
        return $this->artists()->find($idOrSlug, $query);
    }

    /**
     * @return EventData[]
     */
    public function artistEvents(int|string $idOrSlug, array $query = []): array
    {
        return $this->artists()->events($idOrSlug, $query);
    }

    public function interests(): array
    {
        return $this->artists()->interests();
    }
}
