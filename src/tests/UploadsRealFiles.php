<?php

namespace Tests;

use Illuminate\Http\UploadedFile;

/**
 * Berkas sungguhan, karena UploadedFile::fake() menebak MIME dari nama berkas.
 */
trait UploadsRealFiles
{
    protected const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

    protected function upload(string $name = 'berkas.pdf', string $content = self::PDF): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, test: true);
    }
}
