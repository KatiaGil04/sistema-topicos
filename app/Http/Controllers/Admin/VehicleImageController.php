<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VehicleImageController extends Controller
{
    /**
     * Máximo de imágenes por vehículo. Edítalo aquí si el equipo decide otro número;
     * no depende de ninguna migración ni configuración externa.
     */
    private const MAX_IMAGES_PER_VEHICLE = 8;

    public function store(Request $request, Vehicle $vehicle): JsonResponse
    {
        if ($vehicle->images()->count() >= self::MAX_IMAGES_PER_VEHICLE) {
            return response()->json([
                'success' => false,
                'message' => 'Este vehículo ya tiene el máximo de ' . self::MAX_IMAGES_PER_VEHICLE . ' imágenes.',
            ], 422);
        }

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ], [
            'image.required' => 'Selecciona una imagen.',
            'image.image' => 'El archivo debe ser una imagen.',
            'image.mimes' => 'Formatos permitidos: JPG, PNG, GIF o WEBP.',
            'image.max' => 'Cada imagen debe pesar máximo 2 MB.',
        ]);

        $path = $request->file('image')->store('vehicle_images', 'public');

        $image = $vehicle->images()->create([
            'path' => $path,
            // La primera imagen del vehículo queda como principal automáticamente.
            'is_primary' => $vehicle->images()->count() === 0,
            'position' => (int) $vehicle->images()->max('position') + 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Imagen agregada.',
            'data' => [
                'id' => $image->id,
                'url' => Storage::disk('public')->url($image->path),
                'is_primary' => $image->is_primary,
            ],
        ]);
    }

    public function markPrimary(Vehicle $vehicle, VehicleImage $image): JsonResponse
    {
        if ($image->vehicle_id !== $vehicle->id) {
            return response()->json(['success' => false, 'message' => 'La imagen no pertenece a este vehículo.'], 404);
        }

        DB::transaction(function () use ($vehicle, $image) {
            $vehicle->images()->where('id', '!=', $image->id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return response()->json(['success' => true, 'message' => 'Imagen marcada como principal.']);
    }

    public function destroy(Vehicle $vehicle, VehicleImage $image): JsonResponse
    {
        if ($image->vehicle_id !== $vehicle->id) {
            return response()->json(['success' => false, 'message' => 'La imagen no pertenece a este vehículo.'], 404);
        }

        $wasPrimary = $image->is_primary;

        Storage::disk('public')->delete($image->path);
        $image->delete();

        // Si se eliminó la principal y quedan otras, se promueve la más reciente automáticamente.
        if ($wasPrimary) {
            $next = $vehicle->images()->orderByDesc('position')->first();
            $next?->update(['is_primary' => true]);
        }

        return response()->json(['success' => true, 'message' => 'Imagen eliminada.']);
    }
}
