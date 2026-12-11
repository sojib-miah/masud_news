<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EditorImageStorage
{
    public static function promote(string $html): string
    {
        $disk = Storage::disk('public');

        return preg_replace_callback(
            '~(?:https?://[^"\'\s>]+)?/storage/temp/editor/([A-Za-z0-9._-]+)~i',
            function ($matches) use ($disk) {

                $filename = basename($matches[1]);
                $source = 'temp/editor/' . $filename;

                if (!$disk->exists($source)) {
                    return $matches[0];
                }

                $extension = pathinfo($filename, PATHINFO_EXTENSION);

                $newFilename = Str::uuid()->toString()
                    . ($extension ? '.' . $extension : '');

                $destination = 'images/editor/' . $newFilename;

                $disk->makeDirectory('images/editor');
                $disk->move($source, $destination);

                return $disk->url($destination);
            },
            $html
        );
    }

    public static function getEditorImages(string $html): array
    {
        preg_match_all(
            '~(?:https?://[^"\'\s>]+)?/storage/images/editor/([A-Za-z0-9._-]+)~i',
            $html,
            $matches
        );

        return array_unique(array_map(
            fn($filename) => 'images/editor/' . basename($filename),
            $matches[1] ?? []
        ));
    }

    public static function getTemporaryImages(string $html): array
    {
        preg_match_all(
            '~(?:https?://[^"\'\s>]+)?/storage/temp/editor/([A-Za-z0-9._-]+)~i',
            $html,
            $matches
        );

        return array_unique(array_map(
            fn($filename) => 'temp/editor/' . basename($filename),
            $matches[1] ?? []
        ));
    }
}
