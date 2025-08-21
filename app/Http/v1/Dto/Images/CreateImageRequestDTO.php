<?php

namespace App\Http\v1\Dto\Images;

use Illuminate\Http\UploadedFile;

/**
 * DTO для изображений
 *
 * @property string $name
 * @property int $typeId
 * @property string $productId
 * @property array<int, UploadedFile|string> $images
 */
final class CreateImageRequestDTO extends ImageRequestDTO {}
