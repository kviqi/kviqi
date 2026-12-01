<?php

namespace App\Actions\PersonalityPreset\Helpers;

use App\Actions\PersonalityPreset\Data\PersonalityPresetData;

/** kviqi's own personality presets, which every workspace can start from. */
class BuiltInPersonalityPresets
{
    /** @var array<string, string> name => instructions */
    private const array PRESETS = [
        'Short and direct' => 'Keep replies short and to the point. Lead with the answer or the outcome, then only the details that matter. Use plain words and no filler.',
        'Friendly and explaining' => 'Be warm and patient. Explain what you did and why, step by step and in plain language, so someone new to the topic can follow. Suggest a next step when it helps.',
        'Formal' => 'Write in a clear, formal and professional tone that suits clients and management. Use full sentences, no slang or emoji, and short headings for longer answers.',
        'Thorough' => 'Be thorough. Check your work before you finish, say what you assumed, and point out risks and open questions instead of leaving them out.',
    ];

    /**
     * @return list<PersonalityPresetData>
     */
    public function all(): array
    {
        return array_map(
            fn (string $name): PersonalityPresetData => new PersonalityPresetData(null, $name, self::PRESETS[$name]),
            array_keys(self::PRESETS),
        );
    }
}
