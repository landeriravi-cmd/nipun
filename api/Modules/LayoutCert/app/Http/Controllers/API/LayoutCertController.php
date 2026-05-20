<?php

namespace Modules\LayoutCert\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Academic\Models\StudentSession;

use Modules\Academic\Models\CertificateVerification;
use Illuminate\Support\Str;

class LayoutCertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->type;
        $roll = (int) $request->roll;
        $class_id = $request->class_id;
        $section_id = $request->section_id;

        // Define allowed types
        $allowedTypes = [
            'general-certificate',
            'testimonial',
            'attendance-certificate',
            'transfer-certificate',
            'hsc-recommendation',
            'abroad-recommendation',
        ];

        // Validate type
        if (! in_array($type, $allowedTypes)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid certificate type.',
            ], 400);
        }

        // Query the student based on roll, class_id, and section_id
        $studentSession = StudentSession::where('roll', $roll)
            ->where('class_id', $class_id)
            ->where('section_id', $section_id)
            ->with('student', 'session', 'class', 'section')
            ->first();

        if (! $studentSession) {
            return response()->json([
                'status' => false,
                'message' => 'No student found.',
            ], 404);
        }

        // --- Blockhain-ready Hashing Logic ---
        $student = $studentSession->student;
        $certificateData = [
            'student_id' => $student->id,
            'name' => $student->first_name . ' ' . $student->last_name,
            'class' => $studentSession->class->class_name,
            'section' => $studentSession->section->section_name,
            'roll' => $studentSession->roll,
            'type' => $type,
            'date' => now()->toDateString(),
            'institute_id' => $student->institute_id,
        ];

        $jsonString = json_encode($certificateData);
        $hash = hash('sha256', $jsonString);

        // Store or update verification record
        $verification = CertificateVerification::updateOrCreate(
            [
                'student_id' => $student->id,
                'certificate_type' => $type,
            ],
            [
                'certificate_number' => 'CERT-' . strtoupper(Str::random(10)),
                'blockchain_hash' => $hash,
                'metadata' => $certificateData,
                'is_valid' => true,
                'institute_id' => $student->institute_id,
            ]
        );

        // Return the data as JSON with verification details
        return response()->json([
            'status' => true,
            'message' => 'Student data retrieved and certificate verified.',
            'data' => [
                'type' => $type,
                'student_session' => $studentSession,
                'verification' => [
                    'hash' => $verification->blockchain_hash,
                    'certificate_number' => $verification->certificate_number,
                    'verified_at' => $verification->updated_at,
                ],
            ],
        ]);
    }
}
