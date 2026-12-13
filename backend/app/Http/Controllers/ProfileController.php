<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\EmailVerificationNotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(
        private readonly EmailVerificationNotificationService $emailVerificationNotifications,
    ) {}

    public function show()
    {
        return response()->json([
            'data' => request()->user()->toProfileArray(),
        ]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $data = [
            'name' => $validated['full_name'],
            'phone' => $validated['whatsapp'],
            'job' => $validated['pekerjaan'],
            'address' => $validated['address'],
            'profile_completed' => true,
        ];

        if (array_key_exists('gender', $validated)) {
            $data['gender'] = $validated['gender'] ?: null;
        }

        $emailChanged = false;
        if (array_key_exists('email', $validated)) {
            $normalizedEmail = strtolower(trim((string) $validated['email']));
            if ($normalizedEmail !== strtolower((string) $user->email)) {
                $data['email'] = $normalizedEmail;
                $emailChanged = true;
            }
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $data['profile_photo'] = $request->file('profile_photo')->store('profile_photos', 'public');
        }

        $user->fill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        $verificationEmailSent = false;
        if ($emailChanged) {
            try {
                $this->emailVerificationNotifications->send($user, 'profile-email-update');
                $verificationEmailSent = true;
            } catch (Throwable $exception) {
                Log::warning('Profile email updated but verification email could not be sent', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'exception_class' => $exception::class,
                ]);
            }
        }

        $message = $emailChanged
            ? ($verificationEmailSent
                ? 'Profil dan email berhasil diperbarui. Tautan verifikasi baru telah dikirim ke email Anda.'
                : 'Profil dan email berhasil diperbarui. Silakan kirim ulang tautan verifikasi dari halaman profil.')
            : 'Profil berhasil diperbarui';

        return response()->json([
            'message' => $message,
            'email_changed' => $emailChanged,
            'verification_email_sent' => $verificationEmailSent,
            'data' => $user->fresh()->toProfileArray(),
        ]);
    }
}
