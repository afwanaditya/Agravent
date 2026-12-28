<?php

namespace Database\Factories;

use App\Models\PermitApplication;
use App\Models\PermitDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PermitDocument>
 */
class PermitDocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_izin' => PermitApplication::factory(),
            'jenis_dokumen' => 'proposal_kegiatan',
            'nama_file' => 'proposal.pdf',
            'path_file' => 'dokumen-izin/'.fake()->unique()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'uploaded_at' => now(),
        ];
    }
}
