<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redis;

class EmployeeController extends Controller
{
    // ...


    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Ambil data dari Redis jika ada
        $cachedEmployees = Redis::get('employees');

        if ($cachedEmployees) {
            $employees = json_decode($cachedEmployees);
        } else {
            $employees = Employee::all();
            // Simpan cache ke Redis
            Redis::set('employees', json_encode($employees));
        }

        return view('employees.index', compact('employees'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('employees.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nomor' => 'required|string|max:15',
            'nama' => 'required|string|max:150',
            'jabatan' => 'nullable|string|max:200',
            'talahir' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $photoPath = null;

        // Upload foto ke local (nanti bisa ke S3)
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('photos', 'public');

            // Contoh jika nanti pakai S3:
            // $photoPath = Storage::disk('s3')->put('photos', $request->file('photo'));
        }

        $employee = Employee::create([
            'nomor' => $request->nomor,
            'nama' => $request->nama,
            'jabatan' => $request->jabatan,
            'talahir' => $request->talahir,
            'photo_upload_path' => $photoPath,
            'created_on' => now(),
            'created_by' => 'admin',
        ]);

        // Simpan data employee ke Redis
        Redis::set("emp_{$employee->nomor}", json_encode($employee));
        Redis::del('employees'); // hapus cache list agar update nanti tampil

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil ditambahkan!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Employee $employee)
    {
        return view('employees.edit', compact('employee'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Employee $employee)
    {
        $request->validate([
            'nomor' => 'required|string|max:15',
            'nama' => 'required|string|max:150',
            'jabatan' => 'nullable|string|max:200',
            'talahir' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $photoPath = $employee->photo_upload_path;

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('photos', 'public');
        }

        $employee->update([
            'nomor' => $request->nomor,
            'nama' => $request->nama,
            'jabatan' => $request->jabatan,
            'talahir' => $request->talahir,
            'photo_upload_path' => $photoPath,
            'updated_on' => now(),
            'updated_by' => 'admin',
        ]);

        // Update cache Redis
        Redis::set("emp_{$employee->nomor}", json_encode($employee));
        Redis::del('employees');

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Employee $employee)
    {
        Redis::del("emp_{$employee->nomor}");
        Redis::del('employees');

        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil dihapus!');
    }
}
