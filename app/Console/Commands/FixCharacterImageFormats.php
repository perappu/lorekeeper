<?php

namespace App\Console\Commands;

use App\Models\Character\CharacterDesignUpdate;
use App\Models\Character\CharacterImage;
use Illuminate\Console\Command;
use Intervention\Image\Facades\Image;

class FixCharacterImageFormats extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-character-image-formats';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Converts existing fullsize character and design update images not stored as the configured file format.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $masterlistFormat = config('lorekeeper.settings.masterlist_image_format');
        $fullsizeFormat = config('lorekeeper.settings.masterlist_fullsizes_format');
        $this->info($masterlistFormat);
        $this->info($fullsizeFormat);

        $images = CharacterImage::where('fullsize_extension', '!=', $fullsizeFormat)->orWhere('extension', '!=', $masterlistFormat);
        if ($images->count()) {
            $this->info('Processing '.$images->count().' images...');

            foreach ($images->get() as $image) {
                // fullsize
                if (file_exists($image->imagePath.'/'.$image->fullsizeFileName) && ($image->fullsize_extension != $fullsizeFormat)) {
                    $oldFullsizeFilename = $image->fullsizeFileName;
                    Image::make($image->imagePath.'/'.$oldFullsizeFilename)->save($image->imagePath.'/'.$image->id.'_'.$image->hash.'_'.$image->fullsize_hash.'_full.'.$fullsizeFormat, 100, $fullsizeFormat);

                    if (file_exists($image->imagePath.'/'.$oldFullsizeFilename)) {
                        unlink($image->imagePath.'/'.$oldFullsizeFilename);
                    }
                    $image->fullsize_extension = $fullsizeFormat;
                    $image->save();
                } elseif (!file_exists($image->imagePath.'/'.$image->fullsizeFileName)) {
                    $image->fullsize_extension = null;
                    $image->save();
                }
                // normal
                if (file_exists($image->imagePath.'/'.$image->imageFileName) && ($image->extension != $masterlistFormat)) {
                    $oldMasterlistFilename = $image->imageFileName;
                    Image::make($image->imagePath.'/'.$oldMasterlistFilename)->save($image->imagePath.'/'.$image->id.'_'.$image->hash.'.'.$masterlistFormat, 100, $masterlistFormat);

                    if (file_exists($image->imagePath.'/'.$oldMasterlistFilename)) {
                        unlink($image->imagePath.'/'.$oldMasterlistFilename);
                    }

                    // thumbnail
                    $oldThumbnailFilename = $image->thumbnailFileName;
                    Image::make($image->imagePath.'/'.$oldThumbnailFilename)->save($image->imagePath.'/'.$image->id.'_'.$image->hash.'_th.'.$masterlistFormat, 100, $masterlistFormat);

                    if (file_exists($image->imagePath.'/'.$oldThumbnailFilename)) {
                        unlink($image->imagePath.'/'.$oldThumbnailFilename);
                    }
                    $image->extension = $masterlistFormat;
                    $image->save();
                }
            }
        }

        $updates = CharacterDesignUpdate::where('status', '!=', 'Approved');
        if ($updates->count()) {
            $this->info('Processing '.$updates->count().' updates...');
            foreach ($updates->get() as $update) {
                $updates->update(['extension' => $fullsizeFormat]);

                if (file_exists($update->imagePath.'/'.$update->id.'_'.$update->hash.'.'.$masterlistFormat)) {
                    Image::make($update->imagePath.'/'.$update->id.'_'.$update->hash.'.'.$masterlistFormat)->save($update->imagePath.'/'.$update->imageFileName, 100, $fullsizeFormat);

                    if (file_exists($update->imagePath.'/'.$update->imageFileName)) {
                        unlink($update->imagePath.'/'.$update->id.'_'.$update->hash.'.'.$masterlistFormat);
                    }
                }

                if (!file_exists($update->imagePath.'/'.$update->thumbnailFileName) && file_exists($update->imagePath.'/'.$update->id.'_'.$update->hash.'_th.'.$fullsizeFormat)) {
                    Image::make($update->imagePath.'/'.$update->id.'_'.$update->hash.'_th.'.$fullsizeFormat)->save($update->imagePath.'/'.$update->thumbnailFileName, 100, $masterlistFormat);

                    if (file_exists($update->imagePath.'/'.$update->thumbnailFileName)) {
                        unlink($update->imagePath.'/'.$update->id.'_'.$update->hash.'_th.'.$fullsizeFormat);
                    }
                }
            }
        }
    }
}
