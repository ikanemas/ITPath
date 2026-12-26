<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\AssessmentResult;
use App\Models\Career;
use App\Models\CareerRecommendation;
use App\Models\Recommendation;
use App\Models\Result;

class CareerRecommendationService
{
    public function __construct(
        private PearsonCorrelationService $pearson
    ) {
    }

    public function generate(
        Attempt $attempt,
        Result $result
    ): void {
        $studentProfile = [
            (float) $result->r_score,
            (float) $result->i_score,
            (float) $result->a_score,
            (float) $result->s_score,
            (float) $result->e_score,
            (float) $result->c_score,
        ];

        $careers = Career::with('interestProfile')
            ->where('is_active', true)
            ->get();

        $matches = [];

        foreach ($careers as $career) {
            $oip = $career->interestProfile;

            if (!$oip) {
                continue;
            }

            $careerProfile = [
                (float) $oip->realistic,
                (float) $oip->investigative,
                (float) $oip->artistic,
                (float) $oip->social,
                (float) $oip->enterprising,
                (float) $oip->conventional,
            ];

            $correlation = $this->pearson->calculate(
                $studentProfile,
                $careerProfile
            );

            if ($correlation === null) {
                continue;
            }

            $matches[] = [
                'career_id' => $career->id,
                'correlation_score' => $correlation,
            ];
        }

        $matches = collect($matches)
            ->sortByDesc('correlation_score')
            ->values();

        Recommendation::where(
            'attempt_id',
            $attempt->id
        )->delete();

        foreach ($matches as $index => $match) {
            $correlation = $match['correlation_score'];

            Recommendation::create([
                'attempt_id' => $attempt->id,
                'career_id' => $match['career_id'],
                'correlation_score' => $correlation,
                'rank' => $index + 1,
                'fit_category' =>
                    $this->getFitCategory($correlation),
            ]);
        }
    }

    private function getFitCategory(float $r): string
    {
        if ($r >= 0.729) {
            return 'Best Fit';
        }

        if ($r >= 0.608) {
            return 'Great Fit';
        }

        if ($r >= 0) {
            return 'Good Fit';
        }

        return 'Not Recommended';
    }
}