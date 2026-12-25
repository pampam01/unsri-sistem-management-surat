<?php

namespace Tests\Feature\Foundation;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MysqlFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_connection_uses_expected_engine_charset_timezones_and_strict_modes(): void
    {
        $this->assertSame('mysql', DB::getDefaultConnection());
        $this->assertSame('esurat_unsri_testing', DB::getDatabaseName());
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', config('esurat.display_timezone'));
        $this->assertSame('id', config('app.locale'));

        $charsetRow = DB::selectOne('SELECT @@character_set_database AS charset, @@collation_database AS collation');
        $this->assertSame('utf8mb4', $charsetRow->charset);
        $this->assertSame('utf8mb4_unicode_ci', $charsetRow->collation);

        $usersTable = DB::selectOne(
            'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [DB::getDatabaseName(), 'users']
        );
        $this->assertNotNull($usersTable);
        $this->assertSame('InnoDB', $usersTable->engine);

        $sqlModeRow = DB::selectOne('SELECT @@SESSION.sql_mode AS sql_mode');
        $modes = array_map('trim', explode(',', (string) $sqlModeRow->sql_mode));

        foreach ([
            'ONLY_FULL_GROUP_BY',
            'STRICT_TRANS_TABLES',
            'NO_ZERO_IN_DATE',
            'NO_ZERO_DATE',
            'ERROR_FOR_DIVISION_BY_ZERO',
            'NO_ENGINE_SUBSTITUTION',
        ] as $requiredMode) {
            $this->assertContains($requiredMode, $modes, "Missing required SQL mode: {$requiredMode}");
        }
    }

    public function test_strict_mode_rejects_overlong_strings_and_invalid_dates(): void
    {
        $table = 't01_strict_mode_probe';
        Schema::dropIfExists($table);

        try {
            Schema::create($table, function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('short_code', 10);
                $blueprint->date('letter_date');
            });

            $caughtTruncation = false;
            try {
                DB::table($table)->insert([
                    'short_code' => '0123456789ABCDEF',
                    'letter_date' => '2026-12-25',
                ]);
            } catch (QueryException $e) {
                $caughtTruncation = true;
                $this->assertSame('22001', $e->getCode());
            }
            $this->assertTrue($caughtTruncation, 'Expected strict mode to reject overlong string without truncation.');

            $caughtInvalidDate = false;
            try {
                DB::table($table)->insert([
                    'short_code' => '0001',
                    'letter_date' => '2026-02-30',
                ]);
            } catch (QueryException $e) {
                $caughtInvalidDate = true;
            }
            $this->assertTrue($caughtInvalidDate, 'Expected strict mode to reject invalid date 2026-02-30.');

            $this->assertSame(0, DB::table($table)->count());
        } finally {
            Schema::dropIfExists($table);
        }
    }

    public function test_leading_zeros_and_unicode_values_are_preserved_verbatim(): void
    {
        $table = 't01_encoding_probe';
        Schema::dropIfExists($table);

        try {
            Schema::create($table, function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('letter_number', 100);
                $blueprint->string('archive_code', 20);
                $blueprint->string('subject', 255);
            });

            $letterNumber = '0575/UN9.FT/SK.AF.AF1/2026';
            $archiveCode = '0001';
            $subject = 'Surat Tugas • Fakultas Teknik — Dr. Hj. Siti Aisyah, S.T., M.T. ✓';

            $id = DB::table($table)->insertGetId([
                'letter_number' => $letterNumber,
                'archive_code' => $archiveCode,
                'subject' => $subject,
            ]);

            $stored = DB::table($table)->where('id', $id)->first();

            $this->assertNotNull($stored);
            $this->assertSame($letterNumber, $stored->letter_number);
            $this->assertSame($archiveCode, $stored->archive_code);
            $this->assertSame($subject, $stored->subject);
        } finally {
            Schema::dropIfExists($table);
        }
    }

    public function test_migrate_is_idempotent_on_existing_fixture_data(): void
    {
        $unicodeName = 'Dr. Hj. Siti Aisyah — FT UNSRI • 0001 ✓';
        $email = 'fixture.t01@example.test';

        DB::table('users')->insert([
            'name' => $unicodeName,
            'email' => $email,
            'password' => bcrypt('synthetic-password-only'),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $exitCode = Artisan::call('migrate', ['--force' => true]);
        $this->assertSame(0, $exitCode);

        $user = DB::table('users')->where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertSame($unicodeName, $user->name);
        $this->assertSame(1, DB::table('users')->where('email', $email)->count());
    }
}
