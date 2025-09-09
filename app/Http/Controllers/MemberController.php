<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Invite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class MemberController extends Controller
{
    /**
     * Admin sends invite to a prospective member.
     */
    public function sendInvite(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email',
        ]);

        $tenant = $request->user()->tenant;
        $token = bin2hex(random_bytes(16));

        $invite = Invite::create([
            'tenant_id' => $tenant->id,
            'email' => $request->email,
            'token' => $token,
        ]);

        // Send email (basic)
        $link = url("/member/register?token={$token}");
        Mail::raw("You have been invited to join {$tenant->name}. Register here: {$link}", function ($msg) use ($invite) {
            $msg->to($invite->email)->subject('AJOPIN Cooperative Invite');
        });

        return response()->json(['message' => 'Invite sent successfully.']);
    }

    /**
     * Member registers using invite token + KYC.
     */
    public function registerMember(Request $request)
    {
        $request->validate([
            'token' => 'required|string|exists:invites,token',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'bvn' => 'nullable|string|max:11',
            'nin' => 'nullable|string|max:11',
            'address' => 'nullable|string',
            'next_of_kin' => 'nullable|string',
        ]);

        $invite = Invite::where('token', $request->token)->where('status', 'pending')->firstOrFail();
        $tenant = $invite->tenant;

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $request->name,
            'email' => $invite->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'status' => 'active',
            'kyc_status' => 'complete',
        ]);

        $user->assignRole('member');

        $invite->status = 'accepted';
        $invite->save();

        return response()->json([
            'message' => 'Member registered successfully.',
            'member' => $user,
        ]);
    }

    /**
     * List members of a cooperative.
     */
    public function listMembers(Request $request)
    {
        $tenant = $request->user()->tenant;
        $members = User::where('tenant_id', $tenant->id)->role('member')->get();

        return response()->json($members);
    }
}
