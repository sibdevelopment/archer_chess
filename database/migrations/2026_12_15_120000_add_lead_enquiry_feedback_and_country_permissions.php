<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const METHODS = [
        'leadenquiry-view' => ['capiFeedbackHistory'],
        'leadenquiry-update' => ['capiFeedbackHistory', 'storeCapiFeedback', 'updateCountry'],
    ];

    public function up(): void
    {
        $this->updateMethods(true);
    }

    public function down(): void
    {
        $this->updateMethods(false);
    }

    private function updateMethods(bool $add): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::transaction(function () use ($add) {
            foreach (self::METHODS as $permission => $addedMethods) {
                $row = DB::table('permissions')->where('name', $permission)->where('guard_name', 'web')->lockForUpdate()->first();
                if (! $row) {
                    continue;
                }

                $methods = json_decode($row->methods ?: '[]', true, 512, JSON_THROW_ON_ERROR);
                $methods = $add ? array_unique(array_merge($methods, $addedMethods)) : array_diff($methods, $addedMethods);
                DB::table('permissions')->where('id', $row->id)
                    ->update(['methods' => json_encode(array_values($methods), JSON_THROW_ON_ERROR)]);
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
