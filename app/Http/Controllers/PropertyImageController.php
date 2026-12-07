<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PropertyImageController extends Controller
{
    private const MAX_IMAGE_KILOBYTES = 2048;

    public function store(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('update', $property);

        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:' . self::MAX_IMAGE_KILOBYTES,
            ],
            'alt_texts' => ['sometimes', 'array'],
            'alt_texts.*' => ['nullable', 'string', 'max:255'],
        ]);

        $storedPaths = [];
        $createdImages = [];

        try {
            DB::transaction(function () use (
                $property,
                $validated,
                &$storedPaths,
                &$createdImages
            ): void {
                $lockedProperty = Property::query()
                    ->whereKey($property->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::authorize('update', $lockedProperty);

                $nextSortOrder = ((int) $lockedProperty->images()->max('sort_order')) + 1;

                foreach ($validated['images'] as $index => $file) {
                    $path = $file->store(
                        'properties/' . $lockedProperty->id,
                        'public'
                    );

                    if ($path === false) {
                        throw new \RuntimeException('Unable to store property image.');
                    }

                    $storedPaths[] = $path;

                    $createdImages[] = $lockedProperty->images()->create([
                        'image_path' => $path,
                        'sort_order' => $nextSortOrder++,
                        'alt_text' => $validated['alt_texts'][$index] ?? null,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                try {
                    Storage::disk('public')->delete($path);
                } catch (Throwable $cleanupException) {
                    Log::error('Failed to clean up property image after upload failure.', [
                        'path' => $path,
                        'exception' => $cleanupException->getMessage(),
                    ]);
                }
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Property images uploaded successfully.',
            'data' => array_map(
                fn (PropertyImage $image): array => $this->imageData($image),
                $createdImages
            ),
        ], 201);
    }

    public function update(
        Request $request,
        Property $property,
        PropertyImage $image
    ): JsonResponse {
        Gate::authorize('update', $property);
        $image = $this->resolvePropertyImage($property, $image);

        $validated = $request->validate([
            'alt_text' => ['present', 'nullable', 'string', 'max:255'],
        ]);

        $image->update([
            'alt_text' => $validated['alt_text'],
        ]);

        return response()->json([
            'message' => 'Property image updated successfully.',
            'data' => $this->imageData($image->refresh()),
        ]);
    }

    public function destroy(
        Property $property,
        PropertyImage $image
    ): JsonResponse {
        Gate::authorize('update', $property);

        $path = DB::transaction(function () use ($property, $image): string {
            $lockedProperty = Property::query()
                ->whereKey($property->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('update', $lockedProperty);

            $lockedImage = $lockedProperty->images()
                ->whereKey($image->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $imagePath = $lockedImage->image_path;

            $lockedImage->delete();

            return $imagePath;
        });

        $fileDeleted = false;

        try {
            $fileDeleted = Storage::disk('public')->delete($path);
        } catch (Throwable $exception) {
            Log::error('Property image database record deleted but file cleanup failed.', [
                'property_id' => $property->id,
                'path' => $path,
                'exception' => $exception->getMessage(),
            ]);
        }

        if (! $fileDeleted) {
            Log::warning('Property image database record deleted but storage did not confirm file deletion.', [
                'property_id' => $property->id,
                'path' => $path,
            ]);
        }

        return response()->json([
            'message' => $fileDeleted
                ? 'Property image deleted successfully.'
                : 'Property image record deleted, but file cleanup could not be confirmed.',
            'file_cleanup_confirmed' => $fileDeleted,
        ]);
    }

    public function reorder(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('update', $property);

        $validated = $request->validate([
            'image_ids' => ['required', 'array', 'min:1'],
            'image_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $imageIds = array_map('intval', $validated['image_ids']);

        $images = DB::transaction(function () use ($property, $imageIds): array {
            $lockedProperty = Property::query()
                ->whereKey($property->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('update', $lockedProperty);

            $existingIds = $lockedProperty->images()
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            $submittedIds = $imageIds;
            sort($submittedIds);

            if ($submittedIds !== $existingIds) {
                throw ValidationException::withMessages([
                    'image_ids' => [
                        'Provide every image ID belonging to this property exactly once.',
                    ],
                ]);
            }

            foreach ($imageIds as $sortOrder => $imageId) {
                $lockedProperty->images()
                    ->whereKey($imageId)
                    ->update(['sort_order' => $sortOrder]);
            }

            return $lockedProperty->images()->get()->all();
        });

        return response()->json([
            'message' => 'Property image order updated successfully.',
            'data' => array_map(
                fn (PropertyImage $image): array => $this->imageData($image),
                $images
            ),
        ]);
    }

    private function resolvePropertyImage(
        Property $property,
        PropertyImage $image
    ): PropertyImage {
        return $property->images()
            ->whereKey($image->getKey())
            ->firstOrFail();
    }

    private function imageData(PropertyImage $image): array
    {
        return [
            'id' => $image->id,
            'property_id' => $image->property_id,
            'image_path' => $image->image_path,
            'image_url' => Storage::disk('public')->url($image->image_path),
            'sort_order' => $image->sort_order,
            'alt_text' => $image->alt_text,
        ];
    }
}