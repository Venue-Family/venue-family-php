<?php

namespace VenueFamily\Tests;

use PHPUnit\Framework\TestCase;
use VenueFamily\VenueFamilyClient;

class LocationsResourceTest extends TestCase
{
    public function test_it_fetches_and_hydrates_locations(): void
    {
        $client = new VenueFamilyClient('token', 'the-418-project');
        $client->fake([
            'locations' => [
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'Main Theater',
                        'stub' => 'main-theater',
                        'capacity' => 250,
                        'price_per_hour' => '125.00',
                        'city' => 'Santa Cruz',
                        'state' => 'CA',
                    ],
                ],
            ],
        ]);

        $locations = $client->locations()->all(['city' => 'Santa Cruz']);

        $this->assertCount(1, $locations);
        $this->assertSame('Main Theater', $locations[0]->name);
        $this->assertSame('main-theater', $locations[0]->stub);
        $this->assertSame(250, $locations[0]->capacity);
        $this->assertSame('125.00', $locations[0]->pricePerHour);
    }

    public function test_it_hydrates_location_postal_code_timezone_children_and_images(): void
    {
        $client = new VenueFamilyClient('token', 'the-418-project');
        $client->fake([
            'locations/1' => [
                'data' => [
                    'id' => 1,
                    'name' => 'The 418 Project',
                    'stub' => 'the-418-project',
                    'type' => 'venue',
                    'status' => 'active',
                    'postal_code' => '95060',
                    'time_zone' => 'America/Los_Angeles',
                    'children' => [
                        [
                            'id' => 2,
                            'name' => 'Main Floor',
                            'stub' => 'main-floor',
                            'parent_id' => 1,
                            'capacity' => 200,
                        ],
                    ],
                    'images' => [
                        [
                            'id' => 50,
                            'name' => 'banner.jpg',
                            'url' => 'https://example.test/venue-banner.jpg',
                            'primary' => true,
                        ],
                    ],
                ],
            ],
        ]);

        $location = $client->locations()->find(1);

        $this->assertSame('the-418-project', $location->stub);
        $this->assertSame('95060', $location->zip);
        $this->assertSame('America/Los_Angeles', $location->timeZone);
        $this->assertCount(1, $location->children);
        $this->assertSame('main-floor', $location->children[0]->stub);
        $this->assertSame(1, $location->children[0]->parentId);
        $this->assertCount(1, $location->images);
        $this->assertSame(50, $location->images[0]->id);
    }
}
