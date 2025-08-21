<?php

namespace App\Http\v1\Requests\Images;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Rules\MixedImage;
use App\Models\Images;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/**
 * Базовый запрос к методам изображений
 *
 * @property string $productId
 * @property int $typeId
 * @property array<int, UploadedFile|string> $images
 */
class ImagesRequest extends FormRequest
{
    #[OA\Parameter(
        parameter: 'ImageUuid',
        name: 'uuid',
        description: 'Идентификатор изображения',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Parameter(
        parameter: 'ProductUuid',
        name: 'productId',
        description: 'Идентификатор товара',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Parameter(
        parameter: 'TypeId',
        name: 'typeId',
        description: 'Тип изображений',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'int')
    )]
    #[OA\Parameter(
        parameter: 'ChainUuid',
        name: 'chainUuid',
        description: 'Идентификатор цепочки заданий',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    private int $maxSizeKb = 5120;

    /**
     * Определяет, авторизован ли пользователь для выполнения этого запроса.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @var bool */
    public $stopOnFirstFailure = true;

    /**
     * Определяет, является переданный тип главным
     *
     * @return bool
     */
    protected function isMainType(): bool
    {
        return (int) $this->typeId === ImageType::TYPE_MAIN->value;
    }

    protected function prepareForValidation(): void
    {
        if ($this->hasFile('images')) {
            $this->merge(['images' => $this->file('images')]);
        }
    }

    /**
     * Список правил для валидации запроса
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'typeId' => ['integer', Rule::in(ImageType::getDownloadableValues())],
            'productId' => [
                'uuid',
            ],
            'images' => [
                'array',
            ],
            'images.*' => [
                new MixedImage(
                    ImageMimes::getAllMimes(),
                    config('MAX_IMAGE_SIZE', $this->maxSizeKb),
                ),
            ],
        ];

        if ($this->isMainType()) {
            $rules['productId'][] = Rule::unique(Images::class, 'product_id')
                ->where('type_id', $this->typeId);

            $rules['images'][] = 'max:1';
        } else {
            $rules['images'][] = 'max:10';
        }

        return $rules;
    }

    /**
     * Получает кастомные сообщения об ошибках для правил валидации.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'productId.unique' => 'У данного товара уже есть главное изображение',
        ];
    }
}
