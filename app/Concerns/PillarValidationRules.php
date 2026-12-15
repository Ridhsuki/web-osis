<?php

namespace App\Concerns;

use App\Enums\MediaDirectory;
use App\Models\Member;
use App\Models\Pillar;
use App\Rules\ImageUploadRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Exists;

trait PillarValidationRules
{
    /**
     * Normalize pillar text inputs before validation.
     *
     * @return array<string, mixed>
     */
    protected function normalizedPillarInputs(): array
    {
        $updates = [];

        foreach (['title', 'description', 'sort_order'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        return $updates;
    }

    /**
     * Get the validation rules used to validate pillar create and update requests.
     *
     * The icon is optional, and it can only come from a validated upload or a
     * server-resolved member photo selection, never from a client path string.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|Exists|string>>
     */
    protected function pillarRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:'.Pillar::MAX_TITLE_LENGTH],
            'description' => ['required', 'string', 'max:'.Pillar::MAX_DESCRIPTION_LENGTH],
            'sort_order' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'avatar_path' => ImageUploadRules::optional(),
            'source_member_id' => ['nullable', 'integer', Rule::exists(Member::class, 'id')],
        ];
    }

    /**
     * Reject conflicting or unusable icon sources after the standard rules run.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasUpload = $this->file('avatar_path') instanceof UploadedFile;
            $memberId = $this->input('source_member_id');
            $hasMemberSelection = is_string($memberId) || is_int($memberId)
                ? (string) $memberId !== ''
                : false;

            if ($hasUpload && $hasMemberSelection) {
                $validator->errors()->add(
                    'source_member_id',
                    'Pilih salah satu sumber ikon: unggah gambar baru atau foto anggota, tidak keduanya.',
                );

                return;
            }

            if (! $hasMemberSelection
                || $validator->errors()->has('source_member_id')
                || ! is_numeric((string) $memberId)) {
                return;
            }

            $member = Member::query()->find((int) $memberId);
            $photoPath = $member?->photo_path;
            $managedPath = MediaDirectory::normalizeManagedPath(is_string($photoPath) ? $photoPath : null);

            if ($managedPath === null
                || ! str_starts_with($managedPath, MediaDirectory::Members->directory().'/')
                || ! Storage::disk('public')->exists($managedPath)) {
                $validator->errors()->add(
                    'source_member_id',
                    'Anggota yang dipilih belum memiliki foto yang dapat digunakan.',
                );
            }
        });
    }

    /**
     * Get the Indonesian validation attribute labels for pillar fields.
     *
     * @return array<string, string>
     */
    protected function pillarAttributes(): array
    {
        return [
            'title' => 'judul pilar',
            'description' => 'deskripsi pilar',
            'sort_order' => 'urutan pilar',
            'avatar_path' => 'ikon pilar',
            'source_member_id' => 'foto anggota',
        ];
    }
}
