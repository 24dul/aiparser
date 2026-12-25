<?php

namespace App\Http\Controllers;

use App\Models\MasterEquipment;
use App\Models\MasterPersonnel;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function equipments(Request $request)
    {
        $search = $request->input('search');
        $query  = MasterEquipment::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_equipment', 'like', "%{$search}%")
                  ->orWhere('equipment_name', 'like', "%{$search}%");
            });
        }

        $equipments = $query->orderBy('no_equipment')->paginate(25)->withQueryString();
        return view('master.equipments', compact('equipments', 'search'));
    }

    public function storeEquipment(Request $request)
    {
        $request->merge([
            'no_equipment'   => strtoupper(trim((string) $request->input('no_equipment'))),
            'equipment_name' => trim((string) $request->input('equipment_name')),
        ]);

        $data = $request->validate([
            'no_equipment'   => 'required|string|max:50|unique:master_equipments,no_equipment',
            'equipment_name' => 'required|string|max:255',
        ]);

        MasterEquipment::create($data);

        return back()->with('success', "Unit {$data['no_equipment']} berhasil ditambahkan ke Master Equipment.");
    }

    public function destroyEquipment(MasterEquipment $equipment)
    {
        $equipment->delete();
        return back()->with('success', 'Data equipment berhasil dihapus.');
    }

    public function personnels(Request $request)
    {
        $role   = $request->input('role', 'operator');
        $search = $request->input('search');

        $query = MasterPersonnel::where('role', $role);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('badge_no', 'like', "%{$search}%")
                  ->orWhere('default_equipment', 'like', "%{$search}%");
            });
        }

        $personnels = $query->orderBy('full_name')->paginate(25)->withQueryString();
        $counts = [
            'operator'   => MasterPersonnel::where('role', 'operator')->count(),
            'supervisor' => MasterPersonnel::where('role', 'supervisor')->count(),
            'foreman'    => MasterPersonnel::where('role', 'foreman')->count(),
        ];

        return view('master.personnels', compact('personnels', 'role', 'search', 'counts'));
    }

    public function storePersonnel(Request $request)
    {
        $data = $request->validate([
            'badge_no'          => 'nullable|string|max:50',
            'full_name'         => 'required|string|max:150',
            'role'              => 'required|in:supervisor,foreman,operator',
            'job_title'         => 'nullable|string|max:150',
            'default_equipment' => 'nullable|string|max:50',
        ]);

        $data['full_name']         = strtoupper(trim($data['full_name']));
        $data['default_equipment'] = $data['default_equipment'] ? strtoupper(trim($data['default_equipment'])) : null;

        MasterPersonnel::updateOrCreate(
            ['full_name' => $data['full_name'], 'role' => $data['role']],
            $data
        );

        return back()->with('success', "Data {$data['full_name']} berhasil disimpan.");
    }

    public function destroyPersonnel(MasterPersonnel $personnel)
    {
        $personnel->delete();
        return back()->with('success', 'Data personel berhasil dihapus.');
    }
}
