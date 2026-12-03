<?php

namespace Tests\Feature;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Database\Seeders\ComplaintDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_complaints_seed_keeps_one_copy_and_one_private_image(): void
    {
        $private = Storage::fake('local');
        $this->seed(ComplaintDemoSeeder::class);
        $this->seed(ComplaintDemoSeeder::class);

        $this->assertDatabaseCount('complaints', 4);
        $this->assertSame(4, Complaint::query()->distinct()->count('status'));
        $private->assertExists(Complaint::whereNotNull('attachment_path')->sole()->attachment_path);
    }

    public function test_new_complaints_default_to_pending_and_need_no_attachment(): void
    {
        $report = Complaint::create([
            'name' => 'Warga Contoh', 'email' => 'warga@example.test', 'phone' => '081234567890',
            'category' => ComplaintCategory::Infrastructure, 'body' => 'Jalan berlubang.',
        ])->refresh();

        $this->assertSame(ComplaintStatus::Pending, $report->status);
        $this->assertSame(ComplaintCategory::Infrastructure, $report->category);
        $this->assertNull($report->attachment_path);
        $this->assertArrayNotHasKey('email', $report->toArray());
    }
}
