<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectPhase;
use Illuminate\Http\Request;

class ProjectPhaseController extends Controller
{
    private function authorizeAccess($project)
    {
        $user = auth()->user();
        if ($project->responsible_user_id !== $user->id) {
            abort(403, 'غير مسموح لك بتعديل مراحل هذا المشروع');
        }
    }

    public function index($projectId)
    {
        $project = Project::findOrFail($projectId);
        return response()->json($project->phases()->orderBy('sort_order')->get());
    }

    public function store(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);
        $this->authorizeAccess($project);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'sometimes|in:pending,in_progress,completed',
        ]);

        $maxOrder = $project->phases()->max('sort_order') ?? -1;

        $phase = $project->phases()->create($request->all() + [
            'sort_order' => $maxOrder + 1,
        ]);

        return response()->json($phase, 201);
    }

    public function show($projectId, $phaseId)
    {
        $phase = ProjectPhase::where('project_id', $projectId)->findOrFail($phaseId);
        return response()->json($phase);
    }

    public function update(Request $request, $projectId, $phaseId)
    {
        $project = Project::findOrFail($projectId);
        $this->authorizeAccess($project);

        $phase = ProjectPhase::where('project_id', $projectId)->findOrFail($phaseId);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'status' => 'sometimes|in:pending,in_progress,completed',
            'sort_order' => 'sometimes|integer|min:0',
        ]);

        $phase->update($request->only([
            'name',
            'description',
            'start_date',
            'end_date',
            'status',
            'sort_order',
        ]));

        return response()->json($phase);
    }

    public function destroy($projectId, $phaseId)
    {
        $project = Project::findOrFail($projectId);
        $this->authorizeAccess($project);

        $phase = ProjectPhase::where('project_id', $projectId)->findOrFail($phaseId);
        $phase->delete();
        return response()->json(['message' => 'تم حذف المرحلة']);
    }

    public function updateStatus(Request $request, $projectId, $phaseId)
    {
        $project = Project::findOrFail($projectId);
        $this->authorizeAccess($project);

        $phase = ProjectPhase::where('project_id', $projectId)->findOrFail($phaseId);

        $request->validate([
            'status' => 'required|in:pending,in_progress,completed',
        ]);

        $phase->status = $request->status;
        $phase->save();

        return response()->json($phase);
    }

    public function reorder(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);
        $this->authorizeAccess($project);

        $request->validate([
            'phases' => 'required|array',
            'phases.*.id' => 'required|integer|exists:project_phases,id',
            'phases.*.sort_order' => 'required|integer|min:0',
        ]);

        foreach ($request->phases as $item) {
            ProjectPhase::where('project_id', $projectId)
                ->where('id', $item['id'])
                ->update(['sort_order' => $item['sort_order']]);
        }

        return response()->json(['message' => 'تم إعادة الترتيب']);
    }
}
