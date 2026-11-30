<?php

namespace App\Jobs;

use App\Models\VendorEmployee;
use App\Models\VendorEmployeePdfExport;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PrepareVendorEmployeePdfData implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        public int $exportId,
        public array $employeeIds,
    ) {}

    public function handle(): void
    {
        $export = VendorEmployeePdfExport::findOrFail($this->exportId);

        $disk = Storage::disk('local');

        $directory = 'vendor-employee-pdf-temp/' . $export->id;

        $disk->makeDirectory($directory);

        foreach ($this->employeeIds as $employeeId) {

            $employee = VendorEmployee::query()
                ->when($export->vendor_id !== null, fn ($query) => $query->where('vendor_id', $export->vendor_id))
                ->find($employeeId);

            if (! $employee) {
                continue;
            }

            $photoPath = null;
            $sourcePath = $employee->photo_path;

            if (filled($sourcePath)) {
                $sourcePath = ltrim(
                    str_replace('\\', '/', $sourcePath),
                    '/'
                );

                foreach (['storage/', 'media/'] as $prefix) {
                    if (str_starts_with($sourcePath, $prefix)) {
                        $sourcePath = substr($sourcePath, strlen($prefix));
                    }
                }

                $publicDisk = Storage::disk('public');

                if ($publicDisk->exists($sourcePath)) {
                    $mimeType = $publicDisk->mimeType($sourcePath);

                    if ($mimeType && str_starts_with($mimeType, 'image/')) {
                        $imageData = $publicDisk->get($sourcePath);

                        $image = @imagecreatefromstring($imageData);

                        if ($image !== false) {
                            $width = imagesx($image);
                            $height = imagesy($image);

                            $maxWidth = 250;
                            $maxHeight = 250;

                            $ratio = min(
                                $maxWidth / $width,
                                $maxHeight / $height,
                                1
                            );

                            $newWidth = max(1, (int) ($width * $ratio));
                            $newHeight = max(1, (int) ($height * $ratio));

                            $thumbnail = imagecreatetruecolor(
                                $newWidth,
                                $newHeight
                            );

                            $white = imagecolorallocate(
                                $thumbnail,
                                255,
                                255,
                                255
                            );

                            imagefill($thumbnail, 0, 0, $white);

                            imagecopyresampled(
                                $thumbnail,
                                $image,
                                0,
                                0,
                                0,
                                0,
                                $newWidth,
                                $newHeight,
                                $width,
                                $height
                            );

                            ob_start();
                            imagejpeg($thumbnail, null, 75);
                            $compressedImage = ob_get_clean();

                            imagedestroy($image);
                            imagedestroy($thumbnail);

                            if ($compressedImage !== false) {
                                $photoPath = $directory . '/' .
                                    $employee->id . '.jpg';

                                $disk->put($photoPath, $compressedImage);
                            }

                            unset($compressedImage);
                        }

                        unset($imageData);
                    }
                }
            }

            $data = [
                'employee_id' => $employee->id,
                'photo_path' => $photoPath,
            ];

            $disk->put(
                $directory . '/' . $employee->id . '.json',
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            $export->increment('processed_employees');

            // Release memory before processing the next employee.
            unset($employee, $image, $thumbnail, $data);
        }
    }

    public function failed(?Throwable $exception): void
    {
        VendorEmployeePdfExport::whereKey($this->exportId)->update([
            'status' => 'failed',
            'error_message' => $exception?->getMessage()
                ?? 'Employee PDF preparation failed.',
        ]);
    }
}
