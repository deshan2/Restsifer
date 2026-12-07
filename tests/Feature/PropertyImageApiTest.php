<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PropertyImageApiTest extends TestCase
{
    use RefreshDatabase;

    private int $typeId;
    private int $cityId;
    private int $areaId;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->typeId = PropertyType::insertGetId([
            'name' => 'Apartment',
            'active' => true,
        ]);

        $this->cityId = City::insertGetId([
            'city_name' => 'Colombo',
        ]);

        $this->areaId = Area::insertGetId([
            'city_id' => $this->cityId,
            'area_name' => 'Nugegoda',
        ]);
    }

    private function createProperty(User $owner, ?User $agent = null): Property
    {
        return Property::create([
            'owner_id' => $owner->id,
            'agent_id' => $agent?->id,
            'title' => 'Image API Test Property',
            'property_type_id' => $this->typeId,
            'rent' => 50000,
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
        ]);
    }

    private function createImage(Property $property, int $order = 0): PropertyImage
    {
        return $property->images()->create([
            'image_path' => 'properties/' . $property->id . '/' . uniqid() . '.jpg',
            'sort_order' => $order,
            'alt_text' => 'Existing image',
        ]);
    }

    public function test_owner_can_upload_multiple_images(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $response = $this->actingAs($owner)->postJson(
            '/api/properties/' . $property->id . '/images',
            [
                'images' => [
                    UploadedFile::fake()->image('living-room.jpg'),
                    UploadedFile::fake()->image('kitchen.png'),
                ],
                'alt_texts' => ['Living room', 'Kitchen'],
            ]
        );

        $response->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.alt_text', 'Living room')
            ->assertJsonPath('data.1.alt_text', 'Kitchen');

        $this->assertDatabaseCount('property_images', 2);

        foreach ($property->images()->get() as $image) {
            Storage::disk('public')->assertExists($image->image_path);
        }
    }

    public function test_assigned_agent_can_upload_images(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create(['role' => 'agent']);
        $property = $this->createProperty($owner, $agent);

        $this->actingAs($agent)
            ->postJson('/api/properties/' . $property->id . '/images', [
                'images' => [UploadedFile::fake()->image('front.webp')],
            ])
            ->assertCreated();

        $this->assertDatabaseCount('property_images', 1);
    }

    public function test_unassigned_agent_and_tenant_cannot_upload_images(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create(['role' => 'agent']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty($owner);

        $this->actingAs($agent)
            ->postJson('/api/properties/' . $property->id . '/images', [
                'images' => [UploadedFile::fake()->image('blocked.jpg')],
            ])
            ->assertForbidden();

        $this->actingAs($tenant)
            ->postJson('/api/properties/' . $property->id . '/images', [
                'images' => [UploadedFile::fake()->image('blocked.jpg')],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('property_images', 0);
    }

    public function test_guest_cannot_upload_images(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $this->postJson('/api/properties/' . $property->id . '/images', [
            'images' => [UploadedFile::fake()->image('guest.jpg')],
        ])->assertUnauthorized();
    }

    public function test_non_image_file_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $this->actingAs($owner)
            ->postJson('/api/properties/' . $property->id . '/images', [
                'images' => [
                    UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['images.0']);

        $this->assertDatabaseCount('property_images', 0);
    }

    public function test_image_larger_than_two_megabytes_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $this->actingAs($owner)
            ->postJson('/api/properties/' . $property->id . '/images', [
                'images' => [
                    UploadedFile::fake()->image('large.jpg')->size(2049),
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['images.0']);
    }

    public function test_owner_can_update_image_alt_text(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);
        $image = $this->createImage($property);

        $this->actingAs($owner)
            ->patchJson(
                '/api/properties/' . $property->id . '/images/' . $image->id,
                ['alt_text' => 'Updated exterior view']
            )
            ->assertOk()
            ->assertJsonPath('data.alt_text', 'Updated exterior view');

        $this->assertDatabaseHas('property_images', [
            'id' => $image->id,
            'alt_text' => 'Updated exterior view',
        ]);
    }

    public function test_owner_can_delete_image_and_file(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);
        $path = 'properties/' . $property->id . '/delete-me.jpg';
        Storage::disk('public')->put($path, 'test-image-content');

        $image = $property->images()->create([
            'image_path' => $path,
            'sort_order' => 0,
        ]);

        $this->actingAs($owner)
            ->deleteJson('/api/properties/' . $property->id . '/images/' . $image->id)
            ->assertOk();

        $this->assertDatabaseMissing('property_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_image_from_another_property_cannot_be_updated_or_deleted(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $first = $this->createProperty($owner);
        $second = $this->createProperty($owner);
        $image = $this->createImage($first);

        $this->actingAs($owner)
            ->patchJson(
                '/api/properties/' . $second->id . '/images/' . $image->id,
                ['alt_text' => 'Tampering']
            )
            ->assertNotFound();

        $this->deleteJson(
            '/api/properties/' . $second->id . '/images/' . $image->id
        )->assertNotFound();

        $this->assertDatabaseHas('property_images', [
            'id' => $image->id,
            'alt_text' => 'Existing image',
        ]);
    }

    public function test_owner_can_reorder_all_property_images(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);
        $first = $this->createImage($property, 0);
        $second = $this->createImage($property, 1);
        $third = $this->createImage($property, 2);

        $this->actingAs($owner)
            ->patchJson(
                '/api/properties/' . $property->id . '/images/reorder',
                ['image_ids' => [$third->id, $first->id, $second->id]]
            )
            ->assertOk()
            ->assertJsonPath('data.0.id', $third->id)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonPath('data.2.id', $second->id);

        $this->assertDatabaseHas('property_images', [
            'id' => $third->id,
            'sort_order' => 0,
        ]);

        $this->assertDatabaseHas('property_images', [
            'id' => $first->id,
            'sort_order' => 1,
        ]);

        $this->assertDatabaseHas('property_images', [
            'id' => $second->id,
            'sort_order' => 2,
        ]);
    }

    public function test_reorder_rejects_incomplete_image_list(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);
        $first = $this->createImage($property, 0);
        $second = $this->createImage($property, 1);

        $this->actingAs($owner)
            ->patchJson(
                '/api/properties/' . $property->id . '/images/reorder',
                ['image_ids' => [$first->id]]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image_ids']);

        $this->assertDatabaseHas('property_images', [
            'id' => $second->id,
            'sort_order' => 1,
        ]);
    }
}