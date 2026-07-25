<?php

namespace App\Templates;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Trusted platform-admin template lifecycle. Appearance configuration only.
 */
final class TemplateAdminService
{
    public function __construct(
        private readonly TemplatePreviewImageStorage $previews,
        private readonly BusinessRuleEngine $rules,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function create(User $actor, array $input, ?UploadedFile $preview = null): Template
    {
        $this->authorizeManage($actor);

        $payload = $this->normalizeWritable($input, requireConfig: true);

        return DB::transaction(function () use ($payload, $preview): Template {
            $template = Template::query()->create($payload);

            if ($preview !== null) {
                $path = $this->previews->store($template, $preview);
                $template->preview_image_path = $path;
                $template->save();
            }

            return $template->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function update(User $actor, Template $template, array $input, ?UploadedFile $preview = null): Template
    {
        $this->authorizeManage($actor);

        $payload = $this->normalizeWritable($input, requireConfig: isset($input['configuration']));

        return DB::transaction(function () use ($template, $payload, $preview): Template {
            $locked = Template::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            $previousPreview = $locked->preview_image_path;

            $locked->fill($payload);

            if ($preview !== null) {
                $newPath = $this->previews->store($locked, $preview);
                $locked->preview_image_path = $newPath;
            }

            $locked->save();

            if ($preview !== null && $previousPreview !== null && $previousPreview !== $locked->preview_image_path) {
                $this->previews->deleteIfOwned($locked, $previousPreview);
            }

            return $locked->refresh();
        });
    }

    public function publish(User $actor, Template $template): Template
    {
        $this->authorizeManage($actor);

        if ($template->status === TemplateStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Archived templates cannot be published.',
            ]);
        }

        // Hard rule: templates never unlock capabilities (assert still true).
        if ($this->rules->effectiveValue('template.cannot_unlock_capabilities') !== true) {
            throw new RuntimeException('Templates must not unlock capabilities.');
        }

        if ($this->rules->effectiveValue('templates.grant_capabilities') !== false) {
            throw new RuntimeException('Templates must not grant capabilities.');
        }

        $catalog = $this->rules->effectiveValue('template.catalog', new EvaluationContext);
        if (! is_array($catalog) || ! in_array($template->slug, $catalog, true)) {
            throw ValidationException::withMessages([
                'slug' => 'Template slug is not listed in the platform template catalog rule.',
            ]);
        }

        $template->status = TemplateStatus::Published;
        $template->save();

        return $template->refresh();
    }

    public function hide(User $actor, Template $template): Template
    {
        $this->authorizeManage($actor);

        if ($template->status === TemplateStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Archived templates cannot be hidden.',
            ]);
        }

        $template->status = TemplateStatus::Hidden;
        $template->save();

        return $template->refresh();
    }

    public function archive(User $actor, Template $template): Template
    {
        $this->authorizeManage($actor);

        if ($template->status === TemplateStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Template is already archived.',
            ]);
        }

        $template->status = TemplateStatus::Archived;
        $template->save();

        return $template->refresh();
    }

    private function authorizeManage(User $actor): void
    {
        if (! Gate::forUser($actor)->allows('managePlatformTemplates', Template::class)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeWritable(array $input, bool $requireConfig): array
    {
        $payload = [];

        foreach (['name', 'description', 'version', 'currency'] as $field) {
            if (array_key_exists($field, $input)) {
                $payload[$field] = is_string($input[$field]) ? trim($input[$field]) : $input[$field];
            }
        }

        if (array_key_exists('slug', $input)) {
            $payload['slug'] = Str::slug((string) $input['slug']);
        }

        if (array_key_exists('is_free', $input)) {
            $payload['is_free'] = (bool) $input['is_free'];
        }

        if (array_key_exists('price', $input)) {
            $payload['price'] = $input['price'];
        }

        if (array_key_exists('sort_order', $input)) {
            $payload['sort_order'] = (int) $input['sort_order'];
        }

        if (array_key_exists('status', $input) && is_string($input['status'])) {
            $payload['status'] = TemplateStatus::from($input['status']);
        }

        if ($requireConfig || array_key_exists('configuration', $input)) {
            if (! isset($input['configuration']) || ! is_array($input['configuration'])) {
                throw ValidationException::withMessages([
                    'configuration' => 'Template configuration is required.',
                ]);
            }
            $payload['configuration'] = TemplateConfiguration::validateAndNormalize($input['configuration']);
        }

        if (isset($payload['name']) && $payload['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Template name is required.']);
        }

        return $payload;
    }
}
