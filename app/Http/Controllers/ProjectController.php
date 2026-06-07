<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectNotificationService;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Project::with(['creator', 'responsibleUser', 'ministerNotes', 'phases']);

        // Only the minister sees all projects; everyone else sees only their own
        if ($user->role !== 'minister') {
            $query->where('responsible_user_id', $user->id);
        } elseif ($request->has('responsible_user_id')) {
            $query->where('responsible_user_id', $request->responsible_user_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $projects = $query->get();

        return response()->json($projects);
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'coordinator_name' => 'required|string',
            'project_name' => 'required|string',
            'supporting_institution' => 'required|string',
            'project_launch_date' => 'required|date',
            'project_receipt_date' => 'required|date|after_or_equal:project_launch_date',
            'project_output' => 'required|string',
            'project_file' => 'nullable|string',
        ]);

        $lastNumber = Project::max('project_number') ?? 0;
        $projectNumber = $lastNumber + 1;

        $project = Project::create($request->all() + [
            'created_by' => $user->id,
            'responsible_user_id' => $request->responsible_user_id ?? $user->id,
            'project_number' => $projectNumber,
        ]);

        return response()->json($project->load(['creator', 'responsibleUser', 'phases']), 201);
    }

    public function show($id)
    {
        $project = Project::with(['creator', 'responsibleUser', 'ministerNotes', 'phases'])->findOrFail($id);

        return response()->json($project);
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $project = Project::findOrFail($id);

        if ($user->role === 'minister') {
            $request->validate([
                'status' => 'required|in:approved,rejected,pending,changes_requested,resubmitted',
            ]);
            $previousStatus = $project->status;
            $project->status = $request->status;
            if (in_array($request->status, ['approved', 'rejected'], true)) {
                $project->resubmitted_at = null;
            }
            $project->save();

            if (
                in_array($request->status, ['approved', 'rejected'], true)
                && $previousStatus !== $request->status
            ) {
                ProjectNotificationService::notifyStakeholdersProjectDecision($project, $request->status);
            }

            return response()->json($project);
        }

        if (in_array($user->role, ['clerk', 'admin'])) {
            $request->validate([
                'coordinator_name' => 'sometimes|string',
                'project_name' => 'sometimes|string',
                'supporting_institution' => 'sometimes|string',
                'project_launch_date' => 'sometimes|date',
                'project_receipt_date' => 'sometimes|date|after_or_equal:project_launch_date',
                'project_output' => 'sometimes|string',
                'project_file' => 'nullable|string',
            ]);

            $project->update($request->only([
                'coordinator_name',
                'project_name',
                'supporting_institution',
                'project_launch_date',
                'project_receipt_date',
                'project_output',
                'project_file',
            ]));

            if ($request->has('responsible_user_id')) {
                $project->responsible_user_id = $request->responsible_user_id;
                $project->save();
            }

            return response()->json($project);
        }

        return response()->json(['message' => 'غير مسموح'], 403);
    }

    public function submitForReview(Request $request, $id)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['clerk', 'admin'])) {
            return response()->json(['message' => 'غير مسموح'], 403);
        }

        $project = Project::findOrFail($id);

        if ($project->status !== 'changes_requested') {
            return response()->json([
                'message' => 'يمكن الإرسال للمراجعة فقط عندما تكون حالة المشروع «يحتاج تعديل»',
            ], 422);
        }

        $request->validate([
            'clerk_response' => 'nullable|string|max:2000',
        ]);

        $project->update([
            'status' => 'resubmitted',
            'resubmitted_at' => now(),
            'clerk_response' => $request->clerk_response,
        ]);

        ProjectNotificationService::notifyMinistersProjectResubmitted($project);

        return response()->json($project->load(['creator', 'responsibleUser', 'ministerNotes', 'phases']));
    }

    public function destroy($id)
    {
        if (!in_array(auth()->user()->role, ['clerk', 'admin'])) {
            return response()->json(['message' => 'غير مسموح'], 403);
        }
        $project = Project::findOrFail($id);
        $project->delete();

        return response()->json(['message' => 'تم الحذف']);
    }
}
