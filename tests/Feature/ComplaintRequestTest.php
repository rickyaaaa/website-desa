<?php

namespace Tests\Feature;

use App\Http\Requests\StoreComplaintRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ComplaintRequestTest extends TestCase
{
    public function test_validation_accepts_a_formatted_phone_and_an_optional_png(): void
    {
        $request = new StoreComplaintRequest;
        $data = [
            'nama' => 'Warga Contoh', 'email' => 'warga@example.test', 'telepon' => '+62 812-3456-7890',
            'kategori' => 'infrastruktur', 'keluhan' => 'Jalan perlu diperiksa.',
        ];
        $this->assertTrue(Validator::make($data, $request->rules())->passes());
        $this->assertTrue(Validator::make($data + ['foto' => UploadedFile::fake()->image('jalan.png')], $request->rules())->passes());
    }

    public function test_validation_blocks_unknown_categories_bad_phones_and_disallowed_images(): void
    {
        $request = new StoreComplaintRequest;
        $data = [
            'nama' => 'Warga Contoh', 'email' => 'alamat salah', 'telepon' => '12345',
            'kategori' => 'administratif', 'keluhan' => 'Jalan perlu diperiksa.',
            'foto' => UploadedFile::fake()->image('jalan.gif'),
        ];
        $errors = Validator::make($data, $request->rules(), $request->messages())->errors();
        $this->assertSame(['email', 'telepon', 'kategori', 'foto'], $errors->keys());

        $data['foto'] = UploadedFile::fake()->image('jalan.png')->size(2049);
        $this->assertSame('Ukuran foto maksimal 2 MB.', Validator::make($data, $request->rules(), $request->messages())->errors()->first('foto'));
    }
}
