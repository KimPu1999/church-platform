<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\FellowshipRecordController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\AuditActivity;
use App\Http\Middleware\PermissionMiddleware;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'service' => 'church-api']));
Route::middleware('throttle:10,1')->prefix('v1/member-access')->group(function () {
    Route::post('/activate', [\App\Http\Controllers\MemberPortalAccessController::class, 'activate']);
});
Route::middleware(['web', 'throttle:10,1'])->post('/v1/auth/mfa/challenge', [\App\Http\Controllers\MfaController::class, 'challenge']);
Route::prefix('v1/public/prayer-ministry')->middleware('throttle:30,1')->group(function () {
    Route::get('/requests', [\App\Http\Controllers\PrayerMinistryController::class, 'publicRequests']);
});
Route::prefix('v1/public/prayer')->middleware('throttle:10,1')->group(function () {
    Route::post('/requests', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'publicStore']);
    Route::get('/wall', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'wall']);
    Route::get('/resources', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'resources']);
});
Route::prefix('v1/public/family-fellowship')->middleware('throttle:20,1')->group(function () {
    Route::get('/groups', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'publicGroups']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/attendance-operations')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\AttendanceOperationsController::class, 'dashboard']);
    Route::get('/recurrences', [\App\Http\Controllers\AttendanceOperationsController::class, 'recurrences']);
    Route::post('/recurrences', [\App\Http\Controllers\AttendanceOperationsController::class, 'storeRecurrence']);
    Route::post('/recurrences/{recurrence}/generate', [\App\Http\Controllers\AttendanceOperationsController::class, 'generateRecurrenceSessions']);
    Route::get('/stations', [\App\Http\Controllers\AttendanceOperationsController::class, 'stations']);
    Route::post('/stations', [\App\Http\Controllers\AttendanceOperationsController::class, 'storeStation']);
    Route::post('/check-in/digital-token', [\App\Http\Controllers\AttendanceOperationsController::class, 'tokenCheckIn']);
    Route::post('/offline/sync', [\App\Http\Controllers\AttendanceOperationsController::class, 'syncOffline']);
    Route::get('/follow-ups', [\App\Http\Controllers\AttendanceOperationsController::class, 'followUps']);
    Route::post('/follow-ups', [\App\Http\Controllers\AttendanceOperationsController::class, 'storeFollowUp']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/attendance')->group(function () {
    Route::get('/', [\App\Http\Controllers\AttendanceOperationsController::class, 'memberAttendance']);
    Route::get('/digital-id', [\App\Http\Controllers\AttendanceOperationsController::class, 'digitalId']);
    Route::post('/digital-id/rotate', [\App\Http\Controllers\AttendanceOperationsController::class, 'rotateDigitalId']);
    Route::get('/history', [\App\Http\Controllers\AttendanceOperationsController::class, 'memberAttendance']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/prayer-ministry')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\PrayerMinistryController::class, 'dashboard']);
    Route::get('/categories', [\App\Http\Controllers\PrayerMinistryController::class, 'categories']);
    Route::post('/categories', [\App\Http\Controllers\PrayerMinistryController::class, 'storeCategory']);
    Route::patch('/categories/{category}', [\App\Http\Controllers\PrayerMinistryController::class, 'updateCategory']);
    Route::get('/settings', [\App\Http\Controllers\PrayerMinistryController::class, 'settings']);
    Route::patch('/settings', [\App\Http\Controllers\PrayerMinistryController::class, 'updateSettings']);
    Route::post('/requests/{prayerRequest}/review', [\App\Http\Controllers\PrayerMinistryController::class, 'reviewRequest']);
    Route::post('/requests/{prayerRequest}/publish-summary', [\App\Http\Controllers\PrayerMinistryController::class, 'publishSummary']);
    Route::post('/requests/{prayerRequest}/withdraw-summary', [\App\Http\Controllers\PrayerMinistryController::class, 'withdrawSummary']);
    Route::post('/requests/{prayerRequest}/confidential-notes', [\App\Http\Controllers\PrayerMinistryController::class, 'confidentialNote']);
    Route::get('/chains', [\App\Http\Controllers\PrayerMinistryController::class, 'chains']);
    Route::post('/chains', [\App\Http\Controllers\PrayerMinistryController::class, 'storeChain']);
    Route::post('/chains/{chain}/generate-slots', [\App\Http\Controllers\PrayerMinistryController::class, 'generateSlots']);
    Route::get('/meetings', [\App\Http\Controllers\PrayerMinistryController::class, 'meetings']);
    Route::post('/meetings', [\App\Http\Controllers\PrayerMinistryController::class, 'storeMeeting']);
});
// Friendly Step 04/05 resource names. These aliases keep the existing API stable
// while allowing the admin and member portals to use the requested URLs.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/attendance/service-types')->group(function () {
    Route::get('/', [\App\Http\Controllers\AttendanceManagementController::class, 'types']);
    Route::post('/', [\App\Http\Controllers\AttendanceManagementController::class, 'createType']);
    Route::patch('/{type}', [\App\Http\Controllers\AttendanceManagementController::class, 'updateType']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/prayer')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\PrayerMinistryController::class, 'dashboard']);
    Route::get('/categories', [\App\Http\Controllers\PrayerMinistryController::class, 'categories']);
    Route::post('/categories', [\App\Http\Controllers\PrayerMinistryController::class, 'storeCategory']);
    Route::patch('/categories/{category}', [\App\Http\Controllers\PrayerMinistryController::class, 'updateCategory']);
    Route::get('/settings', [\App\Http\Controllers\PrayerMinistryController::class, 'settings']);
    Route::patch('/settings', [\App\Http\Controllers\PrayerMinistryController::class, 'updateSettings']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/prayer-ministry')->group(function () {
    Route::get('/categories', [\App\Http\Controllers\PrayerMinistryController::class, 'categories']);
    Route::patch('/requests/{prayerRequest}/privacy', [\App\Http\Controllers\PrayerMinistryController::class, 'updateOwnRequest']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/prayer-team')->group(function () {
    Route::post('/chain-slots/{slot}/confirm', [\App\Http\Controllers\PrayerMinistryController::class, 'confirmSlot']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/prayer')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'dashboard']);
    Route::get('/requests', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'requests']);
    Route::get('/requests/{prayerRequest}', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'showRequest']);
    Route::post('/requests/{prayerRequest}/review', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'review']);
    Route::post('/requests/{prayerRequest}/assign', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'assign']);
    Route::post('/requests/{prayerRequest}/consents', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'consent']);
    Route::post('/requests/{prayerRequest}/followups', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'followup']);
    Route::get('/groups', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'groups']);
    Route::post('/groups', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'storeGroup']);
    Route::get('/leaders', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'leaders']);
    Route::post('/leaders', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'storeLeader']);
    Route::get('/chains', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'chains']);
    Route::post('/chains', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'storeChain']);
    Route::post('/chains/{chain}/generate-shifts', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'generateShifts']);
    Route::post('/shifts/{shift}/claim', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'claimShift']);
    Route::get('/meetings', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'meetings']);
    Route::post('/meetings', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'storeMeeting']);
    Route::post('/meetings/{meeting}/register', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'registerMeeting']);
    Route::post('/meetings/{meeting}/attendance', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'attendance']);
    Route::get('/wall', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'wall']);
    Route::post('/wall', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'createWallPost']);
    Route::get('/testimonies', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'testimonies']);
    Route::get('/resources', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'resources']);
    Route::get('/reports', [\App\Http\Controllers\PrayerMinistryOperationsController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/family-ministry')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'familyDashboard']);
    Route::get('/households', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'households']);
    Route::get('/children', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'children']);
    Route::post('/children', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeChild']);
    Route::get('/children/{child}/guardians', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'guardians']);
    Route::post('/children/{child}/guardians', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeGuardian']);
    Route::post('/guardians/{guardian}/verify', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'verifyGuardian']);
    Route::get('/programs', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'programs']);
    Route::post('/programs', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeProgram']);
    Route::post('/programs/{program}/enroll', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'enroll']);
    Route::post('/enrollments/{enrollment}/approve', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'approveEnrollment']);
    Route::get('/classes', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'classes']);
    Route::post('/classes', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeClass']);
    Route::post('/sessions/{session}/check-in', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'checkin']);
    Route::post('/check-ins/{checkin}/pickup', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'requestPickup']);
    Route::post('/releases/{release}/release', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'releaseChild']);
    Route::post('/children/{child}/consents', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'consent']);
    Route::get('/youth-groups', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'youthGroups']);
    Route::post('/youth-groups', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeYouthGroup']);
    Route::get('/events', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'familyEvents']);
    Route::post('/events', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeFamilyEvent']);
    Route::post('/incidents', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'restrictedIncident']);
    Route::get('/reports', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'familyReports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/fellowship-operations')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'fellowshipDashboard']);
    Route::get('/groups', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'groups']);
    Route::post('/groups', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeGroup']);
    Route::get('/join-requests', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'joinRequests']);
    Route::post('/join-requests/{joinRequest}/review', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'reviewJoinRequest']);
    Route::get('/meetings', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'meetings']);
    Route::post('/meetings', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeMeeting']);
    Route::post('/meetings/{meeting}/rsvp', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'rsvp']);
    Route::post('/meetings/{meeting}/attendance', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'attendance']);
    Route::get('/study-guides', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'studyGuides']);
    Route::post('/study-guides', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeStudyGuide']);
    Route::get('/announcements', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'announcements']);
    Route::post('/announcements', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeAnnouncement']);
    Route::get('/formation', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'formation']);
    Route::post('/formation', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'storeFormation']);
    Route::get('/reports', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/fellowship')->group(function () {
    Route::post('/groups/{fellowship}/join-requests', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'joinRequest']);
    Route::post('/meetings/{meeting}/rsvp', [\App\Http\Controllers\FamilyFellowshipOperationsController::class, 'rsvp']);
});
Route::prefix('v1/public/library')->middleware('throttle:30,1')->group(function () {
    Route::get('/catalog', [\App\Http\Controllers\LibraryManagementController::class, 'publicCatalog']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/facility-operations')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\FacilityOperationsController::class, 'dashboard']);
    Route::get('/buildings', [\App\Http\Controllers\FacilityOperationsController::class, 'buildings']);
    Route::post('/buildings', [\App\Http\Controllers\FacilityOperationsController::class, 'storeBuilding']);
    Route::get('/rooms', [\App\Http\Controllers\FacilityOperationsController::class, 'rooms']);
    Route::post('/rooms', [\App\Http\Controllers\FacilityOperationsController::class, 'storeRoom']);
    Route::get('/reservations', [\App\Http\Controllers\FacilityOperationsController::class, 'reservations']);
    Route::post('/reservations', [\App\Http\Controllers\FacilityOperationsController::class, 'createReservation']);
    Route::get('/equipment', [\App\Http\Controllers\FacilityOperationsController::class, 'equipment']);
    Route::get('/maintenance', [\App\Http\Controllers\FacilityOperationsController::class, 'maintenance']);
    Route::get('/cleaning', [\App\Http\Controllers\FacilityOperationsController::class, 'cleaning']);
    Route::get('/utilities', [\App\Http\Controllers\FacilityOperationsController::class, 'utilities']);
    Route::get('/reports', [\App\Http\Controllers\FacilityOperationsController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/library')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\LibraryManagementController::class, 'dashboard']);
    Route::get('/catalog', [\App\Http\Controllers\LibraryManagementController::class, 'catalog']);
    Route::post('/catalog', [\App\Http\Controllers\LibraryManagementController::class, 'storeCatalog']);
    Route::get('/loans', [\App\Http\Controllers\LibraryManagementController::class, 'loans']);
    Route::get('/reservations', [\App\Http\Controllers\LibraryManagementController::class, 'reservations']);
    Route::get('/acquisitions', [\App\Http\Controllers\LibraryManagementController::class, 'acquisitions']);
    Route::get('/reports', [\App\Http\Controllers\LibraryManagementController::class, 'reports']);
    Route::post('/loans/issue', [\App\Http\Controllers\LibraryManagementController::class, 'issue']);
    Route::post('/loans/{loan}/return', [\App\Http\Controllers\LibraryManagementController::class, 'returnLoan']);
    Route::post('/loans/{loan}/renew', [\App\Http\Controllers\LibraryManagementController::class, 'renewLoan']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/library')->group(function () {
    Route::get('/', [\App\Http\Controllers\LibraryManagementController::class, 'memberPortal']);
    Route::post('/catalog/{catalog}/reserve', [\App\Http\Controllers\LibraryManagementController::class, 'reserve']);
});
Route::prefix('v1/public/governance')->middleware('throttle:30,1')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\GovernanceManagementController::class, 'publicOverview']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/governance')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\GovernanceOperationsController::class, 'overview']);
    Route::get('/overview', [\App\Http\Controllers\GovernanceOperationsController::class, 'overview']);
    Route::get('/bodies', [\App\Http\Controllers\GovernanceManagementController::class, 'bodies']);
    Route::post('/bodies', [\App\Http\Controllers\GovernanceManagementController::class, 'storeBody']);
    Route::get('/members', [\App\Http\Controllers\GovernanceManagementController::class, 'members']);
    Route::post('/members', [\App\Http\Controllers\GovernanceManagementController::class, 'storeMember']);
    Route::get('/meetings', [\App\Http\Controllers\GovernanceManagementController::class, 'meetings']);
    Route::post('/meetings', [\App\Http\Controllers\GovernanceManagementController::class, 'storeMeeting']);
    Route::get('/motions', [\App\Http\Controllers\GovernanceManagementController::class, 'motions']);
    Route::get('/resolutions', [\App\Http\Controllers\GovernanceManagementController::class, 'resolutions']);
    Route::get('/action-items', [\App\Http\Controllers\GovernanceManagementController::class, 'actionItems']);
    Route::get('/documents', [\App\Http\Controllers\GovernanceManagementController::class, 'documents']);
    Route::get('/elections', [\App\Http\Controllers\GovernanceOperationsController::class, 'elections']);
    Route::post('/elections', [\App\Http\Controllers\GovernanceOperationsController::class, 'storeElection']);
    Route::post('/elections/{id}/candidates', [\App\Http\Controllers\GovernanceOperationsController::class, 'addCandidate']);
    Route::post('/elections/{id}/approve', [\App\Http\Controllers\GovernanceOperationsController::class, 'approveElection']);
    Route::post('/elections/{id}/open', [\App\Http\Controllers\GovernanceOperationsController::class, 'openElection']);
    Route::post('/elections/{id}/close', [\App\Http\Controllers\GovernanceOperationsController::class, 'closeElection']);
    Route::post('/elections/{id}/certify', [\App\Http\Controllers\GovernanceOperationsController::class, 'certifyElection']);
    Route::get('/elections/{id}/results', [\App\Http\Controllers\GovernanceOperationsController::class, 'results']);
    Route::get('/decisions', [\App\Http\Controllers\GovernanceOperationsController::class, 'decisions']);
    Route::post('/decisions', [\App\Http\Controllers\GovernanceOperationsController::class, 'storeDecision']);
    Route::patch('/decisions/{id}', [\App\Http\Controllers\GovernanceOperationsController::class, 'updateDecision']);
    Route::get('/reports', [\App\Http\Controllers\GovernanceManagementController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/governance')->group(function () {
    Route::get('/', [\App\Http\Controllers\GovernanceManagementController::class, 'portal']);
    Route::get('/elections', [\App\Http\Controllers\GovernanceOperationsController::class, 'memberElections']);
    Route::get('/elections/{id}/ballot', [\App\Http\Controllers\GovernanceOperationsController::class, 'memberBallot']);
    Route::post('/elections/{id}/submit', [\App\Http\Controllers\GovernanceOperationsController::class, 'submitBallot']);
});
Route::prefix('v1/public/missions')->middleware('throttle:30,1')->group(function () {
    Route::get('/projects', [\App\Http\Controllers\MissionManagementController::class, 'publicProjects']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/missions')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MissionOperationsController::class, 'overview']);
    Route::get('/overview', [\App\Http\Controllers\MissionOperationsController::class, 'overview']);
    Route::get('/projects', [\App\Http\Controllers\MissionManagementController::class, 'projects']);
    Route::post('/projects', [\App\Http\Controllers\MissionManagementController::class, 'storeProject']);
    Route::get('/missionaries', [\App\Http\Controllers\MissionManagementController::class, 'missionaries']);
    Route::post('/missionaries', [\App\Http\Controllers\MissionManagementController::class, 'storeMissionary']);
    Route::get('/programs', [\App\Http\Controllers\MissionManagementController::class, 'programs']);
    Route::get('/trips', [\App\Http\Controllers\MissionManagementController::class, 'trips']);
    Route::get('/activities', [\App\Http\Controllers\MissionManagementController::class, 'activities']);
    Route::get('/charity', [\App\Http\Controllers\MissionManagementController::class, 'charity']);
    Route::get('/relief', [\App\Http\Controllers\MissionManagementController::class, 'relief']);
    Route::get('/assistance', [\App\Http\Controllers\MissionOperationsController::class, 'assistance']);
    Route::post('/assistance/{id}/review', [\App\Http\Controllers\MissionOperationsController::class, 'reviewAssistance']);
    Route::get('/beneficiaries', [\App\Http\Controllers\MissionOperationsController::class, 'beneficiaries']);
    Route::post('/beneficiaries', [\App\Http\Controllers\MissionOperationsController::class, 'storeBeneficiary']);
    Route::get('/distributions', [\App\Http\Controllers\MissionOperationsController::class, 'distributions']);
    Route::post('/distributions', [\App\Http\Controllers\MissionOperationsController::class, 'storeDistribution']);
    Route::post('/distributions/{id}/complete', [\App\Http\Controllers\MissionOperationsController::class, 'completeDistribution']);
    Route::get('/partners', [\App\Http\Controllers\MissionOperationsController::class, 'partners']);
    Route::post('/partners', [\App\Http\Controllers\MissionOperationsController::class, 'storePartner']);
    Route::get('/assessments', [\App\Http\Controllers\MissionOperationsController::class, 'assessments']);
    Route::post('/assessments', [\App\Http\Controllers\MissionOperationsController::class, 'storeAssessment']);
    Route::get('/progress-reports', [\App\Http\Controllers\MissionOperationsController::class, 'progressReports']);
    Route::post('/progress-reports', [\App\Http\Controllers\MissionOperationsController::class, 'storeProgressReport']);
    Route::get('/reports', [\App\Http\Controllers\MissionOperationsController::class, 'reports']);
});
Route::get('/v1/public/missions/impact', [\App\Http\Controllers\MissionOperationsController::class, 'publicImpact'])->middleware('throttle:30,1');
Route::post('/v1/public/assistance/requests', [\App\Http\Controllers\MissionOperationsController::class, 'publicAssistance'])->middleware('throttle:10,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/missions')->group(function () {
    Route::get('/', [\App\Http\Controllers\MissionManagementController::class, 'memberOpportunities']);
});
Route::prefix('v1/auth')->middleware(['web', 'throttle:10,1'])->group(function () {
    Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register']);
    Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login']);
    Route::post('/forgot-password', [\App\Http\Controllers\AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [\App\Http\Controllers\AuthController::class, 'resetPassword']);
    Route::get('/email/verify/{id}/{hash}', [\App\Http\Controllers\VerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');
});
Route::middleware(['web', 'auth:sanctum'])->prefix('v1/auth')->group(function () {
    Route::get('/me', [\App\Http\Controllers\AuthController::class, 'me']);
    Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout']);
});
Route::post('/v1/auth/invitations/accept', [\App\Http\Controllers\SecurityAdministrationController::class, 'acceptInvitation'])->middleware(['web', 'throttle:10,1']);
Route::middleware(['web', 'auth:sanctum'])->get('/v1/auth/workspaces', [\App\Http\Controllers\AuthController::class, 'workspaces']);
Route::prefix('v1/mobile/auth')->middleware('throttle:10,1')->group(function () {
    Route::post('/login', [\App\Http\Controllers\MobileAuthController::class, 'login']);
    Route::post('/mfa', [\App\Http\Controllers\MobileAuthController::class, 'verifyMfa']);
});
Route::middleware('auth:sanctum')->prefix('v1/mobile/auth')->group(function () {
    Route::get('/me', [\App\Http\Controllers\MobileAuthController::class, 'me']);
    Route::post('/logout', [\App\Http\Controllers\MobileAuthController::class, 'logout']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/safeguarding/dashboard', [\App\Http\Controllers\SafeguardingWelfareController::class, 'safeguardingDashboard']);
    Route::get('/safeguarding/guardians', [\App\Http\Controllers\SafeguardingWelfareController::class, 'guardianAuthorizations']);
    Route::post('/safeguarding/guardians', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeGuardianAuthorization']);
    Route::post('/safeguarding/guardians/{id}/{action}', [\App\Http\Controllers\SafeguardingWelfareController::class, 'authorizationAction']);
    Route::get('/safeguarding/incidents', [\App\Http\Controllers\SafeguardingWelfareController::class, 'incidents']);
    Route::post('/safeguarding/incidents', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeIncident']);
    Route::get('/safeguarding/cases', [\App\Http\Controllers\SafeguardingWelfareController::class, 'cases']);
    Route::post('/safeguarding/cases', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeCase']);
    Route::get('/safeguarding/training', [\App\Http\Controllers\SafeguardingWelfareController::class, 'training']);
    Route::post('/safeguarding/training', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeTraining']);
    Route::get('/safeguarding/screening', [\App\Http\Controllers\SafeguardingWelfareController::class, 'screening']);
    Route::get('/safeguarding/inspections', [\App\Http\Controllers\SafeguardingWelfareController::class, 'safetyInspections']);
    Route::post('/safeguarding/inspections', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeSafetyInspection']);
    Route::get('/welfare/dashboard', [\App\Http\Controllers\SafeguardingWelfareController::class, 'welfareDashboard']);
    Route::get('/welfare/requests', [\App\Http\Controllers\SafeguardingWelfareController::class, 'welfareRequests']);
    Route::post('/welfare/requests', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeWelfareRequest']);
    Route::get('/welfare/cases', [\App\Http\Controllers\SafeguardingWelfareController::class, 'welfareCases']);
    Route::post('/welfare/approvals/{id}/decision', [\App\Http\Controllers\SafeguardingWelfareController::class, 'welfareDecision']);
    Route::post('/welfare/fulfillments', [\App\Http\Controllers\SafeguardingWelfareController::class, 'fulfill']);
    Route::get('/welfare/follow-ups', [\App\Http\Controllers\SafeguardingWelfareController::class, 'followUps']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/welfare')->group(function () {
    Route::get('/requests', [\App\Http\Controllers\SafeguardingWelfareController::class, 'memberRequests']);
    Route::post('/requests', [\App\Http\Controllers\SafeguardingWelfareController::class, 'storeMemberRequest']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/production/dashboard', [\App\Http\Controllers\ProductionSignageCampusController::class, 'productionDashboard']);
    Route::get('/production/services', [\App\Http\Controllers\ProductionSignageCampusController::class, 'productionServices']);
    Route::post('/production/services', [\App\Http\Controllers\ProductionSignageCampusController::class, 'storeProductionService']);
    Route::get('/production/devices', [\App\Http\Controllers\ProductionSignageCampusController::class, 'devices']);
    Route::post('/production/devices', [\App\Http\Controllers\ProductionSignageCampusController::class, 'registerDevice']);
    Route::post('/production/devices/{device}/commands', [\App\Http\Controllers\ProductionSignageCampusController::class, 'command']);
    Route::get('/signage/dashboard', [\App\Http\Controllers\ProductionSignageCampusController::class, 'signageDashboard']);
    Route::get('/signage/screens', [\App\Http\Controllers\ProductionSignageCampusController::class, 'screens']);
    Route::post('/signage/screens', [\App\Http\Controllers\ProductionSignageCampusController::class, 'registerScreen']);
    Route::get('/signage/playlists', [\App\Http\Controllers\ProductionSignageCampusController::class, 'playlists']);
    Route::post('/signage/playlists', [\App\Http\Controllers\ProductionSignageCampusController::class, 'storePlaylist']);
    Route::get('/campus/dashboard', [\App\Http\Controllers\ProductionSignageCampusController::class, 'campusDashboard']);
    Route::get('/campus/visitors', [\App\Http\Controllers\ProductionSignageCampusController::class, 'visitors']);
    Route::post('/campus/visitors', [\App\Http\Controllers\ProductionSignageCampusController::class, 'storeVisitor']);
    Route::post('/campus/visitors/{id}/check-in', [\App\Http\Controllers\ProductionSignageCampusController::class, 'checkInVisitor']);
});
Route::get('/v1/public/signage/{code}/manifest', [\App\Http\Controllers\ProductionSignageCampusController::class, 'publicManifest'])->middleware('throttle:60,1');
Route::post('/v1/public/signage/{code}/heartbeat', [\App\Http\Controllers\ProductionSignageCampusController::class, 'heartbeat'])->middleware('throttle:120,1');
Route::post('/v1/admin/members/import/validate', [\App\Http\Controllers\MemberManagementController::class, 'importValidate'])->middleware(['web', 'auth:sanctum', AuditActivity::class]);
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/families')->group(function () { Route::get('/statistics', [\App\Http\Controllers\FamilyManagementController::class, 'statistics']); Route::get('/duplicates', [\App\Http\Controllers\FamilyManagementController::class, 'duplicates']); Route::get('/export', [\App\Http\Controllers\FamilyManagementController::class, 'export']); Route::post('/', [\App\Http\Controllers\FamilyManagementController::class, 'store']); Route::get('/', [\App\Http\Controllers\FamilyManagementController::class, 'index']); Route::get('/{family}', [\App\Http\Controllers\FamilyManagementController::class, 'show']); Route::patch('/{family}', [\App\Http\Controllers\FamilyManagementController::class, 'update']); Route::post('/{family}/archive', [\App\Http\Controllers\FamilyManagementController::class, 'archive']); Route::post('/{family}/restore', [\App\Http\Controllers\FamilyManagementController::class, 'restore']); Route::get('/{family}/members', [\App\Http\Controllers\FamilyManagementController::class, 'members']); Route::post('/{family}/members', [\App\Http\Controllers\FamilyManagementController::class, 'addMember']); Route::post('/{family}/members/{memberId}/end', [\App\Http\Controllers\FamilyManagementController::class, 'endMember']); Route::get('/{family}/head', [\App\Http\Controllers\FamilyManagementController::class, 'head']); Route::post('/{family}/head', [\App\Http\Controllers\FamilyManagementController::class, 'setHead']); Route::get('/{family}/relationships', [\App\Http\Controllers\FamilyManagementController::class, 'relationships']); Route::post('/{family}/relationships', [\App\Http\Controllers\FamilyManagementController::class, 'addRelationship']); Route::get('/{family}/guardians', [\App\Http\Controllers\FamilyManagementController::class, 'guardians']); Route::post('/{family}/guardians', [\App\Http\Controllers\FamilyManagementController::class, 'addGuardian']); Route::get('/{family}/history', [\App\Http\Controllers\FamilyManagementController::class, 'historyTimeline']); });

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/fellowship-categories', [\App\Http\Controllers\FellowshipManagementController::class, 'categories']);
    Route::post('/fellowship-categories', [\App\Http\Controllers\FellowshipManagementController::class, 'createCategory']);
    Route::patch('/fellowship-categories/{fellowshipCategory}', [\App\Http\Controllers\FellowshipManagementController::class, 'updateCategory']);
    Route::get('/fellowship-years', [\App\Http\Controllers\FellowshipManagementController::class, 'years']);
    Route::post('/fellowship-years', [\App\Http\Controllers\FellowshipManagementController::class, 'createYear']);
    Route::post('/fellowship-years/{year}/close', [\App\Http\Controllers\FellowshipManagementController::class, 'closeYear']);
    Route::get('/fellowships/statistics', [\App\Http\Controllers\FellowshipManagementController::class, 'statistics']);
    Route::get('/fellowships', [\App\Http\Controllers\FellowshipManagementController::class, 'index']);
    Route::post('/fellowships', [\App\Http\Controllers\FellowshipManagementController::class, 'store']);
    Route::get('/fellowships/{fellowship}', [\App\Http\Controllers\FellowshipManagementController::class, 'show']);
    Route::patch('/fellowships/{fellowship}', [\App\Http\Controllers\FellowshipManagementController::class, 'update']);
    Route::post('/fellowships/{fellowship}/archive', [\App\Http\Controllers\FellowshipManagementController::class, 'archive']);
    Route::post('/fellowships/{fellowship}/restore', [\App\Http\Controllers\FellowshipManagementController::class, 'restore']);
    Route::get('/fellowships/{fellowship}/members', [\App\Http\Controllers\FellowshipManagementController::class, 'members']);
    Route::post('/fellowships/{fellowship}/members', [\App\Http\Controllers\FellowshipManagementController::class, 'addMember']);
    Route::patch('/fellowships/{fellowship}/members/{memberId}', [\App\Http\Controllers\FellowshipManagementController::class, 'updateMember']);
    Route::post('/fellowships/{fellowship}/members/{memberId}/end', [\App\Http\Controllers\FellowshipManagementController::class, 'endMember']);
    Route::get('/fellowships/{fellowship}/leaders', [\App\Http\Controllers\FellowshipManagementController::class, 'leaders']);
    Route::post('/fellowships/{fellowship}/leaders', [\App\Http\Controllers\FellowshipManagementController::class, 'addLeader']);
    Route::post('/fellowships/{fellowship}/leaders/{assignmentId}/end', [\App\Http\Controllers\FellowshipManagementController::class, 'endLeader']);
    Route::get('/fellowships/{fellowship}/schedules', [\App\Http\Controllers\FellowshipManagementController::class, 'schedules']);
    Route::post('/fellowships/{fellowship}/schedules', [\App\Http\Controllers\FellowshipManagementController::class, 'createSchedule']);
    Route::get('/fellowships/{fellowship}/meetings', [\App\Http\Controllers\FellowshipManagementController::class, 'meetings']);
    Route::post('/fellowships/{fellowship}/meetings', [\App\Http\Controllers\FellowshipManagementController::class, 'createMeeting']);
    Route::get('/fellowships/{fellowship}/activities', [\App\Http\Controllers\FellowshipManagementController::class, 'activities']);
    Route::post('/fellowships/{fellowship}/activities', [\App\Http\Controllers\FellowshipManagementController::class, 'createActivity']);
    Route::get('/fellowships/{fellowship}/reports', [\App\Http\Controllers\FellowshipManagementController::class, 'reports']);
    Route::post('/fellowships/{fellowship}/reports', [\App\Http\Controllers\FellowshipManagementController::class, 'createReport']);
    Route::get('/fellowships/{fellowship}/history', [\App\Http\Controllers\FellowshipManagementController::class, 'historyTimeline']);
    Route::get('/fellowship-transfers', [\App\Http\Controllers\FellowshipManagementController::class, 'transfers']);
    Route::post('/fellowship-transfers', [\App\Http\Controllers\FellowshipManagementController::class, 'createTransfer']);
    Route::post('/fellowship-transfers/{transfer}/complete', [\App\Http\Controllers\FellowshipManagementController::class, 'completeTransfer']);
    Route::post('/fellowship-reports/{report}/submit', [\App\Http\Controllers\FellowshipManagementController::class, 'submitReport']);
    Route::post('/fellowship-reports/{report}/approve', [\App\Http\Controllers\FellowshipManagementController::class, 'approveReport']);
    Route::post('/fellowship-reports/{report}/request-revision', [\App\Http\Controllers\FellowshipManagementController::class, 'reviseReport']);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/fellowship')->group(function () {
    Route::get('/my-fellowships', [\App\Http\Controllers\FellowshipManagementController::class, 'portalFellowships']);
    Route::get('/dashboard', [\App\Http\Controllers\FellowshipManagementController::class, 'portalDashboard']);
});

// Phase 13 sermon, teaching, and confidential prayer APIs.
Route::prefix('v1/public')->middleware('throttle:20,1')->group(function () {
    Route::get('/sermons', [\App\Http\Controllers\SermonManagementController::class, 'publicSermons']);
    Route::get('/sermons/{slug}', [\App\Http\Controllers\SermonManagementController::class, 'publicSermon']);
    Route::get('/sermon-series', [\App\Http\Controllers\SermonManagementController::class, 'publicSeries']);
    Route::get('/sermon-series/{slug}', [\App\Http\Controllers\SermonManagementController::class, 'publicSeries']);
    Route::post('/prayer-requests', [\App\Http\Controllers\PrayerRequestManagementController::class, 'publicStore']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/sermons/statistics', [\App\Http\Controllers\SermonManagementController::class, 'statistics']);
    Route::get('/sermons/categories', [\App\Http\Controllers\SermonManagementController::class, 'categories']);
    Route::post('/sermons/categories', [\App\Http\Controllers\SermonManagementController::class, 'createCategory']);
    Route::get('/sermons/speakers', [\App\Http\Controllers\SermonManagementController::class, 'speakers']);
    Route::post('/sermons/speakers', [\App\Http\Controllers\SermonManagementController::class, 'createSpeaker']);
    Route::get('/sermon-series', [\App\Http\Controllers\SermonManagementController::class, 'series']);
    Route::post('/sermon-series', [\App\Http\Controllers\SermonManagementController::class, 'createSeries']);
    Route::get('/sermons', [\App\Http\Controllers\SermonManagementController::class, 'index']);
    Route::post('/sermons', [\App\Http\Controllers\SermonManagementController::class, 'store']);
    Route::get('/sermons/{sermon}', [\App\Http\Controllers\SermonManagementController::class, 'show']);
    Route::patch('/sermons/{sermon}', [\App\Http\Controllers\SermonManagementController::class, 'update']);
    Route::post('/sermons/{sermon}/submit', [\App\Http\Controllers\SermonManagementController::class, 'submit']);
    Route::post('/sermons/{sermon}/approve', [\App\Http\Controllers\SermonManagementController::class, 'approve']);
    Route::post('/sermons/{sermon}/publish', [\App\Http\Controllers\SermonManagementController::class, 'publish']);
    Route::post('/sermons/{sermon}/schedule', [\App\Http\Controllers\SermonManagementController::class, 'schedule']);
    Route::post('/sermons/{sermon}/archive', [\App\Http\Controllers\SermonManagementController::class, 'archive']);
    Route::post('/sermons/{sermon}/media', [\App\Http\Controllers\SermonManagementController::class, 'attachMedia']);
    Route::get('/sermons/{sermon}/history', [\App\Http\Controllers\SermonManagementController::class, 'historyTimeline']);
    Route::get('/sermons/{sermon}/analytics', [\App\Http\Controllers\SermonManagementController::class, 'analytics']);
    Route::get('/prayer-requests/statistics', [\App\Http\Controllers\PrayerRequestManagementController::class, 'statistics']);
    Route::get('/prayer-requests', [\App\Http\Controllers\PrayerRequestManagementController::class, 'index']);
    Route::get('/prayer-requests/{prayerRequest}', [\App\Http\Controllers\PrayerRequestManagementController::class, 'show']);
    Route::post('/prayer-requests/{prayerRequest}/assign', [\App\Http\Controllers\PrayerRequestManagementController::class, 'assign']);
    Route::post('/prayer-requests/{prayerRequest}/status', [\App\Http\Controllers\PrayerRequestManagementController::class, 'updateStatus']);
    Route::post('/prayer-requests/{prayerRequest}/follow-ups', [\App\Http\Controllers\PrayerRequestManagementController::class, 'createFollowUp']);
    Route::get('/prayer-teams', [\App\Http\Controllers\PrayerRequestManagementController::class, 'teams']);
    Route::post('/prayer-teams', [\App\Http\Controllers\PrayerRequestManagementController::class, 'createTeam']);
    Route::post('/prayer-testimonies', [\App\Http\Controllers\PrayerRequestManagementController::class, 'testimony']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member')->group(function () {
    Route::get('/sermons', [\App\Http\Controllers\SermonManagementController::class, 'memberSermons']);
    Route::post('/sermons/{sermon}/bookmark', [\App\Http\Controllers\SermonManagementController::class, 'bookmark']);
    Route::delete('/sermons/{sermon}/bookmark', [\App\Http\Controllers\SermonManagementController::class, 'removeBookmark']);
    Route::get('/prayer-requests', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberIndex']);
    Route::post('/prayer-requests', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberStore']);
    Route::get('/prayer-requests/{prayerRequest}', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberShow']);
    Route::patch('/prayer-requests/{prayerRequest}', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberUpdate']);
    Route::post('/prayer-requests/{prayerRequest}/withdraw', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberWithdraw']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/prayer')->group(function () {
    Route::get('/categories', [\App\Http\Controllers\PrayerMinistryController::class, 'categories']);
    Route::get('/requests', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberIndex']);
    Route::post('/requests', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberStore']);
    Route::get('/requests/{prayerRequest}', [\App\Http\Controllers\PrayerRequestManagementController::class, 'memberShow']);
    Route::patch('/requests/{prayerRequest}/privacy', [\App\Http\Controllers\PrayerMinistryController::class, 'updateOwnRequest']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/prayer-team')->group(function () {
    Route::get('/assignments', [\App\Http\Controllers\PrayerRequestManagementController::class, 'assignments']);
    Route::get('/assignments/{assignment}', [\App\Http\Controllers\PrayerRequestManagementController::class, 'show']);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/attendance')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\AttendanceManagementController::class, 'overview']);
    Route::get('/statistics', [\App\Http\Controllers\AttendanceManagementController::class, 'statistics']);
    Route::get('/analytics', [\App\Http\Controllers\AttendanceManagementController::class, 'analytics']);
    Route::get('/types', [\App\Http\Controllers\AttendanceManagementController::class, 'types']);
    Route::post('/types', [\App\Http\Controllers\AttendanceManagementController::class, 'createType']);
    Route::patch('/types/{type}', [\App\Http\Controllers\AttendanceManagementController::class, 'updateType']);
    Route::get('/sessions', [\App\Http\Controllers\AttendanceManagementController::class, 'index']);
    Route::post('/sessions', [\App\Http\Controllers\AttendanceManagementController::class, 'store']);
    Route::get('/sessions/{session}', [\App\Http\Controllers\AttendanceManagementController::class, 'show']);
    Route::patch('/sessions/{session}', [\App\Http\Controllers\AttendanceManagementController::class, 'update']);
    Route::post('/sessions/{session}/open', [\App\Http\Controllers\AttendanceManagementController::class, 'open']);
    Route::post('/sessions/{session}/close', [\App\Http\Controllers\AttendanceManagementController::class, 'close']);
    Route::post('/sessions/{session}/cancel', [\App\Http\Controllers\AttendanceManagementController::class, 'cancel']);
    Route::get('/sessions/{session}/roster', [\App\Http\Controllers\AttendanceManagementController::class, 'roster']);
    Route::post('/sessions/{session}/roster', [\App\Http\Controllers\AttendanceManagementController::class, 'addRoster']);
    Route::get('/sessions/{session}/records', [\App\Http\Controllers\AttendanceManagementController::class, 'records']);
    Route::post('/sessions/{session}/records', [\App\Http\Controllers\AttendanceManagementController::class, 'record']);
    Route::post('/sessions/{session}/bulk-record', [\App\Http\Controllers\AttendanceManagementController::class, 'bulkRecord']);
    Route::post('/sessions/{session}/visitors', [\App\Http\Controllers\AttendanceManagementController::class, 'addVisitor']);
    Route::get('/sessions/{session}/history', [\App\Http\Controllers\AttendanceManagementController::class, 'sessionHistory']);
    Route::post('/check-in/qr', [\App\Http\Controllers\AttendanceManagementController::class, 'qrCheckIn']);
    Route::post('/check-in/manual', [\App\Http\Controllers\AttendanceManagementController::class, 'manualCheckIn']);
    Route::get('/visitors', [\App\Http\Controllers\AttendanceManagementController::class, 'visitors']);
    Route::get('/corrections', [\App\Http\Controllers\AttendanceManagementController::class, 'corrections']);
    Route::post('/corrections', [\App\Http\Controllers\AttendanceManagementController::class, 'createCorrection']);
    Route::post('/corrections/{correction}/approve', [\App\Http\Controllers\AttendanceManagementController::class, 'approveCorrection']);
    Route::post('/corrections/{correction}/reject', [\App\Http\Controllers\AttendanceManagementController::class, 'rejectCorrection']);
    Route::get('/reports', [\App\Http\Controllers\AttendanceManagementController::class, 'reports']);
    Route::post('/reports', [\App\Http\Controllers\AttendanceManagementController::class, 'createReport']);
    Route::get('/settings', [\App\Http\Controllers\AttendanceManagementController::class, 'settings']);
    Route::patch('/settings', [\App\Http\Controllers\AttendanceManagementController::class, 'updateSettings']);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::patch('/attendance/records/{record}', [\App\Http\Controllers\AttendanceManagementController::class, 'updateRecord']);
    Route::get('/members/{member}/attendance', [\App\Http\Controllers\AttendanceManagementController::class, 'memberHistory']);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/fellowship/attendance')->group(function () {
    Route::get('/sessions', [\App\Http\Controllers\AttendanceManagementController::class, 'index']);
    Route::get('/sessions/{session}', [\App\Http\Controllers\AttendanceManagementController::class, 'show']);
    Route::post('/sessions/{session}/records', [\App\Http\Controllers\AttendanceManagementController::class, 'record']);
});

Route::prefix('v1/public')->middleware('throttle:20,1')->group(function () {
    Route::get('/church', [\App\Http\Controllers\PublicController::class, 'church']);
    Route::get('/worship-schedules', [\App\Http\Controllers\PublicController::class, 'schedules']);
    Route::get('/worship', [\App\Http\Controllers\PublicController::class, 'worship']);
    Route::get('/worship/schedule', [\App\Http\Controllers\PublicController::class, 'worshipSchedule']);
    Route::get('/worship/services/{slug}', [\App\Http\Controllers\PublicController::class, 'worshipService']);
    Route::get('/announcements', [\App\Http\Controllers\PublicController::class, 'announcements']);
    Route::get('/announcements/{slug}', [\App\Http\Controllers\PublicController::class, 'announcement']);
    Route::get('/news', [\App\Http\Controllers\PublicController::class, 'news']);
    Route::get('/news/{slug}', [\App\Http\Controllers\PublicController::class, 'newsArticle']);
    Route::get('/news-categories', [\App\Http\Controllers\PublicController::class, 'newsCategories']);
    Route::get('/events', [\App\Http\Controllers\PublicController::class, 'events']);
    Route::get('/events/{slug}', [\App\Http\Controllers\PublicController::class, 'event']);
    Route::get('/event-categories', [\App\Http\Controllers\PublicController::class, 'eventCategories']);
    Route::get('/calendar', [\App\Http\Controllers\PublicController::class, 'eventCalendar']);
    Route::get('/fellowships', [\App\Http\Controllers\PublicController::class, 'fellowships']);
    Route::get('/fellowships/{slug}', [\App\Http\Controllers\PublicController::class, 'fellowship']);
    Route::get('/albums', [\App\Http\Controllers\PublicController::class, 'albums']);
    Route::get('/albums/{slug}', [\App\Http\Controllers\PublicController::class, 'album']);
    Route::get('/sermons', [\App\Http\Controllers\PublicController::class, 'sermons']);
    Route::get('/sermons/{slug}', [\App\Http\Controllers\PublicController::class, 'sermon']);
    Route::get('/bulletins', [\App\Http\Controllers\PublicController::class, 'bulletins']);
    Route::get('/bulletins/{reference}', [\App\Http\Controllers\PublicController::class, 'bulletin']);
    Route::get('/newsletters', [\App\Http\Controllers\PublicController::class, 'newsletters']);
    Route::get('/newsletters/{reference}', [\App\Http\Controllers\PublicController::class, 'newsletter']);
    Route::get('/leaders', [\App\Http\Controllers\PublicController::class, 'leaders']);
    Route::post('/contact', [\App\Http\Controllers\PublicController::class, 'contact']);
    Route::post('/prayer-requests', [\App\Http\Controllers\PublicController::class, 'prayerRequest']);
});

// Admin-controlled public website CMS.
Route::prefix('v1/public')->middleware('throttle:30,1')->group(function () {
    Route::get('/website', [\App\Http\Controllers\WebsiteManagementController::class, 'publicWebsite']);
    Route::get('/homepage', [\App\Http\Controllers\WebsiteManagementController::class, 'publicHomepage']);
    Route::get('/navigation', [\App\Http\Controllers\WebsiteManagementController::class, 'publicNavigation']);
    Route::get('/services', [\App\Http\Controllers\PublicController::class, 'schedules']);
    Route::get('/pages/{slug}', [\App\Http\Controllers\WebsiteManagementController::class, 'publicPage']);
    Route::get('/ministries', [\App\Http\Controllers\WebsiteManagementController::class, 'publicMinistries']);
    Route::get('/ministries/{slug}', [\App\Http\Controllers\WebsiteManagementController::class, 'publicMinistry']);
    Route::get('/ministries/{slug}/events', [\App\Http\Controllers\WebsiteManagementController::class, 'publicMinistryEvents']);
    Route::get('/ministries/{slug}/leaders', [\App\Http\Controllers\WebsiteManagementController::class, 'publicMinistryLeaders']);
    Route::post('/ministries/{slug}/interest', [\App\Http\Controllers\WebsiteManagementController::class, 'publicMinistryInterest']);
    Route::get('/education/programs', [\App\Http\Controllers\EducationManagementController::class, 'publicPrograms']);
    Route::get('/education/programs/{slug}', [\App\Http\Controllers\EducationManagementController::class, 'publicProgram']);
    Route::get('/education/courses', [\App\Http\Controllers\EducationManagementController::class, 'publicCourses']);
    Route::get('/education/courses/{slug}', [\App\Http\Controllers\EducationManagementController::class, 'publicCourse']);
    Route::get('/education/schedule', [\App\Http\Controllers\EducationManagementController::class, 'publicSchedule']);
    Route::get('/education/teachers', [\App\Http\Controllers\EducationManagementController::class, 'publicTeachers']);
    Route::post('/visit-requests', [\App\Http\Controllers\WebsiteManagementController::class, 'storeVisitRequest']);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/website')->group(function () {
    Route::get('/', [\App\Http\Controllers\WebsiteManagementController::class, 'dashboard'])->middleware(PermissionMiddleware::class . ':website.view');
    Route::get('/homepage', [\App\Http\Controllers\WebsiteManagementController::class, 'homepage'])->middleware(PermissionMiddleware::class . ':website.view');
    Route::patch('/homepage', [\App\Http\Controllers\WebsiteManagementController::class, 'updateHomepage'])->middleware(PermissionMiddleware::class . ':website.manage');
    Route::post('/homepage/publish', [\App\Http\Controllers\WebsiteManagementController::class, 'publishHomepage'])->middleware(PermissionMiddleware::class . ':website.publish');
    Route::get('/settings', [\App\Http\Controllers\WebsiteManagementController::class, 'settings'])->middleware(PermissionMiddleware::class . ':website.view');
    Route::patch('/settings', [\App\Http\Controllers\WebsiteManagementController::class, 'updateSettings'])->middleware(PermissionMiddleware::class . ':website.manage');
    Route::get('/navigation', [\App\Http\Controllers\WebsiteManagementController::class, 'navigation'])->middleware(PermissionMiddleware::class . ':website.view');
    Route::post('/navigation', [\App\Http\Controllers\WebsiteManagementController::class, 'storeNavigation'])->middleware(PermissionMiddleware::class . ':website.manage');
    Route::patch('/navigation/{id}', [\App\Http\Controllers\WebsiteManagementController::class, 'updateNavigation'])->middleware(PermissionMiddleware::class . ':website.manage');
    Route::get('/pages', [\App\Http\Controllers\WebsiteManagementController::class, 'pages'])->middleware(PermissionMiddleware::class . ':website.view');
    Route::post('/pages', [\App\Http\Controllers\WebsiteManagementController::class, 'storePage'])->middleware(PermissionMiddleware::class . ':website.manage');
    Route::post('/pages/{id}/publish', [\App\Http\Controllers\WebsiteManagementController::class, 'publishPage'])->middleware(PermissionMiddleware::class . ':website.publish');
    Route::get('/contact-messages', [\App\Http\Controllers\WebsiteManagementController::class, 'contactMessages'])->middleware(PermissionMiddleware::class . ':website.view');
    Route::get('/visit-requests', [\App\Http\Controllers\WebsiteManagementController::class, 'visitRequests'])->middleware(PermissionMiddleware::class . ':website.view');
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->group(function () {
    Route::prefix('v1/auth')->group(function () { Route::get('/me', [\App\Http\Controllers\AuthController::class, 'me']); Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout']); Route::post('/change-password', [\App\Http\Controllers\AuthController::class, 'changePassword']); Route::post('/email/resend', [\App\Http\Controllers\AuthController::class, 'resendVerification']); Route::post('/mfa/enable', [\App\Http\Controllers\MfaController::class, 'enable']); Route::post('/mfa/enroll', [\App\Http\Controllers\MfaController::class, 'enable']); Route::post('/mfa/confirm', [\App\Http\Controllers\MfaController::class, 'confirm']); Route::post('/mfa/recovery', [\App\Http\Controllers\MfaController::class, 'recoveryCodes']); Route::post('/mfa/disable', [\App\Http\Controllers\MfaController::class, 'disable']); });
    Route::prefix('v1/account')->group(function () { Route::get('/profile', [\App\Http\Controllers\AccountController::class, 'profile']); Route::patch('/profile', [\App\Http\Controllers\AccountController::class, 'updateProfile']); Route::get('/sessions', [\App\Http\Controllers\AccountController::class, 'sessions']); Route::delete('/sessions/{id}', [\App\Http\Controllers\AccountController::class, 'revokeSession']); });
    Route::prefix('v1/account/notifications')->group(function () { Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index']); Route::patch('/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read']); Route::patch('/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll']); });
    Route::prefix('v1/member/communication')->group(function () { Route::get('/preferences', [\App\Http\Controllers\CommunicationController::class, 'memberPreferences']); Route::patch('/preferences', [\App\Http\Controllers\CommunicationController::class, 'updateMemberPreferences']); });
    Route::get('/v1/admin/dashboard', [\App\Http\Controllers\AdminDashboardController::class, 'overview'])->middleware(\App\Http\Middleware\PermissionMiddleware::class . ':reports.view');
    Route::get('/v1/admin/search', [\App\Http\Controllers\AdminSearchController::class, '__invoke'])->middleware(\App\Http\Middleware\PermissionMiddleware::class . ':reports.view');
    Route::prefix('v1/admin/dashboard')->middleware(\App\Http\Middleware\PermissionMiddleware::class . ':reports.view')->group(function () { Route::get('/overview', [\App\Http\Controllers\DashboardController::class, 'overview']); Route::get('/member-statistics', [\App\Http\Controllers\DashboardController::class, 'memberStatistics']); Route::get('/fellowship-statistics', [\App\Http\Controllers\DashboardController::class, 'fellowshipStatistics']); Route::get('/attendance', [\App\Http\Controllers\DashboardController::class, 'attendance']); Route::get('/annual-summary', [\App\Http\Controllers\DashboardController::class, 'annualSummary']); Route::get('/announcements', [\App\Http\Controllers\DashboardController::class, 'announcements']); Route::get('/upcoming-events', [\App\Http\Controllers\DashboardController::class, 'upcomingEvents']); Route::get('/recent-albums', [\App\Http\Controllers\DashboardController::class, 'recentAlbums']); Route::get('/recent-activities', [\App\Http\Controllers\DashboardController::class, 'recentActivities']); Route::get('/pending-tasks', [\App\Http\Controllers\DashboardController::class, 'pendingTasks']); Route::get('/report-summary', [\App\Http\Controllers\DashboardController::class, 'reportSummary']); });
    Route::prefix('v1/admin/members')->group(function () { Route::get('/statistics', [\App\Http\Controllers\MemberManagementController::class, 'statistics']); Route::get('/duplicates', [\App\Http\Controllers\MemberManagementController::class, 'duplicates']); Route::get('/export', [\App\Http\Controllers\MemberManagementController::class, 'export']); Route::post('/', [\App\Http\Controllers\MemberManagementController::class, 'store']); Route::get('/', [\App\Http\Controllers\MemberManagementController::class, 'index']); Route::get('/{member}', [\App\Http\Controllers\MemberManagementController::class, 'show']); Route::patch('/{member}', [\App\Http\Controllers\MemberManagementController::class, 'update']); Route::post('/{member}/archive', [\App\Http\Controllers\MemberManagementController::class, 'archive']); Route::post('/{member}/restore', [\App\Http\Controllers\MemberManagementController::class, 'restore']); Route::get('/{member}/history', [\App\Http\Controllers\MemberManagementController::class, 'historyTimeline']); Route::post('/{member}/status', [\App\Http\Controllers\MemberManagementController::class, 'status']); Route::get('/{member}/fellowships', [\App\Http\Controllers\MemberManagementController::class, 'fellowships']); Route::post('/{member}/fellowships', [\App\Http\Controllers\MemberManagementController::class, 'assignFellowship']); Route::get('/{member}/baptism', [\App\Http\Controllers\MemberManagementController::class, 'baptism']); Route::post('/{member}/baptism', [\App\Http\Controllers\MemberManagementController::class, 'saveBaptism']); Route::get('/{member}/documents', [\App\Http\Controllers\MemberManagementController::class, 'documents']); Route::post('/{member}/documents', [\App\Http\Controllers\MemberManagementController::class, 'uploadDocument']); Route::get('/{member}/id-card', [\App\Http\Controllers\MemberManagementController::class, 'idCard']); });
    Route::prefix('v1/admin/member-portal')->group(function () {
        Route::get('/overview', [\App\Http\Controllers\MemberPortalAccessController::class, 'overview']);
    });
    Route::prefix('v1/admin/members/{member}/portal')->group(function () {
        Route::get('/', [\App\Http\Controllers\MemberPortalAccessController::class, 'status']);
        Route::post('/link', [\App\Http\Controllers\MemberPortalAccessController::class, 'linkExisting']);
        Route::post('/invite', [\App\Http\Controllers\MemberPortalAccessController::class, 'invite']);
        Route::post('/suspend', [\App\Http\Controllers\MemberPortalAccessController::class, 'suspend']);
        Route::post('/restore', [\App\Http\Controllers\MemberPortalAccessController::class, 'restore']);
        Route::post('/unlink', [\App\Http\Controllers\MemberPortalAccessController::class, 'unlink']);
        Route::post('/invite/revoke', [\App\Http\Controllers\MemberPortalAccessController::class, 'revokeInvitation']);
    });
    Route::prefix('v1/admin')->middleware(PermissionMiddleware::class . ':users.view')->group(function () { Route::get('/users', [\App\Http\Controllers\AdminUserController::class, 'index']); Route::post('/users', [\App\Http\Controllers\AdminUserController::class, 'store']); Route::get('/users/{user}', [\App\Http\Controllers\AdminUserController::class, 'show']); Route::patch('/users/{user}', [\App\Http\Controllers\AdminUserController::class, 'update']); Route::post('/users/{user}/roles', [\App\Http\Controllers\AdminUserController::class, 'assignRoles']); Route::post('/users/{user}/revoke-sessions', [\App\Http\Controllers\AdminUserController::class, 'revokeSessions']); Route::post('/users/{user}/approve', [\App\Http\Controllers\AdminUserController::class, 'approve']); Route::post('/users/{user}/suspend', [\App\Http\Controllers\AdminUserController::class, 'suspend']); Route::post('/users/{user}/activate', [\App\Http\Controllers\AdminUserController::class, 'activate']); Route::get('/roles', [\App\Http\Controllers\AdminUserController::class, 'roles']); Route::put('/roles/{role}/permissions', [\App\Http\Controllers\AdminUserController::class, 'updateRolePermissions']); Route::get('/permissions', [\App\Http\Controllers\AdminUserController::class, 'permissions']); Route::get('/audit-logs', [\App\Http\Controllers\AdminUserController::class, 'auditLogs']); });
    Route::prefix('v1/admin/security')->group(function () { Route::get('/policies', [\App\Http\Controllers\AdminSettingsController::class, 'policies']); Route::put('/policies', [\App\Http\Controllers\AdminSettingsController::class, 'updatePolicies']); Route::get('/audit-logs', [\App\Http\Controllers\AdminSettingsController::class, 'auditLogs']); });
    Route::prefix('v1/admin/security')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\SecurityAccessController::class, 'dashboard']);
        Route::get('/overview', [\App\Http\Controllers\SecurityAccessController::class, 'dashboard']);
        Route::get('/login-activity', [\App\Http\Controllers\SecurityAccessController::class, 'loginActivity']);
        Route::get('/accounts', [\App\Http\Controllers\SecurityAdministrationController::class, 'accounts']);
        Route::get('/invitations', [\App\Http\Controllers\SecurityAdministrationController::class, 'invitations']);
        Route::post('/invitations', [\App\Http\Controllers\SecurityAdministrationController::class, 'createInvitation']);
        Route::post('/invitations/{id}/revoke', [\App\Http\Controllers\SecurityAdministrationController::class, 'revokeInvitation']);
        Route::get('/service-accounts', [\App\Http\Controllers\SecurityAdministrationController::class, 'serviceAccounts']);
        Route::post('/service-accounts', [\App\Http\Controllers\SecurityAdministrationController::class, 'createServiceAccount']);
        Route::post('/service-accounts/{id}/revoke', [\App\Http\Controllers\SecurityAdministrationController::class, 'revokeServiceAccount']);
        Route::get('/health', [\App\Http\Controllers\SystemOperationsController::class, 'health']);
        Route::get('/backups', [\App\Http\Controllers\SystemOperationsController::class, 'backups']);
        Route::get('/alerts', [\App\Http\Controllers\SystemOperationsController::class, 'alerts']);
        Route::post('/alerts/{id}/resolve', [\App\Http\Controllers\SystemOperationsController::class, 'resolveAlert']);
    });
    Route::prefix('v1/admin/branding')->group(function () { Route::get('/', [\App\Http\Controllers\BrandingController::class, 'show']); Route::patch('/', [\App\Http\Controllers\BrandingController::class, 'update']); Route::post('/upload', [\App\Http\Controllers\BrandingController::class, 'upload']); });
    Route::apiResource('members', MemberController::class);
    Route::get('/v1/members/dashboard', [\App\Http\Controllers\MemberDashboardController::class, 'index']);
    Route::prefix('v1/member')->group(function () {
        Route::get('/announcements', [\App\Http\Controllers\MemberPortalController::class, 'announcements']);
        Route::get('/events', [\App\Http\Controllers\MemberPortalController::class, 'events']);
        Route::post('/events/{event}/register', [\App\Http\Controllers\MemberPortalController::class, 'registerEvent']);
        Route::get('/sermons', [\App\Http\Controllers\MemberPortalController::class, 'sermons']);
    Route::get('/search', [\App\Http\Controllers\MemberPortalController::class, 'search']);
        Route::get('/support', [\App\Http\Controllers\MemberPortalController::class, 'support']);
        Route::post('/support', [\App\Http\Controllers\MemberPortalController::class, 'storeSupport']);
    });
    Route::prefix('v1/members')->group(function () {
        Route::get('/', [\App\Http\Controllers\CoreMemberController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\CoreMemberController::class, 'store']);
        Route::get('/{member}', [\App\Http\Controllers\CoreMemberController::class, 'show']);
        Route::patch('/{member}', [\App\Http\Controllers\CoreMemberController::class, 'update']);
    });
    Route::prefix('v1/admin/settings')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminSettingsController::class, 'settings']);
        Route::put('/', [\App\Http\Controllers\AdminSettingsController::class, 'updateSettings']);
        Route::patch('/', [\App\Http\Controllers\AdminSettingsController::class, 'updateSettings']);
    });
    Route::apiResource('announcements', AnnouncementController::class);
    Route::apiResource('fellowship-records', FellowshipRecordController::class)->except(['show']);
    Route::apiResource('families', \App\Http\Controllers\FamilyController::class);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/communication')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\CommunicationController::class, 'dashboard']);
    Route::get('/messages', [\App\Http\Controllers\CommunicationController::class, 'messages']);
    Route::post('/messages', [\App\Http\Controllers\CommunicationController::class, 'storeMessage']);
    Route::patch('/messages/{id}', [\App\Http\Controllers\CommunicationController::class, 'updateMessage']);
    Route::post('/messages/{id}/{action}', [\App\Http\Controllers\CommunicationController::class, 'transition']);
    Route::get('/templates', [\App\Http\Controllers\CommunicationController::class, 'templates']);
    Route::get('/groups', [\App\Http\Controllers\CommunicationController::class, 'groups']);
    Route::get('/deliveries', [\App\Http\Controllers\CommunicationController::class, 'deliveries']);
});

// Step 47: membership lifecycle, baptism, certificates and member records.
Route::get('/v1/public/membership', [\App\Http\Controllers\MembershipLifecycleController::class, 'publicMembership'])->middleware('throttle:30,1');
Route::get('/v1/public/membership/pathways', [\App\Http\Controllers\MembershipLifecycleController::class, 'publicPathways'])->middleware('throttle:30,1');
Route::get('/v1/public/membership/faqs', [\App\Http\Controllers\MembershipLifecycleController::class, 'publicFaqs'])->middleware('throttle:30,1');
Route::post('/v1/public/membership/applications', [\App\Http\Controllers\MembershipLifecycleController::class, 'storePublicApplication'])->middleware('throttle:10,1');
Route::post('/v1/public/baptism/requests', [\App\Http\Controllers\MembershipLifecycleController::class, 'storePublicBaptismRequest'])->middleware('throttle:10,1');
Route::post('/v1/public/membership/verify-certificate', [\App\Http\Controllers\MembershipLifecycleController::class, 'verifyPublicCertificate'])->middleware('throttle:30,1');

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/membership')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MembershipLifecycleController::class, 'dashboard']);
    Route::get('/overview', [\App\Http\Controllers\MembershipLifecycleController::class, 'dashboard']);
    Route::get('/members', [\App\Http\Controllers\MembershipLifecycleController::class, 'members']);
    Route::post('/members', [\App\Http\Controllers\MemberManagementController::class, 'store']);
    Route::get('/members/{member}', [\App\Http\Controllers\MemberManagementController::class, 'show']);
    Route::patch('/members/{member}', [\App\Http\Controllers\MemberManagementController::class, 'update']);
    Route::get('/applications', [\App\Http\Controllers\MembershipLifecycleController::class, 'applications']);
    Route::post('/applications', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeApplication']);
    Route::post('/applications/{id}/assign', [\App\Http\Controllers\MembershipLifecycleController::class, 'applicationAction'])->defaults('action', 'assign');
    Route::post('/applications/{id}/review', [\App\Http\Controllers\MembershipLifecycleController::class, 'applicationAction'])->defaults('action', 'review');
    Route::post('/applications/{id}/approve', [\App\Http\Controllers\MembershipLifecycleController::class, 'applicationAction'])->defaults('action', 'approve');
    Route::post('/applications/{id}/{action}', [\App\Http\Controllers\MembershipLifecycleController::class, 'applicationAction']);
    Route::get('/lifecycle', [\App\Http\Controllers\MembershipLifecycleController::class, 'lifecycle']);
    Route::post('/lifecycle', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeLifecycle']);
    Route::get('/transfers', [\App\Http\Controllers\MembershipLifecycleController::class, 'transfers']);
    Route::post('/transfers', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeTransfer']);
    Route::get('/reports', [\App\Http\Controllers\MembershipLifecycleController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/baptism')->group(function () {
    Route::get('/candidates', [\App\Http\Controllers\MembershipLifecycleController::class, 'baptismCandidates']);
    Route::post('/records', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeBaptismRecord']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/pastor')->group(function () {
    Route::get('/membership-reviews', [\App\Http\Controllers\MembershipLifecycleController::class, 'pastorMembershipReviews']);
    Route::post('/membership-reviews/{id}/recommend', [\App\Http\Controllers\MembershipLifecycleController::class, 'recommendMembership']);
    Route::get('/interviews', [\App\Http\Controllers\MembershipLifecycleController::class, 'pastorInterviews']);
    Route::get('/baptism-reviews', [\App\Http\Controllers\MembershipLifecycleController::class, 'pastorBaptismReviews']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/ceremonies')->group(function () {
    Route::get('/', [\App\Http\Controllers\MembershipLifecycleController::class, 'ceremonies']);
    Route::post('/', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeCeremony']);
    Route::post('/{id}/{action}', [\App\Http\Controllers\MembershipLifecycleController::class, 'ceremonyAction']);
    Route::get('/certificates', [\App\Http\Controllers\MembershipLifecycleController::class, 'certificates']);
    Route::post('/certificates', [\App\Http\Controllers\MembershipLifecycleController::class, 'issueCertificate']);
});
Route::get('/v1/certificates/{number}/verify', [\App\Http\Controllers\MembershipLifecycleController::class, 'verifyCertificate'])->middleware('throttle:30,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/membership')->group(function () {
    Route::get('/', [\App\Http\Controllers\MembershipLifecycleController::class, 'memberOverview']);
    Route::get('/applications', [\App\Http\Controllers\MembershipLifecycleController::class, 'memberApplications']);
    Route::post('/applications', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeApplication']);
    Route::get('/ceremonies', [\App\Http\Controllers\MembershipLifecycleController::class, 'memberCeremonies']);
    Route::post('/ceremonies', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeMemberCeremony']);
    Route::get('/history', [\App\Http\Controllers\MembershipLifecycleController::class, 'memberHistory']);
    Route::get('/id-card', [\App\Http\Controllers\MembershipLifecycleController::class, 'memberIdCard']);
    Route::get('/certificates', [\App\Http\Controllers\MembershipLifecycleController::class, 'memberCertificates']);
    Route::post('/profile-corrections', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeProfileCorrection']);
    Route::post('/transfer-requests', [\App\Http\Controllers\MembershipLifecycleController::class, 'storeMemberTransferRequest']);
});

// Step 50: communication center APIs. External providers remain queue/configuration dependent.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/communications')->group(function () {
    Route::get('/', [\App\Http\Controllers\CommunicationOperationsController::class, 'overview']);
    Route::get('/dashboard', [\App\Http\Controllers\CommunicationOperationsController::class, 'overview']);
    Route::get('/campaigns', [\App\Http\Controllers\CommunicationOperationsController::class, 'campaigns']);
    Route::post('/campaigns', [\App\Http\Controllers\CommunicationOperationsController::class, 'storeCampaign']);
    Route::post('/campaigns/{id}/{action}', [\App\Http\Controllers\CommunicationOperationsController::class, 'campaignAction']);
    Route::get('/templates', [\App\Http\Controllers\CommunicationOperationsController::class, 'templates']);
    Route::post('/templates', [\App\Http\Controllers\CommunicationOperationsController::class, 'storeTemplate']);
    Route::get('/audiences', [\App\Http\Controllers\CommunicationOperationsController::class, 'audiences']);
    Route::post('/audiences/preview', [\App\Http\Controllers\CommunicationOperationsController::class, 'previewAudience']);
    Route::get('/approvals', [\App\Http\Controllers\CommunicationOperationsController::class, 'approvals']);
    Route::get('/deliveries', [\App\Http\Controllers\CommunicationOperationsController::class, 'deliveries']);
    Route::post('/deliveries/{id}/retry', [\App\Http\Controllers\CommunicationOperationsController::class, 'retryDelivery']);
    Route::get('/consents', [\App\Http\Controllers\CommunicationOperationsController::class, 'consents']);
    Route::get('/providers', [\App\Http\Controllers\CommunicationOperationsController::class, 'providers']);
    Route::patch('/providers/{type}', [\App\Http\Controllers\CommunicationOperationsController::class, 'updateProvider']);
    Route::get('/reports', [\App\Http\Controllers\CommunicationOperationsController::class, 'reports']);
    Route::get('/schedules', [\App\Http\Controllers\CommunicationOperationsController::class, 'schedules']);
    Route::get('/emergency-notices', [\App\Http\Controllers\CommunicationOperationsController::class, 'emergencyNotices']);
    Route::post('/emergency-notices', [\App\Http\Controllers\CommunicationOperationsController::class, 'storeEmergency']);
    Route::post('/emergency-notices/{id}/approve', [\App\Http\Controllers\CommunicationOperationsController::class, 'emergencyApprove']);
    Route::get('/newsletters', [\App\Http\Controllers\CommunicationCenterController::class, 'newsletters']);
    Route::post('/newsletters', [\App\Http\Controllers\CommunicationCenterController::class, 'storeNewsletter']);
    Route::get('/bulletins', [\App\Http\Controllers\CommunicationCenterController::class, 'bulletin']);
    Route::post('/bulletins', [\App\Http\Controllers\CommunicationCenterController::class, 'storeBulletin']);
    Route::post('/{type}/{id}/publish', [\App\Http\Controllers\CommunicationCenterController::class, 'publishContent']);
});

// Steps 51–54: digital archive, knowledge search and learning academy cores.
Route::get('/v1/public/history', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'publicHistory'])->middleware('throttle:30,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/archive')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'archiveDashboard']);
    Route::get('/collections', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'archiveCollections']);
    Route::post('/collections', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'storeArchiveCollection']);
    Route::get('/records', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'archiveRecords']);
    Route::post('/records', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'storeArchiveRecord']);
    Route::post('/records/{id}/{action}', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'archiveAction']);
    Route::get('/search', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'archiveSearch']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/archive')->group(function () {
    Route::get('/', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'memberLibrary']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/knowledge')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'knowledgeDashboard']);
    Route::get('/collections', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'knowledgeCollections']);
    Route::post('/collections', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'storeKnowledgeCollection']);
    Route::get('/sources', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'knowledgeSources']);
    Route::post('/sources', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'storeKnowledgeSource']);
    Route::get('/search', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'knowledgeSearch']);
    Route::post('/assistant/ask', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'knowledgeAsk']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/academy')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyDashboard']);
    Route::get('/programs', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyPrograms']);
    Route::get('/courses', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyCourses']);
    Route::post('/courses', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'storeAcademyCourse']);
    Route::get('/courses/{course}/lessons', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyLessons']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/academy')->group(function () {
    Route::get('/', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'myAcademy']);
    Route::get('/catalog', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyCourses']);
    Route::post('/courses/{course}/enroll', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'enrollAcademy']);
    Route::post('/lessons/{lesson}/progress', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyProgress']);
    Route::post('/lessons/{lesson}/notes', [\App\Http\Controllers\ArchiveKnowledgeAcademyController::class, 'academyNote']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/website')->group(function () {
    Route::get('/cms-overview', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'overview']);
    Route::get('/pages/{page}/versions', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'versions']);
    Route::post('/pages/{page}/submit', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'submit']);
    Route::post('/pages/{page}/{decision}', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'review']);
    Route::get('/pages/{page}/preview', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'preview']);
    Route::get('/redirects', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'redirects']);
    Route::post('/redirects', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'storeRedirect']);
    Route::get('/pages/{page}/translations', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'translations']);
    Route::post('/pages/{page}/translations', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'storeTranslation']);
    Route::get('/pages/{page}/seo', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'seo']);
    Route::patch('/pages/{page}/seo', [\App\Http\Controllers\WebsiteCmsEnhancementController::class, 'updateSeo']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member')->group(function () {
    Route::get('/inbox', [\App\Http\Controllers\CommunicationCenterController::class, 'inbox']);
    Route::get('/inbox/{id}', [\App\Http\Controllers\CommunicationCenterController::class, 'conversation']);
    Route::post('/inbox', [\App\Http\Controllers\CommunicationCenterController::class, 'startConversation']);
    Route::post('/inbox/{id}/messages', [\App\Http\Controllers\CommunicationCenterController::class, 'reply']);
    Route::get('/communication-preferences', [\App\Http\Controllers\CommunicationCenterController::class, 'preferences']);
    Route::patch('/communication-preferences', [\App\Http\Controllers\CommunicationCenterController::class, 'updatePreferences']);
    Route::post('/communication-preferences/unsubscribe', [\App\Http\Controllers\CommunicationCenterController::class, 'unsubscribe']);
    Route::post('/communication-preferences/unsubscribe-token', [\App\Http\Controllers\CommunicationOperationsController::class, 'issueUnsubscribeToken']);
    Route::get('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'memberDocuments']);
    Route::post('/document-requests', [\App\Http\Controllers\DocumentManagementController::class, 'memberRequest']);
});

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/secretary')->group(function () {
    Route::get('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'secretaryDocuments']);
    Route::post('/meeting-minutes', [\App\Http\Controllers\DocumentManagementController::class, 'storeMinutes']);
    Route::post('/official-letters', [\App\Http\Controllers\DocumentManagementController::class, 'storeLetter']);
    Route::get('/correspondence', [\App\Http\Controllers\DocumentManagementController::class, 'letters']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/pastor')->group(function () {
    Route::get('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'pastorDocuments']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/committee')->group(function () {
    Route::get('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'committeeDocuments']);
    Route::get('/resolutions', [\App\Http\Controllers\DocumentManagementController::class, 'resolutions']);
    Route::post('/resolutions', [\App\Http\Controllers\DocumentManagementController::class, 'storeResolution']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/staff')->group(function () {
    Route::get('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'staffDocuments']);
});

Route::post('/v1/public/communications/webhooks/{provider}', [\App\Http\Controllers\CommunicationOperationsController::class, 'webhook'])->middleware('throttle:120,1');
Route::post('/v1/public/communications/unsubscribe', [\App\Http\Controllers\CommunicationOperationsController::class, 'publicUnsubscribe'])->middleware('throttle:20,1');

Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/announcements')->group(function () {
    Route::get('/statistics', [\App\Http\Controllers\AnnouncementManagementController::class, 'statistics']);
    Route::get('/analytics', [\App\Http\Controllers\AnnouncementManagementController::class, 'analytics']);
    Route::get('/categories', [\App\Http\Controllers\AnnouncementManagementController::class, 'categories']);
    Route::get('/types', [\App\Http\Controllers\AnnouncementManagementController::class, 'types']);
    Route::get('/', [\App\Http\Controllers\AnnouncementManagementController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\AnnouncementManagementController::class, 'store']);
    Route::get('/{announcement}', [\App\Http\Controllers\AnnouncementManagementController::class, 'show']);
    Route::patch('/{announcement}', [\App\Http\Controllers\AnnouncementManagementController::class, 'update']);
    Route::post('/{announcement}/duplicate', [\App\Http\Controllers\AnnouncementManagementController::class, 'duplicate']);
    Route::post('/{announcement}/submit', [\App\Http\Controllers\AnnouncementManagementController::class, 'submit']);
    Route::post('/{announcement}/approve', [\App\Http\Controllers\AnnouncementManagementController::class, 'approve']);
    Route::post('/{announcement}/request-revision', [\App\Http\Controllers\AnnouncementManagementController::class, 'revision']);
    Route::post('/{announcement}/publish', [\App\Http\Controllers\AnnouncementManagementController::class, 'publish']);
    Route::post('/{announcement}/schedule', [\App\Http\Controllers\AnnouncementManagementController::class, 'schedule']);
    Route::post('/{announcement}/unpublish', [\App\Http\Controllers\AnnouncementManagementController::class, 'unpublish']);
    Route::post('/{announcement}/archive', [\App\Http\Controllers\AnnouncementManagementController::class, 'archive']);
    Route::post('/{announcement}/restore', [\App\Http\Controllers\AnnouncementManagementController::class, 'restore']);
    Route::get('/{announcement}/history', [\App\Http\Controllers\AnnouncementManagementController::class, 'history']);
    Route::get('/{announcement}/analytics', [\App\Http\Controllers\AnnouncementManagementController::class, 'articleAnalytics']);
    Route::post('/{announcement}/attachments', [\App\Http\Controllers\AnnouncementManagementController::class, 'attach']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/announcement-categories')->group(function () {
    Route::post('/', [\App\Http\Controllers\AnnouncementManagementController::class, 'createCategory']);
    Route::patch('/{category}', [\App\Http\Controllers\AnnouncementManagementController::class, 'updateCategory']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/announcements')->group(function () {
    Route::get('/', [\App\Http\Controllers\AnnouncementManagementController::class, 'memberIndex']);
    Route::post('/{announcement}/read', [\App\Http\Controllers\AnnouncementManagementController::class, 'markRead']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/fellowship/announcements')->group(function () {
    Route::get('/', [\App\Http\Controllers\AnnouncementManagementController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\AnnouncementManagementController::class, 'store']);
});

// Phase 11 gallery API. Public responses expose approved metadata only; originals remain private.
Route::prefix('v1/public/gallery')->middleware('throttle:30,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\PublicController::class, 'gallery']);
    Route::get('/albums', [\App\Http\Controllers\GalleryManagementController::class, 'publicAlbums']);
    Route::get('/albums/{slug}', [\App\Http\Controllers\GalleryManagementController::class, 'publicAlbum']);
    Route::get('/photos/{photo}', [\App\Http\Controllers\PublicController::class, 'galleryPhoto']);
    Route::get('/videos', [\App\Http\Controllers\PublicController::class, 'galleryVideos']);
    Route::get('/videos/{slug}', [\App\Http\Controllers\PublicController::class, 'galleryVideo']);
    Route::get('/featured', [\App\Http\Controllers\GalleryManagementController::class, 'featured']);
    Route::get('/categories', [\App\Http\Controllers\GalleryManagementController::class, 'publicCategories']);
    Route::get('/media/{media}', [\App\Http\Controllers\GalleryManagementController::class, 'publicMedia']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/gallery')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\GalleryManagementController::class, 'overview']);
    Route::get('/statistics', [\App\Http\Controllers\GalleryManagementController::class, 'statistics']);
    Route::get('/categories', [\App\Http\Controllers\GalleryManagementController::class, 'categories']);
    Route::post('/categories', [\App\Http\Controllers\GalleryManagementController::class, 'createCategory']);
    Route::patch('/categories/{category}', [\App\Http\Controllers\GalleryManagementController::class, 'updateCategory']);
    Route::get('/media', [\App\Http\Controllers\GalleryManagementController::class, 'mediaLibrary']);
    Route::get('/media/{media}/usage', [\App\Http\Controllers\GalleryManagementController::class, 'mediaUsage']);
    Route::get('/media/{media}/download', [\App\Http\Controllers\GalleryManagementController::class, 'downloadMedia']);
    Route::get('/storage', [\App\Http\Controllers\GalleryManagementController::class, 'storageSummary']);
    Route::get('/consents', [\App\Http\Controllers\GalleryManagementController::class, 'consents']);
    Route::post('/consents', [\App\Http\Controllers\GalleryManagementController::class, 'createConsent']);
    Route::post('/consents/{consent}/withdraw', [\App\Http\Controllers\GalleryManagementController::class, 'withdrawConsent']);
    Route::get('/photos/{photo}', [\App\Http\Controllers\GalleryManagementController::class, 'photo']);
    Route::patch('/photos/{photo}', [\App\Http\Controllers\GalleryManagementController::class, 'updatePhoto']);
    Route::post('/photos/{photo}/approve', [\App\Http\Controllers\GalleryManagementController::class, 'approvePhoto']);
    Route::post('/photos/{photo}/archive', [\App\Http\Controllers\GalleryManagementController::class, 'archivePhoto']);
    Route::post('/photos/{photo}/retry-processing', [\App\Http\Controllers\GalleryManagementController::class, 'retryProcessing']);
    Route::get('/albums', [\App\Http\Controllers\GalleryManagementController::class, 'albums']);
    Route::post('/albums', [\App\Http\Controllers\GalleryManagementController::class, 'storeAlbum']);
    Route::get('/albums/{album}', [\App\Http\Controllers\GalleryManagementController::class, 'show']);
    Route::patch('/albums/{album}', [\App\Http\Controllers\GalleryManagementController::class, 'updateAlbum']);
    Route::get('/albums/{album}/photos', [\App\Http\Controllers\GalleryManagementController::class, 'photos']);
    Route::post('/albums/{album}/photos', [\App\Http\Controllers\GalleryManagementController::class, 'uploadPhotos']);
    Route::post('/albums/{album}/cover', [\App\Http\Controllers\GalleryManagementController::class, 'setCover']);
    Route::get('/albums/{album}/history', [\App\Http\Controllers\GalleryManagementController::class, 'history']);
    Route::get('/albums/{album}/analytics', [\App\Http\Controllers\GalleryManagementController::class, 'analytics']);
    Route::post('/albums/{album}/submit', [\App\Http\Controllers\GalleryManagementController::class, 'submit']);
    Route::post('/albums/{album}/approve', [\App\Http\Controllers\GalleryManagementController::class, 'approve']);
    Route::post('/albums/{album}/publish', [\App\Http\Controllers\GalleryManagementController::class, 'publish']);
    Route::post('/albums/{album}/unpublish', [\App\Http\Controllers\GalleryManagementController::class, 'unpublish']);
    Route::post('/albums/{album}/archive', [\App\Http\Controllers\GalleryManagementController::class, 'archive']);
    Route::post('/albums/{album}/restore', [\App\Http\Controllers\GalleryManagementController::class, 'restore']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/gallery')->group(function () {
    Route::get('/albums', [\App\Http\Controllers\GalleryManagementController::class, 'memberAlbums']);
    Route::get('/albums/{slug}', [\App\Http\Controllers\GalleryManagementController::class, 'publicAlbum']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/fellowship/gallery')->group(function () {
    Route::get('/albums', [\App\Http\Controllers\GalleryManagementController::class, 'fellowshipAlbums']);
    Route::post('/albums', [\App\Http\Controllers\GalleryManagementController::class, 'storeAlbum']);
    Route::get('/albums/{slug}', [\App\Http\Controllers\GalleryManagementController::class, 'publicAlbum']);
});

// Phase 12 event, worship, venue, registration, and program APIs.
Route::prefix('v1/public')->middleware('throttle:30,1')->group(function () {
    Route::get('/events', [\App\Http\Controllers\EventManagementController::class, 'publicEvents']);
    Route::get('/events/{slug}', [\App\Http\Controllers\EventManagementController::class, 'publicEvent']);
    Route::post('/events/{slug}/register', [\App\Http\Controllers\EventManagementController::class, 'publicRegister']);
    Route::get('/worship-services', [\App\Http\Controllers\EventManagementController::class, 'publicWorshipSchedules']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/events/overview', [\App\Http\Controllers\EventManagementController::class, 'overview']);
    Route::get('/events/statistics', [\App\Http\Controllers\EventManagementController::class, 'statistics']);
    Route::get('/events/calendar', [\App\Http\Controllers\EventManagementController::class, 'calendar']);
    Route::get('/events/categories', [\App\Http\Controllers\EventManagementController::class, 'categories']);
    Route::post('/events/categories', [\App\Http\Controllers\EventManagementController::class, 'createCategory']);
    Route::patch('/events/categories/{category}', [\App\Http\Controllers\EventManagementController::class, 'updateCategory']);
    Route::get('/event-categories', [\App\Http\Controllers\EventManagementController::class, 'categories']);
    Route::post('/event-categories', [\App\Http\Controllers\EventManagementController::class, 'createCategory']);
    Route::patch('/event-categories/{category}', [\App\Http\Controllers\EventManagementController::class, 'updateCategory']);
    Route::get('/venues', [\App\Http\Controllers\EventManagementController::class, 'venues']);
    Route::post('/venues', [\App\Http\Controllers\EventManagementController::class, 'createVenue']);
    Route::patch('/venues/{venue}', [\App\Http\Controllers\EventManagementController::class, 'updateVenue']);
    Route::get('/venue-bookings', [\App\Http\Controllers\EventManagementController::class, 'bookings']);
    Route::post('/venue-bookings', [\App\Http\Controllers\EventManagementController::class, 'createBooking']);
    Route::post('/venue-bookings/{booking}/approve', [\App\Http\Controllers\EventManagementController::class, 'approveBooking']);
    Route::post('/venue-bookings/{booking}/cancel', [\App\Http\Controllers\EventManagementController::class, 'cancelBooking']);
    Route::get('/worship-schedules', [\App\Http\Controllers\EventManagementController::class, 'worshipSchedules']);
    Route::post('/worship-schedules', [\App\Http\Controllers\EventManagementController::class, 'createWorshipSchedule']);
    Route::patch('/worship-schedules/{schedule}', [\App\Http\Controllers\EventManagementController::class, 'updateWorshipSchedule']);
    Route::get('/events', [\App\Http\Controllers\EventManagementController::class, 'index']);
    Route::post('/events', [\App\Http\Controllers\EventManagementController::class, 'store']);
    Route::get('/events/{event}', [\App\Http\Controllers\EventManagementController::class, 'show']);
    Route::patch('/events/{event}', [\App\Http\Controllers\EventManagementController::class, 'update']);
    Route::post('/events/{event}/submit', [\App\Http\Controllers\EventManagementController::class, 'submit']);
    Route::post('/events/{event}/approve', [\App\Http\Controllers\EventManagementController::class, 'approve']);
    Route::post('/events/{event}/request-revision', [\App\Http\Controllers\EventManagementController::class, 'revision']);
    Route::post('/events/{event}/publish', [\App\Http\Controllers\EventManagementController::class, 'publish']);
    Route::post('/events/{event}/cancel', [\App\Http\Controllers\EventManagementController::class, 'cancel']);
    Route::post('/events/{event}/complete', [\App\Http\Controllers\EventManagementController::class, 'complete']);
    Route::post('/events/{event}/archive', [\App\Http\Controllers\EventManagementController::class, 'archive']);
    Route::get('/events/{event}/program', [\App\Http\Controllers\EventManagementController::class, 'program']);
    Route::post('/events/{event}/program', [\App\Http\Controllers\EventManagementController::class, 'addProgramItem']);
    Route::get('/events/{event}/registrations', [\App\Http\Controllers\EventManagementController::class, 'registrations']);
    Route::post('/events/{event}/registrations', [\App\Http\Controllers\EventManagementController::class, 'register']);
    Route::post('/events/{event}/registrations/{registration}/confirm', [\App\Http\Controllers\EventManagementController::class, 'confirmRegistration']);
    Route::get('/events/{event}/history', [\App\Http\Controllers\EventManagementController::class, 'historyTimeline']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member')->group(function () {
    Route::get('/events', [\App\Http\Controllers\EventManagementController::class, 'memberEvents']);
    Route::post('/events/{event}/register', [\App\Http\Controllers\EventManagementController::class, 'register']);
    Route::get('/event-registrations', [\App\Http\Controllers\EventManagementController::class, 'myRegistrations']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/fellowship')->group(function () {
    Route::get('/events', [\App\Http\Controllers\EventManagementController::class, 'fellowshipEvents']);
    Route::post('/events', [\App\Http\Controllers\EventManagementController::class, 'store']);
});

// Phase 14 finance API. Financial data is private, permissioned, and never a payment processor.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/finance')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\FinanceManagementController::class, 'overview']);
    Route::get('/statistics', [\App\Http\Controllers\FinanceManagementController::class, 'statistics']);
    Route::get('/reports', [\App\Http\Controllers\FinanceManagementController::class, 'reports']);
    Route::get('/settings', [\App\Http\Controllers\FinanceManagementController::class, 'settings']);
    Route::patch('/settings', [\App\Http\Controllers\FinanceManagementController::class, 'updateSettings']);
    Route::get('/approvals', [\App\Http\Controllers\FinanceManagementController::class, 'approvals']);
    Route::post('/approvals/{id}/decision', [\App\Http\Controllers\FinanceManagementController::class, 'decideApproval']);
    Route::post('/years', [\App\Http\Controllers\FinanceManagementController::class, 'storeYear']);
    Route::post('/years/{year}/close', [\App\Http\Controllers\FinanceManagementController::class, 'closeYear']);
    Route::post('/accounts', [\App\Http\Controllers\FinanceManagementController::class, 'storeAccount']);
    Route::post('/funds', [\App\Http\Controllers\FinanceManagementController::class, 'storeFund']);
    Route::get('/journals', [\App\Http\Controllers\FinanceManagementController::class, 'journals']);
    Route::post('/journals', [\App\Http\Controllers\FinanceManagementController::class, 'storeJournal']);
    Route::post('/journals/{journal}/post', [\App\Http\Controllers\FinanceManagementController::class, 'postJournal']);
    Route::post('/journals/{journal}/reverse', [\App\Http\Controllers\FinanceManagementController::class, 'reverseJournal']);
    Route::get('/ledger', [\App\Http\Controllers\FinanceManagementController::class, 'ledger']);
    Route::get('/trial-balance', [\App\Http\Controllers\FinanceManagementController::class, 'trialBalance']);
    Route::get('/payment-requests', [\App\Http\Controllers\FinanceManagementController::class, 'paymentRequests']);
    Route::post('/payment-requests', [\App\Http\Controllers\FinanceManagementController::class, 'storePaymentRequest']);
    Route::post('/payment-requests/{id}/approve', [\App\Http\Controllers\FinanceManagementController::class, 'approvePaymentRequest']);
    Route::get('/statements', [\App\Http\Controllers\FinanceManagementController::class, 'statements']);
    Route::post('/reconciliations', [\App\Http\Controllers\FinanceManagementController::class, 'storeReconciliation']);
    Route::post('/reconciliations/{id}/complete', [\App\Http\Controllers\FinanceManagementController::class, 'completeReconciliation']);
    Route::get('/{type}', [\App\Http\Controllers\FinanceManagementController::class, 'index']);
    Route::post('/{type}', [\App\Http\Controllers\FinanceManagementController::class, 'storeTransaction']);
    Route::post('/offerings/batches', [\App\Http\Controllers\FinanceManagementController::class, 'storeOffering']);
    Route::post('/{type}/{id}/{action}', [\App\Http\Controllers\FinanceManagementController::class, 'action']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/education')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\EducationManagementController::class, 'dashboard']);
    Route::get('/overview', [\App\Http\Controllers\EducationManagementController::class, 'dashboard']);
    Route::get('/departments', [\App\Http\Controllers\EducationManagementController::class, 'departments']);
    Route::post('/departments', [\App\Http\Controllers\EducationManagementController::class, 'storeDepartment']);
    Route::patch('/departments/{department}', [\App\Http\Controllers\EducationManagementController::class, 'updateDepartment']);
    Route::get('/classes', [\App\Http\Controllers\EducationManagementController::class, 'classes']);
    Route::post('/classes', [\App\Http\Controllers\EducationManagementController::class, 'storeClass']);
    Route::patch('/classes/{class}', [\App\Http\Controllers\EducationManagementController::class, 'updateClass']);
    Route::get('/courses', [\App\Http\Controllers\EducationManagementController::class, 'courses']);
    Route::post('/courses', [\App\Http\Controllers\EducationManagementController::class, 'storeCourse']);
    Route::patch('/courses/{course}', [\App\Http\Controllers\EducationManagementController::class, 'updateCourse']);
    Route::get('/enrollments', [\App\Http\Controllers\EducationManagementController::class, 'enrollments']);
    Route::post('/enrollments/{enrollment}/{action}', [\App\Http\Controllers\EducationManagementController::class, 'enrollmentAction']);
    Route::get('/reports', [\App\Http\Controllers\EducationManagementController::class, 'dashboard']);
    Route::get('/students', [\App\Http\Controllers\EducationManagementController::class, 'students']);
    Route::post('/students', [\App\Http\Controllers\EducationManagementController::class, 'storeStudent']);
    Route::get('/teachers', [\App\Http\Controllers\EducationManagementController::class, 'teachers']);
    Route::post('/teachers', [\App\Http\Controllers\EducationManagementController::class, 'storeTeacher']);
    Route::post('/enrollments', [\App\Http\Controllers\EducationManagementController::class, 'enroll']);
    Route::get('/sessions', [\App\Http\Controllers\EducationManagementController::class, 'sessions']);
    Route::post('/sessions', [\App\Http\Controllers\EducationManagementController::class, 'storeSession']);
    Route::post('/sessions/{session}/attendance', [\App\Http\Controllers\EducationManagementController::class, 'recordAttendance']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/contributions')->group(function () {
    Route::get('/', [\App\Http\Controllers\FinanceManagementController::class, 'memberContributions']);
    Route::get('/receipts', [\App\Http\Controllers\FinanceManagementController::class, 'memberContributions']);
});

// Phase 15 centralized reports and Phase 16 member portal APIs.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/reports')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\ReportManagementController::class, 'overview']);
    Route::get('/executive', [\App\Http\Controllers\ReportManagementController::class, 'executive']);
    Route::get('/catalog', [\App\Http\Controllers\ReportManagementController::class, 'catalog']);
    Route::get('/runs', [\App\Http\Controllers\ReportManagementController::class, 'runs']);
    Route::post('/generate', [\App\Http\Controllers\ReportManagementController::class, 'generate']);
    Route::post('/runs/{id}/exports', [\App\Http\Controllers\ReportManagementController::class, 'export']);
    Route::get('/runs/{id}', [\App\Http\Controllers\ReportManagementController::class, 'run']);
    Route::get('/custom', [\App\Http\Controllers\ReportManagementController::class, 'custom']);
    Route::post('/custom', [\App\Http\Controllers\ReportManagementController::class, 'storeCustom']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MemberPortalController::class, 'dashboard']);
    Route::get('/profile', [\App\Http\Controllers\MemberPortalController::class, 'profile']);
    Route::patch('/profile', [\App\Http\Controllers\MemberPortalController::class, 'updateProfile']);
    Route::get('/digital-id', [\App\Http\Controllers\MemberPortalController::class, 'digitalId']);
    Route::get('/family', [\App\Http\Controllers\MemberPortalController::class, 'family']);
    Route::post('/family/requests', [\App\Http\Controllers\MemberPortalController::class, 'requestFamilyChange']);
    Route::get('/fellowships', [\App\Http\Controllers\MemberPortalController::class, 'fellowships']);
    Route::get('/ministries', [\App\Http\Controllers\MemberPortalController::class, 'ministries']);
    Route::get('/giving', [\App\Http\Controllers\MemberPortalController::class, 'giving']);
    Route::get('/attendance/history', [\App\Http\Controllers\MemberPortalController::class, 'attendance']);
    Route::get('/privacy', [\App\Http\Controllers\MemberPortalController::class, 'privacy']);
    Route::patch('/privacy', [\App\Http\Controllers\MemberPortalController::class, 'updatePrivacy']);
    Route::get('/settings', [\App\Http\Controllers\MemberPortalController::class, 'settings']);
    Route::patch('/settings', [\App\Http\Controllers\MemberPortalController::class, 'updateSettings']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/system-health')->group(function () {
    Route::get('/', [\App\Http\Controllers\SystemHealthController::class, 'show']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/system')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\SystemOperationsController::class, 'dashboard']);
    Route::get('/health', [\App\Http\Controllers\SystemOperationsController::class, 'health']);
    Route::post('/health/check', [\App\Http\Controllers\SystemOperationsController::class, 'check']);
    Route::get('/services', [\App\Http\Controllers\SystemOperationsController::class, 'services']);
    Route::get('/security-alerts', [\App\Http\Controllers\SystemOperationsController::class, 'alerts']);
    Route::patch('/security-alerts/{id}', [\App\Http\Controllers\SystemOperationsController::class, 'updateAlert']);
    Route::get('/backups', [\App\Http\Controllers\SystemOperationsController::class, 'backups']);
    Route::post('/backups', [\App\Http\Controllers\SystemOperationsController::class, 'requestBackup']);
    Route::get('/backups/{id}', [\App\Http\Controllers\SystemOperationsController::class, 'backup']);
    Route::post('/backups/{id}/verify', [\App\Http\Controllers\SystemOperationsController::class, 'verifyBackup']);
    Route::get('/backup-schedules', [\App\Http\Controllers\SystemOperationsController::class, 'schedules']);
    Route::post('/backup-schedules', [\App\Http\Controllers\SystemOperationsController::class, 'storeSchedule']);
    Route::get('/restore-tests', [\App\Http\Controllers\SystemOperationsController::class, 'restoreTests']);
    Route::post('/restore-tests', [\App\Http\Controllers\SystemOperationsController::class, 'requestRestoreTest']);
    Route::get('/incidents', [\App\Http\Controllers\SystemOperationsController::class, 'incidents']);
    Route::post('/incidents', [\App\Http\Controllers\SystemOperationsController::class, 'storeIncident']);
    Route::get('/logs', [\App\Http\Controllers\SystemOperationsController::class, 'logs']);
    Route::get('/readiness', [\App\Http\Controllers\SystemOperationsController::class, 'readiness']);
    Route::get('/settings', [\App\Http\Controllers\SystemOperationsController::class, 'settings']);
    Route::patch('/settings', [\App\Http\Controllers\SystemOperationsController::class, 'updateSettings']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/launch')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\LaunchReadinessController::class, 'overview']);
    Route::get('/checklist', [\App\Http\Controllers\LaunchReadinessController::class, 'checklist']);
    Route::patch('/checklist/{id}', [\App\Http\Controllers\LaunchReadinessController::class, 'updateChecklist']);
    Route::get('/uat/scenarios', [\App\Http\Controllers\LaunchReadinessController::class, 'scenarios']);
    Route::post('/uat/scenarios/{id}/runs', [\App\Http\Controllers\LaunchReadinessController::class, 'runScenario']);
    Route::get('/defects', [\App\Http\Controllers\LaunchReadinessController::class, 'defects']);
    Route::post('/defects', [\App\Http\Controllers\LaunchReadinessController::class, 'storeDefect']);
    Route::patch('/defects/{id}', [\App\Http\Controllers\LaunchReadinessController::class, 'updateDefect']);
    Route::get('/configuration', [\App\Http\Controllers\LaunchReadinessController::class, 'configuration']);
    Route::post('/configuration', [\App\Http\Controllers\LaunchReadinessController::class, 'saveConfiguration']);
    Route::get('/training', [\App\Http\Controllers\LaunchReadinessController::class, 'training']);
    Route::post('/training', [\App\Http\Controllers\LaunchReadinessController::class, 'saveTraining']);
    Route::get('/approvals', [\App\Http\Controllers\LaunchReadinessController::class, 'approvals']);
    Route::post('/approvals', [\App\Http\Controllers\LaunchReadinessController::class, 'storeApproval']);
    Route::get('/release-history', [\App\Http\Controllers\LaunchReadinessController::class, 'releaseHistory']);
    Route::get('/monitoring', [\App\Http\Controllers\LaunchReadinessController::class, 'monitoring']);
    Route::get('/support-incidents', [\App\Http\Controllers\LaunchReadinessController::class, 'supportIncidents']);
    Route::post('/support-incidents', [\App\Http\Controllers\LaunchReadinessController::class, 'storeSupportIncident']);
    Route::patch('/support-incidents/{id}', [\App\Http\Controllers\LaunchReadinessController::class, 'updateSupportIncident']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/analytics')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\AnalyticsController::class, 'overview']);
    Route::get('/executive', [\App\Http\Controllers\AnalyticsController::class, 'executive']);
    Route::get('/membership', [\App\Http\Controllers\AnalyticsController::class, 'membership']);
    Route::get('/worship', [\App\Http\Controllers\AnalyticsController::class, 'worship']);
    Route::get('/ministries', [\App\Http\Controllers\AnalyticsController::class, 'ministries']);
    Route::get('/volunteers', [\App\Http\Controllers\AnalyticsController::class, 'volunteers']);
    Route::get('/education', [\App\Http\Controllers\AnalyticsController::class, 'education']);
    Route::get('/finance', [\App\Http\Controllers\AnalyticsController::class, 'finance']);
    Route::get('/assets', [\App\Http\Controllers\AnalyticsController::class, 'assets']);
    Route::get('/facilities', [\App\Http\Controllers\AnalyticsController::class, 'facilities']);
    Route::get('/events', [\App\Http\Controllers\AnalyticsController::class, 'events']);
    Route::get('/media', [\App\Http\Controllers\AnalyticsController::class, 'media']);
    Route::get('/operations', [\App\Http\Controllers\AnalyticsController::class, 'operations']);
    Route::get('/security', [\App\Http\Controllers\AnalyticsController::class, 'security']);
    Route::get('/metric-definitions', [\App\Http\Controllers\AnalyticsController::class, 'metricDefinitions']);
    Route::get('/data-quality', [\App\Http\Controllers\AnalyticsController::class, 'dataQuality']);
    Route::post('/data-quality/run', [\App\Http\Controllers\AnalyticsController::class, 'runDataQuality']);
    Route::get('/dashboards', [\App\Http\Controllers\AnalyticsController::class, 'dashboards']);
    Route::post('/dashboards', [\App\Http\Controllers\AnalyticsController::class, 'storeDashboard']);
    Route::get('/reports', [\App\Http\Controllers\AnalyticsController::class, 'reports']);
    Route::post('/reports', [\App\Http\Controllers\AnalyticsController::class, 'storeReport']);
    Route::post('/reports/{id}/preview', [\App\Http\Controllers\AnalyticsController::class, 'previewReport']);
    Route::post('/reports/{id}/export', [\App\Http\Controllers\AnalyticsController::class, 'exportReport']);
    Route::get('/schedules', [\App\Http\Controllers\AnalyticsController::class, 'schedules']);
    Route::post('/schedules', [\App\Http\Controllers\AnalyticsController::class, 'storeSchedule']);
    Route::get('/audit-logs', [\App\Http\Controllers\AnalyticsController::class, 'auditLogs']);
});
Route::get('/v1/health', [\App\Http\Controllers\SystemHealthController::class, 'publicHealth'])->middleware('throttle:30,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/ministries/overview', [\App\Http\Controllers\MinistryManagementController::class, 'overview']);
    Route::get('/ministries/dashboard', [\App\Http\Controllers\MinistryManagementController::class, 'overview']);
    Route::get('/ministries/categories', [\App\Http\Controllers\MinistryManagementController::class, 'categories']);
    Route::get('/ministries', [\App\Http\Controllers\MinistryManagementController::class, 'index']);
    Route::post('/ministries', [\App\Http\Controllers\MinistryManagementController::class, 'store']);
    Route::get('/ministries/{ministry}', [\App\Http\Controllers\MinistryManagementController::class, 'show']);
    Route::post('/ministries/{ministry}/members', [\App\Http\Controllers\MinistryManagementController::class, 'addMember']);
    Route::post('/ministries/{ministry}/leaders', [\App\Http\Controllers\MinistryManagementController::class, 'addLeader']);
    Route::get('/committees', [\App\Http\Controllers\MinistryManagementController::class, 'committees']);
    Route::get('/church-leadership', [\App\Http\Controllers\MinistryManagementController::class, 'leadership']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/ministry')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MinistryManagementController::class, 'portal']);
    Route::get('/my-ministries', [\App\Http\Controllers\MinistryManagementController::class, 'portal']);
});

// Steps 25–30 core workspaces: HR, CRM, archives, worship and analytics.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/hr/dashboard', [\App\Http\Controllers\Step2530Controller::class, 'hr']);
    Route::get('/hr/overview', [\App\Http\Controllers\Step2530Controller::class, 'hr']);
    Route::get('/hr/staff', [\App\Http\Controllers\Step2530Controller::class, 'staff']);
    Route::post('/hr/staff', [\App\Http\Controllers\Step2530Controller::class, 'storeStaff']);
    Route::get('/crm/dashboard', [\App\Http\Controllers\Step2530Controller::class, 'crm']);
    Route::post('/crm/visitors', [\App\Http\Controllers\Step2530Controller::class, 'storeVisitor']);
    Route::get('/documents/dashboard', [\App\Http\Controllers\DocumentManagementController::class, 'overview']);
    Route::get('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'index']);
    Route::post('/documents', [\App\Http\Controllers\DocumentManagementController::class, 'store']);
    Route::get('/documents/{id}', [\App\Http\Controllers\DocumentManagementController::class, 'show'])->whereNumber('id');
    Route::patch('/documents/{id}', [\App\Http\Controllers\DocumentManagementController::class, 'update'])->whereNumber('id');
    Route::post('/documents/{id}/versions', [\App\Http\Controllers\DocumentManagementController::class, 'uploadVersion']);
    Route::get('/documents/{id}/versions', [\App\Http\Controllers\DocumentManagementController::class, 'versions']);
    Route::post('/documents/{id}/submit-review', [\App\Http\Controllers\DocumentManagementController::class, 'submitReview']);
    Route::post('/documents/{id}/approve', [\App\Http\Controllers\DocumentManagementController::class, 'approve']);
    Route::post('/documents/{id}/request-changes', [\App\Http\Controllers\DocumentManagementController::class, 'requestChanges']);
    Route::post('/documents/{id}/archive', [\App\Http\Controllers\DocumentManagementController::class, 'archive']);
    Route::post('/documents/{id}/restore', [\App\Http\Controllers\DocumentManagementController::class, 'restore']);
    Route::get('/documents/{id}/download', [\App\Http\Controllers\DocumentManagementController::class, 'download']);
    Route::post('/documents/{id}/integrity-check', [\App\Http\Controllers\DocumentManagementController::class, 'integrity']);
    Route::get('/documents/review-queue', [\App\Http\Controllers\DocumentManagementController::class, 'reviewQueue']);
    Route::get('/documents/approval-queue', [\App\Http\Controllers\DocumentManagementController::class, 'reviewQueue']);
    Route::get('/documents/categories', [\App\Http\Controllers\DocumentManagementController::class, 'categories']);
    Route::post('/documents/categories', [\App\Http\Controllers\DocumentManagementController::class, 'storeCategory']);
    Route::get('/documents/collections', [\App\Http\Controllers\DocumentManagementController::class, 'collections']);
    Route::post('/documents/collections', [\App\Http\Controllers\DocumentManagementController::class, 'storeCollection']);
    Route::get('/documents/templates', [\App\Http\Controllers\DocumentManagementController::class, 'templates']);
    Route::post('/documents/templates', [\App\Http\Controllers\DocumentManagementController::class, 'storeTemplate']);
    Route::get('/documents/letters', [\App\Http\Controllers\DocumentManagementController::class, 'letters']);
    Route::post('/documents/letters', [\App\Http\Controllers\DocumentManagementController::class, 'storeLetter']);
    Route::get('/documents/minutes', [\App\Http\Controllers\DocumentManagementController::class, 'minutes']);
    Route::post('/documents/minutes', [\App\Http\Controllers\DocumentManagementController::class, 'storeMinutes']);
    Route::get('/documents/resolutions', [\App\Http\Controllers\DocumentManagementController::class, 'resolutions']);
    Route::post('/documents/resolutions', [\App\Http\Controllers\DocumentManagementController::class, 'storeResolution']);
    Route::get('/documents/reports', [\App\Http\Controllers\DocumentManagementController::class, 'reports']);
    Route::get('/documents/audit-logs', [\App\Http\Controllers\DocumentManagementController::class, 'auditLogs']);
    Route::get('/documents/retention', [\App\Http\Controllers\DocumentManagementController::class, 'retention']);
    Route::post('/documents/retention', [\App\Http\Controllers\DocumentManagementController::class, 'createRetention']);
    Route::get('/documents/integrity', [\App\Http\Controllers\DocumentManagementController::class, 'integrityQueue']);
    Route::post('/documents/{id}/access-requests', [\App\Http\Controllers\DocumentManagementController::class, 'requestAccess']);
    Route::post('/documents/{id}/access-grants', [\App\Http\Controllers\DocumentManagementController::class, 'grantAccess']);
    Route::delete('/documents/{id}/access-grants/{grant}', [\App\Http\Controllers\DocumentManagementController::class, 'revokeAccess']);
    Route::get('/worship/dashboard', [\App\Http\Controllers\Step2530Controller::class, 'worship']);
    Route::post('/worship/services', [\App\Http\Controllers\Step2530Controller::class, 'storeWorship']);
    Route::get('/analytics/overview', [\App\Http\Controllers\Step2530Controller::class, 'analytics']);
});

// Step 44–45 finance journal and HR/payroll contracts.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/hr')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\Step2530Controller::class, 'hrOverview']);
    Route::get('/staff', [\App\Http\Controllers\Step2530Controller::class, 'staff']);
    Route::post('/staff', [\App\Http\Controllers\Step2530Controller::class, 'storeStaff']);
    Route::get('/staff/{staff}', [\App\Http\Controllers\Step2530Controller::class, 'showStaff']);
    Route::patch('/staff/{staff}', [\App\Http\Controllers\Step2530Controller::class, 'updateStaff']);
    Route::get('/departments', [\App\Http\Controllers\Step2530Controller::class, 'departments']);
    Route::post('/departments', [\App\Http\Controllers\Step2530Controller::class, 'storeDepartment']);
    Route::get('/attendance', [\App\Http\Controllers\Step2530Controller::class, 'attendance']);
    Route::post('/attendance', [\App\Http\Controllers\Step2530Controller::class, 'recordAttendance']);
    Route::post('/attendance/corrections/{attendance}/approve', [\App\Http\Controllers\Step2530Controller::class, 'recordAttendance']);
    Route::get('/leave-requests', [\App\Http\Controllers\Step2530Controller::class, 'leaveRequests']);
    Route::post('/leave-requests/{leave}/{action}', [\App\Http\Controllers\Step2530Controller::class, 'leaveAction']);
    Route::get('/reports', [\App\Http\Controllers\Step2530Controller::class, 'hrOverview']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/payroll')->group(function () {
    Route::get('/runs', [\App\Http\Controllers\Step2530Controller::class, 'payrollRuns']);
    Route::post('/runs', [\App\Http\Controllers\Step2530Controller::class, 'storePayrollRun']);
    Route::post('/runs/{run}/calculate', [\App\Http\Controllers\Step2530Controller::class, 'calculatePayroll']);
    Route::post('/runs/{run}/{action}', [\App\Http\Controllers\Step2530Controller::class, 'payrollAction']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/staff')->group(function () {
    Route::get('/me', [\App\Http\Controllers\Step2530Controller::class, 'staffMe']);
    Route::get('/attendance', [\App\Http\Controllers\Step2530Controller::class, 'staffAttendance']);
    Route::post('/attendance/check-in', [\App\Http\Controllers\Step2530Controller::class, 'checkIn']);
    Route::post('/attendance/check-out', [\App\Http\Controllers\Step2530Controller::class, 'checkOut']);
    Route::get('/leave-balances', [\App\Http\Controllers\Step2530Controller::class, 'staffLeaveBalances']);
    Route::post('/leave-requests', [\App\Http\Controllers\Step2530Controller::class, 'storeStaffLeaveRequest']);
    Route::get('/leave-requests', [\App\Http\Controllers\Step2530Controller::class, 'staffLeaveRequests']);
    Route::get('/timesheets', [\App\Http\Controllers\Step2530Controller::class, 'staffTimesheets']);
    Route::post('/timesheets', [\App\Http\Controllers\Step2530Controller::class, 'storeStaffTimesheet']);
    Route::get('/payslips', [\App\Http\Controllers\Step2530Controller::class, 'staffPayslips']);
    Route::get('/payslips/{payslip}/download', [\App\Http\Controllers\Step2530Controller::class, 'downloadPayslip']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/manager')->group(function () {
    Route::get('/staff', [\App\Http\Controllers\Step2530Controller::class, 'managerStaff']);
    Route::get('/leave-requests', [\App\Http\Controllers\Step2530Controller::class, 'managerLeaveRequests']);
    Route::get('/timesheets', [\App\Http\Controllers\Step2530Controller::class, 'managerTimesheets']);
});

// Phase 25 media management APIs. Provider credentials remain server-side.
Route::get('/v1/public/watch-live', [\App\Http\Controllers\MediaManagementController::class, 'publicWatchLive'])->middleware('throttle:30,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/media')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MediaOperationsController::class, 'dashboard']);
    Route::get('/assets', [\App\Http\Controllers\MediaManagementController::class, 'assets']);
    Route::post('/assets', [\App\Http\Controllers\MediaManagementController::class, 'storeAsset']);
    Route::get('/livestreams', [\App\Http\Controllers\MediaManagementController::class, 'livestreams']);
    Route::post('/livestreams', [\App\Http\Controllers\MediaManagementController::class, 'createLivestream']);
    Route::patch('/livestreams/{id}', [\App\Http\Controllers\MediaManagementController::class, 'updateLivestream']);
    Route::get('/series', [\App\Http\Controllers\MediaManagementController::class, 'series']);
    Route::post('/series', [\App\Http\Controllers\MediaManagementController::class, 'storeSeries']);
    Route::get('/podcasts', [\App\Http\Controllers\MediaManagementController::class, 'podcasts']);
    Route::post('/podcasts', [\App\Http\Controllers\MediaManagementController::class, 'storePodcast']);
    Route::get('/speakers', [\App\Http\Controllers\MediaManagementController::class, 'speakers']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/media')->group(function () {
    Route::get('/', [\App\Http\Controllers\MediaManagementController::class, 'memberMedia']);
    Route::post('/{sermon}/bookmark', [\App\Http\Controllers\MediaManagementController::class, 'bookmark']);
});

// Phase 21 asset, facilities and consumable inventory APIs.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin')->group(function () {
    Route::get('/assets/overview', [\App\Http\Controllers\AssetManagementController::class, 'overview']);
    Route::get('/assets/statistics', [\App\Http\Controllers\AssetManagementController::class, 'statistics']);
    Route::get('/assets/categories', [\App\Http\Controllers\AssetManagementController::class, 'categories']);
    Route::post('/assets/categories', [\App\Http\Controllers\AssetManagementController::class, 'storeCategory']);
    Route::get('/assets/locations', [\App\Http\Controllers\AssetManagementController::class, 'locations']);
    Route::get('/assets/assignments', [\App\Http\Controllers\AssetManagementController::class, 'assignments']);
    Route::get('/assets/loans', [\App\Http\Controllers\AssetManagementController::class, 'loans']);
    Route::get('/assets/maintenance', [\App\Http\Controllers\AssetManagementController::class, 'maintenance']);
    Route::get('/assets/audits', [\App\Http\Controllers\AssetManagementController::class, 'audits']);
    Route::post('/assets/audits', [\App\Http\Controllers\AssetManagementController::class, 'createAudit']);
    Route::get('/assets/disposals', [\App\Http\Controllers\AssetManagementController::class, 'disposals']);
    Route::post('/assets/disposals', [\App\Http\Controllers\AssetManagementController::class, 'createDisposal']);
    Route::get('/assets/reports', [\App\Http\Controllers\AssetManagementController::class, 'reports']);
    Route::get('/assets', [\App\Http\Controllers\AssetManagementController::class, 'index']);
    Route::post('/assets', [\App\Http\Controllers\AssetManagementController::class, 'store']);
    Route::get('/assets/{id}/history', [\App\Http\Controllers\AssetManagementController::class, 'history']);
    Route::post('/assets/{id}/assign', [\App\Http\Controllers\AssetManagementController::class, 'assign']);
    Route::post('/assets/{id}/transfer', [\App\Http\Controllers\AssetManagementController::class, 'transfer']);
    Route::post('/assets/{id}/qr-label', [\App\Http\Controllers\AssetManagementController::class, 'qrLabel']);
    Route::get('/assets/{id}', [\App\Http\Controllers\AssetManagementController::class, 'show']);
    Route::patch('/assets/{id}', [\App\Http\Controllers\AssetManagementController::class, 'update']);
    Route::post('/assets/{id}/archive', [\App\Http\Controllers\AssetManagementController::class, 'archive']);
    Route::post('/assets/{id}/assignments', [\App\Http\Controllers\AssetManagementController::class, 'assign']);
    Route::post('/assets/loans', [\App\Http\Controllers\AssetManagementController::class, 'createLoan']);
    Route::post('/assets/loans/{id}/{action}', [\App\Http\Controllers\AssetManagementController::class, 'loanAction']);
    Route::post('/assets/maintenance', [\App\Http\Controllers\AssetManagementController::class, 'createMaintenance']);
    Route::get('/facilities', [\App\Http\Controllers\AssetManagementController::class, 'facilities']);
    Route::post('/facilities', [\App\Http\Controllers\AssetManagementController::class, 'storeFacility']);
    Route::get('/inventory/items', [\App\Http\Controllers\AssetManagementController::class, 'inventory']);
    Route::post('/inventory/items', [\App\Http\Controllers\AssetManagementController::class, 'storeInventoryItem']);
    Route::get('/inventory/movements', [\App\Http\Controllers\AssetManagementController::class, 'inventoryMovements']);
    Route::post('/inventory/{type}', [\App\Http\Controllers\AssetManagementController::class, 'stockMovement']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/facilities')->group(function () {
    Route::get('/rooms', [\App\Http\Controllers\FacilityOperationsController::class, 'rooms']);
    Route::post('/rooms', [\App\Http\Controllers\FacilityOperationsController::class, 'storeRoom']);
    Route::get('/bookings', [\App\Http\Controllers\FacilityOperationsController::class, 'reservations']);
    Route::post('/bookings', [\App\Http\Controllers\FacilityOperationsController::class, 'createReservation']);
    Route::post('/bookings/{booking}/approve', [\App\Http\Controllers\FacilityOperationsController::class, 'approveReservation']);
    Route::post('/bookings/{booking}/cancel', [\App\Http\Controllers\FacilityOperationsController::class, 'cancelReservation']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/maintenance')->group(function () {
    Route::get('/work-orders', [\App\Http\Controllers\AssetManagementController::class, 'workOrders']);
    Route::post('/work-orders', [\App\Http\Controllers\AssetManagementController::class, 'createWorkOrder']);
    Route::post('/work-orders/{id}/complete', [\App\Http\Controllers\AssetManagementController::class, 'completeWorkOrder']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/procurement')->group(function () {
    Route::get('/requests', [\App\Http\Controllers\AssetManagementController::class, 'procurementRequests']);
    Route::post('/requests', [\App\Http\Controllers\AssetManagementController::class, 'storeProcurementRequest']);
    Route::get('/purchase-orders', [\App\Http\Controllers\AssetManagementController::class, 'purchaseOrders']);
    Route::post('/purchase-orders', [\App\Http\Controllers\AssetManagementController::class, 'storePurchaseOrder']);
    Route::post('/goods-receipts', [\App\Http\Controllers\AssetManagementController::class, 'goodsReceipt']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/leader')->group(function () {
    Route::get('/equipment', [\App\Http\Controllers\AssetManagementController::class, 'leaderEquipment']);
    Route::post('/equipment/borrow-requests', [\App\Http\Controllers\AssetManagementController::class, 'leaderBorrowRequest']);
    Route::get('/equipment/assignments', [\App\Http\Controllers\AssetManagementController::class, 'leaderAssignments']);
    Route::get('/facility-bookings', [\App\Http\Controllers\FacilityOperationsController::class, 'reservations']);
    Route::post('/facility-bookings', [\App\Http\Controllers\FacilityOperationsController::class, 'createReservation']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/staff')->group(function () {
    Route::get('/equipment', [\App\Http\Controllers\AssetManagementController::class, 'staffAssets']);
    Route::post('/equipment/{id}/acknowledge', [\App\Http\Controllers\AssetManagementController::class, 'acknowledgeStaffAsset']);
    Route::post('/repair-requests', [\App\Http\Controllers\AssetManagementController::class, 'reportStaffIssue']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/technician')->group(function () {
    Route::get('/work-orders', [\App\Http\Controllers\AssetManagementController::class, 'technicianWorkOrders']);
    Route::patch('/work-orders/{id}', [\App\Http\Controllers\AssetManagementController::class, 'updateTechnicianWorkOrder']);
    Route::post('/work-orders/{id}/progress', [\App\Http\Controllers\AssetManagementController::class, 'updateTechnicianWorkOrder']);
    Route::post('/work-orders/{id}/complete', [\App\Http\Controllers\AssetManagementController::class, 'updateTechnicianWorkOrder']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/ministry')->group(function () {
    Route::get('/assets', [\App\Http\Controllers\AssetManagementController::class, 'index']);
});

// Steps 55–56 CRM journey and event operations. Public intake stores only consented contact data.
Route::post('/v1/public/crm/visitors', [\App\Http\Controllers\CrmJourneyController::class, 'publicVisitor'])->middleware('throttle:10,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/crm')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\CrmJourneyController::class, 'dashboard']);
    Route::get('/visitors', [\App\Http\Controllers\CrmJourneyController::class, 'visitors']);
    Route::get('/journeys', [\App\Http\Controllers\CrmJourneyController::class, 'journeys']);
    Route::post('/journeys/{journey}/{action}', [\App\Http\Controllers\CrmJourneyController::class, 'journeyAction']);
    Route::get('/follow-ups', [\App\Http\Controllers\CrmJourneyController::class, 'followups']);
    Route::post('/follow-ups', [\App\Http\Controllers\CrmJourneyController::class, 'storeFollowup']);
    Route::post('/follow-ups/{followup}/{action}', [\App\Http\Controllers\CrmJourneyController::class, 'followupAction']);
    Route::get('/connections', [\App\Http\Controllers\CrmJourneyController::class, 'connections']);
    Route::post('/connections/{connection}/{action}', [\App\Http\Controllers\CrmJourneyController::class, 'connectionAction']);
    Route::get('/placements', [\App\Http\Controllers\CrmJourneyController::class, 'placements']);
    Route::post('/placements/{placement}/{action}', [\App\Http\Controllers\CrmJourneyController::class, 'placementAction']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/crm')->group(function () {
    Route::get('/timeline', [\App\Http\Controllers\CrmJourneyController::class, 'memberTimeline']);
    Route::post('/connections', [\App\Http\Controllers\CrmJourneyController::class, 'storeConnection']);
    Route::get('/preferences', [\App\Http\Controllers\CrmJourneyController::class, 'preferences']);
    Route::patch('/preferences', [\App\Http\Controllers\CrmJourneyController::class, 'updatePreferences']);
    Route::get('/consents', [\App\Http\Controllers\CrmJourneyController::class, 'consents']);
    Route::post('/consents', [\App\Http\Controllers\CrmJourneyController::class, 'storeConsent']);
    Route::post('/placements', [\App\Http\Controllers\CrmJourneyController::class, 'storePlacement']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/events-operations')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\EventOperationsController::class, 'dashboard']);
    Route::get('/events/{event}/ticket-categories', [\App\Http\Controllers\EventOperationsController::class, 'ticketCategories']);
    Route::post('/events/{event}/ticket-categories', [\App\Http\Controllers\EventOperationsController::class, 'storeTicketCategory']);
    Route::post('/registrations/{registration}/ticket', [\App\Http\Controllers\EventOperationsController::class, 'issueTicket']);
    Route::get('/checkin/desks/{event}', [\App\Http\Controllers\EventOperationsController::class, 'desks']);
    Route::post('/checkin/desks/{event}', [\App\Http\Controllers\EventOperationsController::class, 'storeDesk']);
    Route::post('/checkin', [\App\Http\Controllers\EventOperationsController::class, 'checkin']);
    Route::get('/events/{event}/waitlist', [\App\Http\Controllers\EventOperationsController::class, 'waitlist']);
    Route::get('/events/{event}/tasks', [\App\Http\Controllers\EventOperationsController::class, 'tasks']);
    Route::post('/events/{event}/tasks', [\App\Http\Controllers\EventOperationsController::class, 'storeTask']);
    Route::post('/tasks/{task}/{action}', [\App\Http\Controllers\EventOperationsController::class, 'taskAction']);
    Route::get('/events/{event}/checklists', [\App\Http\Controllers\EventOperationsController::class, 'checklists']);
    Route::post('/events/{event}/checklists', [\App\Http\Controllers\EventOperationsController::class, 'storeChecklist']);
    Route::post('/checklists/{checklist}/complete', [\App\Http\Controllers\EventOperationsController::class, 'completeChecklist']);
    Route::post('/registrations/{registration}/certificate', [\App\Http\Controllers\EventOperationsController::class, 'issueCertificate']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/events')->group(function () {
    Route::get('/registered', [\App\Http\Controllers\EventOperationsController::class, 'memberRegistered']);
    Route::post('/{event}/feedback', [\App\Http\Controllers\EventOperationsController::class, 'feedback']);
});

// Steps 57–59: giving, worship planning and confidential pastoral care extensions.
Route::get('/v1/public/giving/options', [\App\Http\Controllers\GivingOperationsController::class, 'publicOptions'])->middleware('throttle:30,1');
Route::post('/v1/public/giving/intents', [\App\Http\Controllers\GivingOperationsController::class, 'publicIntent'])->middleware('throttle:10,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/giving')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\GivingOperationsController::class, 'dashboard']);
    Route::get('/categories', [\App\Http\Controllers\GivingOperationsController::class, 'categories']);
    Route::get('/campaigns', [\App\Http\Controllers\GivingOperationsController::class, 'campaigns']);
    Route::post('/campaigns', [\App\Http\Controllers\GivingOperationsController::class, 'storeCampaign']);
    Route::post('/campaigns/{campaign}/{action}', [\App\Http\Controllers\GivingOperationsController::class, 'campaignAction']);
    Route::get('/pledges', [\App\Http\Controllers\GivingOperationsController::class, 'pledges']);
    Route::post('/pledges', [\App\Http\Controllers\GivingOperationsController::class, 'storePledge']);
    Route::get('/recurring', [\App\Http\Controllers\GivingOperationsController::class, 'recurring']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/giving')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\GivingOperationsController::class, 'memberDashboard']);
    Route::get('/history', [\App\Http\Controllers\GivingOperationsController::class, 'memberHistory']);
    Route::get('/pledges', [\App\Http\Controllers\GivingOperationsController::class, 'memberPledges']);
    Route::post('/pledges', [\App\Http\Controllers\GivingOperationsController::class, 'memberStorePledge']);
    Route::get('/recurring', [\App\Http\Controllers\GivingOperationsController::class, 'memberRecurring']);
    Route::post('/recurring', [\App\Http\Controllers\GivingOperationsController::class, 'memberStoreRecurring']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/worship-planning')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\WorshipPlanningController::class, 'dashboard']);
    Route::get('/plans', [\App\Http\Controllers\WorshipPlanningController::class, 'plans']);
    Route::post('/services/{service}/plan', [\App\Http\Controllers\WorshipPlanningController::class, 'storePlan']);
    Route::get('/services/{service}/assignments', [\App\Http\Controllers\WorshipPlanningController::class, 'assignments']);
    Route::post('/services/{service}/assignments', [\App\Http\Controllers\WorshipPlanningController::class, 'storeAssignment']);
    Route::get('/rehearsals', [\App\Http\Controllers\WorshipPlanningController::class, 'rehearsals']);
    Route::post('/rehearsals', [\App\Http\Controllers\WorshipPlanningController::class, 'storeRehearsal']);
    Route::get('/services/{service}/readiness', [\App\Http\Controllers\WorshipPlanningController::class, 'readiness']);
    Route::post('/services/{service}/readiness', [\App\Http\Controllers\WorshipPlanningController::class, 'storeReadiness']);
    Route::post('/readiness/{item}/complete', [\App\Http\Controllers\WorshipPlanningController::class, 'completeReadiness']);
    Route::get('/templates', [\App\Http\Controllers\WorshipPlanningController::class, 'templates']);
    Route::post('/templates', [\App\Http\Controllers\WorshipPlanningController::class, 'storeTemplate']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/worship')->group(function () {
    Route::get('/services', [\App\Http\Controllers\WorshipPlanningController::class, 'services']);
    Route::post('/services', [\App\Http\Controllers\WorshipPlanningController::class, 'storeService']);
    Route::get('/services/{service}', [\App\Http\Controllers\WorshipPlanningController::class, 'service']);
    Route::patch('/services/{service}', [\App\Http\Controllers\WorshipPlanningController::class, 'updateService']);
    Route::get('/services/{service}/order', [\App\Http\Controllers\WorshipPlanningController::class, 'order']);
    Route::post('/services/{service}/order-items', [\App\Http\Controllers\WorshipPlanningController::class, 'storeOrderItem']);
    Route::get('/rehearsals', [\App\Http\Controllers\WorshipPlanningController::class, 'rehearsals']);
    Route::post('/rehearsals', [\App\Http\Controllers\WorshipPlanningController::class, 'storeRehearsal']);
    Route::get('/song-references', [\App\Http\Controllers\WorshipPlanningController::class, 'songReferences']);
    Route::post('/song-references', [\App\Http\Controllers\WorshipPlanningController::class, 'storeSongReference']);
    Route::get('/reports', [\App\Http\Controllers\WorshipPlanningController::class, 'dashboard']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/pastoral-care')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\PastoralCareController::class, 'dashboard']);
    Route::get('/requests', [\App\Http\Controllers\PastoralCareController::class, 'requests']);
    Route::post('/requests/{careRequest}/assign', [\App\Http\Controllers\PastoralCareController::class, 'assign']);
    Route::get('/cases', [\App\Http\Controllers\PastoralCareController::class, 'cases']);
    Route::post('/cases/{case}/notes', [\App\Http\Controllers\PastoralCareController::class, 'note']);
    Route::get('/appointments', [\App\Http\Controllers\PastoralCareController::class, 'appointments']);
    Route::get('/referrals', [\App\Http\Controllers\PastoralCareController::class, 'referrals']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/pastoral-care')->group(function () {
    Route::get('/requests', [\App\Http\Controllers\PastoralCareController::class, 'memberRequests']);
    Route::post('/requests', [\App\Http\Controllers\PastoralCareController::class, 'memberStoreRequest']);
    Route::post('/appointments', [\App\Http\Controllers\PastoralCareController::class, 'memberAppointment']);
});

// Steps 57–58 operations: restricted pastoral care and complete worship planning.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/pastoral-operations')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\PastoralOperationsController::class, 'overview']);
    Route::get('/requests', [\App\Http\Controllers\PastoralOperationsController::class, 'requests']);
    Route::post('/requests', [\App\Http\Controllers\PastoralOperationsController::class, 'storeRequest']);
    Route::patch('/requests/{careRequest}', [\App\Http\Controllers\PastoralOperationsController::class, 'updateRequest']);
    Route::get('/cases', [\App\Http\Controllers\PastoralOperationsController::class, 'cases']);
    Route::get('/cases/{case}/history', [\App\Http\Controllers\PastoralOperationsController::class, 'caseHistory']);
    Route::get('/appointments', [\App\Http\Controllers\PastoralOperationsController::class, 'appointments']);
    Route::post('/appointments', [\App\Http\Controllers\PastoralOperationsController::class, 'storeAppointment']);
    Route::get('/visits', [\App\Http\Controllers\PastoralOperationsController::class, 'visits']);
    Route::post('/visits', [\App\Http\Controllers\PastoralOperationsController::class, 'storeVisit']);
    Route::post('/visits/{visit}/complete', [\App\Http\Controllers\PastoralOperationsController::class, 'completeVisit']);
    Route::get('/followups', [\App\Http\Controllers\PastoralOperationsController::class, 'followups']);
    Route::post('/followups', [\App\Http\Controllers\PastoralOperationsController::class, 'storeFollowup']);
    Route::get('/teams', [\App\Http\Controllers\PastoralOperationsController::class, 'teams']);
    Route::post('/teams', [\App\Http\Controllers\PastoralOperationsController::class, 'storeTeam']);
    Route::get('/safeguarding', [\App\Http\Controllers\PastoralOperationsController::class, 'safeguarding']);
    Route::post('/safeguarding', [\App\Http\Controllers\PastoralOperationsController::class, 'storeSafeguarding']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/worship-operations')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\WorshipOperationsController::class, 'overview']);
    Route::get('/services', [\App\Http\Controllers\WorshipOperationsController::class, 'services']);
    Route::post('/services', [\App\Http\Controllers\WorshipOperationsController::class, 'storeService']);
    Route::patch('/services/{service}', [\App\Http\Controllers\WorshipOperationsController::class, 'updateService']);
    Route::get('/calendar', [\App\Http\Controllers\WorshipOperationsController::class, 'calendar']);
    Route::post('/approvals/{resourceType}/{resource}', [\App\Http\Controllers\WorshipOperationsController::class, 'submitApproval']);
    Route::post('/approvals/{approval}/review', [\App\Http\Controllers\WorshipOperationsController::class, 'reviewApproval']);
    Route::get('/sermons', [\App\Http\Controllers\WorshipOperationsController::class, 'sermons']);
    Route::post('/sermons', [\App\Http\Controllers\WorshipOperationsController::class, 'storeSermon']);
    Route::post('/sermons/{sermon}/revisions', [\App\Http\Controllers\WorshipOperationsController::class, 'saveSermonRevision']);
    Route::get('/songs', [\App\Http\Controllers\WorshipOperationsController::class, 'songs']);
    Route::post('/songs', [\App\Http\Controllers\WorshipOperationsController::class, 'storeSong']);
    Route::get('/setlists', [\App\Http\Controllers\WorshipOperationsController::class, 'setlists']);
    Route::post('/setlists', [\App\Http\Controllers\WorshipOperationsController::class, 'storeSetlist']);
    Route::post('/setlists/{setlist}/items', [\App\Http\Controllers\WorshipOperationsController::class, 'addSetlistItem']);
    Route::get('/teams', [\App\Http\Controllers\WorshipOperationsController::class, 'teams']);
    Route::post('/teams', [\App\Http\Controllers\WorshipOperationsController::class, 'storeTeam']);
    Route::get('/availability', [\App\Http\Controllers\WorshipOperationsController::class, 'availability']);
    Route::post('/availability', [\App\Http\Controllers\WorshipOperationsController::class, 'storeAvailability']);
    Route::get('/assignments', [\App\Http\Controllers\WorshipOperationsController::class, 'assignments']);
    Route::post('/services/{service}/assignments', [\App\Http\Controllers\WorshipOperationsController::class, 'assign']);
    Route::post('/assignments/{assignment}/respond', [\App\Http\Controllers\WorshipOperationsController::class, 'confirmAssignment']);
    Route::get('/rehearsals', [\App\Http\Controllers\WorshipOperationsController::class, 'rehearsals']);
    Route::post('/rehearsals', [\App\Http\Controllers\WorshipOperationsController::class, 'storeRehearsal']);
    Route::post('/rehearsals/{rehearsal}/attendance', [\App\Http\Controllers\WorshipOperationsController::class, 'attendance']);
    Route::get('/services/{service}/run-sheet', [\App\Http\Controllers\WorshipOperationsController::class, 'runSheet']);
    Route::post('/services/{service}/run-sheet', [\App\Http\Controllers\WorshipOperationsController::class, 'storeRunSheetItem']);
    Route::patch('/run-sheet/{item}', [\App\Http\Controllers\WorshipOperationsController::class, 'updateRunSheetItem']);
    Route::get('/media', [\App\Http\Controllers\WorshipOperationsController::class, 'media']);
    Route::post('/media', [\App\Http\Controllers\WorshipOperationsController::class, 'storeMedia']);
    Route::get('/reports', [\App\Http\Controllers\WorshipOperationsController::class, 'reports']);
});
Route::get('/v1/public/worship/services', [\App\Http\Controllers\WorshipOperationsController::class, 'publicServices'])->middleware('throttle:30,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/worship')->group(function () {
    Route::get('/assignments', [\App\Http\Controllers\WorshipOperationsController::class, 'assignments']);
    Route::post('/assignments/{assignment}/respond', [\App\Http\Controllers\WorshipOperationsController::class, 'confirmAssignment']);
    Route::get('/availability', [\App\Http\Controllers\WorshipOperationsController::class, 'availability']);
    Route::post('/availability', [\App\Http\Controllers\WorshipOperationsController::class, 'storeAvailability']);
});

// Steps 59–60 operations: education learning workflows and facility/resource scheduling.
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/education-operations')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\EducationOperationsController::class, 'dashboard']);
    Route::get('/courses', [\App\Http\Controllers\EducationOperationsController::class, 'courses']);
    Route::post('/courses', [\App\Http\Controllers\EducationOperationsController::class, 'storeCourse']);
    Route::post('/courses/{course}/{action}', [\App\Http\Controllers\EducationOperationsController::class, 'courseAction']);
    Route::get('/classes', [\App\Http\Controllers\EducationOperationsController::class, 'classes']);
    Route::post('/classes', [\App\Http\Controllers\EducationOperationsController::class, 'storeClass']);
    Route::get('/enrollments', [\App\Http\Controllers\EducationOperationsController::class, 'enrollments']);
    Route::post('/enrollments', [\App\Http\Controllers\EducationOperationsController::class, 'enroll']);
    Route::post('/enrollments/{enrollment}/{action}', [\App\Http\Controllers\EducationOperationsController::class, 'enrollmentAction']);
    Route::post('/sessions/{session}/attendance', [\App\Http\Controllers\EducationOperationsController::class, 'attendance']);
    Route::get('/study-groups', [\App\Http\Controllers\EducationOperationsController::class, 'studyGroups']);
    Route::post('/study-groups', [\App\Http\Controllers\EducationOperationsController::class, 'storeStudyGroup']);
    Route::get('/assignments', [\App\Http\Controllers\EducationOperationsController::class, 'assignments']);
    Route::post('/assignments', [\App\Http\Controllers\EducationOperationsController::class, 'storeAssignment']);
    Route::post('/submissions/{submission}/grade', [\App\Http\Controllers\EducationOperationsController::class, 'gradeSubmission']);
    Route::get('/certificates', [\App\Http\Controllers\EducationOperationsController::class, 'certificates']);
    Route::post('/certificates', [\App\Http\Controllers\EducationOperationsController::class, 'issueCertificate']);
    Route::get('/resources', [\App\Http\Controllers\EducationOperationsController::class, 'resources']);
    Route::post('/resources', [\App\Http\Controllers\EducationOperationsController::class, 'storeResource']);
    Route::get('/reports', [\App\Http\Controllers\EducationOperationsController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/education')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\EducationOperationsController::class, 'memberDashboard']);
    Route::post('/enrollments', [\App\Http\Controllers\EducationOperationsController::class, 'memberEnroll']);
    Route::post('/assignments/{assignment}/submit', [\App\Http\Controllers\EducationOperationsController::class, 'submitAssignment']);
});
Route::get('/v1/public/education/certificates/{token}', [\App\Http\Controllers\EducationOperationsController::class, 'verifyCertificate'])->middleware('throttle:30,1');

// Step 67: consent-led evangelism, discipleship pathways and baptism preparation.
Route::middleware('throttle:30,1')->prefix('v1/public/evangelism')->group(function () {
    Route::get('/', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'publicDiscovery']);
    Route::post('/support-requests', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'publicSupportRequest'])->middleware('throttle:10,1');
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/evangelism')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'evangelismDashboard']);
    Route::get('/campaigns', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'campaigns']);
    Route::post('/campaigns', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeCampaign']);
    Route::post('/campaigns/{campaign}/{action}', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'campaignAction']);
    Route::get('/activities', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'activities']);
    Route::post('/activities', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeActivity']);
    Route::get('/teams', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'teams']);
    Route::post('/teams', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeTeam']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/discipleship')->group(function () {
    Route::get('/participants', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'participants']);
    Route::post('/participants', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'registerParticipant']);
    Route::post('/participants/{participant}/consent', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'consent']);
    Route::get('/pathways', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'pathways']);
    Route::post('/pathways', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storePathway']);
    Route::post('/pathways/{pathway}/stages', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeStage']);
    Route::get('/plans', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'plans']);
    Route::post('/plans', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storePlan']);
    Route::post('/plans/{plan}/accept', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'acceptPlan']);
    Route::post('/plans/{plan}/progress', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'progress']);
    Route::get('/mentors', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'mentors']);
    Route::post('/mentors', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeMentor']);
    Route::post('/mentor-assignments', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'assignMentor']);
    Route::post('/mentor-assignments/{assignment}/{action}', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'mentorAssignmentAction']);
    Route::post('/sessions', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeSession']);
    Route::get('/reading-plans', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'readingPlans']);
    Route::post('/reading-plans', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeReadingPlan']);
    Route::get('/reports', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/baptism')->group(function () {
    Route::get('/programs', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'baptismPrograms']);
    Route::post('/programs', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeBaptismProgram']);
    Route::get('/applications', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'baptismApplications']);
    Route::post('/applications', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeBaptismApplication']);
    Route::post('/applications/{application}/review', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'reviewBaptismApplication']);
    Route::get('/services', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'baptismServices']);
    Route::post('/services', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'storeBaptismService']);
    Route::post('/applications/{application}/complete', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'completeBaptism']);
    Route::post('/applications/{application}/certificate', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'issueBaptismCertificate']);
    Route::post('/membership-handoffs', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'membershipHandoff']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/discipleship')->group(function () {
    Route::get('/', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'memberParticipant']);
    Route::post('/plans/{plan}/accept', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'acceptPlan']);
    Route::post('/plans/{plan}/progress', [\App\Http\Controllers\EvangelismDiscipleshipController::class, 'progress']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/admin/facility-management')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\FacilityManagementController::class, 'dashboard']);
    Route::get('/venues', [\App\Http\Controllers\FacilityManagementController::class, 'venues']);
    Route::post('/venues', [\App\Http\Controllers\FacilityManagementController::class, 'storeVenue']);
    Route::get('/availability', [\App\Http\Controllers\FacilityManagementController::class, 'availability']);
    Route::get('/bookings', [\App\Http\Controllers\FacilityManagementController::class, 'bookings']);
    Route::post('/bookings', [\App\Http\Controllers\FacilityManagementController::class, 'storeBooking']);
    Route::post('/bookings/{booking}/review', [\App\Http\Controllers\FacilityManagementController::class, 'reviewBooking']);
    Route::post('/bookings/{booking}/cancel', [\App\Http\Controllers\FacilityManagementController::class, 'cancelBooking']);
    Route::get('/equipment', [\App\Http\Controllers\FacilityManagementController::class, 'equipment']);
    Route::get('/equipment/reservations', [\App\Http\Controllers\FacilityManagementController::class, 'reservations']);
    Route::post('/equipment/reservations', [\App\Http\Controllers\FacilityManagementController::class, 'reserveEquipment']);
    Route::post('/equipment/reservations/{reservation}/checkout', [\App\Http\Controllers\FacilityManagementController::class, 'checkoutEquipment']);
    Route::post('/equipment/reservations/{reservation}/return', [\App\Http\Controllers\FacilityManagementController::class, 'returnEquipment']);
    Route::get('/logistics', [\App\Http\Controllers\FacilityManagementController::class, 'logistics']);
    Route::get('/tasks', [\App\Http\Controllers\FacilityManagementController::class, 'tasks']);
    Route::post('/tasks', [\App\Http\Controllers\FacilityManagementController::class, 'storeTask']);
    Route::get('/reports', [\App\Http\Controllers\FacilityManagementController::class, 'reports']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/facilities')->group(function () {
    Route::get('/bookings', [\App\Http\Controllers\FacilityManagementController::class, 'memberBookings']);
    Route::post('/bookings', [\App\Http\Controllers\FacilityManagementController::class, 'storeBooking']);
});
Route::get('/v1/public/facilities/venues', [\App\Http\Controllers\FacilityManagementController::class, 'publicVenues'])->middleware('throttle:30,1');

// Step 61 media production, publishing, rights and provider-safe operations.
Route::get('/v1/public/media', [\App\Http\Controllers\MediaOperationsController::class, 'publicMedia'])->middleware('throttle:30,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/media')->group(function () {
    Route::get('/operations-dashboard', [\App\Http\Controllers\MediaOperationsController::class, 'dashboard']);
    Route::get('/projects', [\App\Http\Controllers\MediaOperationsController::class, 'projects']);
    Route::post('/projects', [\App\Http\Controllers\MediaOperationsController::class, 'storeProject']);
    Route::get('/projects/{id}', [\App\Http\Controllers\MediaOperationsController::class, 'showProject']);
    Route::patch('/projects/{id}', [\App\Http\Controllers\MediaOperationsController::class, 'updateProject']);
    Route::post('/projects/{id}/transition', [\App\Http\Controllers\MediaOperationsController::class, 'transitionProject']);
    Route::post('/projects/{id}/assignments', [\App\Http\Controllers\MediaOperationsController::class, 'assignProject']);
    Route::post('/projects/{id}/tasks', [\App\Http\Controllers\MediaOperationsController::class, 'storeTask']);
    Route::get('/recordings', [\App\Http\Controllers\MediaOperationsController::class, 'recordings']);
    Route::post('/recordings', [\App\Http\Controllers\MediaOperationsController::class, 'storeRecording']);
    Route::post('/livestreams/{id}/status', [\App\Http\Controllers\MediaOperationsController::class, 'updateLivestreamStatus']);
    Route::get('/collections', [\App\Http\Controllers\MediaOperationsController::class, 'collections']);
    Route::post('/collections', [\App\Http\Controllers\MediaOperationsController::class, 'storeCollection']);
    Route::post('/collections/{id}/items', [\App\Http\Controllers\MediaOperationsController::class, 'addCollectionItem']);
    Route::get('/content', [\App\Http\Controllers\MediaOperationsController::class, 'content']);
    Route::post('/content', [\App\Http\Controllers\MediaOperationsController::class, 'storeContent']);
    Route::post('/content/{id}/submit', [\App\Http\Controllers\MediaOperationsController::class, 'submitContent']);
    Route::get('/approvals', [\App\Http\Controllers\MediaOperationsController::class, 'approvals']);
    Route::post('/approvals/{id}/review', [\App\Http\Controllers\MediaOperationsController::class, 'reviewContent']);
    Route::get('/publishing', [\App\Http\Controllers\MediaOperationsController::class, 'publishing']);
    Route::post('/publishing', [\App\Http\Controllers\MediaOperationsController::class, 'queuePublication']);
    Route::post('/publishing/{id}/cancel', [\App\Http\Controllers\MediaOperationsController::class, 'cancelPublication']);
    Route::post('/publishing/{id}/retry', [\App\Http\Controllers\MediaOperationsController::class, 'retryPublication']);
    Route::get('/channels', [\App\Http\Controllers\MediaOperationsController::class, 'channels']);
    Route::post('/channels', [\App\Http\Controllers\MediaOperationsController::class, 'registerChannel']);
    Route::get('/rights', [\App\Http\Controllers\MediaOperationsController::class, 'rights']);
    Route::post('/rights', [\App\Http\Controllers\MediaOperationsController::class, 'storeRights']);
    Route::get('/captions', [\App\Http\Controllers\MediaOperationsController::class, 'captions']);
    Route::post('/captions', [\App\Http\Controllers\MediaOperationsController::class, 'storeCaption']);
    Route::get('/processing', [\App\Http\Controllers\MediaOperationsController::class, 'processing']);
    Route::get('/analytics', [\App\Http\Controllers\MediaOperationsController::class, 'analytics']);
    Route::get('/team', [\App\Http\Controllers\MediaOperationsController::class, 'team']);
    Route::post('/team/profiles', [\App\Http\Controllers\MediaOperationsController::class, 'storeTeamProfile']);
    Route::post('/team/assignments', [\App\Http\Controllers\MediaOperationsController::class, 'assignTeamMember']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/member/media')->group(function () {
    Route::get('/library', [\App\Http\Controllers\MediaOperationsController::class, 'memberLibrary']);
});

// Steps 62–63 visitor welcome and volunteer operations. Public intake routes only accept minimum consented data.
Route::middleware('throttle:10,1')->prefix('v1/public/visitors')->group(function () {
    Route::post('/register', [\App\Http\Controllers\VisitorOperationsController::class, 'publicRegister']);
    Route::post('/feedback', [\App\Http\Controllers\VisitorOperationsController::class, 'storeFeedback']);
});
Route::get('/v1/public/volunteers/opportunities', [\App\Http\Controllers\VolunteerOperationsController::class, 'opportunities'])->middleware('throttle:30,1');
Route::post('/v1/public/volunteers/applications', [\App\Http\Controllers\VolunteerOperationsController::class, 'submitApplication'])->middleware('throttle:10,1');
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/visitors')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\VisitorOperationsController::class, 'dashboard']);
    Route::get('/', [\App\Http\Controllers\VisitorOperationsController::class, 'visitors']);
    Route::post('/', [\App\Http\Controllers\VisitorOperationsController::class, 'storeVisitor']);
    Route::post('/visits', [\App\Http\Controllers\VisitorOperationsController::class, 'recordVisit']);
    Route::get('/followups', [\App\Http\Controllers\VisitorOperationsController::class, 'followups']);
    Route::post('/followups', [\App\Http\Controllers\VisitorOperationsController::class, 'storeFollowup']);
    Route::post('/followups/{id}/{action}', [\App\Http\Controllers\VisitorOperationsController::class, 'followupAction']);
    Route::get('/welcome-teams', [\App\Http\Controllers\VisitorOperationsController::class, 'teams']);
    Route::post('/welcome-teams', [\App\Http\Controllers\VisitorOperationsController::class, 'storeTeam']);
    Route::get('/orientations', [\App\Http\Controllers\VisitorOperationsController::class, 'orientations']);
    Route::post('/orientations', [\App\Http\Controllers\VisitorOperationsController::class, 'storeOrientation']);
    Route::post('/orientations/{session}/registrations', [\App\Http\Controllers\VisitorOperationsController::class, 'registerOrientation']);
    Route::get('/feedback', [\App\Http\Controllers\VisitorOperationsController::class, 'feedback']);
    Route::get('/reports', [\App\Http\Controllers\VisitorOperationsController::class, 'reports']);
    Route::get('/{id}', [\App\Http\Controllers\VisitorOperationsController::class, 'showVisitor']);
    Route::patch('/{id}', [\App\Http\Controllers\VisitorOperationsController::class, 'updateVisitor']);
});
Route::middleware(['web', 'auth:sanctum', AuditActivity::class])->prefix('v1/volunteers')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\VolunteerOperationsController::class, 'dashboard']);
    Route::get('/campaigns', [\App\Http\Controllers\VolunteerOperationsController::class, 'campaigns']);
    Route::post('/campaigns', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeCampaign']);
    Route::post('/opportunities', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeOpportunity']);
    Route::get('/applications', [\App\Http\Controllers\VolunteerOperationsController::class, 'applications']);
    Route::post('/applications/{id}/review', [\App\Http\Controllers\VolunteerOperationsController::class, 'reviewApplication']);
    Route::get('/profiles', [\App\Http\Controllers\VolunteerOperationsController::class, 'profiles']);
    Route::post('/profiles', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeProfile']);
    Route::get('/skills', [\App\Http\Controllers\VolunteerOperationsController::class, 'skills']);
    Route::post('/skills', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeSkill']);
    Route::get('/availability', [\App\Http\Controllers\VolunteerOperationsController::class, 'availability']);
    Route::post('/availability', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeAvailability']);
    Route::get('/teams', [\App\Http\Controllers\VolunteerOperationsController::class, 'teams']);
    Route::post('/teams', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeTeam']);
    Route::get('/positions', [\App\Http\Controllers\VolunteerOperationsController::class, 'positions']);
    Route::post('/positions', [\App\Http\Controllers\VolunteerOperationsController::class, 'storePosition']);
    Route::get('/shifts', [\App\Http\Controllers\VolunteerOperationsController::class, 'shifts']);
    Route::post('/shifts', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeShift']);
    Route::get('/assignments', [\App\Http\Controllers\VolunteerOperationsController::class, 'assignments']);
    Route::post('/shifts/{shift}/assignments', [\App\Http\Controllers\VolunteerOperationsController::class, 'assign']);
    Route::post('/assignments/{id}/{action}', [\App\Http\Controllers\VolunteerOperationsController::class, 'assignmentAction']);
    Route::post('/assignments/{assignment}/checkin', [\App\Http\Controllers\VolunteerOperationsController::class, 'checkin']);
    Route::get('/service-hours', [\App\Http\Controllers\VolunteerOperationsController::class, 'hours']);
    Route::post('/service-hours', [\App\Http\Controllers\VolunteerOperationsController::class, 'submitHours']);
    Route::post('/service-hours/{id}/review', [\App\Http\Controllers\VolunteerOperationsController::class, 'reviewHours']);
    Route::get('/training', [\App\Http\Controllers\VolunteerOperationsController::class, 'training']);
    Route::post('/training/requirements', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeTrainingRequirement']);
    Route::get('/safeguarding', [\App\Http\Controllers\VolunteerOperationsController::class, 'safeguarding']);
    Route::post('/safeguarding', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeSafeguarding']);
    Route::get('/replacements', [\App\Http\Controllers\VolunteerOperationsController::class, 'replacements']);
    Route::post('/assignments/{assignment}/replacement', [\App\Http\Controllers\VolunteerOperationsController::class, 'requestReplacement']);
    Route::get('/recognitions', [\App\Http\Controllers\VolunteerOperationsController::class, 'recognitions']);
    Route::post('/recognitions', [\App\Http\Controllers\VolunteerOperationsController::class, 'storeRecognition']);
    Route::get('/reports', [\App\Http\Controllers\VolunteerOperationsController::class, 'reports']);
});
