<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

#[Signature('lms:forward-statements')]
#[Description('Forward pending learning statements to the configured xAPI LRS')]
class ForwardLearningStatements extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! config('services.lrs.endpoint')) {
            $this->warn('LRS endpoint is not configured. Local statements remain saved.');

            return self::SUCCESS;
        }
        $records = DB::table('learning_statements')->whereNull('forwarded_at')->orderBy('id')->limit(100)->get();
        foreach ($records as $record) {
            try {
                Http::withBasicAuth(config('services.lrs.username'), config('services.lrs.password'))->withHeaders(['X-Experience-API-Version' => '1.0.3'])->timeout(15)->put(rtrim(config('services.lrs.endpoint'), '/').'/statements?statementId='.$record->statement_id, json_decode($record->statement, true))->throw();
                DB::table('learning_statements')->where('id', $record->id)->update(['forwarded_at' => now()]);
            } catch (\Throwable $exception) {
                report($exception);
                $this->error('Forwarding failed. Pending statements are preserved for retry.');

                return self::FAILURE;
            }
        }
        $this->info('Forwarded '.$records->count().' statements.');

        return self::SUCCESS;
    }
}
