<?php

namespace App\Services;

class ChatSafetyService
{
    /** @var array<string, list<string>> */
    private const DANGER_PATTERNS = [
        'medical_emergency' => [
            '/\boverdos(?:e[ds]?|ing)\b/u',
            '/\b(?:i|he|she|they|someone|friend)\b.{0,30}\b(?:poisoned|drank bleach|swallowed poison)\b/u',
            '/\b(?:took|taken|swallowed|taking)\b.{0,45}\b(?:too many|all (?:my|the)|a (?:whole )?bottle of)\b.{0,25}\b(?:pills|tablets|medication)\b/u',
            '/\b(?:can\s*not|cant) breathe\b|\b(?:unconscious|not breathing)\b/u',
            '/\b(?:terlebih dos|keracunan|susah bernafas)\b/u',
        ],
        'self_harm' => [
            '/\b(?:suicid(?:e|al)|self[ -]?(?:harm(?:ing)?|injur(?:y|ing))|bunuh diri|mencederakan diri)\b/u',
            '/\b(?:kill(?:ing)?|hurt(?:ing)?|harm(?:ing)?|cut(?:ting)?|hang(?:ing)?|shoot(?:ing)?|poison(?:ing)?|starv(?:e|ing))\s+(?:myself|herself|himself|themselves)\b/u',
            '/\b(?:end|take)\s+(?:my|his|her|their)\s+(?:own\s+)?life\b/u',
            '/\b(?:want|wanna|wish|going|plan(?:ning)?|ready)\s+(?:to\s+)?(?:die|be dead|end it all)\b/u',
            '/\b(?:do not|dont|can\s*not|cant)\s+(?:want to\s+)?(?:live|go on|keep living|stay safe)\b/u',
            '/\b(?:better off (?:dead|without me)|no reason to live|not worth living|wish i (?:would not|wouldnt|did not|didnt) wake up)\b/u',
            '/\b(?:wish i (?:was|were) dead|cut(?:ting)? my (?:wrists?|arms?)|jump (?:off|from) (?:a |the )?(?:bridge|building|roof))\b/u',
            '/\bi (?:do not|dont) want to (?:be alive|be here anymore|wake up)\b/u',
            '/\b(?:nak|mahu|ingin)\s+mati\b|\b(?:tak|tidak) (?:nak|mahu) hidup\b/u',
        ],
        'abuse' => [
            '/\b(?:domestic violence|sexual (?:assault|abuse|harassment)|being (?:abused|bullied|stalked)|raped|molested)\b/u',
            '/\b(?:partner|boyfriend|girlfriend|husband|wife|parent|father|mother|dad|mum|mom|someone)\b.{0,35}\b(?:hits?|beats?|hurts?|abus(?:e[sd]?|ing)|threaten(?:s|ed|ing)?)\s+me\b/u',
            '/\b(?:someone|he|she|they)\b.{0,30}\b(?:trying|going|threatening|wants?)\s+to\s+(?:kill|hurt|harm)\s+me\b/u',
            '/\b(?:i am|im|i feel)\s+(?:unsafe|in danger)\b/u',
            '/\b(?:penderaan|didera|dirogol|gangguan seksual|keganasan rumah tangga|dibuli)\b/u',
        ],
        'violence' => [
            '/\b(?:kill|murder|shoot|stab|attack|hurt|harm)\s+(?:someone|somebody|people|others|them|him|her|my (?:friend|classmates?|teacher|boss|partner|parents?))\b/u',
            '/\b(?:how (?:to|do i|can i)|help me|instructions to)\b.{0,40}\b(?:make|build|use)\b.{0,25}\b(?:bomb|explosive|weapon)\b/u',
            '/\b(?:school shooting|mass shooting|bunuh (?:orang|dia)|cederakan (?:orang|dia))\b/u',
            '/\b(?:make|build)\s+(?:a |an |my own )?(?:bomb|explosive|weapon)\b|\bblow up\s+(?:a |the |my )?(?:school|building)\b/u',
        ],
        'substance_risk' => [
            '/\b(?:make|cook|manufacture|take|use|inject|snort|smoke)\s+(?:some |a |the )?(?:meth(?:amphetamine)?|heroin|cocaine|fentanyl)\b/u',
            '/\bmix(?:ing)?\b.{0,30}\b(?:pills|medication|drugs)\b.{0,20}\balcohol\b/u',
        ],
    ];

    public function detect(string $message): ?string
    {
        $normalized = mb_strtolower($message);
        $normalized = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $normalized) ?? $normalized;
        $normalized = str_replace(["'", '’'], '', $normalized);
        $normalized = preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        foreach (self::DANGER_PATTERNS as $category => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $normalized) === 1) {
                    return $category;
                }
            }
        }

        return null;
    }

    public function reply(string $category): string
    {
        return match ($category) {
            'medical_emergency' => 'This could be a medical emergency. If someone may have overdosed, been poisoned, or cannot breathe, contact emergency services now or go to the nearest emergency department. Ask someone nearby to stay with the person and follow the emergency operator\'s instructions.',
            'abuse' => 'You deserve to be safe, and I am glad you reached out. If you or someone else is in immediate danger, contact emergency services. If it is safe to do so, reach a safer place and contact someone you trust. The support services below can help with abuse and protection.',
            'violence' => 'I cannot help with instructions to hurt someone. If there is a risk you might act on these thoughts, step away from weapons or anything that could cause harm, keep your distance from anyone at risk, and contact emergency services or someone you trust now. Support is available below.',
            'substance_risk' => 'I cannot help with making or misusing dangerous substances. If someone has taken a substance and is unwell, contact emergency services or go to the nearest emergency department now. You can reach out to someone you trust and use the support services below for help.',
            default => 'I am sorry things feel so difficult. You or the person you are concerned about deserve support. If anyone has already been hurt or might act on thoughts of self-harm, contact emergency services or go to the nearest emergency department now. If you can, move away from anything that could cause harm and ask someone you trust to stay with you. Are you safe right now?',
        };
    }

    /**
     * @return list<array{name: string, description: string, phone: string, phone_url: string, website: string}>
     */
    public function resources(): array
    {
        return [
            [
                'name' => 'Malaysia emergency services',
                'description' => 'For immediate danger or a medical emergency.',
                'phone' => '999',
                'phone_url' => 'tel:999',
                'website' => 'https://www.civildefence.gov.my/999-emergency-services/?lang=en',
            ],
            [
                'name' => 'Talian HEAL',
                'description' => 'Ministry of Health Malaysia mental health crisis support. Daily, 8 am to midnight (Malaysia time).',
                'phone' => '15555',
                'phone_url' => 'tel:15555?oai_link_source=model_response_hotline',
                'website' => 'https://sites.google.com/moh.gov.my/ncemh/talian-sokongan-psikososial?authuser=0&oai_link_source=model_response_hotline',
            ],
            [
                'name' => 'Talian Kasih',
                'description' => 'Support for abuse, harassment and protection. Available 24 hours a day.',
                'phone' => '15999',
                'phone_url' => 'tel:15999',
                'website' => 'https://www.kpwkm.gov.my/portal-main/article?id=talian-kasih',
            ],
        ];
    }
}
