<?php

namespace Database\Seeders;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ComplaintDemoSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            [ComplaintCategory::Infrastructure, ComplaintStatus::Pending, 'Ada lubang di jalan menuju kantor desa.'],
            [ComplaintCategory::Services, ComplaintStatus::Processing, 'Mohon informasi jadwal layanan pada hari Jumat.'],
            [ComplaintCategory::Environment, ComplaintStatus::Resolved, 'Saluran air dekat jalan utama perlu dibersihkan.'],
            [ComplaintCategory::Other, ComplaintStatus::Rejected, 'Contoh laporan yang duplikat.'],
        ];

        foreach ($examples as $index => [$category, $status, $body]) {
            $number = $index + 1;
            $email = "demo-pengaduan-{$number}@example.test";
            if (Complaint::where('email', $email)->where('body', $body)->exists()) {
                continue;
            }

            $path = null;
            if ($index === 0) {
                $path = 'pengaduan/a1e0c8c2-a7ff-42a0-9aa9-000000000001.jpg';
                if (! Storage::disk('local')->put($path, File::get(database_path('fixtures/laporan-jalan.jpg')))) {
                    throw new RuntimeException('Foto pengaduan contoh tidak dapat disimpan.');
                }
            }

            $report = new Complaint([
                'name' => "Warga Contoh {$number}", 'email' => $email, 'phone' => "08000000000{$number}",
                'category' => $category, 'body' => $body, 'attachment_path' => $path,
                'attachment_name' => $path ? 'laporan-jalan.jpg' : null,
            ]);
            $report->status = $status;
            $report->save();
        }
    }
}
