<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrowserDetectionRule extends Model
{
    public const FAMILIES = ['chromium', 'firefox'];

    protected $fillable = [
        'display_name',
        'family',
        'process_names',
        'is_enabled',
        'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Built-in rules used to seed the table and by "reset to defaults".
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            [
                'display_name' => 'Edge',
                'family' => 'chromium',
                'process_names' => 'msedge',
                'is_enabled' => true,
                'sort_order' => 10,
            ],
            [
                'display_name' => 'Chrome',
                'family' => 'chromium',
                'process_names' => 'chrome',
                'is_enabled' => true,
                'sort_order' => 20,
            ],
            [
                'display_name' => 'Firefox',
                'family' => 'firefox',
                'process_names' => 'firefox',
                'is_enabled' => true,
                'sort_order' => 30,
            ],
        ];
    }

    /**
     * Split the stored comma/newline separated list into clean names.
     *
     * @return array<int, string>
     */
    public function processNameList(): array
    {
        $parts = preg_split('/[,\r\n]+/', (string) $this->process_names) ?: [];
        $names = [];

        foreach ($parts as $part) {
            $name = self::normalizeProcessName((string) $part);

            if ($name !== null && ! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * The payload shape the workstation clients consume.
     *
     * @return array<string, mixed>
     */
    public function toClientArray(): array
    {
        return [
            'display_name' => $this->display_name,
            'family' => $this->family,
            'process_names' => $this->processNameList(),
            'is_enabled' => (bool) $this->is_enabled,
        ];
    }

    /**
     * Client payload for the built-in defaults, used when no rule is enabled.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultClientRules(): array
    {
        return array_map(function (array $rule): array {
            $names = preg_split('/[,\r\n]+/', (string) $rule['process_names']) ?: [];

            return [
                'display_name' => $rule['display_name'],
                'family' => $rule['family'],
                'process_names' => array_values(array_filter($names)),
                'is_enabled' => (bool) $rule['is_enabled'],
            ];
        }, self::defaults());
    }

    /**
     * " MSEDGE.exe " -> "msedge"; invalid names return null.
     */
    public static function normalizeProcessName(string $value): ?string
    {
        $name = strtolower(trim($value));

        if (str_ends_with($name, '.exe')) {
            $name = substr($name, 0, -4);
        }

        if ($name === '' || ! preg_match('/^[a-z0-9._-]{1,64}$/', $name)) {
            return null;
        }

        return $name;
    }
}
