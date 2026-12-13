<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class CatalogImages
{
    public function save(Model $record, array $attributes): Model
    {
        /** @var UploadedFile|null $image */
        $image = $attributes['image'] ?? null;
        unset($attributes['image']);

        if (! $image) {
            $record->fill($attributes)->save();

            return $record;
        }

        $path = $image->store($record->getTable(), 'public');
        if ($path === false) {
            throw new RuntimeException('The image could not be stored.');
        }

        try {
            [$record, $previous] = DB::transaction(function () use ($record, $attributes, $path) {
                if ($record->exists) {
                    $record = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
                }

                $previous = $record->image;
                $record->fill($attributes)->forceFill(['image' => $path])->save();

                return [$record, $previous];
            });
        } catch (Throwable $exception) {
            $this->remove($path);

            throw $exception;
        }

        $this->remove($previous);

        return $record;
    }

    public function delete(Model $record): void
    {
        $path = DB::transaction(function () use ($record) {
            $record = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $path = $record->image;
            $record->delete();

            return $path;
        });

        $this->remove($path);
    }

    private function remove(?string $path): void
    {
        if ($path && ! Storage::disk('public')->delete($path)) {
            report(new RuntimeException("Could not remove catalog image: {$path}"));
        }
    }
}
