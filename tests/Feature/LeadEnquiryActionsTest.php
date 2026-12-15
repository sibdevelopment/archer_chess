<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LeadEnquiryActionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'meta_capi.lead_feedback_events' => [],
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        require_once database_path('migrations/2022_03_06_155636_create_permissiongroups_table.php');
        require_once database_path('migrations/2023_08_15_165611_create_permission_tables.php');
        (new \CreatePermissiongroupsTable())->up();
        (new \CreatePermissionTables())->up();
        Schema::table('roles', fn (Blueprint $table) => $table->text('countries')->nullable());

        $groupId = DB::table('permissiongroups')->insertGetId([
            'name' => 'LeadEnquiry',
            'controller' => 'Admin\\LeadEnquiryController',
        ]);
        foreach (['leadenquiry-view' => ['index', 'data'], 'leadenquiry-update' => ['changeStatus']] as $name => $methods) {
            DB::table('permissions')->insert([
                'permissiongroup_id' => $groupId,
                'name' => $name,
                'guard_name' => 'web',
                'methods' => json_encode($methods),
            ]);
        }
        $this->migration()->up();

        Schema::create('demoleadenquiries', function (Blueprint $table) {
            $table->id();
            $table->string('integration_source')->nullable();
            $table->string('country')->nullable();
            $table->string('remark')->nullable();
            $table->string('status')->default('ACTIVE');
            $table->string('is_hide')->default('0');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_11_23_120000_create_lead_enquiry_capi_feedbacks_table.php'))->up();
    }

    public function test_feedback_history_is_available_to_viewers_but_only_editors_can_save(): void
    {
        $id = $this->lead(null);
        $url = route('admin.leadenquiries.capi-feedback.history', $id);
        $data = ['outcome' => 'INTERESTED', 'note' => 'Follow up'];

        $this->actingAs($this->user('Viewer', ['leadenquiry-view']));
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'feedbacks');
        $this->postJson($url, $data)->assertForbidden();

        $this->actingAs($this->user('Editor', ['leadenquiry-update']));
        $this->postJson($url, $data)->assertOk()->assertJsonPath('success', true);
        $this->getJson($url)->assertOk()->assertJsonPath('feedbacks.0.note', 'Follow up');
    }

    public function test_country_correction_keeps_meta_remarks_and_updates_country_filter(): void
    {
        $id = $this->lead('META_INSTANT_FORM');
        $this->actingAs($this->user('Editor', ['leadenquiry-view', 'leadenquiry-update']));
        $url = route('admin.leadenquiries.country.update', $id);
        $filters = ['is_hide' => '0', 'country' => 'SINGAPORE', 'start' => 0, 'length' => 10, 'draw' => 1];

        $this->postJson(route('admin.leadenquiries.data'), $filters)->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson($url, ['country' => 'SG'])->assertUnprocessable()->assertJsonValidationErrors('country');
        $this->patchJson($url, ['country' => 'SINGAPORE'])->assertOk();
        $this->assertDatabaseHas('demoleadenquiries', [
            'id' => $id, 'country' => 'SINGAPORE', 'remark' => 'SG, Singapore,', 'status' => 'ACTIVE',
        ]);
        $this->postJson(route('admin.leadenquiries.data'), $filters)->assertOk()->assertJsonPath('data.0.id', $id);
    }

    public function test_country_correction_rejects_view_only_website_and_converted_leads(): void
    {
        $activeMeta = $this->lead('META_INSTANT_FORM');
        $website = $this->lead(null);
        $converted = $this->lead('META_INSTANT_FORM', 'CONVERTED');
        $payload = ['country' => 'SINGAPORE'];

        $this->actingAs($this->user('Viewer', ['leadenquiry-view']));
        $this->patchJson(route('admin.leadenquiries.country.update', $activeMeta), $payload)->assertForbidden();

        $this->actingAs($this->user('Editor', ['leadenquiry-update']));
        foreach ([$website, $converted] as $id) {
            $this->patchJson(route('admin.leadenquiries.country.update', $id), $payload)->assertUnprocessable();
        }
    }

    public function test_actions_respect_source_and_destination_country_scope(): void
    {
        $allowed = $this->lead('META_INSTANT_FORM', 'ACTIVE', 'UK');
        $outOfScope = $this->lead('META_INSTANT_FORM', 'ACTIVE', 'SINGAPORE');
        $this->actingAs($this->user('UK Editor', ['leadenquiry-update'], ['UK']));
        $feedback = route('admin.leadenquiries.capi-feedback.history', $outOfScope);

        $this->getJson($feedback)->assertForbidden();
        $this->postJson($feedback, ['outcome' => 'INTERESTED', 'note' => 'Follow up'])->assertForbidden();
        $this->patchJson(route('admin.leadenquiries.country.update', $outOfScope), ['country' => 'UK'])->assertForbidden();
        $this->patchJson(route('admin.leadenquiries.country.update', $allowed), ['country' => 'SINGAPORE'])
            ->assertUnprocessable()->assertJsonValidationErrors('country');
    }

    public function test_permission_migration_can_be_reapplied_without_duplicates(): void
    {
        $migration = $this->migration();
        $migration->up();
        $this->assertSame(['changeStatus', 'capiFeedbackHistory', 'storeCapiFeedback', 'updateCountry'], $this->methods('leadenquiry-update'));
        $migration->down();
        $this->assertSame(['changeStatus'], $this->methods('leadenquiry-update'));
        $this->assertSame(['index', 'data'], $this->methods('leadenquiry-view'));
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_15_120000_add_lead_enquiry_feedback_and_country_permissions.php');
    }

    private function methods(string $permission): array
    {
        return json_decode(DB::table('permissions')->where('name', $permission)->value('methods'), true);
    }

    private function user(string $name, array $permissions, array $countries = []): User
    {
        $role = Role::findOrCreate($name, 'web');
        DB::table('roles')->where('id', $role->id)->update(['countries' => json_encode($countries)]);
        $role->givePermissionTo($permissions);
        $user = User::create(['first_name' => $name, 'status' => 'ACTIVE']);
        $user->assignRole($role);

        return $user;
    }

    private function lead(?string $source, string $status = 'ACTIVE', string $country = 'SG NA'): int
    {
        return DB::table('demoleadenquiries')->insertGetId([
            'integration_source' => $source,
            'status' => $status,
            'country' => $country,
            'remark' => 'SG, Singapore,',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
