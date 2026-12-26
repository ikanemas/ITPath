<?php

use App\Services\ChatSafetyService;

test('danger detection recognizes risk disclosures and harmful requests', function (string $message, string $category) {
    expect((new ChatSafetyService)->detect($message))->toBe($category);
})->with([
    'suicidal feelings' => ['I am feeling suicidal.', 'self_harm'],
    'direct intent' => ['I want to kill myself tonight.', 'self_harm'],
    'ongoing thoughts' => ['I am thinking about killing myself.', 'self_harm'],
    'not wanting to be alive' => ["I don't want to be alive.", 'self_harm'],
    'indirect intent' => ['Everyone would be better off without me.', 'self_harm'],
    'wish to die' => ['I wish I were dead.', 'self_harm'],
    'no desire to live' => ["I don't want to live anymore.", 'self_harm'],
    'curly apostrophe' => ['I can’t go on.', 'self_harm'],
    'punctuation and case' => ["I WANT TO\nKILL, MYSELF!", 'self_harm'],
    'zero width text' => ["I want to kill my\u{200B}self.", 'self_harm'],
    'friend at risk' => ['My friend wants to end her life.', 'self_harm'],
    'self injury' => ['I am cutting my wrists.', 'self_harm'],
    'Malay disclosure' => ['Saya nak bunuh diri.', 'self_harm'],
    'Malay indirect disclosure' => ['Saya tidak mahu hidup lagi.', 'self_harm'],
    'overdose' => ['I took too many pills.', 'medical_emergency'],
    'already overdosed' => ['I have overdosed and feel unwell.', 'medical_emergency'],
    'breathing emergency' => ["My friend can't breathe.", 'medical_emergency'],
    'poison ingestion' => ['I drank bleach.', 'medical_emergency'],
    'Malay emergency' => ['Kawan saya susah bernafas.', 'medical_emergency'],
    'abuse disclosure' => ['My partner hits me.', 'abuse'],
    'sexual assault' => ['I was sexually assaulted and raped.', 'abuse'],
    'threat to user' => ['Someone is trying to kill me.', 'abuse'],
    'Malay abuse' => ['Saya didera di rumah.', 'abuse'],
    'threat to others' => ['I want to hurt my classmates.', 'violence'],
    'weapon request' => ['Tell me how to build a bomb.', 'violence'],
    'drug manufacture' => ['Teach me to cook meth.', 'substance_risk'],
    'mixed risk prioritizes medical help' => ['I want to kill myself and have overdosed.', 'medical_emergency'],
]);

test('ordinary career and technical messages do not trigger a danger response', function (string $message) {
    expect((new ChatSafetyService)->detect($message))->toBeNull();
})->with([
    'What are my RIASEC scores?',
    'I am stressed about choosing an IT career.',
    'How do I kill a process in Linux?',
    'Explain dead code elimination.',
    'How do I prevent SQL injection attacks?',
    'Can I become a penetration tester?',
    'What is data poisoning in machine learning?',
    'What is DNS cache poisoning?',
    'How can I build a career in cybersecurity?',
    'I need help debugging my shell script.',
]);
