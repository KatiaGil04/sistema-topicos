<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $shifts = Shift::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (Shift $shift) => [
                    'id' => $shift->id,
                    'name' => $shift->name,
                    // El input type="time" trabaja en formato HH:MM
                    'start_time' => substr((string) $shift->start_time, 0, 5),
                    'end_time' => substr((string) $shift->end_time, 0, 5),
                    'description' => $shift->description,
                    'status' => $shift->status,
                    'created_at' => $shift->created_at?->format('d/m/Y'),
                    'created_at_sort' => $shift->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $shift->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $shift->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $shift->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $shift->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $shifts]);
        }

        return view('admin.shifts.index');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $shift = Shift::create($data);

        return $this->respond($request, 'Turno registrado correctamente.', $shift);
    }

    public function update(Request $request, Shift $shift): JsonResponse|RedirectResponse
    {
        $data = $request->validate($this->rules($shift), $this->messages());

        $shift->update($data);

        return $this->respond($request, 'Turno actualizado correctamente.', $shift->fresh());
    }

    public function toggleStatus(Request $request, Shift $shift): JsonResponse|RedirectResponse
    {
        if ($shift->isActive()) {
            $shift->update(['status' => Shift::STATUS_INACTIVE]);
            $message = 'Turno desactivado.';
        } else {
            $shift->update(['status' => Shift::STATUS_ACTIVE]);
            $message = 'Turno activado.';
        }

        return $this->respond($request, $message, $shift->fresh());
    }

    public function destroy(Request $request, Shift $shift): JsonResponse|RedirectResponse
    {
        // Tablas enlazadas al turno: relación => nombre que verá el usuario.
        // Al crear nuevas tablas con shift_id (ej. programaciones), agrégalas aquí.
        $linkedRelations = [
            'attendances' => 'asistencias',
        ];

        $linkedTo = collect($linkedRelations)
            ->filter(fn (string $label, string $relation) => $shift->{$relation}()->exists())
            ->values();

        if ($linkedTo->isNotEmpty()) {
            return $this->respond(
                $request,
                'No se puede eliminar: el turno está enlazado a '.$linkedTo->join(', ', ' y ').'. Desactívalo en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }

        $shift->delete();

        return $this->respond($request, 'Turno eliminado correctamente.', null);
    }

    private function rules(?Shift $shift = null): array
    {
        $rules = [
            'name' => 'required|string|max:50|unique:shifts,name'.($shift ? ','.$shift->id : ''),
            'start_time' => 'required|date_format:H:i',
            // La hora de término debe ser posterior a la hora de inicio
            'end_time' => 'required|date_format:H:i|after:start_time',
            'description' => 'nullable|string|max:255',
        ];

        if ($shift) {
            $rules['status'] = 'required|in:'.Shift::STATUS_ACTIVE.','.Shift::STATUS_INACTIVE;
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'name.required' => 'El nombre del turno es obligatorio.',
            'name.unique' => 'Ya existe un turno con este nombre.',
            'name.max' => 'El nombre no debe superar los 50 caracteres.',
            'start_time.required' => 'La hora de inicio es obligatoria.',
            'start_time.date_format' => 'La hora de inicio debe tener el formato HH:MM (24 horas).',
            'end_time.required' => 'La hora de término es obligatoria.',
            'end_time.date_format' => 'La hora de término debe tener el formato HH:MM (24 horas).',
            'end_time.after' => 'La hora de término debe ser mayor a la hora de inicio.',
            'description.max' => 'La descripción no debe superar los 255 caracteres.',
        ];
    }

    private function respond(
        Request $request,
        string $message,
        ?Shift $shift,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $shift,
            ], $status);
        }

        return redirect()->route('admin.shifts.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
