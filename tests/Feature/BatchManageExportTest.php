<?php

namespace Tests\Feature;

use App\Http\Middleware\Admin;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class BatchManageExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('batchs', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id');
            $table->integer('version')->default(1);
            $table->integer('level_id')->default(1);
            $table->string('name');
            $table->string('kids_zone_name');
            $table->string('status');
            $table->text('country')->nullable();
            $table->string('start_url')->nullable();
            $table->string('join_url')->nullable();
            $table->date('start_date')->default('2026-12-01');
            $table->date('end_date')->default('2026-12-31');
        });
        Schema::create('coach_attendances', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_id');
            $table->string('status');
        });

        foreach (range(1, 125) as $id) {
            DB::table('batchs')->insert([
                'id' => $id,
                'parent_id' => $id,
                'name' => $id <= 105 ? "Morning & Chess {$id}" : "Evening Chess {$id}",
                'kids_zone_name' => 'Full kids zone display name',
                'status' => $id === 125 ? 'INACTIVE' : 'ACTIVE',
                'country' => $id <= 105 ? '["INDIA"]' : '["USA"]',
                'start_url' => 'https://example.test/host',
                'join_url' => 'https://example.test/join',
            ]);
        }

        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->shouldReceive('getRoleNames')->andReturn(collect(['Admin']));
        $this->actingAs($user)->withoutMiddleware(Admin::class);
    }

    public function test_export_returns_all_default_results_without_listing_links(): void
    {
        $response = $this->export();

        $response->assertOk()
            ->assertJsonCount(124, 'data')
            ->assertJsonPath('data.0.name', 'Evening Chess 124')
            ->assertJsonPath('data.123.name', 'Morning & Chess 1')
            ->assertJsonPath('data.123.kids_zone_name', 'Full kids zone display name');

        $this->assertArrayNotHasKey('start_url', $response->json('data.0'));
        $this->assertArrayNotHasKey('join_url', $response->json('data.0'));
    }

    public function test_export_applies_search_and_filters_beyond_one_page(): void
    {
        $this->export(['status' => 'ACTIVE', 'search' => ['value' => 'Morning']])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 105)
            ->assertJsonCount(105, 'data')
            ->assertJsonPath('data.104.name', 'Morning & Chess 1');
    }

    public function test_export_returns_no_rows_when_search_and_status_do_not_match(): void
    {
        $this->export(['status' => 'INACTIVE', 'search' => ['value' => 'Morning']])
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_export_respects_country_scope_and_hides_admin_audit_columns(): void
    {
        DB::connection()->getPdo()->sqliteCreateFunction('json_contains', function ($document, $value) {
            return (int) in_array(json_decode($value, true), json_decode($document, true) ?? [], true);
        }, 2);

        $roleQuery = Mockery::mock(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class);
        $roleQuery->shouldReceive('first')->andReturn((object) ['countries' => '["INDIA"]']);
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 2;
        $user->shouldReceive('getRoleNames')->andReturn(collect(['Coach']));
        $user->shouldReceive('roles')->andReturn($roleQuery);
        $this->actingAs($user);

        $response = $this->export();
        $response->assertOk()->assertJsonCount(105, 'data');
        $this->assertArrayNotHasKey('created_by', $response->json('data.0'));
    }

    private function export(array $filters = [])
    {
        return $this->postJson(route('admin.batchs.data'), $filters + [
            'export_rows' => 1,
            'draw' => 2,
            'start' => 100,
            'length' => 100,
            'columns' => [
                ['data' => 'name', 'name' => 'batchs.name', 'searchable' => 'true'],
            ],
        ]);
    }
}
