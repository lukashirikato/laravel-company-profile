<?php

use App\Support\UserPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $granted = UserPermission::backfillForExistingAdmins();

        DB::table('users')
            ->where('role', 'admin')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($granted) {
                foreach ($users as $user) {
                    $current = json_decode((string) $user->permissions, true);

                    if (! is_array($current)) {
                        $current = [];
                    }

                    $merged = array_values(array_unique(array_merge($current, $granted)));

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update(['permissions' => json_encode($merged)]);
                }
            });
    }

    public function down(): void
    {
        // Sengaja tidak menghapus izin yang sudah diberikan agar akses admin tidak rusak.
    }
};
