<?php

namespace App\Http\v1\Requests\Images;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Rules\MixedImage;
use App\Models\Images;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use OpenApi\Attributes as OA;

/**
 * Запрос на создание(загрузку) нового изображения
 *
 * @property string $productId
 * @property int $typeId
 * @property array<int, UploadedFile|string> $images
 */
#[OA\Schema(
    title: 'CreateImagesRequest',
    required: [
        'productId',
        'typeId',
        'images',
    ],
    xml: new OA\Xml(name: 'CreateImagesRequest')
)]
class CreateImagesRequest extends ImagesRequest
{
    /**
     * Дополнительная валидация после обработки основных правил
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (!empty($validator->errors()->isNotEmpty())) {
                    throw new BadRequestException($validator->errors()->first());
                }
            },
        ];
    }

    /**
     * Список правил валидации для запроса.
     *
     * @return array
     */
    public function rules(): array
    {
        $typeId = $this->typeId;
        $imageTable = app(Images::class)->getTable();

        return [
            'productId' => [
                'required',
                'uuid',
                Rule::when($typeId == ImageType::TYPE_MAIN->code(), [
                    Rule::unique($imageTable, 'product_id')
                        ->where(static function ($query) use ($typeId) {
                            $query->where('type_id', $typeId);
                        }),
                ]),
            ],
            'typeId' => 'required|int',
            'images' => [
                'required',
                'array',
                'min:1',
                Rule::when($typeId == ImageType::TYPE_MAIN->code(), ['max:1']),
            ],
            'images.*' => [
                'required',
                new MixedImage(
                    ImageMimes::getAllMimes(),
                    config('MAX_IMAGE_SIZE', $this->maxSizeKb),
                ),
            ],
        ];
    }
}
