<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $count = fn (string $table) => DB::table($table)->selectRaw('branch_id, count(*) as c')->groupBy('branch_id')->pluck('c', 'branch_id');

        return view('branches.index', [
            'branches' => Branch::orderByDesc('is_active')->orderBy('name')->get(),
            'hosts' => $count('hosts'), 'users' => $count('users'), 'visits' => $count('visits'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $request->validateWithBag('new', $this->rules() + [
            'slug' => ['required', 'alpha_dash', 'max:50', 'unique:branches,slug'],
        ]);
        $data['slug'] = strtolower($data['slug']);
        Branch::create($data);

        return back()->with('success', "Cabang {$data['name']} ditambahkan.");
    }

    public function update(Request $request, Branch $branch)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $branch->update($request->validateWithBag('b'.$branch->id, $this->rules()));

        return back()->with('success', 'Perubahan cabang disimpan.');
    }

    public function toggle(Request $request, Branch $branch)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        if ($branch->is_active && Branch::where('is_active', true)->count() === 1) {
            return back()->withErrors(['branch' => 'Minimal harus ada satu cabang aktif.']);
        }
        $branch->update(['is_active' => ! $branch->is_active]);

        return back()->with('success', $branch->name.($branch->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
