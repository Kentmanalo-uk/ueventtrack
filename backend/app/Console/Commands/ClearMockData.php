<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearMockData extends Command
{
    protected $signature = 'data:clear-mock';
    protected $description = 'Clear all mock/seeded data from database';

    public function handle()
    {
        if (!$this->confirm('This will DELETE ALL students, events, attendance, and fines. Continue?', false)) {
            $this->info('Cancelled.');
            return 0;
        }

        $this->info('Clearing mock data...');

        try {
            DB::beginTransaction();

            // Delete in correct order (respecting foreign keys)
            $deleted = [
                'fines' => DB::table('fines')->delete(),
                'attendances' => DB::table('attendances')->delete(),
                'events' => DB::table('events')->delete(),
                'students' => DB::table('students')->delete(),
                'academic_years' => DB::table('academic_years')->delete(),
            ];

            DB::commit();

            $this->info('✅ Mock data cleared successfully!');
            $this->newLine();
            $this->table(
                ['Table', 'Deleted'],
                collect($deleted)->map(fn($count, $table) => [$table, $count])
            );

            $this->newLine();
            $this->warn('Note: Admin users were NOT deleted.');
            $this->info('You can now start fresh with real data.');

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Failed to clear data: ' . $e->getMessage());
            return 1;
        }
    }
}
