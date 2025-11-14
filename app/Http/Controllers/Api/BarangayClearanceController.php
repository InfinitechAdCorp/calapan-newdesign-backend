<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BarangayClearance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class BarangayClearanceController extends Controller
{
    /**
     * Display a listing of the user's clearance applications
     */
    public function index(Request $request)
    {
        $clearances = BarangayClearance::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $clearances,
        ]);
    }

    /**
     * Store a newly created clearance application
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fullName' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'birthDate' => 'required|date',
            'age' => 'required|integer|min:1|max:150',
            'sex' => 'required|in:male,female',
            'civilStatus' => 'required|in:single,married,widowed,divorced,separated',
            'yearsOfResidency' => 'required|integer|min:0',
            'barangay' => 'required|string|max:255',
            'purpose' => 'required|string',
            'validId' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', // 10MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Store the valid ID file
            $validIdPath = $request->file('validId')->store('barangay-clearances/valid-ids', 'public');

            // Generate reference number
            $referenceNumber = BarangayClearance::generateReferenceNumber();

            // Create clearance application
            $clearance = BarangayClearance::create([
                'user_id' => $request->user()->id,
                'reference_number' => $referenceNumber,
                'full_name' => $request->fullName,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'birth_date' => $request->birthDate,
                'age' => $request->age,
                'sex' => $request->sex,
                'civil_status' => $request->civilStatus,
                'years_of_residency' => $request->yearsOfResidency,
                'barangay' => $request->barangay,
                'purpose' => $request->purpose,
                'valid_id_path' => $validIdPath,
                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Barangay clearance application submitted successfully',
                'data' => $clearance,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit application',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified clearance application
     */
    public function show(Request $request, $id)
    {
        $clearance = BarangayClearance::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$clearance) {
            return response()->json([
                'success' => false,
                'message' => 'Clearance application not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $clearance,
        ]);
    }

    /**
     * Update the specified clearance application status (admin only)
     */
    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,approved,rejected,processing',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $clearance = BarangayClearance::find($id);

        if (!$clearance) {
            return response()->json([
                'success' => false,
                'message' => 'Clearance application not found',
            ], 404);
        }

        $clearance->update([
            'status' => $request->status,
            'remarks' => $request->remarks,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully',
            'data' => $clearance,
        ]);
    }

    /**
     * Remove the specified clearance application
     */
    public function destroy(Request $request, $id)
    {
        $clearance = BarangayClearance::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$clearance) {
            return response()->json([
                'success' => false,
                'message' => 'Clearance application not found',
            ], 404);
        }

        // Delete the valid ID file
        if (Storage::disk('public')->exists($clearance->valid_id_path)) {
            Storage::disk('public')->delete($clearance->valid_id_path);
        }

        $clearance->delete();

        return response()->json([
            'success' => true,
            'message' => 'Clearance application deleted successfully',
        ]);
    }
}