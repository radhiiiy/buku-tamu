<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use Closure;
use Illuminate\Http\Request;

class SetBranch
{
    public function handle(Request $request, Closure $next, string $mode = 'admin')
    {
        if ($mode === 'public') {
            if ($request->query('cabang')) {
                $request->session()->put('public_branch', (string) $request->query('cabang'));
            }
            $active = Branch::where('is_active', true)->orderBy('id');
            $branch = (clone $active)->where('slug', $request->session()->get('public_branch'))->first() ?? $active->first();
            abort_if($request->query('cabang') && $branch?->slug !== $request->query('cabang'), 404);
            $request->attributes->set('branch.id', $branch?->id);
        } elseif ($request->user()?->isSuperAdmin() && $request->has('pindah_cabang')) {
            $request->session()->put('branch_id', (int) $request->query('pindah_cabang'));

            return redirect($request->url());
        }

        return $next($request);
    }
}
