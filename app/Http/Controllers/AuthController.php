<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register Cooperative (multi-step).
     */
    public function registerCooperative(Request $request)
    {
        $step = $request->input('step', 1);

        // STEP 1: Cooperative Info
        if ($step == 1) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:tenants,email',
                'phone' => 'nullable|string|max:20',
            ]);

            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => strtolower(str_replace(' ', '-', $validated['name'])),
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => 'pending',
                'compliance_status' => 'incomplete',
            ]);

            return response()->json([
                'message' => 'Step 1 completed. Tenant created.',
                'tenant_id' => $tenant->id,
                'next_step' => 2
            ]);
        }

        // STEP 2: Cooperative Admin Creation
        if ($step == 2) {
            $validated = $request->validate([
                'tenant_id' => 'required|exists:tenants,id',
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'phone' => 'nullable|string|max:20',
                'password' => 'required|string|min:8|confirmed',
                'accept_terms' => 'required|boolean|in:1'
            ]);

            $tenant = Tenant::findOrFail($validated['tenant_id']);

            $verificationCode = rand(100000, 999999);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'status' => 'unverified',
                'verification_code' => $verificationCode,
            ]);

            $user->assignRole('cooperative_admin');

            // Send verification email (basic example)
            Mail::raw("Your AJOPIN verification code is: $verificationCode", function ($msg) use ($user) {
                $msg->to($user->email)->subject('AJOPIN Verification Code');
            });

            // Optionally send SMS via Termii
            if ($user->phone) {
                $this->sendOtpSms($user->phone, $verificationCode);
            }

            return response()->json([
                'message' => 'Step 2 completed. Verification required.',
                'tenant_id' => $tenant->id,
                'admin_id' => $user->id,
                'next_step' => 3
            ]);
        }

        throw ValidationException::withMessages(['step' => 'Invalid registration step.']);
    }

    /**
     * Verify Admin (via OTP code).
     */
    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'admin_id' => 'required|exists:users,id',
            'code' => 'required|string',
        ]);

        $user = User::findOrFail($validated['admin_id']);

        if ($user->verification_code !== $validated['code']) {
            return response()->json(['message' => 'Invalid verification code'], 400);
        }

        $user->status = 'active';
        $user->verification_code = null;
        $user->email_verified_at = now();
        $user->save();

        $tenant = $user->tenant;
        $tenant->status = 'active';
        $tenant->save();

        return response()->json([
            'message' => 'Cooperative and Admin verified successfully.',
            'tenant' => $tenant,
            'admin' => $user
        ]);
    }

    /**
     * Admin Login.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'Account not verified'], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user
        ]);
    }

    /**
     * Logout.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Authenticated user details.
     */
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    /**
     * Helper: Send OTP via Termii SMS.
     */
    protected function sendOtpSms($phone, $code)
    {
        $apiKey = config('services.termii.key');
        $sender = config('services.termii.sender', 'AJOPIN');

        Http::post('https://api.ng.termii.com/api/sms/send', [
            'api_key' => $apiKey,
            'to' => $phone,
            'from' => $sender,
            'sms' => "Your AJOPIN verification code is {$code}",
            'type' => 'plain',
            'channel' => 'generic',
        ]);
    }
}
