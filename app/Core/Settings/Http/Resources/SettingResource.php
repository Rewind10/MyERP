<?php

namespace App\Core\Settings\Http\Resources;

use App\Core\Settings\Data\SettingData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un'impostazione nelle risposte delle API.
 *
 * @property SettingData $resource
 */
class SettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $setting = $this->resource;

        return [
            'key' => $setting->key,
            'group' => $setting->group,
            'type' => $setting->type,
            'value' => $setting->value,
            'default' => $setting->default,
            'min' => $setting->min,
            'max' => $setting->max,
            'customized' => $setting->customized,
            'updated_at' => $setting->updatedAt?->toIso8601String(),
            'updated_by' => $setting->updatedById !== null
                ? ['id' => $setting->updatedById, 'name' => $setting->updatedByName]
                : null,
        ];
    }
}
