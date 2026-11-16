<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\PeruHolidayCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(['0', '1'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        if (! $request->wantsJson() && ! $request->ajax()) {
            return view('admin.holidays.index', ['year' => today()->year]);
        }

        $query = Holiday::query();
        if (isset($filters['start_date'])) {
            $query->whereDate('date', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->whereDate('date', '<=', $filters['end_date']);
        }
        if (isset($filters['status'])) {
            $query->where('is_active', (bool) $filters['status']);
        }
        if (isset($filters['search'])) {
            $query->where('description', 'like', '%'.$filters['search'].'%');
        }

        $holidays = $query->orderBy('date')->get()->map(fn (Holiday $holiday): array => [
            'id' => $holiday->id,
            'date' => $holiday->date->format('Y-m-d'),
            'date_display' => $holiday->date->format('d/m/Y'),
            'description' => $holiday->description,
            'status' => (int) $holiday->is_active,
            'is_active' => (int) $holiday->is_active,
            'day_name' => ucfirst($holiday->date->locale('es')->dayName),
            'created_at_sort' => $holiday->created_at?->format('Y-m-d H:i:s'),
            'created_at_full' => $holiday->created_at?->format('d/m/Y H:i'),
            'updated_at_full' => $holiday->updated_at?->format('d/m/Y H:i'),
        ]);

        return response()->json(['data' => $holidays]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $holiday = Holiday::create($this->validated($request));

        return $this->respond($request, 'Feriado registrado correctamente.', $holiday);
    }

    public function update(Request $request, Holiday $holiday): JsonResponse|RedirectResponse
    {
        $holiday->update($this->validated($request, $holiday));

        return $this->respond($request, 'Feriado actualizado correctamente.', $holiday->fresh());
    }

    public function toggleStatus(Request $request, Holiday $holiday): JsonResponse|RedirectResponse
    {
        $holiday->update(['is_active' => ! $holiday->is_active]);

        return $this->respond(
            $request,
            $holiday->is_active ? 'Feriado activado.' : 'Feriado desactivado.',
            $holiday->fresh(),
        );
    }

    public function destroy(Request $request, Holiday $holiday): JsonResponse|RedirectResponse
    {
        $holiday->delete();

        return $this->respond($request, 'Feriado eliminado correctamente.');
    }

    public function loadPeru(Request $request, PeruHolidayCalendar $calendar): JsonResponse|RedirectResponse
    {
        $year = today()->year;
        $dates = $calendar->forYear($year);
        $now = now();
        $rows = [];
        foreach ($dates as $date => $description) {
            $rows[] = [
                'date' => $date,
                'description' => $description,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $inserted = DB::table('holidays')->insertOrIgnore($rows);

        $message = $inserted === 0
            ? "Los feriados nacionales de {$year} ya se habían cargado antes. No hay feriados nuevos para agregar."
            : "Se cargaron {$inserted} feriados nacionales de {$year}. Los existentes se conservaron.";

        return $this->respond($request, $message);
    }

    private function respond(Request $request, string $message, ?Holiday $holiday = null): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message, 'data' => $holiday]);
        }

        return to_route('admin.holidays.index')->with('success', $message);
    }

    /** @return array{date: string, description: string, is_active: bool} */
    private function validated(Request $request, ?Holiday $holiday = null): array
    {
        $data = $request->validate([
            'date' => ['required', 'date', Rule::unique('holidays', 'date')->ignore($holiday?->id)],
            'description' => ['required', 'string', 'max:180'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['is_active'] = (bool) $data['is_active'];

        return $data;
    }
}
