<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function verify(Request $request, int $id, string $hash) { abort_unless($request->hasValidSignature(), 403, 'This verification link is invalid or expired.'); $user = User::findOrFail($id); abort_unless(hash_equals($hash, sha1($user->getEmailForVerification())), 403, 'This verification link is invalid.'); if (!$user->hasVerifiedEmail()) $user->markEmailAsVerified(); return response()->json(['message' => 'Email verified successfully.']); }
}
