{{-- M3-2 Restock tasks and operator mobile page · Member 3 · Sadat. Replace this stub with the real page (keep the layout, delete the banner). --}}
<x-app-layout title="Task" :crumbs="['Task']">
    <x-ui.page-header eyebrow="M3-2" title="Task" />

    <x-ui.stub-banner feature="M3-2 Task" owner="Member 3 · Sadat" role="Operator" url="/operator/tasks/{task}"
        note="Route operator.tasks.show → App\Modules\Restock\Http\Controllers\OperatorTaskController@show. Requirements: docs/REQUIREMENTS.md, feature M3-2." />
</x-app-layout>
