<?php

namespace App\Actions\Skill\Helpers;

use Illuminate\Validation\ValidationException;

/**
 * Reads a `SKILL.md`: its front matter between `---` lines, which names the skill and says when
 * to use it, and the instructions below. Only `name` and `description` are read. A value may be
 * plain, quoted, or a folded (`>`) or literal (`|`) block on the lines below it.
 */
class ReadSkillFile
{
    /**
     * @return array{name: string, description: string, instructions: string}
     *
     * @throws ValidationException under `$field` when it has no front matter, name or description
     */
    public function handle(string $markdown, string $field = 'skill_md'): array
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", ltrim($markdown, "\u{FEFF}")));

        if (trim($lines[0]) !== '---') {
            $this->fail($field, 'A SKILL.md starts with front matter between --- lines, with a name and a description.');
        }

        $end = array_search('---', array_map(trim(...), array_slice($lines, 1, null, true)), true);
        if ($end === false) {
            $this->fail($field, 'The front matter has no closing --- line.');
        }

        $fields = $this->frontMatter(array_slice($lines, 1, $end - 1));
        foreach (['name', 'description'] as $key) {
            if (($fields[$key] ?? '') === '') {
                $this->fail($field, "The front matter has no {$key}.");
            }
        }

        return [
            'name' => $fields['name'],
            'description' => $fields['description'],
            'instructions' => trim(implode("\n", array_slice($lines, $end + 1))),
        ];
    }

    /**
     * The top-level keys of the front matter and their text.
     *
     * @param  list<string>  $lines
     * @return array<string, string>
     */
    private function frontMatter(array $lines): array
    {
        $fields = [];
        $count = count($lines);

        for ($index = 0; $index < $count; $index++) {
            if (preg_match('/^([A-Za-z_][\w-]*):\s*(.*)$/', $lines[$index], $match) !== 1) {
                continue;
            }

            [, $key, $value] = $match;
            $value = trim($value);

            if (preg_match('/^[>|][+-]?$/', $value) === 1) {
                $block = [];
                while ($index + 1 < $count && ($lines[$index + 1] === '' || preg_match('/^\s/', $lines[$index + 1]) === 1)) {
                    $block[] = trim($lines[++$index]);
                }
                $value = $value[0] === '>'
                    ? trim(preg_replace('/\s+/', ' ', implode(' ', $block)) ?? '')
                    : trim(implode("\n", $block));
            } elseif (preg_match('/^"(.*)"$/s', $value, $quoted) === 1) {
                $value = stripcslashes($quoted[1]);
            } elseif (preg_match("/^'(.*)'$/s", $value, $quoted) === 1) {
                $value = str_replace("''", "'", $quoted[1]);
            }

            $fields[$key] = $value;
        }

        return $fields;
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
