<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\RuleDefinition;
use App\Platform\PlatformAdminGate;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Rules\RuleBindingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use JsonException;

class PlatformRuleController extends Controller
{
    public function __construct(
        private readonly RuleBindingService $bindings,
        private readonly BusinessRuleEngine $rules,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $definitions = RuleDefinition::query()
            ->with('group')
            ->orderBy('key')
            ->get()
            ->map(function (RuleDefinition $def) {
                $effective = $this->rules->effectiveValue($def->key, new EvaluationContext);

                return [
                    'id' => $def->id,
                    'key' => $def->key,
                    'group' => $def->group?->key ?? $def->group?->name,
                    'value_type' => $def->value_type?->value,
                    'default_value' => $def->default_value,
                    'effective_value' => $effective,
                    'is_hard_constraint' => $def->is_hard_constraint,
                    'allows_shop_override' => $def->allows_shop_override,
                    'description' => $def->description,
                ];
            })
            ->values();

        return Inertia::render('Platform/Rules/Index', [
            'definitions' => $definitions,
            'status' => session('status'),
        ]);
    }

    public function bindPlatform(Request $request): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $ruleKey = (string) $request->input('rule_key');
        $raw = $request->input('value');

        $definition = RuleDefinition::query()->where('key', $ruleKey)->firstOrFail();
        $value = $this->decodeValue($raw, $definition);

        $this->bindings->bindPlatform($ruleKey, $value);

        return redirect()
            ->route('platform.rules.index')
            ->with('status', "Platform binding saved for {$ruleKey}.");
    }

    private function decodeValue(mixed $raw, RuleDefinition $definition): mixed
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return $definition->default_value;
            }
            try {
                return json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return $trimmed;
            }
        }

        return $raw;
    }
}
