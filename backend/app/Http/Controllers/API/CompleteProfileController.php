<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Auth;

class CompleteProfileController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        // VALIDATION
        $validated = $request->validate([
            'isTPM' => 'required|in:yes,no',
            'center' => 'nullable|integer',
            'local' => 'nullable|integer',
            'church_name' => 'nullable|string',
            'place' => 'nullable|string',
            'minister' => 'nullable|string',

            'dob' => 'required|date',
            'gender' => 'required|string',
            'job' => 'required|string',

            'present_address' => 'nullable|string',
            'current_address' => 'nullable|string',
            'saved_date' => 'nullable|date',
            'baptized_date' => 'nullable|date',
            'holyspirit_date' => 'nullable|date',

            'profile_image' => 'nullable|image|max:5120',
        ]);

        // Handle image upload
        $imagePath = null;
        if ($request->hasFile('profile_image')) {
            $imagePath = $request->file('profile_image')->store('profiles', 'public');
        }

        // Fetch existing profile
        $existing = UserProfile::where('user_id', $user->id)->first();

        // Final image
        $finalImage = $imagePath ?? ($existing->profile_image ?? null);

        // Set profile completed
        $profileCompleted = 2; // FULL 완료 (you can change logic later)

        // SAVE OR UPDATE PROFILE
        $profile = UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'isTPM' => $validated['isTPM'],
                'center' => $validated['center'] ?? null,
                'local' => $validated['local'] ?? null,
                'church_name' => $validated['church_name'] ?? null,
                'place' => $validated['place'] ?? null,
                'minister' => $validated['minister'] ?? null,

                'dob' => $validated['dob'],
                'gender' => $validated['gender'],
                'job' => $validated['job'],

                'present_address' => $validated['present_address'] ?? null,
                'current_address' => $validated['current_address'] ?? null,
                'saved_date' => $validated['saved_date'] ?? null,
                'baptized_date' => $validated['baptized_date'] ?? null,
                'holyspirit_date' => $validated['holyspirit_date'] ?? null,

                'profile_image' => $finalImage,
            ]
        );

        // ⭐ Update user table profile status
        $user->profile_completed = $profileCompleted;
        $user->save();

        return response()->json([
            'message' => 'Profile saved successfully.',
            'profile_completed' => $profileCompleted,
        ]);
    }
}
