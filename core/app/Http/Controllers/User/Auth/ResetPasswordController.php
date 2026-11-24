<?php

namespace App\Http\Controllers\User\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordReset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    public function showResetForm(Request $request, $token = null)
    {
        $email = session('fpass_email') ?: session('pass_res_mail');
        $token = $token ?: session('token');

        if (!$email || !$this->validResetToken((string) $token, (string) $email)) {
            $notify[] = ['error', 'Invalid or expired recovery session. Please request a new code.'];
            return to_route('user.password.request')->withNotify($notify);
        }

        return view('Template::user.auth.passwords.reset')->with([
            'token' => $token,
            'email' => $email,
            'pageTitle' => 'Reset Password',
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate($this->rules());

        $reset = $this->validResetToken((string) $request->token, (string) $request->email);

        if (!$reset) {
            $notify[] = ['error', 'Invalid verification code'];
            return to_route('user.password.request')->withNotify($notify);
        }

        $user = User::where('email', $reset->email)->first();
        if (!$user) {
            $notify[] = ['error', 'Account not found'];
            return to_route('user.password.request')->withNotify($notify);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        PasswordReset::where('email', $user->email)->delete();
        session()->forget(['fpass_email', 'pass_res_mail', 'token']);

        $userIpInfo = getIpInfo();
        $userBrowser = osBrowser();

        try {
            notify($user, 'PASS_RESET_DONE', [
                'operating_system' => @$userBrowser['os_platform'],
                'browser' => @$userBrowser['browser'],
                'ip' => @$userIpInfo['ip'],
                'time' => @$userIpInfo['time'],
            ], ['email']);
        } catch (\Throwable $e) {
            Log::warning('Password reset confirmation email failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        $notify[] = ['success', 'Password changed successfully. You can log in now.'];
        return to_route('user.login')->withNotify($notify);
    }

    /**
     * Only the 40-character token issued after a correct code is accepted here
     * (never the 6-digit code itself), and only within the code lifetime.
     */
    protected function validResetToken(string $token, string $email): ?PasswordReset
    {
        if (strlen($token) !== 40 || $email === '') {
            return null;
        }

        $reset = PasswordReset::where('email', $email)->orderByDesc('created_at')->first();

        if (!$reset || !hash_equals((string) $reset->token, $token) || !$reset->created_at
            || Carbon::parse($reset->created_at)->addMinutes(ForgotPasswordController::CODE_TTL_MINUTES)->isPast()) {
            return null;
        }

        return $reset;
    }

    protected function rules()
    {
        $passwordValidation = Password::min(6);
        if (gs('secure_password')) {
            $passwordValidation = $passwordValidation->mixedCase()->numbers()->symbols();
        }
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', $passwordValidation],
        ];
    }
}
