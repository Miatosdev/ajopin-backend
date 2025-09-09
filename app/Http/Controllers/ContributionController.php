<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ContributionController extends Controller
{
    public function setContribution(Request $request)
{
    $request->validate([
        'type' => 'required|string',
        'amount' => 'required|numeric|min:1',
        'due_date' => 'required|date',
    ]);

    $tenant = $request->user()->tenant;

    $contribution = Contribution::create([
        'tenant_id' => $tenant->id,
        'user_id' => $request->user()->id, // admin sets it
        'type' => $request->type,
        'amount' => $request->amount,
        'due_date' => $request->due_date,
        'status' => 'pending'
    ]);

    return response()->json(['message' => 'Contribution set successfully', 'contribution' => $contribution]);
}

}
