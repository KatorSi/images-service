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
    #[OA\Property(
        property: 'productId',
        description: 'Идентификатор товара',
        type: 'uuid',
        example: '0197c49b-4a17-73bd-93a7-ed8dfddbee01'
    )]
    #[OA\Property(
        property: 'typeId',
        description: 'Тип изображений',
        type: 'int',
        example: 3
    )]
    #[OA\Property(
        property: 'images',
        description: 'Массив изображений',
        type: 'array',
        items: new OA\Items(
            oneOf: [
                new OA\Schema(
                    description: 'base64-строка',
                    type: 'string',
                    format: 'byte',
                ),
                new OA\Schema(
                    description: 'Файл отправленный через form-data',
                    type: 'string',
                    format: 'binary'
                ),
            ]
        )
    )]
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
        $isMainType = $this->isMainType();

        $imageTable = app(Images::class)->getTable();

        return [
            'productId' => [
                'required',
                'uuid',
                Rule::unique(Images::class, 'product_id')
                    ->where('typeId', $this->typeId)
                    ->when(!$isMainType, static fn ($rule) => $rule->ignore(null)),
            ],
            'typeId' => ['required', 'integer', Rule::in(ImageType::getValues())],
            'images' => [
                'required',
                'array',
                'min:1',
                Rule::when($isMainType, ['max:1']),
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

    /**
     * Определяет, является переданный тип главным
     *
     * @return bool
     */
    protected function isMainType(): bool
    {
        return (int) $this->typeId === ImageType::TYPE_MAIN->value;
    }
}
