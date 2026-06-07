<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Project;
use App\Models\User;

class ProjectNotificationService
{
    public static function notifyMinistersProjectResubmitted(Project $project): void
    {
        $ministers = User::where('role', 'minister')->get();

        foreach ($ministers as $minister) {
            Notification::create([
                'user_id' => $minister->id,
                'project_id' => $project->id,
                'type' => 'project_resubmitted',
                'title' => 'مشروع بانتظار مراجعتك',
                'message' => "أرسل المكلف التعديلات على المشروع رقم {$project->project_number} («{$project->project_name}») للمراجعة.",
            ]);
        }
    }

    public static function notifyClerkChangesRequested(Project $project): void
    {
        if (!$project->created_by) {
            return;
        }

        Notification::create([
            'user_id' => $project->created_by,
            'project_id' => $project->id,
            'type' => 'changes_requested',
            'title' => 'طلب تعديل على مشروعك',
            'message' => "وضعت الوزيرة ملاحظة على المشروع رقم {$project->project_number}. يرجى مراجعة الملاحظة وتنفيذ التعديلات ثم الإرسال للمراجعة.",
        ]);
    }

    /**
     * إشعار المكلف ورئيسة الديوان والمستشار عند موافقة أو رفض الوزيرة.
     */
    public static function notifyStakeholdersProjectDecision(Project $project, string $decision): void
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return;
        }

        $isApproved = $decision === 'approved';
        $type = $isApproved ? 'project_approved' : 'project_rejected';
        $title = $isApproved ? 'تم قبول مشروع' : 'تم رفض مشروع';
        $message = $isApproved
            ? "وافقت الوزيرة على المشروع رقم {$project->project_number} («{$project->project_name}»)."
            : "رفضت الوزيرة المشروع رقم {$project->project_number} («{$project->project_name}»).";

        $recipientIds = collect();

        if ($project->created_by) {
            $recipientIds->push($project->created_by);
        }

        $recipientIds = $recipientIds->merge(
            User::whereIn('role', ['chief_of_staff', 'advisor'])->pluck('id')
        )->unique();

        foreach ($recipientIds as $userId) {
            Notification::create([
                'user_id' => $userId,
                'project_id' => $project->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ]);
        }
    }
}
