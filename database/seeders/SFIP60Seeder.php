<?php

namespace Database\Seeders;

use App\Models\SFIP60;
use Illuminate\Database\Seeder;

class SFIP60Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questions = [
            ['question_text' => 'Build kitchen cabinets',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Lay brick or tile',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Repair household appliances',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Raise fish in a fish hatchery',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Assemble electronic parts',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Drive a truck to deliver packages to offices and homes',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Test the quality of parts before shipment',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Repair and install locks',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Set up and operate machines to make products',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Put out forest fires',
                'riasec_type' => 'R',
                'is_active' => true],

            ['question_text' => 'Develop a new medicine',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Study ways to reduce water pollution',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Conduct chemical experiments',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Study the movement of planets',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Examine blood samples using a microscope',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Investigate the cause of a fire',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Develop a way to better predict the weather',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Work in a biology lab',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Invent a replacement for sugar',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Do laboratory tests to identify diseases',
                'riasec_type' => 'I',
                'is_active' => true],

            ['question_text' => 'Write books or plays',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Play a musical instrument',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Compose or arrange music',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Draw pictures',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Create special effects for movies',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Paint sets for plays',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Write scripts for movies or television shows',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Perform jazz or tap dance',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Sing in a band',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Edit movies',
                'riasec_type' => 'A',
                'is_active' => true],

            ['question_text' => 'Teach an individual an exercise routine',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Help people with personal or emotional problems',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Give career guidance to people',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Perform rehabilitation therapy',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Do volunteer work at a non-profit organization',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Teach children how to play sports',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Teach sign language to people who are deaf or hard of hearing',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Help conduct a group therapy session',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Take care of children at a day-care center',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Teach a high-school class',
                'riasec_type' => 'S',
                'is_active' => true],

            ['question_text' => 'Buy and sell stocks and bonds',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Manage a retail store',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Operate a beauty salon or barber shop',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Manage a department within a large company',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Start your own business',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Negotiate business contracts',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Represent a client in a lawsuit',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Market a new line of clothing',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Sell merchandise at a department store',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Manage a clothing store',
                'riasec_type' => 'E',
                'is_active' => true],

            ['question_text' => 'Develop a spreadsheet using computer software',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Proofread records or forms',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Install software across computers on a large network',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Operate a calculator',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Keep shipping and receiving records',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Calculate the wages of employees',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Inventory supplies using a hand-held computer',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Record rent payments',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Keep inventory records',
                'riasec_type' => 'C',
                'is_active' => true],

            ['question_text' => 'Stamp, sort, and distribute mail for an organization',
                'riasec_type' => 'C',
                'is_active' => true],

        ];

        foreach ($questions as $question) {
            SFIP60::updateOrCreate(
                ['question_text' => $question['question_text']], $question
            );
        }

    }
}
