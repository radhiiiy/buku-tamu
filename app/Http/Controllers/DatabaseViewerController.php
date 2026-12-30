<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Melihat isi database lewat browser (MySQL maupun SQLite). Khusus admin dan hanya membaca.
 * Tabel internal Laravel tidak ditampilkan, dan kolom rahasia disamarkan.
 */
class DatabaseViewerController extends Controller
{
    private const HIDDEN_TABLES = ['sessions', 'password_reset_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    private const SECRET = '/password|token|secret|api_?key|payload/i';

    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return view('database.index', [
            'tables' => collect($this->tables())->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]),
        ]);
    }

    public function show(Request $request, string $table): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        // Hanya nama tabel yang benar-benar ada di daftar yang boleh dibaca.
        abort_unless(in_array($table, $this->tables(), true), 404);

        $columns = Schema::getColumns($table);
        $names = array_column($columns, 'name');

        $rows = DB::table($table)
            ->orderByDesc(in_array('id', $names, true) ? 'id' : $names[0])
            ->paginate(20)
            ->through(function (object $row) {
                $values = (array) $row;
                // Tabel pengaturan menyimpan nama setelan di kolom "key": samarkan bila setelannya rahasia.
                $secretSetting = isset($values['key']) && preg_match(self::SECRET, (string) $values['key']);

                foreach ($values as $column => $value) {
                    if ($value !== null && (preg_match(self::SECRET, $column) || ($secretSetting && $column === 'value'))) {
                        $values[$column] = '••••••';
                    } elseif (is_string($value)) {
                        $values[$column] = Str::limit($value, 80);
                    }
                }

                return $values;
            });

        return view('database.show', ['table' => $table, 'columns' => $columns, 'rows' => $rows]);
    }

    /**
     * @return array<int, string>
     */
    private function tables(): array
    {
        // Dibatasi ke database aplikasi ini, bukan database lain di server yang sama.
        return collect(Schema::getTables(Schema::getCurrentSchemaName()))
            ->pluck('name')
            ->reject(fn ($t) => in_array($t, self::HIDDEN_TABLES, true))
            ->sort()->values()->all();
    }
}
