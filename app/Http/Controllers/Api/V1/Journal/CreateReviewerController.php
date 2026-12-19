<?php

namespace App\Http\Controllers\Api\V1\Journal;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Journal\JournalSubmissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CreateReviewerController extends Controller
{
    public function __invoke(Request $request, JournalSubmissionService $submissions): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'submission_id' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', 'string', 'in:low,normal,high'],
            'due_at' => ['nullable', 'date'],
        ]);

        $reviewerRole = Role::query()->where('slug', 'reviewer')->first();
        if (! $reviewerRole) {
            return response()->json(['message' => 'Reviewer role not found'], 422);
        }

        $email = strtolower(trim($data['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $temporaryPassword = null;
        $created = false;

        if ($user === null) {
            $temporaryPassword = 'TempPass#'.random_int(10000, 99999);
            $name = trim((string) ($data['name'] ?? ''));
            $user = User::query()->create([
                'name' => $name !== '' ? $name : $this->nameFromEmail($email),
                'email' => $email,
                'password' => $temporaryPassword,
                'status' => UserStatus::Active,
                'has_changed_password' => false,
            ]);
            $created = true;
        }

        if (! $user->hasRole('reviewer')) {
            $user->assignRole($reviewerRole);
            $user = $user->fresh();
        }

        try {
            $manuscriptId = $submissions->assignReviewer(
                assignedBy: $request->user(),
                submissionIdentifier: $data['submission_id'],
                reviewerUuid: (string) $user->uuid,
                priority: $data['priority'] ?? 'normal',
                dueAt: isset($data['due_at']) ? (string) $data['due_at'] : null,
                temporaryPassword: $temporaryPassword,
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Invitation emailed to {$user->email} for manuscript {$manuscriptId}.",
            'reviewer_id' => (string) $user->uuid,
            'manuscript_id' => $manuscriptId,
            'temporary_password' => $temporaryPassword,
        ], $created ? 201 : 200);
    }

    private function nameFromEmail(string $email): string
    {
        $local = strstr($email, '@', true) ?: '';
        $local = str_replace(['.', '_', '-', '+'], ' ', $local);
        $name = trim((string) preg_replace('/\s+/', ' ', $local));

        return $name !== '' ? ucwords($name) : 'Reviewer';
    }
}
