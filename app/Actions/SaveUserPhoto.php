<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class SaveUserPhoto
{
    public function execute(User $user, UploadedFile $photo): void
    {
        $disk = Storage::disk('profile_photos');

        $disk->delete($user->photo_path);

        $manager = new ImageManager(new GdDriver);

        $encoded = $manager->decodePath($photo->getRealPath())
            ->scale(width: 128)
            ->encode(new WebpEncoder);

        $disk->put($user->photo_path, (string) $encoded);
    }
}
