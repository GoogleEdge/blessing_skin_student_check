<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class VerificationController extends Controller
{
    public function submit(Request $request)
    {
        $result = StudentIdentity::validate([
            'real_name' => $request->input('real_name'),
            'class_code' => $request->input('class_code'),
            'seat_number' => $request->input('seat_number'),
        ]);

        if ($result['error'] !== null) {
            return back()
                ->withInput()
                ->with(
                    'student_check_error',
                    trans('GoogleEdge\\StudentCheck::messages.'.$result['error'])
                );
        }

        $user = auth()->user();
        $verification = StudentVerification::where('user_id', $user->uid)->first();

        if ($verification && $verification->status === StudentVerification::STATUS_APPROVED) {
            return redirect()->route('user.home');
        }

        if ($verification && $verification->status === StudentVerification::STATUS_PENDING) {
            return redirect()
                ->route('user.home')
                ->with(
                    'student_check_notice',
                    trans('GoogleEdge\\StudentCheck::messages.pending')
                );
        }

        StudentVerification::submitPending((int) $user->uid, $result['data']);

        return redirect()->route('user.home');
    }

    public function index(Request $request)
    {
        $allowedStatuses = [
            StudentVerification::STATUS_PENDING,
            StudentVerification::STATUS_APPROVED,
            StudentVerification::STATUS_REJECTED,
        ];
        $status = $request->query('status', StudentVerification::STATUS_PENDING);
        if (!in_array($status, $allowedStatuses, true)) {
            $status = StudentVerification::STATUS_PENDING;
        }

        $verifications = StudentVerification::with('user')
            ->where('status', $status)
            ->orderByDesc('submitted_at')
            ->paginate(20)
            ->appends(['status' => $status]);

        $editVerificationId = (int) $request->session()->get(
            'student_check_admin_edit_id',
            0
        );
        $editVerification = $editVerificationId > 0
            ? StudentVerification::find($editVerificationId)
            : null;

        return view('GoogleEdge\\StudentCheck::admin', [
            'verifications' => $verifications,
            'status' => $status,
            'edit_verification_id' => $editVerificationId,
            'edit_values' => [
                'real_name' => $editVerification
                    ? old('real_name', $editVerification->real_name)
                    : null,
                'class_code' => $editVerification
                    ? old('class_code', $editVerification->class_code)
                    : null,
                'seat_number' => $editVerification
                    ? old('seat_number', $editVerification->seat_number)
                    : null,
            ],
            'empty' => $verifications->isEmpty(),
            'status_labels' => [
                StudentVerification::STATUS_PENDING => trans('GoogleEdge\\StudentCheck::admin.pending'),
                StudentVerification::STATUS_APPROVED => trans('GoogleEdge\\StudentCheck::admin.approved'),
                StudentVerification::STATUS_REJECTED => trans('GoogleEdge\\StudentCheck::admin.rejected'),
            ],
        ]);
    }

    public function approve(StudentVerification $verification)
    {
        if (!$verification->isPending()) {
            return back()->with(
                'student_check_admin_error',
                trans('GoogleEdge\\StudentCheck::admin.already_reviewed')
            );
        }

        $verification->status = StudentVerification::STATUS_APPROVED;
        $verification->review_note = null;
        $verification->reviewed_at = Carbon::now();
        $verification->save();

        return back()->with(
            'student_check_admin_success',
            trans('GoogleEdge\\StudentCheck::admin.approve_success')
        );
    }

    public function reject(Request $request, StudentVerification $verification)
    {
        $rawNote = $request->input('note');
        if ($rawNote !== null && !is_string($rawNote)) {
            return back()->with(
                'student_check_admin_error',
                trans('GoogleEdge\\StudentCheck::admin.invalid_note')
            );
        }

        $note = StudentIdentity::normalize($rawNote) ?? '';
        if (mb_strlen($note, 'UTF-8') > 255) {
            return back()->with(
                'student_check_admin_error',
                trans('GoogleEdge\\StudentCheck::admin.invalid_note')
            );
        }

        if (!$verification->isPending()) {
            return back()->with(
                'student_check_admin_error',
                trans('GoogleEdge\\StudentCheck::admin.already_reviewed')
            );
        }

        $verification->status = StudentVerification::STATUS_REJECTED;
        $verification->review_note = $note !== '' ? $note : null;
        $verification->reviewed_at = Carbon::now();
        $verification->save();

        return back()->with(
            'student_check_admin_success',
            trans('GoogleEdge\\StudentCheck::admin.reject_success')
        );
    }

    public function updateApproved(Request $request, StudentVerification $verification)
    {
        if ($verification->status !== StudentVerification::STATUS_APPROVED) {
            return back()->with(
                'student_check_admin_error',
                trans('GoogleEdge\\StudentCheck::admin.only_approved')
            );
        }

        $result = StudentIdentity::validate([
            'real_name' => $request->input('real_name'),
            'class_code' => $request->input('class_code'),
            'seat_number' => $request->input('seat_number'),
        ]);

        if ($result['error'] !== null) {
            return back()
                ->withInput()
                ->with('student_check_admin_edit_id', $verification->id)
                ->with(
                    'student_check_admin_error',
                    trans('GoogleEdge\\StudentCheck::messages.'.$result['error'])
                );
        }

        $verification->real_name = $result['data']['real_name'];
        $verification->class_code = $result['data']['class_code'];
        $verification->seat_number = $result['data']['seat_number'];
        $verification->save();

        return back()->with(
            'student_check_admin_success',
            trans('GoogleEdge\\StudentCheck::admin.update_success')
        );
    }
}
