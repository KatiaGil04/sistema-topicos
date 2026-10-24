<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $query = Holiday::query();

            if ($request->filled('start_date')) {
                $query->whereDate('date', '>=', $request->input('start_date'));
            }

            if ($request->filled('end_date')) {
                $query->whereDate('date', '<=', $request->input('end_date'));
            }

            if ($request->filled('status')) {
                $query->where('status', (int) $request->input('status'));
            }

            $holidays = $query->orderBy('date')->get();

            $data = $holidays->map(fn (Holiday $h) => [
                'id' => $h->id,
                'date' => $h->date?->format('Y-m-d'),
                'date_formatted' => $h->date?->format('d/m/Y'),
                'name' => $h->name,
                'status' => $h->status,
                'status_label' => $h->statusLabel(),
                'day_name' => $h->dayName(),
                'is_official' => $h->is_official,
                'created_at' => $h->created_at?->format('d/m/Y'),
                'created_at_sort' => $h->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $h->updated_at?->format('d/m/Y'),
            ]);

            return response()->json(['data' => $data]);
        }

        $currentYear = (int) date('Y');
        $totalHolidays = Holiday::count();
        $activeHolidays = Holiday::where('status', Holiday::STATUS_ACTIVE)->count();
        $inactiveHolidays = Holiday::where('status', Holiday::STATUS_INACTIVE)->count();

        return view('admin.holidays.index', compact(
            'totalHolidays',
            'activeHolidays',
            'inactiveHolidays',
            'currentYear'
        ));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:150'],
            'status' => ['required', 'in:0,1'],
        ], [
            'date.required' => 'La fecha del feriado es obligatoria.',
            'date.unique' => 'Ya existe un feriado registrado para esta fecha.',
            'name.required' => 'La descripción del feriado es obligatoria.',
        ]);

        $holiday = Holiday::create([
            'date' => $validated['date'],
            'name' => $validated['name'],
            'status' => (int) $validated['status'],
            'is_official' => false,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Feriado registrado correctamente.',
                'holiday' => $holiday,
            ]);
        }

        return redirect()->route('admin.holidays.index')
            ->with('success', 'Feriado registrado correctamente.');
    }

    public function update(Request $request, Holiday $holiday): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date,'.$holiday->id],
            'name' => ['required', 'string', 'max:150'],
            'status' => ['required', 'in:0,1'],
        ], [
            'date.required' => 'La fecha del feriado es obligatoria.',
            'date.unique' => 'Ya existe un feriado registrado para esta fecha.',
            'name.required' => 'La descripción del feriado es obligatoria.',
        ]);

        $holiday->update([
            'date' => $validated['date'],
            'name' => $validated['name'],
            'status' => (int) $validated['status'],
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Feriado actualizado correctamente.',
                'holiday' => $holiday,
            ]);
        }

        return redirect()->route('admin.holidays.index')
            ->with('success', 'Feriado actualizado correctamente.');
    }

    public function toggleStatus(Holiday $holiday): JsonResponse
    {
        $holiday->status = $holiday->status === Holiday::STATUS_ACTIVE
            ? Holiday::STATUS_INACTIVE
            : Holiday::STATUS_ACTIVE;
        $holiday->save();

        return response()->json([
            'success' => true,
            'message' => 'Estado del feriado actualizado correctamente.',
            'status' => $holiday->status,
            'status_label' => $holiday->statusLabel(),
        ]);
    }

    public function destroy(Holiday $holiday): JsonResponse|RedirectResponse
    {
        $holiday->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Feriado eliminado correctamente.',
            ]);
        }

        return redirect()->route('admin.holidays.index')
            ->with('success', 'Feriado eliminado correctamente.');
    }

    public function loadPeruvianHolidays(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', date('Y'));
        $holidaysList = Holiday::getPeruvianHolidaysForYear($year);

        $insertedCount = 0;
        foreach ($holidaysList as $h) {
            $created = Holiday::firstOrCreate(
                ['date' => $h['date']],
                [
                    'name' => $h['name'],
                    'status' => Holiday::STATUS_ACTIVE,
                    'is_official' => true,
                ]
            );

            if ($created->wasRecentlyCreated) {
                $insertedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Se procesaron los feriados oficiales del Perú para el año {$year}. Se agregaron {$insertedCount} feriados nuevos.",
        ]);
    }
}
