<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $tables = ['users', 'hosts', 'visits', 'bookings', 'documents', 'report_exports'];

    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            foreach (['location', 'address', 'email', 'phone'] as $c) {
                $t->string($c)->nullable();
            }
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        $old = DB::table('settings')->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true));
        $id = DB::table('branches')->insertGetId([
            'name' => 'Kantor pusat Ketapang', 'slug' => 'pusat',
            'location' => $old['office_location'] ?? null, 'address' => $old['office_address'] ?? null,
            'email' => $old['reception_email'] ?? null, 'phone' => $old['reception_phone'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->index());
            DB::table($table)->update(['branch_id' => $id]);
        }
        DB::table('users')->where('role', 'admin')->update(['role' => 'superadmin', 'branch_id' => null]);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropIndex(['branch_id']);
                $t->dropColumn('branch_id');
            });
        }
        Schema::dropIfExists('branches');
    }
};
