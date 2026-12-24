<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageTest extends TestCase
{
    public function test_a_file_is_sent_read_and_removed(): void
    {
        Storage::fake('local');
        config(['storage.disk' => 'local']);
        $this->actingAsAdmin();

        $this->postJson('/api/storage/media', [
            'uid' => 'DOCUMENT', 'name' => 'Documents', 'mimetype' => 'text/plain', 'max_chunk' => 5,
        ])->assertCreated();

        $file = $this->post('/api/storage/file/upload', [
            'chunk' => UploadedFile::fake()->createWithContent('chunk', 'hello'),
            'order' => 1,
            'meta' => ['name' => 'note', 'size' => 5, 'extension' => 'txt', 'length' => 1, 'media_uid' => 'DOCUMENT'],
        ])->assertCreated()->json('data');

        $content = $this->get("/api/storage/file/stream/{$file['token']}.show")->assertOk();
        $this->assertSame('hello', file_get_contents($content->baseResponse->getFile()->getPathname()));

        $this->deleteJson("/api/storage/file/{$file['id']}")->assertOk();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
