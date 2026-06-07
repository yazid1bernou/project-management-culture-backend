<?php

namespace App\Http\Controllers;

use App\Models\MinisterNote;
use App\Models\Project;
use App\Services\ProjectNotificationService;
use Illuminate\Http\Request;

class MinisterNoteController extends Controller
{
    // إضافة ملاحظة (للوزيرة فقط)
    public function store(Request $request, $projectId)
    {
        $user = auth()->user();
        if ($user->role !== 'minister') {
            return response()->json(['message' => 'غير مسموح'], 403);
        }

        $request->validate([
            'note_text' => 'required|string',
            'note_type' => 'required|in:comment,change_request,approval',
        ]);

        $note = MinisterNote::create([
            'project_id' => $projectId,
            'minister_id' => $user->id,
            'note_text' => $request->note_text,
            'note_type' => $request->note_type,
        ]);

        // تحديث حالة المشروع
        $project = Project::findOrFail($projectId);
        if ($request->note_type == 'change_request') {
            $project->status = 'changes_requested';
            $project->resubmitted_at = null;
            $project->clerk_response = null;
            ProjectNotificationService::notifyClerkChangesRequested($project);
        } elseif ($request->note_type == 'approval') {
            $project->status = 'approved';
            $project->resubmitted_at = null;
        }
        $project->save();

        if ($request->note_type === 'approval') {
            ProjectNotificationService::notifyStakeholdersProjectDecision($project, 'approved');
        }

        return response()->json($note, 201);
    }

    // عرض ملاحظات المشروع (لجميع الأدوار المعنية بالمشاريع)
    public function show($projectId)
    {
        $user = auth()->user();
        $allowedRoles = ['minister', 'chief_of_staff', 'advisor', 'admin', 'clerk'];
        if (!in_array($user->role, $allowedRoles)) {
            return response()->json(['message' => 'غير مسموح'], 403);
        }

        $notes = MinisterNote::where('project_id', $projectId)
            ->with('minister')
            ->get();

        return response()->json($notes);
    }

        // ملاحظة الوزيرة على المشروع (قراءة للجميع، تعديل للوزيرة فقط)
        public function getUniqueNote($projectId)
        {
            $user = auth()->user();
            $allowedRoles = ['minister', 'chief_of_staff', 'advisor', 'admin', 'clerk'];
            if (!in_array($user->role, $allowedRoles)) {
                return response()->json(['message' => 'غير مسموح'], 403);
            }

            $query = MinisterNote::where('project_id', $projectId);

            if ($user->role === 'minister') {
                $query->where('minister_id', $user->id);
            }

            $note = $query->latest('updated_at')->first();

            return response()->json($note);
        }

        // Créer ou mettre à jour (une seule note)
        public function storeOrUpdate(Request $request, $projectId)
        {
            $user = auth()->user();
            if ($user->role !== 'minister') abort(403);

            $note = MinisterNote::updateOrCreate(
                [
                    'project_id' => $projectId,
                    'minister_id' => $user->id,
                ],
                [
                    'note_text' => $request->note_text,
                    'note_type' => $request->note_type ?? 'comment',
                ]
            );

            // تحديث حالة المشروع إلى "يحتاج تعديل" عند إضافة ملاحظة
            $project = Project::findOrFail($projectId);
            $project->status = 'changes_requested';
            $project->resubmitted_at = null;
            $project->clerk_response = null;
            $project->save();

            ProjectNotificationService::notifyClerkChangesRequested($project);

            return response()->json($note);
        }

        // Supprimer l'unique note
        public function deleteNote($projectId)
        {
            $user = auth()->user();
            if ($user->role !== 'minister') abort(403);

            MinisterNote::where('project_id', $projectId)
                ->where('minister_id', $user->id)
                ->delete();
            return response()->json(['message' => 'Note supprimée']);
        }
}
