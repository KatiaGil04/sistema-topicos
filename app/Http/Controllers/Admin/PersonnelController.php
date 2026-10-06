<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Personnel;
use App\Models\PersonnelType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PersonnelController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $personnel = Personnel::with('personnelType')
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
            'email' => 'required|email|max:255|unique:personnels,email',
            'password' => 'required|string|min:6|confirmed',
            'address' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:0,1',
        ]);

        // ❌ ELIMINADO: Ya no necesitas Hash::make() ni bcrypt().
        // El modelo Personnel se encarga automáticamente por el cast 'hashed'.

        // Gestionamos la foto
        $validated['photo'] = $this->storePhoto($request);

        $personnel = Personnel::create($validated);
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
            'email' => 'required|email|max:255|unique:personnels,email,'.$personnel->id,
            'password' => 'nullable|string|min:6|confirmed',
            'address' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:0,1',
        ]);

        // Si el password viene vacío, lo removemos para que no sobreescriba el actual con null
        if (empty($validated['password'])) {
            unset($validated['password']);
        }
        // ❌ ELIMINADO: Tampoco lo hasheamos aquí. Si viene con texto,
        // el modelo detectará el cambio y aplicará el cast 'hashed' automáticamente al actualizar.

        if ($request->hasFile('photo')) {
            $this->deletePhoto($personnel);
            $validated['photo'] = $this->storePhoto($request);
        } else {
            unset($validated['photo']);
        }

        $personnel->update($validated);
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
