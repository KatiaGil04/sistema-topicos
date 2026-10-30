<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonnelGroupController extends Controller
{
    public function index(): View
    {
        return view('admin.personnel-groups.index', [
            'groups' => PersonnelGroup::with(['driver', 'assistantOne', 'assistantTwo'])->orderBy('name')->get(),
            'people' => Personnel::active()->whereHas('personnelType', fn ($types) => $types->active()->where('name', '!=', PersonnelType::DRIVER_NAME))->orderBy('first_name')->get(),
            'drivers' => Personnel::active()->whereHas('personnelType', fn ($types) => $types->active()->where('name', PersonnelType::DRIVER_NAME))->orderBy('first_name')->get(),
            'zones' => Zone::active()->orderBy('name')->get(['name']),
            'shifts' => Shift::active()->orderBy('name')->get(['name', 'start_time', 'end_time']),
            'vehicles' => Vehicle::active()->orderBy('name')->get(['code', 'name', 'plate', 'occupant_capacity']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PersonnelGroup::create($this->validated($request));

        return to_route('admin.personnel-groups.index')->with('success', 'Grupo de personal registrado.');
    }

    public function update(Request $request, PersonnelGroup $personnelGroup): RedirectResponse
    {
        $personnelGroup->update($this->validated($request, $personnelGroup));

        return to_route('admin.personnel-groups.index')->with('success', 'Grupo de personal actualizado.');
    }

    public function destroy(PersonnelGroup $personnelGroup): RedirectResponse
    {
        if ($personnelGroup->schedules()->exists() || $personnelGroup->operations()->exists()) {
            $personnelGroup->update(['is_active' => false]);

            return to_route('admin.personnel-groups.index')->with('success', 'Grupo archivado. Sus recorridos generados se conservaron.');
        }

        $personnelGroup->delete();

        return to_route('admin.personnel-groups.index')->with('success', 'Grupo de personal eliminado.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?PersonnelGroup $group = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('personnel_groups', 'name')->ignore($group?->id)],
            'zone' => ['required', 'string', 'max:100', Rule::exists('zones', 'name')->where('status', Zone::STATUS_ACTIVE)],
            'shift' => ['required', 'string', 'max:50', Rule::exists('shifts', 'name')->where('status', Shift::STATUS_ACTIVE)],
            'vehicle' => ['required', 'string', 'max:100', Rule::exists('vehicles', 'code')->where('status', Vehicle::STATUS_ACTIVE)],
            'driver_id' => ['required', 'integer', Rule::exists('personnels', 'id')->where('status', Personnel::STATUS_ACTIVE)],
            'assistant_one_id' => ['required', 'integer', Rule::exists('personnels', 'id')->where('status', Personnel::STATUS_ACTIVE), 'different:driver_id'],
            'assistant_two_id' => ['required', 'integer', Rule::exists('personnels', 'id')->where('status', Personnel::STATUS_ACTIVE), 'different:driver_id', 'different:assistant_one_id'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['required', 'integer', 'between:0,6', 'distinct'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'zone.exists' => 'Seleccione una zona activa.',
            'shift.exists' => 'Seleccione un turno activo.',
            'vehicle.exists' => 'Seleccione un vehículo activo.',
            'driver_id.required' => 'Seleccione un conductor.',
            'driver_id.exists' => 'Seleccione un conductor activo.',
            'assistant_one_id.required' => 'Seleccione el ayudante 1.',
            'assistant_one_id.exists' => 'Seleccione un ayudante 1 activo.',
            'assistant_two_id.required' => 'Seleccione el ayudante 2.',
            'assistant_two_id.exists' => 'Seleccione un ayudante 2 activo.',
            'assistant_one_id.different' => 'El ayudante 1 debe ser diferente del conductor.',
            'assistant_two_id.different' => 'El ayudante 2 debe ser diferente del conductor y del ayudante 1.',
        ]);
        $data['weekdays'] = array_values(array_map('intval', $data['weekdays']));
        sort($data['weekdays']);
        $data['is_active'] = $group ? (bool) ($data['is_active'] ?? $group->is_active) : true;
        $data['route_name'] = $group?->route_name && $group->route_name !== $group->name
            ? $group->route_name
            : $data['name'];

        $selected = Personnel::with('personnelType')->whereIn('id', array_filter([$data['driver_id'], $data['assistant_one_id'], $data['assistant_two_id'] ?? null]))->get()->keyBy('id');
        if ($selected->count() !== count(array_filter([$data['driver_id'], $data['assistant_one_id'], $data['assistant_two_id'] ?? null]))
            || $selected->contains(fn (Personnel $person) => ! $person->isActive())) {
            throw ValidationException::withMessages(['driver_id' => 'Todos los integrantes deben estar activos.']);
        }
        if ($selected[$data['driver_id']]->personnelType?->name !== PersonnelType::DRIVER_NAME
            || ! $selected[$data['driver_id']]->personnelType->isActive()) {
            throw ValidationException::withMessages(['driver_id' => 'Seleccione una persona registrada como conductor.']);
        }
        foreach (['assistant_one_id' => 'ayudante 1', 'assistant_two_id' => 'ayudante 2'] as $field => $label) {
            $type = $selected[$data[$field]]->personnelType;
            if (! $type?->isActive() || $type->name === PersonnelType::DRIVER_NAME) {
                throw ValidationException::withMessages([$field => "Seleccione un {$label} activo que no sea conductor."]);
            }
        }

        $capacity = Vehicle::where('code', $data['vehicle'])->value('occupant_capacity');
        $crewSize = 3;
        if ($capacity < $crewSize) {
            throw ValidationException::withMessages(['vehicle' => "El vehículo admite {$capacity} personas y el grupo tiene {$crewSize} integrantes."]);
        }

        if ($data['is_active']) {
            $peers = PersonnelGroup::where('zone', $data['zone'])->where('shift', $data['shift'])
                ->where('is_active', true)
                ->when($group, fn ($query) => $query->whereKeyNot($group->id))
                ->get(['name', 'weekdays']);
            foreach ($peers as $peer) {
                if (array_intersect($data['weekdays'], $peer->weekdays)) {
                    throw ValidationException::withMessages(['weekdays' => "El grupo {$peer->name} ya tiene asignada esta zona y turno en uno o más de los días elegidos."]);
                }
            }
        }

        return $data;
    }
}
