<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class CoachCoverupScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('batchs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status');
        });
        Schema::create('batch_schedules', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_id');
            $table->string('weekday');
            $table->time('from_time');
            $table->time('to_time');
            $table->string('status');
        });
        Schema::create('coverupclasses', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_id');
            $table->integer('batchschedule_id');
            $table->integer('old_coach_id');
            $table->integer('new_coach_id');
            $table->date('date');
        });
        Schema::create('student_batches', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_id');
            $table->string('status');
            $table->date('start_date');
            $table->date('end_date');
        });
        Schema::create('coach_attendances', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_id');
            $table->integer('coach_id');
            $table->string('type');
            $table->string('status');
            $table->date('date');
        });

        DB::table('batchs')->insert(['id' => 10, 'name' => 'Monday batch', 'status' => 'ACTIVE']);
        foreach ([11 => '17:00:00', 12 => '19:00:00'] as $id => $from) {
            DB::table('batch_schedules')->insert([
                'id' => $id, 'batch_id' => 10, 'weekday' => 'Monday',
                'from_time' => $from, 'to_time' => '20:00:00', 'status' => 'ACTIVE',
            ]);
        }
        DB::table('coverupclasses')->insert([
            'id' => 21, 'batch_id' => 10, 'batchschedule_id' => 12,
            'old_coach_id' => 80, 'new_coach_id' => 4, 'date' => '2026-12-14',
        ]);
        DB::table('student_batches')->insert([
            'batch_id' => 10, 'status' => 'ACTIVE', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ]);
    }

    public function test_original_coach_leave_does_not_block_the_assigned_coverup_slot(): void
    {
        $this->attendance(80, 'BATCH', 'ON LEAVE');
        $this->attendance(4, 'BATCH', 'CANCELLED');
        $this->attendance(99, 'COVERUP', 'CANCELLED');

        foreach ([false, true] as $requireCountableStudents) {
            $items = $this->coverups($requireCountableStudents);
            $this->assertCount(1, $items);
            $this->assertSame('07:00 PM - 08:00 PM', $items[0]['slot']);
            $this->assertSame('ACTIVE', $items[0]['status']);
            $this->assertTrue($items[0]['is_teachable']);
            $this->assertFalse($items[0]['attendance_exists']);
            $this->assertSame(route('admin.dashboard.coverupClass.start', ['coverup' => 21]), $items[0]['start_url']);
        }
    }

    public function test_coverup_keeps_the_replacement_coachs_own_attendance_status(): void
    {
        $this->attendance(4, 'Coverup', 'COMPLETED');
        $this->attendance(80, 'BATCH', 'ON LEAVE');

        $items = $this->coverups(false);
        $this->assertSame('COMPLETED', $items[0]['status']);
        $this->assertTrue($items[0]['attendance_exists']);
    }

    private function attendance(int $coachId, string $type, string $status): void
    {
        DB::table('coach_attendances')->insert([
            'batch_id' => 10, 'coach_id' => $coachId, 'type' => $type,
            'status' => $status, 'date' => '2026-12-14',
        ]);
    }

    private function coverups(bool $requireCountableStudents): array
    {
        return (new ReflectionMethod(DashboardController::class, 'coachCoverupScheduleItems'))
            ->invoke(app(DashboardController::class), 4, '2026-12-14', $requireCountableStudents);
    }
}
