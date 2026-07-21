<?php

namespace App\Templates;

/**
 * Single reusable appearance renderer contract for all templates.
 */
interface TemplateAppearanceContract
{
    public function appearanceConfiguration(): TemplateConfiguration;

    /**
     * @return array<string, mixed>
     */
    public function toRendererProps(): array;
}
