<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalesmanRequest;
use App\Models\Outlet;
use App\Models\Salesman;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SalesmanController extends Controller
{
    public function index(Request $request)
    {
        $salesmans = Salesman::with(['outlet:id,name', 'user:id,email,no_telp'])->get();
        if ($request->wantsJson()) {
            return response($salesmans);
        }

        return view('salesmans.index', [
            'salesmans' => $salesmans,
        ]);
    }

    public function create()
    {
        return view('salesmans.create', [
            'outlets' => Outlet::branches()->orderBy('name')->get(),
            'typeOptions' => Salesman::TYPE_OPTIONS,
        ]);
    }

    public function store(SalesmanRequest $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $attributes = $this->salesmanAttributes($data);
            $attributes['code'] = Salesman::generateCode((int) $data['outlet_id']);
            $salesman = Salesman::create($attributes);

            $this->syncUserForSalesman($salesman, $data);
        });

        return redirect(route('salesman.index'))->with('toast_success', 'Berhasil Menyimpan Data!');
    }

    public function show(Salesman $salesman)
    {
        dd($salesman);
    }

    public function edit(Salesman $salesman)
    {
        $salesman->loadMissing('user');

        return view('salesmans.edit', [
            'salesman' => $salesman,
            'outlets' => Outlet::branches()->orderBy('name')->get(),
            'typeOptions' => Salesman::TYPE_OPTIONS,
        ]);
    }

    public function update(SalesmanRequest $request, Salesman $salesman)
    {
        DB::transaction(function () use ($request, $salesman) {
            $data = $request->validated();
            $attributes = $this->salesmanAttributes($data);

            // Kode tetap selama cabang sama (ganti jenis motoris/canvas tidak mengubah kode).
            // Pindah cabang = nomor urut baru di cabang tujuan.
            if (blank($salesman->code) || (int) $salesman->outlet_id !== (int) $data['outlet_id']) {
                $attributes['code'] = Salesman::generateCode((int) $data['outlet_id']);
            }

            $salesman->update($attributes);

            $this->syncUserForSalesman($salesman->fresh(), $data);
        });

        return redirect(route('salesman.index'))->with('toast_success', 'Berhasil Menyimpan Data!');
    }

    public function destroy(Salesman $salesman)
    {
        DB::transaction(function () use ($salesman) {
            $salesman->loadMissing('user');
            $salesman->user?->delete();
            $salesman->delete();
        });

        return redirect(route('salesman.index'))->with('toast_success', 'Berhasil Menghapus Data!');
    }

    private function salesmanAttributes(array $data): array
    {
        return [
            'type' => $data['type'],
            'name' => $data['name'],
            'alamat' => $data['alamat'],
            'no_telp' => $data['no_telp'],
            'outlet_id' => $data['outlet_id'],
        ];
    }

    private function syncUserForSalesman(Salesman $salesman, array $data): void
    {
        $salesman->loadMissing('user');
        $user = $salesman->user;

        if (! $user && empty($data['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Password wajib diisi untuk membuat akun login sales / canvas.',
            ]);
        }

        $attributes = [
            'name' => $salesman->name,
            'username' => $user?->username ?: $this->generateUsernameForSalesman($salesman),
            'role' => 'sales',
            'status' => $user?->status ?: 'active',
            'email' => $data['email'] ?? null,
            'alamat' => $salesman->alamat,
            'no_telp' => $salesman->no_telp,
            'outlet_id' => $salesman->outlet_id,
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        if ($user) {
            $user->update($attributes);
            return;
        }

        $user = User::create($attributes);
        $salesman->update(['user_id' => $user->id]);
    }

    private function generateUsernameForSalesman(Salesman $salesman): string
    {
        $base = Str::slug((string) ($salesman->code ?: $salesman->name ?: 'sales'), '_');
        $base = $base !== '' ? $base : 'sales';
        $username = $base;
        $suffix = 1;

        while (User::withTrashed()->where('username', $username)->exists()) {
            $suffix++;
            $username = $base.'_'.$suffix;
        }

        return $username;
    }
}
