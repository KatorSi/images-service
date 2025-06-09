<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Enums\ImageOperations;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Jobs\Images\ProcessImageJob;
use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImagesRequest;
use App\Models\Images;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImagesService
{
    use CheckUuidTrait;

    private ImageProcessorService $imageProcessorService;

    public function __construct(ImageProcessorService $imageProcessorService)
    {
        $this->imageProcessorService = $imageProcessorService;
    }

    /**
     * Создает/загружает изображение
     *
     * @param CreateImagesRequest $request
     * @return PendingDispatch
     */
    public function create(CreateImagesRequest $request): PendingDispatch
    {
        $uuid = Str::uuid()->toString();

        $data = $this->prepareRequestForJob($request, 'createImage', 'create');

        // TODO: создать запись в новую таблицу задания, если таковая появится
        // TODO: сохранять файл во временное хранилище
        // $this->createProcessImageJob($request, $uuid);

        $this->processImage($data);

        // Для теста функционала будем вызывать обработку руками
        // return ProcessImageJob::dispatch($data, $uuid);
    }

    public function getOperations(int $typeId, string $method): array
    {
        $type = ImageType::getTypeByCode($typeId);
        $isOriginal = $type === ImageType::TYPE_ORIGINAL;

        return match ([$isOriginal, $method]) {
            [true, 'create'] => [
                ImageOperations::WEBP,
                ImageOperations::SAVE_CREATE,
            ],
            [true, 'update'] => [
                ImageOperations::WEBP,
                ImageOperations::SAVE_UPDATE,
            ],
            [false, 'create'] => [
                ImageOperations::RESIZE,
                ImageOperations::OPTIMIZE,
                ImageOperations::WEBP,
                ImageOperations::SAVE_CREATE,
            ],
            [false, 'update'] => [
                ImageOperations::RESIZE,
                ImageOperations::OPTIMIZE,
                ImageOperations::WEBP,
                ImageOperations::SAVE_UPDATE,
            ],
            [true, 'delete'], [false, 'delete'] => [
                ImageOperations::DELETE,
            ],
            default => [],
        };
    }

    /**
     * Подготовка запроса к работе задания
     *
     * @param CreateImagesRequest $request
     * @param string $queue
     * @param string $method
     * @return array<string, mixed>
     */
    public function prepareRequestForJob(CreateImagesRequest $request, string $queue, string $method): array
    {
        $preparedRequest = $request->toArray();
        $preparedRequest['images'] = $this->prepareFilesForJob($request);
        $preparedRequest['operations'] = $this->getOperations($request->typeId, $method);
        $preparedRequest['queue'] = $queue;

        return $preparedRequest;
    }

    /**
     * Сохраняет изображения для работы задания
     *
     * @param CreateImagesRequest $request
     * @return array
     */
    private function prepareFilesForJob(CreateImagesRequest $request): array
    {
        $processedFiles = [];
        $disk = Storage::disk('local');

        foreach ($request->images as $image) {
            $originalName = $image->getClientOriginalName();
            /** @var UploadedFile $image */
            $randHash = substr(md5($request->productId), 0, 6);
            $dirPath = 'temp/upload/'.$request->productId.'/'.$request->typeId.'/'.$randHash;

            $this->createDir($dirPath, $disk);

            $tempPath = $image->storeAs($dirPath, $originalName);
            if (!$tempPath) {
                throw new BadRequestException('Failed to store temp image');
            }

            chmod($disk->path($tempPath), 0777);

            $processedFiles[] = [
                'tempPath' => $tempPath,
                'originalName' => $originalName,
                'originalExtension' => $image->getClientOriginalExtension(),
                'dimensions' => $image->dimensions(),
                'size' => $image->getSize(),
            ];
        }

        return $processedFiles;
    }

    /**
     * Создает временную директорию с нужными правами
     *
     * @param string $path
     * @param Filesystem $disk
     * @return void
     */
    public function createDir(string $path, Filesystem $disk): void
    {
        if (!$disk->exists($path)) {
            $disk->makeDirectory($path);
        }

        $this->setDirPermissions($path);
    }

    public function setDirPermissions(string $path, int $permissions = 0777): void
    {
        $pathParts = explode('/', $path);
        $currentPath = '';
        $disk = Storage::disk('local');

        foreach ($pathParts as $part) {
            $currentPath .= $part.'/';
            $fullPath = $disk->path(rtrim($currentPath, '/'));

            if (is_dir($fullPath)) {
                chmod($fullPath, $permissions);
            }
        }
    }

    /**
     * Обновление изображения
     *
     * @param int $id
     * @param UpdateImagesRequest $request
     * @return Images
     */
    public function update(int $id, UpdateImagesRequest $request): Images
    {
        $this->checkUuid($id);

        $product = Products::query()->where('id', $id)->notDeleted()->first();
        if (!$product) {
            $this->throwNotFoundImage();
        }
        $product->updateOrFail($request->toArray());

        return $product;
    }

    /**
     * Удаление изображение
     *
     * @param int $id
     * @return Images
     */
    public function delete(int $id): Images
    {
        $this->checkUuid($id);

        $image = Images::query()->findOrFail($id);
        $image->deletedAt = time();
        $image->save();

        return $image;
    }

    /**
     * Получение изображения товара (исходника)
     *
     * @param int $id
     * @return Images
     */
    public function get(int $id): Images
    {
        $this->checkUuid($id);

        // заменить число типа на константу
        $image = Images::query()
            ->where('product_id', $id)
            ->where('type_id', ImageType::TYPE_ORIGINAL)
            ->notDeleted()
            ->first();
        if (!$image) {
            $this->throwNotFoundImage();
        }

        return $image;
    }

    /**
     * Обработка изображения заданием
     *
     * @param array<string, mixed> $data
     * @return void
     */
    public function processImage(array $data): void
    {
        // Генерация RequestDTO и вызов ImageProcessorService
        $image = Images::query()
            ->where('productId', $data['productId'])
            ->where('typeId', $data['typeId'])
            ->first();
        if ($image) {
            $this->throwImageExists();
        }
        $imageRequestDto = $this->buildImageRequestDto($data);
        $imageResponseDto = $this->imageProcessorService->processImage($imageRequestDto);
        dd($imageResponseDto);

        // $this->imageProcessorService->processImage();
    }

    /**
     * Возвращает dto изображения
     *
     * @param array<string, mixed> $data
     * @return ImageRequestDTO
     */
    public function buildImageRequestDto(array $data): ImageRequestDTO
    {
        return new ImageRequestDTO(
            name: $data['name'],
            typeId: $data['typeId'],
            productId: $data['productId'],
            images: $data['images'],
            operations: $data['operations']
        );
    }

    /**
     * Изображение существует
     *
     * @return BadRequestException
     */
    public function throwImageExists(): BadRequestException
    {
        throw new BadRequestException('Изображение уже существует', 409);
    }

    /**
     * Изображение отсутствует
     *
     * @return BadRequestException
     */
    public function throwNotFoundImage(): BadRequestException
    {
        throw new BadRequestException('Изображение отсутствует', 404);
    }
}
