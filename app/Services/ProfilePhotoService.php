<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfilePhotoService
{
    public const DISK = 'public';

    public const DIRECTORY = 'profile-photos';

    public function validationRules(): array
    {
        return [
            'profile_photo' => [
                'nullable',
                'file',
                'image',
                'mimes:jpeg,png,webp',
                'max:2048',
                'dimensions:max_width=4096,max_height=4096',
            ],
            'remove_profile_photo' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    public function validationMessages(): array
    {
        return [
            'profile_photo.file' => 'Berkas foto profil tidak valid.',
            'profile_photo.image' => 'Berkas foto profil harus berupa gambar yang valid.',
            'profile_photo.mimes' => 'Format foto profil harus berupa JPEG, PNG, atau WebP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
            'profile_photo.dimensions' => 'Dimensi foto profil maksimal 4096x4096 piksel.',
        ];
    }

    public function storePhoto(UploadedFile $file): string
    {
        return $file->store(self::DIRECTORY, self::DISK);
    }

    public function updatePhoto(User $user, UploadedFile $file): string
    {
        $oldPath = $user->profile_photo_path;
        $newPath = $this->storePhoto($file);

        try {
            $user->update([
                'profile_photo_path' => $newPath,
            ]);
        } catch (Throwable $e) {
            $this->deleteFileSafely($newPath);
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            $this->deleteFileSafely($oldPath);
        }

        return $newPath;
    }

    public function deletePhoto(User $user): void
    {
        $oldPath = $user->profile_photo_path;

        if (empty($oldPath)) {
            return;
        }

        $user->update([
            'profile_photo_path' => null,
        ]);

        $this->deleteFileSafely($oldPath);
    }

    public function deleteFileSafely(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        if (! str_starts_with($path, self::DIRECTORY.'/') || str_contains($path, '..')) {
            return false;
        }

        try {
            if (Storage::disk(self::DISK)->exists($path)) {
                return Storage::disk(self::DISK)->delete($path);
            }
        } catch (Throwable $e) {
            Log::warning('Gagal menghapus file foto profil: '.$path, [
                'error' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
