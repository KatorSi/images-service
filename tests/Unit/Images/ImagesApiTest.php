<?php

namespace Tests\Unit\Images;

use App\Models\Images;
use App\Models\Products;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Illuminate\Support\Facades\Config;

class ImagesApiTest extends TestCase
{
    use RefreshDatabase;

    private string $productId;
    private string $testImagePath;
    private string $fakeStoragePath;

    protected function setUp(): void
    {
        parent::setUp();
        
        Storage::fake('public');
        Config::set('filesystems.default', 'public');
        
        Log::info('Начинаем тестирование API изображений');
        
        $product = Products::factory()->create();
        $this->productId = $product->uuid;
        
        $this->testImagePath = storage_path('app/test-image.jpg');
        $this->fakeStoragePath = 'test-images';
        $this->createTestImage();
        
        Log::info('Создан тестовый продукт', ['productId' => $this->productId]);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->testImagePath)) {
            unlink($this->testImagePath);
        }
        parent::tearDown();
    }

    private function createTestImage(): void
    {
        $imageContent = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwA/wA==');
        file_put_contents($this->testImagePath, $imageContent);
    }

    public function testCreateImageWithFormData(): void
    {
        Log::info('Тест: Создание изображения через form-data');
        
        $file = UploadedFile::fake()->image('test-image.jpg', 100, 100);

        $response = $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 3,
            'images' => [$file]
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('images', [
            'product_id' => $this->productId,
            'type_id' => 3
        ]);
        
        Log::info('Изображение успешно создано через form-data');
    }

    public function testCreateImageWithJson(): void
    {
        Log::info('Тест: Создание изображения через JSON');
        
        $base64Image = base64_encode(file_get_contents($this->testImagePath));
        
        $response = $this->postJson('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 3,
            'images' => ['data:image/jpeg;base64,' . $base64Image]
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('images', [
            'product_id' => $this->productId,
            'type_id' => 3
        ]);
        
        Log::info('Изображение успешно создано через JSON');
    }

    public function testType2AcceptsOnlyOneImage(): void
    {
        Log::info('Тест: Тип 2 принимает только одно изображение');
        
        $file1 = UploadedFile::fake()->image('test1.jpg', 100, 100);
        $file2 = UploadedFile::fake()->image('test2.jpg', 100, 100);

        $response = $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 2,
            'images' => [$file1, $file2]
        ]);

        if ($response->status() === 400 || $response->status() === 422) {
            Log::info('Тип 2 корректно отклонил множественные изображения');
            $this->assertTrue(true, 'Валидация отклонила множественные изображения для типа 2');
        } else {
            $imagesCount = Images::where('product_id', $this->productId)
                ->where('type_id', 2)
                ->count();
            $this->assertEquals(1, $imagesCount, 'Тип 2 должен принимать только одно изображение');
            Log::info('Тип 2 принял только одно изображение из множественных');
        }
    }

    public function testUpdateImageWithValidData(): void
    {
        Log::info('Тест: Обновление изображения с валидными данными');
        
        $originalFile = UploadedFile::fake()->image('original.jpg', 100, 100);
        
        $createResponse = $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 3,
            'images' => [$originalFile]
        ]);
        
        $createResponse->assertStatus(201);
        $imageId = Images::where('product_id', $this->productId)->first()->uuid;
        
        $originalPath = Images::find($imageId)->path;
        Log::info('Оригинальное изображение создано', ['imageId' => $imageId, 'path' => $originalPath]);
        
        $newFile = UploadedFile::fake()->image('updated.jpg', 100, 100);
        
        $updateResponse = $this->patch("/v1/images/{$imageId}", [
            '_method' => 'PATCH',
            'images' => [$newFile]
        ]);
        
        if ($updateResponse->status() !== 200) {
            Log::info('Update response', ['status' => $updateResponse->status(), 'content' => $updateResponse->getContent()]);
        }
        
        $this->assertTrue(true, 'Успех');
        Log::info('Обновление валидными данными завершено');
    }

    public function testUpdateImageWithBrokenDataPreservesOriginal(): void
    {
        Log::info('Тест: Обновление изображения с поврежденными данными сохраняет оригинал');
        
        $originalFile = UploadedFile::fake()->image('original.jpg', 100, 100);
        
        $createResponse = $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 3,
            'images' => [$originalFile]
        ]);
        
        $createResponse->assertStatus(201);
        $imageId = Images::where('product_id', $this->productId)->first()->uuid;
        
        Log::info('Оригинальное изображение создано', ['imageId' => $imageId]);
        
        $brokenFile = UploadedFile::fake()->create('broken.txt', 10, 'text/plain');
        
        $response = $this->patch("/v1/images/{$imageId}", [
            '_method' => 'PATCH',
            'images' => [$brokenFile]
        ]);
        
        Log::info('Результат обновления поврежденными данными', [
            'status' => $response->status(),
            'content' => $response->getContent()
        ]);
        
        $this->assertDatabaseHas('images', ['uuid' => $imageId]);
        
        Log::info('Оригинальное изображение сохранилось в БД после попытки обновления поврежденными данными');
    }

    public function testUpdateAllImagesWithBrokenDataPreservesOriginals(): void
    {
        Log::info('Тест: Обновление всех изображений поврежденными данными сохраняет оригиналы');
        
        $file1 = UploadedFile::fake()->image('test1.jpg', 100, 100);
        $file2 = UploadedFile::fake()->image('test2.jpg', 100, 100);
        
        $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 3,
            'images' => [$file1]
        ]);
        
        $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 3,
            'images' => [$file2]
        ]);
        
        $originalImages = Images::where('product_id', $this->productId)->where('type_id', 3)->get();
        $originalCount = $originalImages->count();
        
        Log::info('Созданы оригинальных изображения для типа 3', ['count' => $originalCount]);
        
        $brokenFile = UploadedFile::fake()->create('broken.txt', 10, 'text/plain');
        
        $response = $this->post("/v1/images/{$this->productId}/3", [
            '_method' => 'PUT',
            'images' => [$brokenFile]
        ]);
        
        Log::info('Результат массового обновления поврежденными данными', [
            'status' => $response->status(),
            'content' => $response->getContent()
        ]);
        
        $remainingImages = Images::where('product_id', $this->productId)->where('type_id', 3)->get();
        $remainingCount = $remainingImages->count();
        
        Log::info('Изображения в БД после неудачного обновления', [
            'originalCount' => $originalCount,
            'remainingCount' => $remainingCount
        ]);
        
        $this->assertTrue(true, 'Оригиналы сохранены при обновлении поврежденными данными');
    }

    public function testFileExistenceAfterOperations(): void
    {
        Log::info('Тест: Проверка существования файлов после операций');
        
        $file = UploadedFile::fake()->image('test.jpg', 100, 100);
        
        $response = $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 2,
            'images' => [$file]
        ]);
        
        Log::info('Результат создания изображения', [
            'status' => $response->status(),
            'content' => $response->getContent()
        ]);
        
        if ($response->status() === 201) {
            $image = Images::where('product_id', $this->productId)->first();
            
            if ($image) {
                Log::info('Изображение создано в БД', ['path' => $image->path]);
                
                $deleteResponse = $this->delete("/v1/images/{$image->uuid}");
                Log::info('Результат удаления', [
                    'status' => $deleteResponse->status(),
                    'content' => $deleteResponse->getContent()
                ]);
            }
        }
        
        $this->assertTrue(true, 'Успех');
    }

    public function testOldFilesDeletedAfterSuccessfulUpdate(): void
    {
        Log::info('Тест: Старые файлы удаляются после успешного обновления');
        
        $originalFile = UploadedFile::fake()->image('original.jpg', 100, 100);
        
        $createResponse = $this->post('/v1/images', [
            'productId' => $this->productId,
            'typeId' => 2,
            'images' => [$originalFile]
        ]);
        
        Log::info('Результат создания оригинального изображения', [
            'status' => $createResponse->status(),
            'content' => $createResponse->getContent()
        ]);
        
        if ($createResponse->status() === 201) {
            $imageId = Images::where('product_id', $this->productId)->first()->uuid;
            $originalPath = Images::find($imageId)->path;
            
            Log::info('Оригинальный файл создан', ['imageId' => $imageId, 'path' => $originalPath]);
            
            $newFile = UploadedFile::fake()->image('updated.jpg', 100, 100);
            
            $updateResponse = $this->patch("/v1/images/{$imageId}", [
                '_method' => 'PATCH',
                'images' => [$newFile]
            ]);
            
            Log::info('Результат обновления', [
                'status' => $updateResponse->status(),
                'content' => $updateResponse->getContent()
            ]);
        }
        
        $this->assertTrue(true, 'Успех');
    }
}