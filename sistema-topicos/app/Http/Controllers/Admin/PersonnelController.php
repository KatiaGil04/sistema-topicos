<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersonnelController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $personnel = Personnel::with(['personnelType', 'driverProfile'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Personnel $item) => [
                    'id' => $item->id,
                    'dni' => $item->dni,
                    'personnel_type_id' => $item->personnel_type_id,
                    'personnel_type' => $item->personnelType ? ['name' => $item->personnelType->name] : null,
                    'first_name' => $item->first_name,
                    'last_name' => $item->last_name,
                    'birth_date' => $item->birth_date?->format('Y-m-d'),
                    'phone' => $item->phone,
                    'email' => $item->email,
                    'address' => $item->address,
                    'photo' => $item->photo,
                    'photo_url' => $item->photo_url,
                    'license_number' => $item->driverProfile?->license_number,
                    'license_category' => $item->driverProfile?->license_category,
                    'license_issue_date' => $item->driverProfile?->license_issue_date?->format('Y-m-d'),
                    'license_expiration_date' => $item->driverProfile?->license_expiration_date?->format('Y-m-d'),
                    'status' => $item->status,
                    'created_at' => $item->created_at?->format('d/m/Y'),
                    'created_at_sort' => $item->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $item->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $item->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $item->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $item->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $personnel]);
        }

        $personnelTypes = PersonnelType::active()->get();

        return view('admin.personnel.index', compact('personnelTypes'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'dni' => 'required|string|size:8|unique:personnels,dni',
            'personnel_type_id' => 'required|exists:personnel_types,id',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'birth_date' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'email' => ['required', 'email', 'max:255', 'unique:personnels,email', $this->emailNotUsedByUser()],
            'password' => 'required|string|min:6|confirmed',
            'address' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:0,1',
        ] + $this->driverRules($request));

        $driverData = $this->extractDriverData($validated);

        // Gestionamos la foto
        $validated['photo'] = $this->storePhoto($request);

        $personnel = DB::transaction(function () use ($validated, $driverData) {
            $personnel = Personnel::create($validated);
            $this->syncDriverProfile($personnel, $driverData);

            return $personnel;
        });
        $personnel->load('personnelType');

        return $this->respond($request, 'Personal registrado correctamente.', $personnel);
    }

    public function update(Request $request, Personnel $personnel): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'dni' => 'required|string|size:8|unique:personnels,dni,'.$personnel->id,
            'personnel_type_id' => 'required|exists:personnel_types,id',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'birth_date' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'email' => ['required', 'email', 'max:255', 'unique:personnels,email,'.$personnel->id, $this->emailNotUsedByUser()],
            'password' => 'nullable|string|min:6|confirmed',
            'address' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:0,1',
        ] + $this->driverRules($request, $personnel));

        $driverData = $this->extractDriverData($validated);

        // Si el password viene vacío, lo removemos para que no sobreescriba el actual con null
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->hasFile('photo')) {
            $this->deletePhoto($personnel);
            $validated['photo'] = $this->storePhoto($request);
        } else {
            unset($validated['photo']);
        }

        DB::transaction(function () use ($personnel, $validated, $driverData) {
            $personnel->update($validated);
            $this->syncDriverProfile($personnel, $driverData);
        });
        $personnel->load('personnelType');

        return $this->respond($request, 'Personal actualizado correctamente.', $personnel->fresh());
    }

    public function toggleStatus(Request $request, Personnel $personnel): JsonResponse|RedirectResponse
    {
        if ($personnel->isActive()) {
            $personnel->update(['status' => Personnel::STATUS_INACTIVE]);
            $message = 'Personal desactivado.';
        } else {
            $personnel->update(['status' => Personnel::STATUS_ACTIVE]);
            $message = 'Personal activado.';
        }

        $personnel->load('personnelType');

        return $this->respond($request, $message, $personnel->fresh());
    }

    public function destroy(Request $request, Personnel $personnel): JsonResponse|RedirectResponse
    {
        $this->deletePhoto($personnel);
        $personnel->delete();

        return $this->respond($request, 'Personal eliminado correctamente.', null);
    }

    private function emailNotUsedByUser(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (User::where('email', $value)->exists()) {
                $fail('Este correo ya está registrado por un usuario del sistema.');
            }
        };
    }

    /**
     * REGLA DE NEGOCIO: el personal de tipo Conductor (PersonnelType::DRIVER_NAME) debe registrar
     * sus datos de licencia de conducir. Para los demás tipos esos campos se ignoran.
     *
     * @return array<string, mixed>
     */
    private function driverRules(Request $request, ?Personnel $personnel = null): array
    {
        $driverTypeId = PersonnelType::where('name', PersonnelType::DRIVER_NAME)->value('id');
        $isDriver = $driverTypeId !== null && (int) $request->input('personnel_type_id') === (int) $driverTypeId;
        $requiredIfDriver = Rule::requiredIf($isDriver);

        return [
            'license_number' => [
                $requiredIfDriver,
                'nullable',
                'string',
                'max:20',
                Rule::unique('driver_profiles', 'license_number')->ignore($personnel?->driverProfile?->id),
            ],
            'license_category' => [$requiredIfDriver, 'nullable', Rule::in(DriverProfile::LICENSE_CATEGORIES)],
            'license_issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'license_expiration_date' => [
                $requiredIfDriver,
                'nullable',
                'date',
                Rule::when($request->filled('license_issue_date'), 'after:license_issue_date'),
            ],
        ];
    }

    /**
     * Separa los datos de licencia del resto de datos validados del personal.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>|null null si el tipo de personal no es conductor
     */
    private function extractDriverData(array &$validated): ?array
    {
        $driverData = [];
        foreach (['license_number', 'license_category', 'license_issue_date', 'license_expiration_date'] as $field) {
            $driverData[$field] = $validated[$field] ?? null;
            unset($validated[$field]);
        }

        $driverTypeId = PersonnelType::where('name', PersonnelType::DRIVER_NAME)->value('id');

        return $driverTypeId !== null && (int) $validated['personnel_type_id'] === (int) $driverTypeId
            ? $driverData
            : null;
    }

    /**
     * @param  array<string, mixed>|null  $driverData
     */
    private function syncDriverProfile(Personnel $personnel, ?array $driverData): void
    {
        if ($driverData === null) {
            $personnel->driverProfile()->delete();

            return;
        }

        $personnel->driverProfile()->updateOrCreate([], $driverData);
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return $request->file('photo')->store('personnel', 'public');
    }

    private function deletePhoto(Personnel $personnel): void
    {
        if ($personnel->photo) {
            Storage::disk('public')->delete($personnel->photo);
        }
    }

    private function respond(
        Request $request,
        string $message,
        mixed $data = null,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $data,
            ], $status);
        }

        return redirect()->route('admin.personnel.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
