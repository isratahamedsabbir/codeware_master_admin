<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * The one rule set for pictures sent in chat — admin inbox, storefront widget
 * and the public API all use it, so the 5 MB cap lives in exactly one place.
 */
class ChatImage
{
    public const MAX_KB = 5120;

    public const DIRECTORY = 'chat';

    /** @return array<int, string> */
    public static function rules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:'.self::MAX_KB];
    }

    /** @return array<string, string> */
    public static function messages(string $field = 'image'): array
    {
        return [
            "{$field}.max" => __('The image must not be larger than 5 MB.'),
            "{$field}.image" => __('Please choose a picture (JPG, PNG, GIF or WebP).'),
            "{$field}.mimes" => __('Please choose a picture (JPG, PNG, GIF or WebP).'),
            "{$field}.uploaded" => __('The image could not be uploaded — it may be larger than 5 MB.'),
        ];
    }

    /** Stores the file on the public disk and returns its path. */
    public static function store(UploadedFile $file): string
    {
        return $file->store(self::DIRECTORY, 'public');
    }
}
