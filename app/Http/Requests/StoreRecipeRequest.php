<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecipeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'intro' => ['required', 'string', 'max:1000'],
            'category' => ['required', 'string', 'max:100'],
            'cut_group' => ['required', 'in:cubes,slices,sticks,grater'],
            'cut' => ['required', 'string', 'max:100'],
            'short_cut' => ['required', 'string', 'max:100'],
            'time' => ['required', 'string', 'max:100'],
            'image' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'ingredients' => ['required', 'array', 'min:1', 'max:50'],
            'ingredients.*.name' => ['required', 'string', 'max:255'],
            'ingredients.*.quantity' => ['required', 'string', 'max:100'],
            'steps' => ['required', 'array', 'min:1', 'max:50'],
            'steps.*.title' => ['required', 'string', 'max:255'],
            'steps.*.body' => ['required', 'string', 'max:2000'],
            'steps.*.scale_oil' => ['nullable', 'in:0,1,true,false'],
            'footnote' => ['nullable', 'string', 'max:500'],
            'tip_title' => ['nullable', 'string', 'max:255'],
            'tip' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Укажите название рецепта',
            'intro.required' => 'Укажите описание рецепта',
            'category.required' => 'Укажите категорию',
            'cut_group.required' => 'Выберите группу насадки',
            'cut_group.in' => 'Недопустимая группа насадки',
            'cut.required' => 'Укажите насадку',
            'short_cut.required' => 'Укажите краткое название насадки',
            'time.required' => 'Укажите время приготовления',
            'image.required' => 'Загрузите изображение',
            'image.file' => 'Файл должен быть изображением',
            'image.mimes' => 'Поддерживаются только форматы JPEG, PNG, WebP',
            'image.max' => 'Размер изображения не должен превышать 5 МиБ',
            'ingredients.required' => 'Добавьте хотя бы один ингредиент',
            'ingredients.min' => 'Добавьте хотя бы один ингредиент',
            'ingredients.*.name.required' => 'Укажите название ингредиента',
            'ingredients.*.quantity.required' => 'Укажите количество ингредиента',
            'steps.required' => 'Добавьте хотя бы один шаг',
            'steps.min' => 'Добавьте хотя бы один шаг',
            'steps.*.title.required' => 'Укажите заголовок шага',
            'steps.*.body.required' => 'Укажите описание шага',
        ];
    }
}

