<?php

namespace App\Http\Controllers;

use App\Models\Saving;
use Illuminate\Http\Request;

class SavingController extends Controller
{
    /**
     * Admin creates a savings plan
     */
    public function createPlan(Request $request)
    {
        $request->validate([
            'plan_name' => 'required|string|max:255',
            'plan_type' => 'required|in:fixed,flexible,periodic',
            'frequency' => 'required|in:daily,weekly,monthly,indefinite',
            'contribution_amount' => 'nullable|numeric|min:0',
            'target_amount' => 'nullable|numeric|min:0',
            'allow_pause' => 'boolean',
            'penalty_fee' => 'nullable|numeric|min:0'
        ]);

        $tenant = $request->user()->tenant;

        $saving = Saving::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id, // plan created by admin
            'plan_name' => $request->plan_name,
            'plan_type' => $request->plan_type,
            'frequency' => $request->frequency,
            'contribution_amount' => $request->contribution_amount,
            'target_amount' => $request->target_amount,
            'allow_pause' => $request->allow_pause ?? true,
            'penalty_fee' => $request->penalty_fee ?? 0,
            'status' => 'active'
        ]);

        return response()->json(['message' => 'Savings plan created successfully', 'plan' => $saving]);
    }

    /**
     * Member subscribes to a savings plan
     */
    public function subscribe(Request $request, $planId)
    {
        $plan = Saving::findOrFail($planId);

        $saving = Saving::create([
            'tenant_id' => $plan->tenant_id,
            'user_id' => $request->user()->id,
            'plan_name' => $plan->plan_name,
            'plan_type' => $plan->plan_type,
            'frequency' => $plan->frequency,
            'contribution_amount' => $plan->contribution_amount,
            'target_amount' => $plan->target_amount,
            'allow_pause' => $plan->allow_pause,
            'penalty_fee' => $plan->penalty_fee,
            'status' => 'active',
            'start_date' => now()
        ]);

        return response()->json(['message' => 'Subscribed to savings plan successfully', 'saving' => $saving]);
    }

    /**
     * Member pauses a savings plan
     */
    public function pause(Request $request, $savingId)
    {
        $saving = Saving::where('id', $savingId)->where('user_id', $request->user()->id)->firstOrFail();

        if (!$saving->allow_pause) {
            return response()->json(['message' => 'This plan cannot be paused'], 403);
        }

        $saving->status = 'paused';

        if ($saving->penalty_fee > 0) {
            // Deduct penalty fee from balance
            $saving->balance = max(0, $saving->balance - $saving->penalty_fee);
        }

        $saving->save();

        return response()->json(['message' => 'Savings plan paused', 'saving' => $saving]);
    }

    /**
     * View all savings (Admin or Member)
     */
    public function listSavings(Request $request)
    {
        $tenant = $request->user()->tenant;

        if ($request->user()->hasRole('cooperative_admin')) {
            $savings = Saving::where('tenant_id', $tenant->id)->get();
        } else {
            $savings = Saving::where('tenant_id', $tenant->id)->where('user_id', $request->user()->id)->get();
        }

        return response()->json($savings);
    }
}
