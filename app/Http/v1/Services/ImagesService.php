<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\DeleteImageRequestDTO;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateAllImageRequestDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Models\Images;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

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
     * @return ImageResponseDTO
     */
    public function create(CreateImagesRequest $request): ImageResponseDTO
    {
        $dtoData = $request->validated();
        $product = Products::query()->findOrFail($dtoData['productId']);
        $dtoData['name'] = $product->name;

        $imageRequestDto = $this->buildImageRequestDto($dtoData, $request->method());

        return $this->imageProcessorService->createImages($imageRequestDto);
    }

    /**
     * Обновление изображения
     *
     * @param string $uuid
     * @param UpdateImageByIdRequest $request
     * @return ImageResponseDTO
     */
    public function update(string $uuid, UpdateImageByIdRequest $request): ImageResponseDTO
    {
        $this->checkUuid($uuid);

        $image = Images::query()->findOrFail($uuid);
        if (!$image) {
            $this->throwNotFoundImage();
        }

        $dtoData = $request->validated();
        $dtoData['typeId'] = $image->typeId;
        $dtoData['name'] = $image->product()->first()->name;
        $dtoData['productId'] = $image->productId;
        $dtoData['imageId'] = $image->uuid;

        /** @var UpdateImageRequestDTO $imageRequestDto */
        $imageRequestDto = $this->buildImageRequestDto($dtoData, $request->method());

        return $this->imageProcessorService->updateImage($imageRequestDto);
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
     * Возвращает dto изображения
     *
     * @param array<string, mixed> $data
     * @param string $method
     * @return ImageRequestDTO
     */
    public function buildImageRequestDto(array $data, string $method): ImageRequestDTO
    {
        return match ($method) {
            'POST' => new CreateImageRequestDTO(
                name: $data['name'],
                productId: $data['productId'],
                typeId: $data['typeId'],
                images: $data['images'],
            ),
            'PATCH', 'PUT' => new UpdateImageRequestDTO(
                name: $data['name'],
                productId: $data['productId'],
                typeId: $data['typeId'],
                images: $data['images'],
                imageId: $data['imageId'] ?? null,
            ),
            'DELETE' => new DeleteImageRequestDTO(
                name: $data['name'],
                productId: $data['productId'],
                typeId: $data['typeId'],
                images: [],
                imageId: $data['imageId'] ?? null
            ),
        };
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
