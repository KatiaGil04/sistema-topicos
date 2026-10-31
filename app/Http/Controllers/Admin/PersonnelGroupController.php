<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonnelGroupController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $groups = PersonnelGroup::with(['shift', 'zone', 'vehicle', 'driver', 'assistant1', 'assistant2'])
                ->orderByDesc('id')
                ->get();

            $data = $groups->map(fn (PersonnelGroup $g) => [
                'id' => $g->id,
                'name' => $g->name,
                'shift_id' => $g->shift_id,
                'shift_name' => $g->shift?->name,
                'zone_id' => $g->zone_id,
                'zone_name' => $g->zone?->name,
                'vehicle_id' => $g->vehicle_id,
                'vehicle_code' => $g->vehicle?->code,
                'vehicle_plate' => $g->vehicle?->plate,
                'vehicle_name' => $g->vehicle ? "{$g->vehicle->plate} - {$g->vehicle->name}" : '',
                'driver_id' => $g->driver_id,
                'driver_name' => $g->driver ? "{$g->driver->first_name} {$g->driver->last_name}" : '',
                'driver_dni' => $g->driver?->dni,
                'assistant1_id' => $g->assistant1_id,
                'assistant1_name' => $g->assistant1 ? "{$g->assistant1->first_name} {$g->assistant1->last_name}" : '',
                'assistant1_dni' => $g->assistant1?->dni,
                'assistant2_id' => $g->assistant2_id,
                'assistant2_name' => $g->assistant2 ? "{$g->assistant2->first_name} {$g->assistant2->last_name}" : '',
                'assistant2_dni' => $g->assistant2?->dni,
                'assistants_text' => $g->assistantsText(),
                'work_days' => $g->work_days ?? [],
                'status' => $g->status,
                'status_label' => $g->statusLabel(),
                'created_at' => $g->created_at?->format('d/m/Y'),
                'created_at_sort' => $g->created_at?->format('Y-m-d H:i:s'),
            ]);

            return response()->json(['data' => $data]);
        }

        $shifts = Shift::active()->orderBy('name')->get();
        $zones = Zone::active()->orderBy('name')->get();
        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->orderBy('code')->get();

        $drivers = Personnel::active()
            ->whereHas('personnelType', fn ($q) => $q->where('name', PersonnelType::DRIVER_NAME))
            ->orderBy('first_name')
            ->get();

        $assistants = Personnel::active()
            ->whereHas('personnelType', fn ($q) => $q->where('name', 'Ayudante'))
            ->orderBy('first_name')
            ->get();

        return view('admin.personnel-groups.index', compact(
            'shifts',
            'zones',
            'vehicles',
            'drivers',
            'assistants'
        ));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_id' => ['required', 'exists:personnels,id'],
            'assistant1_id' => ['required', 'exists:personnels,id', 'different:driver_id'],
            'assistant2_id' => ['nullable', 'exists:personnels,id', 'different:driver_id', 'different:assistant1_id'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['string'],
            'status' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'El nombre del grupo es obligatorio.',
            'shift_id.required' => 'Debe seleccionar un turno.',
            'zone_id.required' => 'Debe seleccionar una zona.',
            'vehicle_id.required' => 'Debe seleccionar un vehículo.',
            'driver_id.required' => 'Debe seleccionar un conductor.',
            'assistant1_id.required' => 'Debe seleccionar al menos el Ayudante 1.',
            'assistant1_id.different' => 'El Ayudante 1 debe ser diferente al Conductor.',
            'assistant2_id.different' => 'El Ayudante 2 debe ser diferente al Conductor y al Ayudante 1.',
            'work_days.required' => 'Debe seleccionar al menos un día de trabajo.',
        ]);

        $group = PersonnelGroup::create([
            'name' => $validated['name'],
            'shift_id' => $validated['shift_id'],
            'zone_id' => $validated['zone_id'],
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'],
            'assistant1_id' => $validated['assistant1_id'],
            'assistant2_id' => $validated['assistant2_id'] ?? null,
            'work_days' => $validated['work_days'],
            'status' => (int) $validated['status'],
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Grupo de personal registrado exitosamente.',
                'group' => $group,
            ]);
        }

        return redirect()->route('admin.personnel-groups.index')
            ->with('success', 'Grupo de personal registrado exitosamente.');
    }

    public function update(Request $request, PersonnelGroup $personnelGroup): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_id' => ['required', 'exists:personnels,id'],
            'assistant1_id' => ['required', 'exists:personnels,id', 'different:driver_id'],
            'assistant2_id' => ['nullable', 'exists:personnels,id', 'different:driver_id', 'different:assistant1_id'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['string'],
            'status' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'El nombre del grupo es obligatorio.',
            'shift_id.required' => 'Debe seleccionar un turno.',
            'zone_id.required' => 'Debe seleccionar una zona.',
            'vehicle_id.required' => 'Debe seleccionar un vehículo.',
            'driver_id.required' => 'Debe seleccionar un conductor.',
            'assistant1_id.required' => 'Debe seleccionar al menos el Ayudante 1.',
            'assistant1_id.different' => 'El Ayudante 1 debe ser diferente al Conductor.',
            'assistant2_id.different' => 'El Ayudante 2 debe ser diferente al Conductor y al Ayudante 1.',
            'work_days.required' => 'Debe seleccionar al menos un día de trabajo.',
        ]);

        $personnelGroup->update([
            'name' => $validated['name'],
            'shift_id' => $validated['shift_id'],
            'zone_id' => $validated['zone_id'],
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'],
            'assistant1_id' => $validated['assistant1_id'],
            'assistant2_id' => $validated['assistant2_id'] ?? null,
            'work_days' => $validated['work_days'],
            'status' => (int) $validated['status'],
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Grupo de personal actualizado exitosamente.',
                'group' => $personnelGroup,
            ]);
        }

        return redirect()->route('admin.personnel-groups.index')
            ->with('success', 'Grupo de personal actualizado exitosamente.');
    }

    public function toggleStatus(PersonnelGroup $personnelGroup): JsonResponse
    {
        $personnelGroup->status = $personnelGroup->status === PersonnelGroup::STATUS_ACTIVE
            ? PersonnelGroup::STATUS_INACTIVE
            : PersonnelGroup::STATUS_ACTIVE;
        $personnelGroup->save();

        return response()->json([
            'success' => true,
            'message' => 'Estado del grupo actualizado correctamente.',
            'status' => $personnelGroup->status,
            'status_label' => $personnelGroup->statusLabel(),
        ]);
    }

    public function destroy(PersonnelGroup $personnelGroup): JsonResponse|RedirectResponse
    {
        $personnelGroup->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Grupo de personal eliminado correctamente.',
            ]);
        }

        return redirect()->route('admin.personnel-groups.index')
            ->with('success', 'Grupo de personal eliminado correctamente.');
    }
}
