<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Models\MaintenanceDay;
use App\Models\MaintenanceSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MaintenanceDayController extends Controller
{
    public function index(Request $request, Maintenance $maintenance, MaintenanceSchedule $schedule): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson()) {
            return view('admin.maintenances.days', compact('maintenance', 'schedule'));
        }

        $days = $schedule->days()->get()->map(fn ($day) => [
            'id' => $day->id,
            'date' => $day->date->format('Y-m-d'),
            'date_display' => $day->date->format('d/m/Y'),
            'observation' => $day->observation,
            'image_url' => $day->imageUrl(),
            'status' => $day->status(),
        ]);

        return response()->json(['data' => $days]);
    }

    public function update(Request $request, Maintenance $maintenance, MaintenanceSchedule $schedule, MaintenanceDay $day): JsonResponse
    {
        $request->validate([
            'observation' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'max:2048'],
        ], [
            'image.image' => 'El archivo debe ser una imagen.',
            'image.max' => 'La imagen debe pesar máximo 2 MB.',
        ]);

        $day->observation = $request->input('observation');
        $day->executed = $request->boolean('executed');

        if ($request->hasFile('image')) {
            if ($day->image) {
                Storage::disk('public')->delete($day->image);
            }
            $day->image = $request->file('image')->store('maintenance_days', 'public');
        }

        $day->save();

        return response()->json(['success' => true, 'message' => 'Día actualizado correctamente.']);
    }
}
