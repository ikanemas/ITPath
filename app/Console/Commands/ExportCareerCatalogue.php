<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExportCareerCatalogue extends Command
{
    protected $signature = 'careers:export-catalogue {--tag=snapshot : Label for the export} {--summary-only : Print counts and checksums without catalogue records}';

    protected $description = 'Export career, interest and mapping records with checksums, without exposing student records or credentials';

    public function handle(): int
    {
        $tag = (string) $this->option('tag');
        if (! preg_match('/^[a-zA-Z0-9_-]{1,40}$/', $tag)) {
            $this->error('The export tag must contain 1–40 letters, numbers, underscores or hyphens.');

            return self::FAILURE;
        }

        $snapshot = DB::transaction(function (): array {
            $data = ['captured_at' => now()->utc()->toIso8601String(), 'catalogue' => [], 'student_tables' => []];
            foreach (['careers', 'oip', 'mappings'] as $table) {
                $data['catalogue'][$table] = DB::table($table)->orderBy('id')->get()->all();
            }
            foreach (['users', 'attempts', 'responses', 'results', 'recommendations'] as $table) {
                $rows = DB::table($table)->orderBy('id')->get();
                $data['student_tables'][$table] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
            }
            $data['career_skill_count'] = Schema::hasTable('career_skills') ? DB::table('career_skills')->count() : 0;
            $current = DB::table('careers');
            $hasArchives = Schema::hasColumn('careers', 'deleted_at');
            if ($hasArchives) {
                $current->whereNull('deleted_at');
            }
            $data['catalogue_states'] = [
                'active' => (clone $current)->where('is_active', true)->count(),
                'inactive' => (clone $current)->where('is_active', false)->count(),
                'archived' => $hasArchives ? DB::table('careers')->whereNotNull('deleted_at')->count() : 0,
            ];
            $activeSkills = DB::table('career_skills')->join('careers', 'careers.id', '=', 'career_skills.career_id')->where('careers.is_active', true);
            if ($hasArchives) {
                $activeSkills->whereNull('careers.deleted_at');
            }
            $data['active_career_skill_count'] = Schema::hasTable('career_skills') ? $activeSkills->count() : 0;

            return $data;
        });
        $counts = array_map('count', $snapshot['catalogue']);
        $summary = ['counts' => [...$counts, 'career_skills' => $snapshot['career_skill_count']], 'catalogue_states' => $snapshot['catalogue_states'], 'active_career_skills' => $snapshot['active_career_skill_count'], 'student_tables' => $snapshot['student_tables']];

        if (! $this->option('summary-only')) {
            $json = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $chunks = str_split(base64_encode($json), 2000);
            $this->line('ITPATH_CATALOGUE_BEGIN|'.$tag.'|'.hash('sha256', $json).'|'.count($chunks));
            foreach ($chunks as $index => $chunk) {
                $this->line('ITPATH_CATALOGUE_PART|'.$tag.'|'.$index.'|'.$chunk);
            }
            $this->line('ITPATH_CATALOGUE_END|'.$tag);
        }

        $this->line('ITPATH_CATALOGUE_SUMMARY|'.$tag.'|'.json_encode($summary, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
