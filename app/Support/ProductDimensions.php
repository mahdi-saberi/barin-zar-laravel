<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ProductDimensions
{
    // Each definition contains label, unit, upper bound and the primary measurement flag.
    public const FIELDS = [
        'necklace' => [
            'length' => ['طول زنجیر با قفل', 'سانتی‌متر', 200, true],
            'height' => ['ارتفاع آویز', 'میلی‌متر', 300, false],
        ],
        'earrings' => [
            'height' => ['ارتفاع از محل اتصال', 'میلی‌متر', 150, true],
            'width' => ['بیشترین پهنا', 'میلی‌متر', 150, false],
        ],
        'ring' => [
            'diameter' => ['قطر داخلی', 'میلی‌متر', 40, true],
            'width' => ['پهنای رکاب', 'میلی‌متر', 60, false],
        ],
        'bracelet' => [
            'length' => ['طول با قفل', 'سانتی‌متر', 80, true],
            'width' => ['بیشترین پهنا', 'میلی‌متر', 150, false],
        ],
        'bangle' => [
            'diameter' => ['قطر داخلی', 'میلی‌متر', 120, true],
            'width' => ['پهنای بدنه', 'میلی‌متر', 150, true],
        ],
        'anklet' => [
            'length' => ['طول پایه با قفل', 'سانتی‌متر', 80, true],
            'extension' => ['طول زنجیر تنظیم', 'سانتی‌متر', 40, false],
        ],
    ];

    public static function types(string $category): array
    {
        return match ($category) {
            'set' => array_keys(self::FIELDS),
            'bracelet' => ['bracelet', 'bangle'],
            default => isset(self::FIELDS[$category]) ? [$category] : [],
        };
    }

    public static function validate(string $category, mixed $input, string $braceletStyle, bool $isNew): array
    {
        $types = $category === 'bracelet' ? [$braceletStyle] : self::types($category);
        $rules = ['measurements' => ['array:'.implode(',', $types)]];
        $labels = [];
        $normalized = [];
        foreach ($types as $type) {
            $fields = self::FIELDS[$type];
            $requiredPiece = $category !== 'set' && ($isNew || $type === 'bangle');
            $values = is_array($input) ? ($input[$type] ?? null) : null;
            $filled = is_array($values) && array_filter($values, fn ($value) => $value !== null && $value !== '') !== [];
            $rules["measurements.$type"] = ['sometimes', 'array:'.implode(',', array_keys($fields))];
            foreach ($fields as $key => [$label, $unit, $max, $primary]) {
                $path = "measurements.$type.$key";
                $rules[$path] = [
                    $primary && ($filled || $requiredPiece) ? 'required' : 'nullable',
                    'numeric', 'min:0.1', "max:$max", 'regex:/^\d+(?:\.\d)?$/D',
                ];
                $labels[$path] = "$label ($unit)";
            }
            if (is_array($values)) {
                $normalized[$type] = array_map(fn ($value) => is_string($value)
                    ? str_replace(['٫', ','], '.', IranianIdentity::digits($value))
                    : $value, $values);
            }
        }

        $validated = Validator::make(
            ['measurements' => is_array($input) ? array_replace($input, $normalized) : $input],
            $rules,
            [
                'measurements.array' => 'ابعاد را در فیلدهای مربوط به نوع همین کالا وارد کنید.',
                'measurements.*.*.required' => 'وارد کردن :attribute الزامی است.',
                'measurements.*.*.numeric' => ':attribute باید عدد باشد.',
                'measurements.*.*.regex' => ':attribute را با حداکثر یک رقم اعشار وارد کنید.',
            ],
            $labels,
        )->validate();

        $result = [];
        foreach ($validated['measurements'] as $type => $values) {
            foreach ($values as $key => $value) {
                if ($value !== null && $value !== '') {
                    $result[$type][$key] = (float) $value;
                }
            }
        }

        if ($isNew && $result === []) {
            throw ValidationException::withMessages(['measurements' => 'ابعاد دست‌کم یک قطعهٔ سرویس را وارد کنید.']);
        }

        return $result;
    }
}
