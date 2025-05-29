<?php

namespace App\Http\v1\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс для вывода ответа по одной карте
 * @property string card_number
 * @property int partner_id
 * @property int typeId
 * @property bool is_used
 * @property int deleted
 * @property string created_at
 * @property string updated_at
 */
class OneResource extends JsonResource
{
    public function toArray(Request $request)
    {
        return parent::toArray($request);
    }
}
