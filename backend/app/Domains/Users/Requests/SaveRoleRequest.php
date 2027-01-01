<?php

namespace App\Domains\Users\Requests;

use App\Domains\Users\Support\PermissionGrid;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SaveRoleRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['bail', 'required', 'integer', 'min:1'],
            'modules' => ['bail', 'required', 'array:'.implode(',', PermissionGrid::modules())],
            'modules.*' => ['bail', 'array', 'max:'.count(PermissionGrid::ACTIONS)],
            'modules.*.*' => ['string'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (PermissionGrid::modules() as $module) {
                $problem = $this->problem($module, $this->input("modules.{$module}"));

                if ($problem !== null) {
                    $validator->errors()->add("modules.{$module}", $problem);
                }
            }
        }];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** @return array<string, list<string>> */
    public function modules(): array
    {
        return array_map(array_values(...), $this->validated('modules'));
    }

    private function problem(string $module, mixed $ticked): ?string
    {
        // A page that does not know a new module must not take it away.
        if (! is_array($ticked)) {
            return 'Reload the page: this module is missing.';
        }

        $isTicked = fn (string $action) => in_array($action, $ticked, true);

        if (array_diff($ticked, array_keys(PermissionGrid::actionsOf($module))) !== []) {
            return 'This action does not exist for this module.';
        }

        foreach (PermissionGrid::linked($module) as $group) {
            if (count(array_unique(array_map($isTicked, $group))) > 1) {
                return 'These actions can only be allowed together.';
            }
        }

        return $ticked !== [] && ! $isTicked('view') ? 'Allow View first.' : null;
    }
}
