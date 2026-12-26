<?php

namespace Database\Seeders;

use App\Models\Information;
use Illuminate\Database\Seeder;

class InformationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sections = [
            [
                'slug' => 'riasec',
                'title' => 'What is the RIASEC assessment?',
                'body' => 'RIASEC groups work interests into six areas. Your responses help you explore activities you enjoy and careers that share those interests. Think about how much you would enjoy each activity when answering.',
                'items' => [
                    ['title' => 'Realistic (R)', 'body' => 'Enjoy using tools, building things, and solving practical problems.'],
                    ['title' => 'Investigative (I)', 'body' => 'Enjoy analysing questions, researching ideas, and finding explanations.'],
                    ['title' => 'Artistic (A)', 'body' => 'Enjoy expressing ideas through design, writing, and other creative activities.'],
                    ['title' => 'Social (S)', 'body' => 'Enjoy supporting others, sharing knowledge, and teaching.'],
                    ['title' => 'Enterprising (E)', 'body' => 'Enjoy influencing people, leading projects, and making business decisions.'],
                    ['title' => 'Conventional (C)', 'body' => 'Enjoy organising records, working with details, and following clear processes.'],
                ],
            ],
            [
                'slug' => 'understanding-results',
                'title' => 'Understanding your ITPath results',
                'body' => 'Each answer is scored from 0 (Strongly Dislike) to 4 (Strongly Like). With ten questions in each area, each RIASEC score ranges from 0 to 40. Higher scores show greater interest. Your interest code contains your three highest areas, displayed in RIASEC order; ties also follow that order. ITPath compares your six scores with career interest profiles to suggest careers to explore. You can repeat the assessment as your interests change. The dashboard shows your latest completed result, and History keeps your completed results for review.',
                'items' => null,
            ],
            [
                'slug' => 'emasco',
                'title' => 'Explore careers with eMASCO',
                'body' => 'eMASCO is the Ministry of Human Resources portal for the Malaysia Standard Classification of Occupations (MASCO). Use it to explore occupation titles, descriptions, and tasks. ITPath shows the saved eMASCO title and code alongside a recommended career when a mapping is available. Search for that title or code in the official portal to learn more about the occupation.',
                'items' => null,
            ],
        ];

        foreach ($sections as $section) {
            Information::updateOrCreate(['slug' => $section['slug']], $section);
        }
    }
}
