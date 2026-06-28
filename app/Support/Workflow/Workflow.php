<?php

namespace App\Support\Workflow;

use Illuminate\Database\Eloquent\Model;

class Workflow
{
    public static function allows(string $workflow, Model $record, string $action, array $activeOverlays = []): bool
    {
        return in_array($action, static::actions($workflow, $record, $activeOverlays), true);
    }

    public static function actions(string $workflow, Model $record, array $activeOverlays = []): array
    {
        $definition = config('workflows.' . $workflow, []);
        $statusField = $definition['status_field'] ?? 'status';
        $status = (string) ($record->{$statusField} ?? '');
        $actions = $definition['statuses'][$status]['actions'] ?? [];

        foreach ($activeOverlays as $overlayName) {
            $overlay = $definition['overlays'][$overlayName] ?? null;

            if ($overlay === null) {
                continue;
            }

            $hide = $overlay['hide'] ?? [];
            $actions = array_values(array_diff($actions, $hide));
            $actions = array_values(array_unique([
                ...$actions,
                ...($overlay['actions'] ?? []),
            ]));
        }

        return $actions;
    }
}
