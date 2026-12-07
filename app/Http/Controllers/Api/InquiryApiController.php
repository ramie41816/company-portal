<?php

namespace App\Http\Controllers\Api;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureApiKeyIsValid;
use App\Mail\InquiryConfirmationMail;
use App\Models\Inquiry;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class InquiryApiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'service_type' => 'required|string',
            'address' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        $phone = trim($validated['phone']);
        $email = !empty($validated['email']) ? strtolower(trim($validated['email'])) : null;

        // The visitor's IP, not the client website's server IP (which every visitor shares)
        $ipAddress = EnsureApiKeyIsValid::clientIp($request);

        $alreadySubmittedToday = Inquiry::query()
            ->whereDate('created_at', today())
            ->where(function ($q) use ($phone, $email, $ipAddress) {
                $q->where('phone', $phone);

                if ($email) {
                    $q->orWhereRaw('LOWER(email) = ?', [$email]);
                }

                if ($ipAddress) {
                    $q->orWhere('ip_address', $ipAddress);
                }
            })
            ->exists();

        if ($alreadySubmittedToday) {
            return response()->json([
                'success' => false,
                'message' => 'You have already submitted an inquiry today. Please try again tomorrow.',
            ], 429);
        }

        try {
            DB::beginTransaction();

            $inquiry = Inquiry::create([
                'name' => $validated['name'],
                'phone' => $phone,
                'email' => $email,
                'service_type' => $validated['service_type'],
                'address' => $validated['address'],
                'notes' => $validated['notes'] ?? null,
                'status' => InquiryStatus::Pending->value,
                'ip_address' => $ipAddress,
            ]);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to create inquiry. Please try again later.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

        // The inquiry is saved at this point. A mail failure must not turn it into an error,
        // because the client would then retry and hit the duplicate guard.
        if (!empty($inquiry->email)) {
            try {
                Mail::to($inquiry->email)->send(new InquiryConfirmationMail($inquiry));
            } catch (Exception $e) {
                Log::warning('Inquiry confirmation email failed.', [
                    'inquiry_id' => $inquiry->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Inquiry created successfully.',
            // Only what the website needs; the stored IP and internal fields stay private
            'data' => $inquiry->only(['reference_id', 'status', 'created_at']),
        ], 201);
    }
}
